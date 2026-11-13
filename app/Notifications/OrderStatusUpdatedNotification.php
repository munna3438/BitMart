<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Notifications\Channels\SmsChannel;
use App\Support\Sms\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class OrderStatusUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Order $order,
        public readonly OrderStatus $status,
        public readonly ?string $note = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = [];

        if (config('bitmart.notifications.mail')) {
            $channels[] = 'mail';
        }

        if (config('bitmart.notifications.sms.enabled')) {
            $channels[] = SmsChannel::class;
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject("Order {$this->order->number} is now {$this->status->label()}")
            ->greeting("Hello {$this->order->customer_name},")
            ->line("Your order {$this->order->number} is now {$this->status->label()}.");

        if ($this->note) {
            $message->line($this->note);
        }

        if ($this->status === OrderStatus::Shipped && $this->order->tracking_number) {
            $message->line("Tracking number: {$this->order->tracking_number}".($this->order->carrier ? " ({$this->order->carrier})" : ''));
        }

        return $message
            ->action('View order', route('order.success', $this->order->number))
            ->line('Thank you for shopping with BitMart.');
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage(
            sprintf('BitMart: order %s is now %s.', $this->order->number, $this->status->label()),
            config('bitmart.notifications.sms.from'),
        );
    }
}
