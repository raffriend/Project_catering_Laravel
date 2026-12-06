<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

abstract class BaseCateringNotification extends Notification
{
    public function __construct(
        protected string $title,
        protected string $description,
        protected string $category,
        protected string $url,
        protected ?int $orderId = null,
        protected ?string $orderNumber = null,
        protected ?int $paymentId = null,
        protected string $icon = 'fa-bell',
        protected string $level = 'info'
    ) {
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'url' => $this->url,
            'order_id' => $this->orderId,
            'order_number' => $this->orderNumber,
            'payment_id' => $this->paymentId,
            'icon' => $this->icon,
            'level' => $this->level,
        ];
    }
}
