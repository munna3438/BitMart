<?php

namespace App\Services\Inventory;

use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InventoryService
{
    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    public function commitSale(Order $order, array $lines, ?User $actor = null): void
    {
        $variantIds = collect($lines)->pluck('variantId')->filter()->unique()->values();

        $variants = ProductVariant::query()
            ->whereIn('id', $variantIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($lines as $line) {
            $variant = $variants->get($line['variantId'] ?? null);

            if (! $variant) {
                throw ValidationException::withMessages([
                    'cart' => 'One of the items in your cart is no longer available.',
                ]);
            }

            $quantity = (int) $line['quantity'];
            $stock = (int) $variant->stock;

            if ($quantity < 1 || $stock < $quantity) {
                throw ValidationException::withMessages([
                    'cart' => "Only {$stock} of {$variant->product->name} are available.",
                ]);
            }

            $stockAfter = $stock - $quantity;

            $variant->update(['stock' => $stockAfter]);

            $this->record(
                $variant,
                StockMovementType::Sale,
                -$quantity,
                $stockAfter,
                $order,
                $actor,
                'Order '.$order->number,
            );
        }
    }

    public function restore(Order $order, ?User $actor = null, string $reason = 'Order cancelled'): void
    {
        if ($this->hasRestored($order)) {
            return;
        }

        $order->loadMissing('items');

        foreach ($order->items as $item) {
            if (! $item->product_variant_id) {
                continue;
            }

            $variant = ProductVariant::query()
                ->whereKey($item->product_variant_id)
                ->lockForUpdate()
                ->first();

            if (! $variant) {
                continue;
            }

            $stockAfter = (int) $variant->stock + (int) $item->quantity;

            $variant->update(['stock' => $stockAfter]);

            $this->record(
                $variant,
                StockMovementType::Restore,
                (int) $item->quantity,
                $stockAfter,
                $order,
                $actor,
                $reason,
            );
        }
    }

    public function adjust(ProductVariant $variant, int $quantity, ?User $actor, ?string $reason = null): StockMovement
    {
        return DB::transaction(function () use ($variant, $quantity, $actor, $reason): StockMovement {
            $locked = ProductVariant::query()->whereKey($variant->id)->lockForUpdate()->firstOrFail();
            $stockAfter = max(0, (int) $locked->stock + $quantity);

            $locked->update(['stock' => $stockAfter]);

            return $this->record(
                $locked,
                StockMovementType::Adjustment,
                $quantity,
                $stockAfter,
                null,
                $actor,
                $reason ?? 'Manual stock adjustment',
            );
        });
    }

    public function hasRestored(Order $order): bool
    {
        return StockMovement::query()
            ->where('order_id', $order->id)
            ->where('type', StockMovementType::Restore)
            ->exists();
    }

    private function record(
        ProductVariant $variant,
        StockMovementType $type,
        int $quantity,
        int $stockAfter,
        ?Order $order,
        ?User $actor,
        ?string $reason,
    ): StockMovement {
        return StockMovement::create([
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'order_id' => $order?->id,
            'user_id' => $actor?->id,
            'type' => $type,
            'quantity' => $quantity,
            'stock_after' => $stockAfter,
            'reason' => $reason,
        ]);
    }
}
