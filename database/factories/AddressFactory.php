<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => fake()->randomElement(['Home', 'Office']),
            'name' => fake()->name(),
            'phone' => '01'.fake()->numerify('#########'),
            'address_line' => fake()->streetAddress(),
            'area' => fake()->randomElement(['Dhanmondi', 'Gulshan', 'Mirpur', 'Uttara']),
            'district' => fake()->randomElement(['Dhaka', 'Chattogram', 'Sylhet', 'Khulna']),
            'postal_code' => fake()->numerify('####'),
            'is_default' => false,
        ];
    }

    public function default(): static
    {
        return $this->state(fn (): array => [
            'is_default' => true,
        ]);
    }
}
