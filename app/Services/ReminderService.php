<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ReminderLog;
use App\Models\User;
use App\Notifications\PaymentReminderNotification;
use App\Notifications\ScheduleReminderNotification;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class ReminderService
{
    public function __construct(protected ?NotificationService $notificationService = null)
    {
        $this->notificationService = $notificationService ?? app(NotificationService::class);
    }

    /**
     * Run all payment and schedule reminders idempotently in Asia/Jakarta timezone.
     *
     * @return array{payment_reminders: int, schedule_reminders: int}
     */
    public function run(?Carbon $now = null): array
    {
        $referenceNow = ($now ? $now->copy() : Carbon::now('Asia/Jakarta'))->timezone('Asia/Jakarta');

        return [
            'payment_reminders' => $this->sendPaymentReminders($referenceNow),
            'schedule_reminders' => $this->sendScheduleReminders($referenceNow),
        ];
    }

    public function sendPaymentReminders(Carbon $now): int
    {
        $sent = 0;
        $unpaidHours = (int) config('catering.reminders.unpaid_after_hours', 2);
        $unverifiedHours = (int) config('catering.reminders.unverified_payment_after_hours', 2);

        $orders = Order::with(['user', 'payments'])
            ->whereNotIn('status', [
                Order::STATUS_DIBATALKAN,
                Order::STATUS_DITOLAK,
                Order::STATUS_SELESAI,
            ])
            ->whereIn('payment_status', ['belum_bayar', 'dp'])
            ->get();

        $cashiers = $this->notificationService->activeUsersByRoles(['cashier']);

        foreach ($orders as $order) {
            if ($order->remainingPayment() <= 0) {
                continue;
            }

            // 1. Pengingat ke Kasir jika ada bukti pembayaran menunggu konfirmasi >= N jam
            $pendingPayments = $order->payments->where('status', 'menunggu_konfirmasi');
            foreach ($pendingPayments as $payment) {
                $submittedAt = ($payment->payment_date ?? $payment->created_at)?->copy()->timezone('Asia/Jakarta');
                if ($submittedAt && $submittedAt->lessThanOrEqualTo($now->copy()->subHours($unverifiedHours))) {
                    foreach ($cashiers as $cashier) {
                        $dispatched = $this->dispatchIdempotent(
                            $order,
                            $cashier,
                            'payment_unverified_cashier',
                            'payment_unverified_' . $payment->id,
                            $now,
                            fn () => new PaymentReminderNotification(
                                title: 'Pengingat Verifikasi Pembayaran',
                                description: "Pembayaran {$payment->payment_number} untuk pesanan {$order->order_number} ({$payment->formatted_amount}) masih menunggu konfirmasi kasir.",
                                category: 'payment_reminder',
                                url: route('admin.payments.show', $payment->id),
                                orderId: $order->id,
                                orderNumber: $order->order_number,
                                paymentId: $payment->id,
                                icon: 'fa-exclamation-circle',
                                level: 'warning'
                            )
                        );

                        if ($dispatched) {
                            $sent++;
                        }
                    }
                }
            }

            // 2. Pengingat ke Customer jika masih memiliki sisa tagihan dan tidak sedang menunggu verifikasi
            $customer = $order->user;
            if (!$customer || !$customer->isActive() || $pendingPayments->isNotEmpty()) {
                continue;
            }

            $createdAt = $order->created_at?->copy()->timezone('Asia/Jakarta');
            $scheduledAt = $this->resolveScheduledDateTime($order);

            $isOverdueInitial = $createdAt && $createdAt->lessThanOrEqualTo($now->copy()->subHours($unpaidHours));
            $isApproachingSchedule = $scheduledAt
                && $scheduledAt->greaterThan($now)
                && $scheduledAt->lessThanOrEqualTo($now->copy()->addHours(24));

            if ($isOverdueInitial || $isApproachingSchedule) {
                $dispatched = $this->dispatchIdempotent(
                    $order,
                    $customer,
                    'payment_unpaid_customer',
                    'payment_unpaid_customer',
                    $now,
                    fn () => new PaymentReminderNotification(
                        title: 'Pengingat Pembayaran Pesanan',
                        description: "Pesanan {$order->order_number} masih memiliki sisa tagihan {$order->formatted_remaining}. Segera unggah bukti pembayaran Anda.",
                        category: 'payment_reminder',
                        url: route('order.tracking', ['order_number' => $order->order_number]),
                        orderId: $order->id,
                        orderNumber: $order->order_number,
                        icon: 'fa-wallet',
                        level: 'warning'
                    )
                );

                if ($dispatched) {
                    $sent++;
                }
            }
        }

        return $sent;
    }

    public function sendScheduleReminders(Carbon $now): int
    {
        $sent = 0;
        $windows = config('catering.reminders.schedule_upcoming_hours', [24, 2]);
        sort($windows);

        $orders = Order::with(['user'])
            ->whereNotIn('status', [
                Order::STATUS_DIBATALKAN,
                Order::STATUS_DITOLAK,
                Order::STATUS_SELESAI,
            ])
            ->whereNotNull('delivery_date')
            ->get();

        $owners = $this->notificationService->activeUsersByRoles(['owner', 'admin']);
        $ownerIds = $owners->pluck('id')->all();

        foreach ($orders as $order) {
            $scheduledAt = $this->resolveScheduledDateTime($order);
            if (!$scheduledAt || $scheduledAt->lessThanOrEqualTo($now)) {
                continue;
            }

            $matchedHours = null;
            foreach ($windows as $hours) {
                if ($scheduledAt->lessThanOrEqualTo($now->copy()->addHours((int) $hours))) {
                    $matchedHours = (int) $hours;
                    break;
                }
            }

            if ($matchedHours === null) {
                continue;
            }

            $scheduleText = $scheduledAt->format('d/m/Y H:i') . ' WIB';
            $methodLabel = $order->metode_penyerahan === Order::DELIVERY_AMBIL ? 'diambil' : 'dikirim';

            foreach ($owners as $owner) {
                $dispatched = $this->dispatchIdempotent(
                    $order,
                    $owner,
                    'schedule_upcoming_owner',
                    "schedule_owner_{$matchedHours}h",
                    $now,
                    fn () => new ScheduleReminderNotification(
                        title: 'Pengingat Jadwal Pesanan Mendekat',
                        description: "Pesanan {$order->order_number} ({$order->customer_name}) dijadwalkan {$methodLabel} pada {$scheduleText}.",
                        category: 'schedule_reminder',
                        url: route('admin.orders.show', $order->id),
                        orderId: $order->id,
                        orderNumber: $order->order_number,
                        icon: 'fa-calendar-alt',
                        level: $matchedHours <= 2 ? 'danger' : 'info'
                    )
                );

                if ($dispatched) {
                    $sent++;
                }
            }

            $customer = $order->user;
            if ($customer && $customer->isActive() && !in_array($customer->id, $ownerIds, true)) {
                $dispatched = $this->dispatchIdempotent(
                    $order,
                    $customer,
                    'schedule_upcoming_customer',
                    "schedule_customer_{$matchedHours}h",
                    $now,
                    fn () => new ScheduleReminderNotification(
                        title: $order->metode_penyerahan === Order::DELIVERY_AMBIL
                            ? 'Pengingat Jadwal Pengambilan Pesanan'
                            : 'Pengingat Jadwal Pengiriman Pesanan',
                        description: "Pengingat untuk pesanan {$order->order_number}: pesanan Anda dijadwalkan {$methodLabel} pada {$scheduleText}.",
                        category: 'schedule_reminder',
                        url: route('order.tracking', ['order_number' => $order->order_number]),
                        orderId: $order->id,
                        orderNumber: $order->order_number,
                        icon: 'fa-clock',
                        level: $matchedHours <= 2 ? 'warning' : 'info'
                    )
                );

                if ($dispatched) {
                    $sent++;
                }
            }
        }

        return $sent;
    }

    protected function resolveScheduledDateTime(Order $order): ?Carbon
    {
        if (!$order->delivery_date) {
            return null;
        }

        $dateStr = $order->delivery_date->format('Y-m-d');
        $timeStr = $order->delivery_time ? trim((string) $order->delivery_time) : '08:00:00';
        if (strlen($timeStr) === 5) {
            $timeStr .= ':00';
        }

        return Carbon::createFromFormat('Y-m-d H:i:s', "{$dateStr} {$timeStr}", 'Asia/Jakarta');
    }

    protected function dispatchIdempotent(
        Order $order,
        User $recipient,
        string $reminderType,
        string $reminderKey,
        Carbon $sentAt,
        callable $notificationFactory
    ): bool {
        try {
            return DB::transaction(function () use ($order, $recipient, $reminderType, $reminderKey, $sentAt, $notificationFactory) {
                $alreadySent = ReminderLog::where('order_id', $order->id)
                    ->where('user_id', $recipient->id)
                    ->where('reminder_key', $reminderKey)
                    ->lockForUpdate()
                    ->exists();

                if ($alreadySent) {
                    return false;
                }

                ReminderLog::create([
                    'order_id' => $order->id,
                    'user_id' => $recipient->id,
                    'reminder_type' => $reminderType,
                    'reminder_key' => $reminderKey,
                    'sent_at' => $sentAt,
                ]);

                $recipient->notify($notificationFactory());

                return true;
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23000' || str_contains(strtolower($e->getMessage()), 'unique')) {
                return false;
            }
            throw $e;
        }
    }
}
