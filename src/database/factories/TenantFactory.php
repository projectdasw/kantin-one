<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('TN-######'),
            'name' => fake()->company(),
            'description' => fake()->optional()->sentence(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->safeEmail(),
            'location' => fake()->address(),
            'is_active' => true,
        ];
    }
}
