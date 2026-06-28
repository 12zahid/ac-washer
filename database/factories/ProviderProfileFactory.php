<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ProviderProfile>
 */
class ProviderProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->provider(),
            'kyc_status' => 'unverified',
            'kyc_rejection_reason' => null,
            'govt_id_url' => null,
            'photo_url' => null,
            'is_online' => false,
            'average_rating' => 0.00,
            'total_reviews' => 0,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'kyc_status' => 'unverified',
        ]);
    }

    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'kyc_status' => 'verified',
            'govt_id_url' => fake()->url(),
            'photo_url' => fake()->url(),
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'kyc_status' => 'pending',
            'govt_id_url' => fake()->url(),
            'photo_url' => fake()->url(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'kyc_status' => 'rejected',
            'kyc_rejection_reason' => fake()->sentence(),
        ]);
    }
}
