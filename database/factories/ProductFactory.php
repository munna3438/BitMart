<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);
        $price = fake()->numberBetween(500, 5000);

        return [
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'sku' => strtoupper(fake()->unique()->bothify('BM-####-####')),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'price' => $price,
            'compare_at_price' => fake()->boolean(60) ? $price + fake()->numberBetween(100, 1000) : null,
            'cost_price' => (int) round($price * 0.65),
            'badge' => fake()->optional()->randomElement(['Bestseller', 'Popular', 'New']),
            'icon' => fake()->randomElement(['shirt', 'gem', 'footprints', 'bag', 'watch']),
            'tint' => fake()->randomElement(['primary', 'secondary', 'info', 'neutral']),
            'delivery_days' => fake()->randomElement(['1–3 days', '2–4 days', '2–5 days']),
            'delivery_note' => 'Delivery in Dhaka 1–3 days',
            'cod_available' => true,
            'specs' => [
                ['Material', 'Cotton'],
                ['Origin', 'Made in Bangladesh'],
            ],
            'highlights' => [fake()->sentence(), fake()->sentence()],
            'rating_avg' => fake()->randomFloat(1, 3.5, 5),
            'rating_count' => fake()->numberBetween(0, 500),
            'is_featured' => fake()->boolean(30),
            'is_active' => true,
            'published_at' => now(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (): array => [
            'is_featured' => true,
        ]);
    }
}
