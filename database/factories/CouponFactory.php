<?php

namespace Database\Factories;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(Str::random(8)),
            'type' => CouponType::Percentage,
            'value' => 10,
            'minimum_subtotal' => 0,
            'maximum_discount' => null,
            'usage_limit' => null,
            'used_count' => 0,
            'starts_at' => null,
            'ends_at' => null,
            'is_active' => true,
        ];
    }

    public function percentage(int $percent = 10): static
    {
        return $this->state(fn (): array => [
            'type' => CouponType::Percentage,
            'value' => $percent,
        ]);
    }

    public function fixed(int $amount = 100): static
    {
        return $this->state(fn (): array => [
            'type' => CouponType::Fixed,
            'value' => $amount,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'ends_at' => now()->subDay(),
        ]);
    }
}
