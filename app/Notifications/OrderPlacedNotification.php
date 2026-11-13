<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Channels\SmsChannel;
use App\Support\Money;
use App\Support\Sms\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class OrderPlacedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Order $order) {}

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
        return (new MailMessage)
            ->subject("Order {$this->order->number} confirmed")
            ->greeting("Thank you, {$this->order->customer_name}!")
            ->line("We have received your order {$this->order->number}.")
            ->line('Total payable: '.Money::format($this->order->total).'.')
            ->action('View order', route('order.success', $this->order->number))
            ->line('We will notify you as soon as your order status changes.');
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage(
            sprintf(
                'BitMart: order %s received. Total %s. We will keep you updated.',
                $this->order->number,
                Money::format($this->order->total),
            ),
            config('bitmart.notifications.sms.from'),
        );
    }
}
