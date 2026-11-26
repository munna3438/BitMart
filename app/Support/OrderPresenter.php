<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;

final class OrderPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function detail(Order $order): array
    {
        $order->loadMissing(['items', 'address', 'payments', 'statusHistories']);
        $paidPayment = $order->payments->firstWhere('status', PaymentStatus::Paid);

        return [
            'number' => $order->number,
            'placedAt' => $order->placed_at?->format('j F Y, g:i A') ?? $order->created_at?->format('j F Y, g:i A'),
            'eta' => self::eta($order),
            'paymentMethod' => $order->payment_method?->label() ?? '—',
            'paymentStatus' => $order->payment_status->label(),
            'paymentStatusValue' => $order->payment_status->value,
            'status' => $order->status->label(),
            'statusValue' => $order->status->value,
            'address' => [
                'name' => $order->address?->name ?? $order->customer_name,
                'phone' => $order->address?->phone ?? $order->customer_phone,
                'line' => $order->address?->address_line ?? '—',
                'area' => collect([$order->address?->area, $order->address?->district, $order->address?->postal_code])
                    ->filter()
                    ->implode(', '),
            ],
            'lines' => $order->items->map(fn ($item): array => [
                'slug' => $item->product_slug,
                'name' => $item->product_name,
                'price' => $item->unit_price,
                'originalPrice' => null,
                'icon' => $item->icon,
                'image' => $item->image,
                'tint' => $item->tint,
                'quantity' => $item->quantity,
                'size' => $item->size ?? 'One size',
                'color' => $item->color ?? 'Default',
                'lineTotal' => $item->line_total,
            ])->all(),
            'summary' => [
                'subtotal' => $order->subtotal,
                'delivery' => $order->delivery_charge,
                'discount' => $order->discount,
                'total' => $order->total,
            ],
            'timeline' => self::timeline($order, $paidPayment),
            'canRetryPayment' => $order->canRetryPayment()
                && (bool) (config('bitmart.payments.sslcommerz.enabled') || config('bitmart.payments.bkash.enabled')),
            'paidPayment' => $paidPayment ? [
                'gateway' => $paidPayment->gateway,
                'method' => $paidPayment->method?->label() ?? $paidPayment->method,
                'transactionId' => $paidPayment->transaction_id,
                'gatewayTransactionId' => $paidPayment->gateway_transaction_id,
                'paidAt' => $paidPayment->paid_at?->format('j F Y, g:i A'),
            ] : null,
            'canCancel' => $order->canBeCancelled(),
            'note' => $order->note,
            'carrier' => $order->carrier,
            'trackingNumber' => $order->tracking_number,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function timeline(Order $order, ?Payment $paidPayment): array
    {
        $format = 'j M, g:i A';
        $statuses = $order->statusHistories->pluck('status')->map->value->all();
        $paymentDone = $order->payment_status === PaymentStatus::Paid;

        $steps = [[
            'label' => 'Order placed',
            'at' => $order->placed_at?->format($format) ?? '',
            'done' => true,
        ]];

        if ($order->isCod()) {
            $steps[] = [
                'label' => 'Payment on delivery',
                'at' => $paymentDone ? 'Paid' : 'Collect on delivery',
                'done' => $paymentDone,
            ];
        } else {
            $steps[] = [
                'label' => 'Payment received',
                'at' => $paidPayment?->paid_at?->format($format) ?? 'Awaiting payment',
                'done' => $paymentDone,
            ];
        }

        $stages = [
            OrderStatus::Confirmed->value => ['label' => 'Order confirmed', 'at' => $order->confirmed_at],
            OrderStatus::Packed->value => ['label' => 'Packed for delivery', 'at' => $order->packed_at],
            OrderStatus::Shipped->value => ['label' => 'Shipped', 'at' => $order->shipped_at],
            OrderStatus::Delivered->value => ['label' => 'Delivered', 'at' => $order->delivered_at],
        ];

        $terminal = null;

        if ($order->status === OrderStatus::Cancelled) {
            $terminal = ['label' => 'Order cancelled', 'at' => $order->cancelled_at, 'done' => true];
        } elseif ($order->status === OrderStatus::Returned) {
            $terminal = ['label' => 'Order returned', 'at' => $order->returned_at, 'done' => true];
        }

        foreach ($stages as $value => $stage) {
            if ($terminal && ! in_array($value, $statuses, true)) {
                continue;
            }

            $done = in_array($value, $statuses, true) || $stage['at'] !== null;

            $steps[] = [
                'label' => $stage['label'],
                'at' => $stage['at']?->format($format) ?? 'Pending',
                'done' => $done,
            ];
        }

        if ($terminal) {
            $steps[] = [
                'label' => $terminal['label'],
                'at' => $terminal['at']?->format($format) ?? '',
                'done' => true,
            ];
        }

        return $steps;
    }

    private static function eta(Order $order): string
    {
        if ($order->status === OrderStatus::Delivered) {
            return $order->delivered_at?->format('j F Y') ?? 'Delivered';
        }

        if ($order->status->isTerminal()) {
            return $order->status->label();
        }

        $days = match ($order->delivery_method?->value) {
            'express' => 2,
            'pickup' => 1,
            default => 4,
        };

        $base = $order->placed_at ?? $order->created_at ?? now();

        return $base->copy()->addDays($days)->format('j F Y');
    }
}
