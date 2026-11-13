<?php

namespace App\Services\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Notifications\NewOrderPlacedNotification;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderStatusUpdatedNotification;
use Illuminate\Support\Facades\Notification;

final class OrderNotifier
{
    public function orderPlaced(Order $order): void
    {
        if ($this->customerChannelsEnabled()) {
            Notification::route('mail', $order->customer_email)
                ->route('sms', $order->customer_phone)
                ->notify(new OrderPlacedNotification($order));
        }

        if (config('bitmart.notifications.mail') && ($admin = config('bitmart.notifications.admin_email'))) {
            Notification::route('mail', $admin)->notify(new NewOrderPlacedNotification($order));
        }
    }

    public function statusChanged(Order $order, OrderStatus $status, ?string $note = null): void
    {
        if ($status === OrderStatus::Pending || ! $this->customerChannelsEnabled()) {
            return;
        }

        Notification::route('mail', $order->customer_email)
            ->route('sms', $order->customer_phone)
            ->notify(new OrderStatusUpdatedNotification($order, $status, $note));
    }

    private function customerChannelsEnabled(): bool
    {
        return (bool) config('bitmart.notifications.mail')
            || (bool) config('bitmart.notifications.sms.enabled');
    }
}
