<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PromoCode>
 */
class PromoCodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(Str::random(8)),
            'discount_type' => fake()->randomElement(['flat', 'percentage']),
            'discount_value' => fake()->randomFloat(2, 5, 50),
            'max_usage' => fake()->numberBetween(10, 100),
            'used_count' => 0,
            'expires_at' => now()->addDays(30),
            'is_active' => true,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subDay(),
        ]);
    }

    public function exhausted(): static
    {
        return $this->state(function (array $attributes) {
            $max = fake()->numberBetween(1, 50);
            return [
                'max_usage' => $max,
                'used_count' => $max,
            ];
        });
    }
}
