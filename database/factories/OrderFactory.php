<?php

namespace Database\Factories;

use App\Models\District;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 200, 5000);

        return [
            'customer_id' => User::factory()->customer(),
            'provider_id' => null,
            'district_id' => District::factory(),
            'address_id' => null,
            'address_snapshot' => ['address_text' => fake()->address(), 'latitude' => fake()->latitude(), 'longitude' => fake()->longitude()],
            'status' => 'pending',
            'payment_method' => fake()->randomElement(['cod', 'online']),
            'payment_status' => 'pending',
            'razorpay_order_id' => null,
            'razorpay_payment_id' => null,
            'promo_code_id' => null,
            'subtotal' => $subtotal,
            'discount_amount' => 0.00,
            'total_amount' => $subtotal,
            'scheduled_at' => now()->addHours(2),
            'no_provider_found' => false,
            'notes' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => ['status' => 'pending']);
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'accepted',
            'provider_id' => User::factory()->provider(),
        ]);
    }

    public function onTheWay(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'on_the_way',
            'provider_id' => User::factory()->provider(),
        ]);
    }

    public function arrived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'arrived',
            'provider_id' => User::factory()->provider(),
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'in_progress',
            'provider_id' => User::factory()->provider(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'provider_id' => User::factory()->provider(),
            'payment_status' => 'paid',
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => ['status' => 'cancelled']);
    }
}
