<?php

namespace Database\Factories;

use App\Models\State;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\District>
 */
class DistrictFactory extends Factory
{
    public function definition(): array
    {
        return [
            'state_id' => State::factory(),
            'name' => fake()->city(),
            'boundary' => null,
        ];
    }
}
