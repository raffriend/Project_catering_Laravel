<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class OrderStatusTransitionService
{
    public function __construct(
        protected ?ActivityLogService $activityLog = null,
        protected ?NotificationService $notificationService = null
    ) {
        $this->activityLog = $activityLog ?? app(ActivityLogService::class);
        $this->notificationService = $notificationService ?? app(NotificationService::class);
    }
    /**
     * Define allowed transitions keyed by normalized current status.
     */
    protected array $transitions = [
        Order::STATUS_MENUNGGU_KONFIRMASI => [
            Order::STATUS_DIKONFIRMASI,
            Order::STATUS_DITOLAK,
            Order::STATUS_DIBATALKAN,
        ],
        Order::STATUS_DIKONFIRMASI => [
            Order::STATUS_DIPROSES,
            Order::STATUS_DITOLAK,
            Order::STATUS_DIBATALKAN,
        ],
        Order::STATUS_DIPROSES => [
            Order::STATUS_SIAP,
            Order::STATUS_DITOLAK,
            Order::STATUS_DIBATALKAN,
        ],
        Order::STATUS_SIAP => [
            Order::STATUS_SEDANG_DIANTAR,
            Order::STATUS_DIAMBIL_PELANGGAN,
        ],
        Order::STATUS_SEDANG_DIANTAR => [
            Order::STATUS_DISERAHKAN,
        ],
        Order::STATUS_DISERAHKAN => [
            Order::STATUS_SELESAI,
        ],
        Order::STATUS_DIAMBIL_PELANGGAN => [
            Order::STATUS_SELESAI,
        ],
        // Terminal statuses have no outgoing transitions
        Order::STATUS_SELESAI => [],
        Order::STATUS_DITOLAK => [],
        Order::STATUS_DIBATALKAN => [],
    ];

    /**
     * Resolve effective delivery method (defaults to 'antar' for legacy null records).
     */
    protected function deliveryMethod(Order $order): string
    {
        return $order->metode_penyerahan ?: Order::DELIVERY_ANTAR;
    }

    /**
     * Check whether the delivery method permits transitioning to the target status.
     */
    protected function isCompatibleWithDeliveryMethod(string $method, string $target): bool
    {
        if ($target === Order::STATUS_SEDANG_DIANTAR) {
            return $method === Order::DELIVERY_ANTAR;
        }

        if ($target === Order::STATUS_DIAMBIL_PELANGGAN) {
            return $method === Order::DELIVERY_AMBIL;
        }

        return true;
    }

    /**
     * Role-based permission matrix.
     */
    protected function hasPermission(User $user, string $current, string $target, string $method): bool
    {
        // Owner and admin may perform any valid state transition
        if ($user->isOwner() || $user->isAdmin()) {
            return true;
        }

        // Cashier handles order confirmation, cancellation/rejection, and pickup handoff
        if ($user->isCashier()) {
            $cashierAllowed = [
                Order::STATUS_MENUNGGU_KONFIRMASI => [
                    Order::STATUS_DIKONFIRMASI,
                    Order::STATUS_DITOLAK,
                    Order::STATUS_DIBATALKAN,
                ],
                Order::STATUS_DIKONFIRMASI => [
                    Order::STATUS_DITOLAK,
                    Order::STATUS_DIBATALKAN,
                ],
            ];

            if ($method === Order::DELIVERY_AMBIL) {
                $cashierAllowed[Order::STATUS_SIAP] = [Order::STATUS_DIAMBIL_PELANGGAN];
                $cashierAllowed[Order::STATUS_DIAMBIL_PELANGGAN] = [Order::STATUS_SELESAI];
            }

            return in_array($target, $cashierAllowed[$current] ?? [], true);
        }

        // Cook handles kitchen workflow: dikonfirmasi -> diproses -> siap
        if ($user->isCook()) {
            $cookAllowed = [
                Order::STATUS_DIKONFIRMASI => [Order::STATUS_DIPROSES],
                Order::STATUS_DIPROSES => [Order::STATUS_SIAP],
            ];

            return in_array($target, $cookAllowed[$current] ?? [], true);
        }

        // Delivery handles delivery workflow strictly for 'antar' orders
        if ($user->isDelivery()) {
            if ($method !== Order::DELIVERY_ANTAR) {
                return false;
            }

            $deliveryAllowed = [
                Order::STATUS_SIAP => [Order::STATUS_SEDANG_DIANTAR],
                Order::STATUS_SEDANG_DIANTAR => [Order::STATUS_DISERAHKAN],
                Order::STATUS_DISERAHKAN => [Order::STATUS_SELESAI],
            ];

            return in_array($target, $deliveryAllowed[$current] ?? [], true);
        }

        return false;
    }

    /**
     * Determine if a transition is allowed for the given order and user.
     */
    public function canTransition(Order $order, string $targetStatus, User $user): bool
    {
        if (!in_array($targetStatus, Order::ALL_STATUSES, true)) {
            return false;
        }

        $current = Order::normalizeStatus($order->status);
        $allowed = $this->transitions[$current] ?? [];

        if (!in_array($targetStatus, $allowed, true)) {
            return false;
        }

        $method = $this->deliveryMethod($order);
        if (!$this->isCompatibleWithDeliveryMethod($method, $targetStatus)) {
            return false;
        }

        return $this->hasPermission($user, $current, $targetStatus, $method);
    }

    /**
     * Return all target statuses the given user may transition the order to next.
     *
     * @return array<int, string>
     */
    public function getAllowedNextStatuses(Order $order, User $user): array
    {
        $current = Order::normalizeStatus($order->status);
        $candidates = $this->transitions[$current] ?? [];

        return array_values(array_filter(
            $candidates,
            fn (string $target) => $this->canTransition($order, $target, $user)
        ));
    }

    /**
     * Perform the transition inside a DB transaction with row locking and history logging.
     *
     * @throws AuthorizationException
     */
    public function transition(Order $order, string $targetStatus, User $user, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $targetStatus, $user, $note) {
            $freshOrder = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (!$this->canTransition($freshOrder, $targetStatus, $user)) {
                throw new AuthorizationException('Transisi status pesanan tidak diizinkan.');
            }

            $previous = $freshOrder->status;
            $freshOrder->status = $targetStatus;
            $freshOrder->save();

            OrderStatusHistory::recordForOrder($freshOrder, $previous, $targetStatus, $user->id, $note);

            $this->activityLog->log(
                'order.status_changed',
                "Status pesanan {$freshOrder->order_number} diubah dari {$previous} menjadi {$targetStatus}." . ($note ? " Catatan: {$note}" : ''),
                $freshOrder,
                ['status' => $previous],
                ['status' => $targetStatus],
                $user
            );

            $order->setRawAttributes($freshOrder->getAttributes(), true);

            DB::afterCommit(function () use ($freshOrder, $previous, $targetStatus) {
                $this->notificationService->notifyOrderStatusChanged($freshOrder, $previous, $targetStatus);
            });

            return $freshOrder;
        });
    }
}
