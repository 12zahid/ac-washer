<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ProviderNotification>
 */
class ProviderNotificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'provider_id' => User::factory()->provider(),
            'status' => 'sent',
            'sent_at' => now(),
            'responded_at' => null,
        ];
    }
}
