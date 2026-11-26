<?php

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->city().' Branch',
            'code' => strtoupper(fake()->unique()->bothify('BR-###')),
            'phone' => '01'.fake()->numerify('#########'),
            'email' => fake()->safeEmail(),
            'address' => fake()->streetAddress(),
            'district' => fake()->randomElement(['Dhaka', 'Chittagong', 'Sylhet', 'Rajshahi']),
            'is_active' => true,
        ];
    }
}
