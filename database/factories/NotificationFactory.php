<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Notification>
 */
class NotificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => fake()->randomElement(['order.accepted', 'order.completed', 'kyc.approved', 'kyc.rejected']),
            'title' => fake()->sentence(4),
            'body' => fake()->sentence(),
            'data' => null,
            'is_read' => false,
            'status' => 'pending',
        ];
    }
}
