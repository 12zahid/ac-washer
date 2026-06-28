<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Withdrawal>
 */
class WithdrawalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'provider_id' => User::factory()->provider(),
            'amount' => fake()->randomFloat(2, 100, 5000),
            'status' => 'pending',
            'bank_account_name' => fake()->name(),
            'bank_account_number' => fake()->numerify('##############'),
            'bank_ifsc' => strtoupper(fake()->bothify('????0######')),
            'admin_note' => null,
            'processed_at' => null,
        ];
    }
}
