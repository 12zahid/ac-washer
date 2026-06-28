<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Otp>
 */
class OtpFactory extends Factory
{
    public function definition(): array
    {
        return [
            'phone' => fake()->numerify('##########'),
            'code' => fake()->numerify('######'),
            'type' => fake()->randomElement(['login', 'arrival']),
            'order_id' => null,
            'expires_at' => now()->addMinutes(10),
            'used_at' => null,
            'created_at' => now(),
        ];
    }
}
