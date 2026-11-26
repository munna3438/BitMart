<?php

namespace Database\Factories;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(500, 5000);

        return [
            'number' => 'BM-'.now()->format('Y').'-'.strtoupper(fake()->unique()->bothify('######')),
            'user_id' => null,
            'guest_token' => Str::random(40),
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
            'payment_method' => PaymentMethod::Cod,
            'delivery_method' => DeliveryMethod::Standard,
            'currency' => 'BDT',
            'subtotal' => $subtotal,
            'discount' => 0,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'branch_id' => null,
            'delivery_charge' => 0,
            'total' => $subtotal,
            'coupon_id' => null,
            'coupon_code' => null,
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'customer_phone' => '01'.fake()->numerify('#########'),
            'note' => null,
            'placed_at' => now(),
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (): array => [
            'payment_status' => PaymentStatus::Paid,
            'status' => OrderStatus::Confirmed,
            'confirmed_at' => now(),
        ]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (): array => [
            'user_id' => $user->id,
            'guest_token' => null,
        ]);
    }
}
