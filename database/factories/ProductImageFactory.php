<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductImage>
 */
class ProductImageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'path' => 'assets/images/61a794e1aa1f4-square.jpg.jpeg',
            'alt' => fake()->words(3, true),
            'sort_order' => 0,
            'is_primary' => true,
        ];
    }
}
