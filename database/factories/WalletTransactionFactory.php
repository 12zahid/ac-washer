<?php

namespace Database\Factories;

use App\Models\ProviderWallet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\WalletTransaction>
 */
class WalletTransactionFactory extends Factory
{
    public function definition(): array
    {
        $amount = fake()->randomFloat(2, 10, 5000);

        return [
            'wallet_id' => ProviderWallet::factory(),
            'type' => fake()->randomElement(['credit', 'debit']),
            'amount' => $amount,
            'balance_after' => fake()->randomFloat(2, 0, 10000),
            'reference_type' => fake()->randomElement(['order', 'withdrawal', null]),
            'reference_id' => fake()->numberBetween(1, 1000),
            'description' => fake()->sentence(),
            'created_at' => now(),
        ];
    }
}
