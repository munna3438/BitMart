<?php

namespace App\Notifications\Channels;

use App\Contracts\Sms\SmsGateway;
use App\Support\Sms\SmsMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

final class SmsChannel
{
    public function __construct(private readonly SmsGateway $gateway) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toSms')) {
            return;
        }

        $phone = $notifiable->routeNotificationFor('sms', $notification);

        if (blank($phone)) {
            return;
        }

        $message = $notification->toSms($notifiable);

        if (is_string($message)) {
            $message = new SmsMessage($message);
        }

        if (! $message instanceof SmsMessage || Str::of($message->body)->trim()->isEmpty()) {
            return;
        }

        $this->gateway->send((string) $phone, $message);
    }
}
