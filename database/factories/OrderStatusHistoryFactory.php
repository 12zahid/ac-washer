<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrderStatusHistory>
 */
class OrderStatusHistoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'status' => fake()->randomElement(['pending', 'accepted', 'on_the_way', 'arrived', 'in_progress', 'completed', 'cancelled']),
            'changed_by' => User::factory(),
            'note' => null,
            'created_at' => now(),
        ];
    }
}
