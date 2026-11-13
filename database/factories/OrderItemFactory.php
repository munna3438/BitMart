<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 3);
        $price = fake()->numberBetween(500, 3000);

        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'product_variant_id' => null,
            'product_name' => fake()->words(3, true),
            'product_slug' => fake()->unique()->slug(),
            'sku' => strtoupper(fake()->unique()->bothify('BM-####-####')),
            'size' => fake()->randomElement(['S', 'M', 'L', 'XL']),
            'color' => fake()->randomElement(['White', 'Navy', 'Black']),
            'unit_price' => $price,
            'quantity' => $quantity,
            'line_total' => $price * $quantity,
            'icon' => 'shirt',
            'tint' => 'primary',
            'image' => null,
        ];
    }

    public function forVariant(ProductVariant $variant): static
    {
        return $this->state(fn (): array => [
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'product_slug' => $variant->product->slug,
            'sku' => $variant->sku,
            'size' => $variant->size,
            'color' => $variant->color,
        ]);
    }
}
