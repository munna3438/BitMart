<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use App\Services\Notifications\OrderNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class OrderLifecycleService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly OrderNotifier $notifier,
    ) {}

    public function transition(
        Order $order,
        OrderStatus $status,
        ?string $note = null,
        ?User $actor = null,
    ): Order {
        if ($order->status === $status) {
            return $order;
        }

        if (! $order->status->canTransitionTo($status)) {
            throw ValidationException::withMessages([
                'status' => "An order cannot move from {$order->status->label()} to {$status->label()}.",
            ]);
        }

        return DB::transaction(function () use ($order, $status, $note, $actor): Order {
            $timestamps = match ($status) {
                OrderStatus::Confirmed => ['confirmed_at' => now()],
                OrderStatus::Packed => ['packed_at' => now()],
                OrderStatus::Shipped => ['shipped_at' => now()],
                OrderStatus::Delivered => ['delivered_at' => now()],
                OrderStatus::Cancelled => ['cancelled_at' => now()],
                OrderStatus::Returned => ['returned_at' => now()],
                OrderStatus::Pending => [],
            };

            $payment = [];

            if ($status === OrderStatus::Cancelled && ! $order->isPaid()) {
                $payment['payment_status'] = PaymentStatus::Cancelled;
                $order->payments()
                    ->where('status', PaymentStatus::Pending)
                    ->update(['status' => PaymentStatus::Cancelled]);
            }

            if ($status === OrderStatus::Delivered && $order->isCod() && ! $order->isPaid()) {
                $payment['payment_status'] = PaymentStatus::Paid;

                $pendingPayments = $order->payments()
                    ->where('status', '!=', PaymentStatus::Paid)
                    ->get();

                if ($pendingPayments->isNotEmpty()) {
                    $order->payments()
                        ->where('status', '!=', PaymentStatus::Paid)
                        ->update([
                            'status' => PaymentStatus::Paid,
                            'paid_at' => now(),
                            'failed_at' => null,
                        ]);
                } else {
                    $order->payments()->create([
                        'method' => $order->payment_method ?? PaymentMethod::Cod,
                        'gateway' => null,
                        'status' => PaymentStatus::Paid,
                        'amount' => $order->total,
                        'currency' => $order->currency,
                        'transaction_id' => 'BM'.now()->format('ymdHis').strtoupper(Str::random(8)),
                        'paid_at' => now(),
                    ]);
                }
            }

            $order->update([
                'status' => $status,
                ...$timestamps,
                ...$payment,
            ]);

            if ($status->releasesStock()) {
                $this->inventory->restore($order, $actor, "Order {$status->label()}");
            }

            $order->statusHistories()->create([
                'status' => $status,
                'note' => $note,
                'user_id' => $actor?->id,
            ]);

            $order = $order->refresh();

            DB::afterCommit(fn () => $this->notifier->statusChanged($order, $status, $note));

            return $order;
        });
    }

    public function confirm(Order $order, ?string $note = null, ?User $actor = null): Order
    {
        return $this->transition($order, OrderStatus::Confirmed, $note, $actor);
    }

    public function cancel(Order $order, ?string $note = null, ?User $actor = null): Order
    {
        return $this->transition($order, OrderStatus::Cancelled, $note, $actor);
    }

    public function markPacked(Order $order, ?string $note = null, ?User $actor = null): Order
    {
        return $this->transition($order, OrderStatus::Packed, $note, $actor);
    }

    public function markShipped(
        Order $order,
        ?string $carrier = null,
        ?string $trackingNumber = null,
        ?string $note = null,
        ?User $actor = null,
    ): Order {
        if ($carrier || $trackingNumber) {
            $order->update([
                'carrier' => $carrier ?? $order->carrier,
                'tracking_number' => $trackingNumber ?? $order->tracking_number,
            ]);
        }

        return $this->transition($order, OrderStatus::Shipped, $note, $actor);
    }

    public function markDelivered(Order $order, ?string $note = null, ?User $actor = null): Order
    {
        return $this->transition($order, OrderStatus::Delivered, $note, $actor);
    }

    public function markReturned(Order $order, ?string $note = null, ?User $actor = null): Order
    {
        return $this->transition($order, OrderStatus::Returned, $note, $actor);
    }
}
