<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class NewOrderPlacedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Order $order) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return config('bitmart.notifications.mail') ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New order {$this->order->number} ({$this->order->payment_method->label()})")
            ->greeting('A new order just came in.')
            ->line("Order: {$this->order->number}")
            ->line("Customer: {$this->order->customer_name} ({$this->order->customer_phone})")
            ->line('Total: '.Money::format($this->order->total))
            ->line('Payment method: '.$this->order->payment_method->label())
            ->action('Open in admin', route('admin.orders.show', $this->order->number));
    }
}
