<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductVariant;

/**
 * Temporary cart/order data for the design pages.
 *
 * Replaced by CartService (Phase 3) and the orders domain (Phase 5).
 */
final class DemoStorefront
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function cart(): array
    {
        $lines = [
            ['slug' => 'premium-cotton-t-shirt', 'quantity' => 2, 'size' => 'M', 'color' => 'Navy'],
            ['slug' => 'womens-kurti', 'quantity' => 1, 'size' => 'L', 'color' => 'Maroon'],
            ['slug' => 'casual-sneakers', 'quantity' => 1, 'size' => '42', 'color' => 'White'],
        ];

        return array_map(function (array $line): array {
            $product = Product::with(['variants', 'images'])
                ->where('slug', $line['slug'])
                ->firstOrFail();

            $variant = $product->variants->first(
                fn (ProductVariant $variant): bool => $variant->size === $line['size']
                    && $variant->color === $line['color'],
            );

            $price = $variant?->price_override ?? $product->price;

            return [
                'slug' => $product->slug,
                'name' => $product->name,
                'price' => $price,
                'originalPrice' => $product->compare_at_price,
                'icon' => $product->icon,
                'image' => $product->image,
                'tint' => $product->tint,
                'quantity' => $line['quantity'],
                'size' => $line['size'],
                'color' => $line['color'],
                'lineTotal' => $price * $line['quantity'],
            ];
        }, $lines);
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<string, int>
     */
    public static function summary(array $lines): array
    {
        $subtotal = (int) array_sum(array_column($lines, 'lineTotal'));
        $freeOver = (int) config('bitmart.free_delivery_threshold', 2000);
        $delivery = $subtotal >= $freeOver
            ? 0
            : (int) config('bitmart.delivery.standard.charge', 60);

        return [
            'subtotal' => $subtotal,
            'delivery' => $delivery,
            'discount' => 0,
            'total' => $subtotal + $delivery,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function districts(): array
    {
        return [
            'Dhaka', 'Chattogram', 'Khulna', 'Rajshahi', 'Sylhet', 'Barishal', 'Rangpur', 'Mymensingh', 'Cumilla', 'Narayanganj',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function order(): array
    {
        $lines = self::cart();
        $summary = self::summary($lines);

        return [
            'number' => 'BM-2026-018427',
            'placedAt' => '21 October 2026, 10:42 AM',
            'eta' => '24–26 October 2026',
            'paymentMethod' => 'bKash',
            'paymentStatus' => 'Paid',
            'address' => [
                'name' => 'Arif Hossain',
                'phone' => '01712 345 678',
                'line' => 'House 42, Road 7, Dhanmondi',
                'area' => 'Dhanmondi, Dhaka 1209',
            ],
            'lines' => $lines,
            'summary' => $summary,
            'status' => 'Packed',
            'timeline' => [
                ['label' => 'Order placed', 'at' => '21 Oct, 10:42 AM', 'done' => true],
                ['label' => 'Payment received', 'at' => '21 Oct, 10:43 AM', 'done' => true],
                ['label' => 'Packed for delivery', 'at' => '21 Oct, 2:10 PM', 'done' => true],
                ['label' => 'Shipped', 'at' => 'Expected 23 Oct', 'done' => false],
                ['label' => 'Delivered', 'at' => 'Expected 24–26 Oct', 'done' => false],
            ],
        ];
    }
}
