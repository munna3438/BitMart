<?php

namespace App\Services\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Notifications\NewOrderPlacedNotification;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderStatusUpdatedNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

final class OrderNotifier
{
    public function orderPlaced(Order $order): void
    {
        if ($this->customerChannelsEnabled()) {
            try {
                Notification::route('mail', $order->customer_email)
                    ->route('sms', $order->customer_phone)
                    ->notify(new OrderPlacedNotification($order));
            } catch (Throwable $exception) {
                Log::warning('Customer order placed notification failed', [
                    'order' => $order->number,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if (config('bitmart.notifications.mail') && ($admin = config('bitmart.notifications.admin_email'))) {
            try {
                Notification::route('mail', $admin)->notify(new NewOrderPlacedNotification($order));
            } catch (Throwable $exception) {
                Log::warning('Admin order placed notification failed', [
                    'order' => $order->number,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }

    public function statusChanged(Order $order, OrderStatus $status, ?string $note = null): void
    {
        if ($status === OrderStatus::Pending || ! $this->customerChannelsEnabled()) {
            return;
        }

        try {
            Notification::route('mail', $order->customer_email)
                ->route('sms', $order->customer_phone)
                ->notify(new OrderStatusUpdatedNotification($order, $status, $note));
        } catch (Throwable $exception) {
            Log::warning('Order status notification failed', [
                'order' => $order->number,
                'status' => $status->value,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function customerChannelsEnabled(): bool
    {
        return (bool) config('bitmart.notifications.mail')
            || (bool) config('bitmart.notifications.sms.enabled');
    }
}
