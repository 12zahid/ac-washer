<?php

namespace Database\Factories;

use App\Models\AcCompany;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        $unitPrice = fake()->randomFloat(2, 200, 2000);
        $quantity = fake()->numberBetween(1, 5);

        return [
            'order_id' => Order::factory(),
            'ac_company_id' => AcCompany::factory(),
            'ac_type' => fake()->randomElement(['window', 'split', 'cassette']),
            'tonnage' => fake()->randomElement(['1.0', '1.5', '2.0']),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'line_total' => round($unitPrice * $quantity, 2),
        ];
    }
}
