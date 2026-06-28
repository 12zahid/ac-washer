<?php

namespace Database\Factories;

use App\Models\District;
use App\Models\State;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PricingRule>
 */
class PricingRuleFactory extends Factory
{
    public function definition(): array
    {
        $state = State::factory()->create();
        $district = District::factory()->create(['state_id' => $state->id]);

        return [
            'state_id' => $state->id,
            'district_id' => $district->id,
            'ac_type' => fake()->randomElement(['window', 'split', 'cassette']),
            'tonnage' => fake()->randomElement(['1.0', '1.5', '2.0']),
            'unit_price' => fake()->randomFloat(2, 200, 2000),
        ];
    }
}
