<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\CancellationRequestedNotification;
use App\Notifications\CancellationReviewedNotification;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderActionRequiredNotification;
use App\Notifications\OrderStatusChangedNotification;
use App\Notifications\PaymentSubmittedNotification;
use App\Notifications\PaymentVerifiedNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class NotificationService
{
    /**
     * Get active users matching any of the given roles.
     *
     * @param array<int, string> $roles
     * @return Collection<int, User>
     */
    public function activeUsersByRoles(array $roles): Collection
    {
        return User::whereIn('role', $roles)
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->get();
    }

    /**
     * Dispatch notifications when a new order is created.
     */
    public function notifyOrderCreated(Order $order): void
    {
        $notifiedUserIds = [];
        $adminOrderUrl = route('admin.orders.show', $order->id);

        foreach ($this->activeUsersByRoles(['owner', 'admin']) as $owner) {
            $owner->notify(new NewOrderNotification(
                title: 'Pesanan Baru Masuk',
                description: "Pesanan {$order->order_number} dari {$order->customer_name} ({$order->formatted_total}) menunggu konfirmasi.",
                category: 'order_created',
                url: $adminOrderUrl,
                orderId: $order->id,
                orderNumber: $order->order_number,
                icon: 'fa-shopping-bag',
                level: 'primary'
            ));
            $notifiedUserIds[] = $owner->id;
        }

        foreach ($this->activeUsersByRoles(['cashier']) as $cashier) {
            $cashier->notify(new NewOrderNotification(
                title: 'Pesanan Baru Perlu Konfirmasi',
                description: "Pesanan {$order->order_number} dari {$order->customer_name} ({$order->formatted_total}) membutuhkan konfirmasi kasir.",
                category: 'order_created',
                url: $adminOrderUrl,
                orderId: $order->id,
                orderNumber: $order->order_number,
                icon: 'fa-cash-register',
                level: 'info'
            ));
            $notifiedUserIds[] = $cashier->id;
        }

        $customer = $order->user;
        if ($customer && $customer->isActive() && !in_array($customer->id, $notifiedUserIds, true)) {
            $customer->notify(new NewOrderNotification(
                title: 'Pesanan Berhasil Dibuat',
                description: "Pesanan {$order->order_number} berhasil dibuat dengan total {$order->formatted_total} dan menunggu konfirmasi.",
                category: 'order_created',
                url: route('order.tracking', ['order_number' => $order->order_number]),
                orderId: $order->id,
                orderNumber: $order->order_number,
                icon: 'fa-check-circle',
                level: 'success'
            ));
        }
    }

    /**
     * Dispatch notifications when a customer submits payment proof.
     */
    public function notifyPaymentSubmitted(Order $order, Payment $payment): void
    {
        $paymentUrl = route('admin.payments.show', $payment->id);

        foreach ($this->activeUsersByRoles(['cashier']) as $cashier) {
            $cashier->notify(new PaymentSubmittedNotification(
                title: 'Bukti Pembayaran Baru Masuk',
                description: "Pembayaran {$payment->payment_number} untuk pesanan {$order->order_number} ({$payment->formatted_amount}) menunggu verifikasi kasir.",
                category: 'payment_submitted',
                url: $paymentUrl,
                orderId: $order->id,
                orderNumber: $order->order_number,
                paymentId: $payment->id,
                icon: 'fa-money-check-alt',
                level: 'warning'
            ));
        }
    }

    /**
     * Dispatch notifications when a payment is verified (accepted or rejected).
     */
    public function notifyPaymentVerified(Order $order, Payment $payment, string $verificationStatus): void
    {
        $notifiedUserIds = [];

        if ($verificationStatus === 'diterima') {
            $adminOrderUrl = route('admin.orders.show', $order->id);
            foreach ($this->activeUsersByRoles(['owner', 'admin']) as $owner) {
                $owner->notify(new PaymentVerifiedNotification(
                    title: 'Pembayaran Diverifikasi',
                    description: "Pembayaran {$payment->payment_number} untuk pesanan {$order->order_number} ({$payment->formatted_amount}) telah disahkan.",
                    category: 'payment_verified',
                    url: $adminOrderUrl,
                    orderId: $order->id,
                    orderNumber: $order->order_number,
                    paymentId: $payment->id,
                    icon: 'fa-check-double',
                    level: 'success'
                ));
                $notifiedUserIds[] = $owner->id;
            }
        }

        $customer = $order->user;
        if ($customer && $customer->isActive() && !in_array($customer->id, $notifiedUserIds, true)) {
            $isAccepted = $verificationStatus === 'diterima';
            $customer->notify(new PaymentVerifiedNotification(
                title: $isAccepted ? 'Pembayaran Berhasil Dikonfirmasi' : 'Bukti Pembayaran Ditolak',
                description: $isAccepted
                    ? "Pembayaran {$payment->payment_number} sebesar {$payment->formatted_amount} untuk pesanan {$order->order_number} telah diterima."
                    : "Pembayaran {$payment->payment_number} untuk pesanan {$order->order_number} ditolak. Silakan periksa dan unggah ulang bukti yang valid.",
                category: $isAccepted ? 'payment_verified' : 'payment_rejected',
                url: route('order.tracking', ['order_number' => $order->order_number]),
                orderId: $order->id,
                orderNumber: $order->order_number,
                paymentId: $payment->id,
                icon: $isAccepted ? 'fa-check-circle' : 'fa-times-circle',
                level: $isAccepted ? 'success' : 'danger'
            ));
        }
    }

    /**
     * Dispatch notifications when an order status transitions.
     */
    public function notifyOrderStatusChanged(Order $order, ?string $previousStatus, string $newStatus): void
    {
        $normalized = Order::normalizeStatus($newStatus);
        $notifiedUserIds = [];

        if ($normalized === Order::STATUS_DIBATALKAN) {
            $adminOrderUrl = route('admin.orders.show', $order->id);
            foreach ($this->activeUsersByRoles(['owner', 'admin']) as $owner) {
                $owner->notify(new OrderStatusChangedNotification(
                    title: 'Pesanan Dibatalkan',
                    description: "Pesanan {$order->order_number} atas nama {$order->customer_name} telah berstatus dibatalkan.",
                    category: 'order_cancelled',
                    url: $adminOrderUrl,
                    orderId: $order->id,
                    orderNumber: $order->order_number,
                    icon: 'fa-ban',
                    level: 'danger'
                ));
                $notifiedUserIds[] = $owner->id;
            }
        }

        if ($normalized === Order::STATUS_SIAP && $order->metode_penyerahan === Order::DELIVERY_AMBIL) {
            $adminOrderUrl = route('admin.orders.show', $order->id);
            foreach ($this->activeUsersByRoles(['cashier']) as $cashier) {
                $cashier->notify(new OrderActionRequiredNotification(
                    title: 'Pesanan Siap Diambil Pelanggan',
                    description: "Pesanan {$order->order_number} ({$order->customer_name}) sudah siap diambil dan membutuhkan proses kasir.",
                    category: 'order_action_required',
                    url: $adminOrderUrl,
                    orderId: $order->id,
                    orderNumber: $order->order_number,
                    icon: 'fa-store',
                    level: 'info'
                ));
                $notifiedUserIds[] = $cashier->id;
            }
        }

        $customer = $order->user;
        if ($customer && $customer->isActive() && !in_array($customer->id, $notifiedUserIds, true)) {
            [$title, $description, $icon, $level] = $this->customerStatusMessage($order, $normalized);

            $customer->notify(new OrderStatusChangedNotification(
                title: $title,
                description: $description,
                category: 'order_status_changed',
                url: route('order.tracking', ['order_number' => $order->order_number]),
                orderId: $order->id,
                orderNumber: $order->order_number,
                icon: $icon,
                level: $level
            ));
        }
    }

    /**
     * Dispatch notifications when a customer requests cancellation.
     */
    public function notifyCancellationRequested(Order $order): void
    {
        $adminOrderUrl = route('admin.orders.show', $order->id);
        $reasonPreview = Str::limit((string) $order->cancellation_reason, 80);

        foreach ($this->activeUsersByRoles(['owner', 'admin', 'cashier']) as $manager) {
            $manager->notify(new CancellationRequestedNotification(
                title: 'Pengajuan Pembatalan Pesanan',
                description: "Pelanggan mengajukan pembatalan untuk pesanan {$order->order_number}. Alasan: {$reasonPreview}",
                category: 'cancellation_requested',
                url: $adminOrderUrl,
                orderId: $order->id,
                orderNumber: $order->order_number,
                icon: 'fa-exclamation-triangle',
                level: 'warning'
            ));
        }
    }

    /**
     * Dispatch notification to customer when cancellation request is rejected.
     */
    public function notifyCancellationRejected(Order $order): void
    {
        $customer = $order->user;
        if ($customer && $customer->isActive()) {
            $customer->notify(new CancellationReviewedNotification(
                title: 'Pengajuan Pembatalan Ditolak',
                description: "Pengajuan pembatalan untuk pesanan {$order->order_number} ditolak. Pesanan tetap dilanjutkan sesuai jadwal.",
                category: 'cancellation_rejected',
                url: route('order.tracking', ['order_number' => $order->order_number]),
                orderId: $order->id,
                orderNumber: $order->order_number,
                icon: 'fa-info-circle',
                level: 'secondary'
            ));
        }
    }

    /**
     * Dispatch notification to owner when an institution order requests changes.
     */
    public function notifyInstitutionChangeRequested(Order $order, string $changeNote): void
    {
        $adminOrderUrl = route('admin.orders.show', $order->id);
        $preview = Str::limit($changeNote, 80);

        foreach ($this->activeUsersByRoles(['owner', 'admin']) as $owner) {
            $owner->notify(new OrderActionRequiredNotification(
                title: 'Permintaan Perubahan Pesanan Instansi',
                description: "Pesanan {$order->order_number} membutuhkan tindakan Owner: {$preview}",
                category: 'order_action_required',
                url: $adminOrderUrl,
                orderId: $order->id,
                orderNumber: $order->order_number,
                icon: 'fa-building',
                level: 'warning'
            ));
        }
    }

    /**
     * @return array{0: string, 1: string, 2: string, 3: string}
     */
    protected function customerStatusMessage(Order $order, string $normalizedStatus): array
    {
        return match ($normalizedStatus) {
            Order::STATUS_DIKONFIRMASI => [
                'Pesanan Dikonfirmasi',
                "Pesanan {$order->order_number} telah dikonfirmasi dan akan segera diproses.",
                'fa-check',
                'info',
            ],
            Order::STATUS_DIPROSES => [
                'Pesanan Mulai Diproses',
                "Pesanan {$order->order_number} sedang dimasak oleh tim dapur kami.",
                'fa-utensils',
                'primary',
            ],
            Order::STATUS_SIAP => [
                'Pesanan Sudah Siap',
                $order->metode_penyerahan === Order::DELIVERY_AMBIL
                    ? "Pesanan {$order->order_number} sudah siap diambil di CV. Kedai Agung."
                    : "Pesanan {$order->order_number} sudah siap dan menunggu pengantaran kurir.",
                'fa-box-open',
                'success',
            ],
            Order::STATUS_SEDANG_DIANTAR => [
                'Pesanan Sedang Dikirim',
                "Pesanan {$order->order_number} sedang dalam perjalanan ke alamat Anda.",
                'fa-truck',
                'warning',
            ],
            Order::STATUS_DISERAHKAN => [
                'Pesanan Telah Diserahkan',
                "Pesanan {$order->order_number} telah diserahkan kepada penerima.",
                'fa-handshake',
                'success',
            ],
            Order::STATUS_DIAMBIL_PELANGGAN => [
                'Pesanan Telah Diambil',
                "Pesanan {$order->order_number} telah diambil di CV. Kedai Agung.",
                'fa-store',
                'success',
            ],
            Order::STATUS_SELESAI => [
                'Pesanan Selesai',
                "Pesanan {$order->order_number} telah selesai. Terima kasih telah memesan di CV. Kedai Agung.",
                'fa-check-double',
                'success',
            ],
            Order::STATUS_DITOLAK => [
                'Pesanan Ditolak',
                "Maaf, pesanan {$order->order_number} ditolak dan tidak dapat diproses.",
                'fa-times-circle',
                'danger',
            ],
            Order::STATUS_DIBATALKAN => [
                'Pesanan Dibatalkan',
                "Pesanan {$order->order_number} telah dibatalkan.",
                'fa-ban',
                'danger',
            ],
            default => [
                'Pembaruan Status Pesanan',
                "Status pesanan {$order->order_number} diperbarui menjadi {$order->status_label}.",
                'fa-info-circle',
                'info',
            ],
        };
    }
}
