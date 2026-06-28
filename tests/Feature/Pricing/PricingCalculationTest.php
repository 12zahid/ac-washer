<?php

namespace Tests\Feature\Pricing;

use App\Models\AcCompany;
use App\Models\District;
use App\Models\PricingRule;
use App\Models\PromoCode;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingCalculationTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private District $district;

    protected function setUp(): void
    {
        parent::setUp();

        $state          = State::factory()->create();
        $this->district = District::factory()->create(['state_id' => $state->id]);
        $this->customer = User::factory()->customer()->create();

        PricingRule::factory()->create([
            'state_id'    => $state->id,
            'district_id' => $this->district->id,
            'ac_type'     => 'split',
            'tonnage'     => '1.5',
            'unit_price'  => 500,
        ]);
    }

    public function test_price_calculation_with_known_inputs(): void
    {
        $response = $this->withToken($this->customer->createToken('t')->plainTextToken)
            ->postJson('/api/customer/pricing/calculate', [
                'district_id' => $this->district->id,
                'items'       => [['ac_type' => 'split', 'tonnage' => '1.5', 'quantity' => 2]],
            ]);

        $response->assertStatus(200)
            ->assertJson(['subtotal' => 1000.0, 'total_amount' => 1000.0, 'discount_amount' => 0.0]);
    }

    public function test_flat_promo_discount(): void
    {
        PromoCode::factory()->create([
            'code'           => 'FLAT100',
            'discount_type'  => 'flat',
            'discount_value' => 100,
            'max_usage'      => 10,
            'expires_at'     => now()->addDays(7),
        ]);

        $response = $this->withToken($this->customer->createToken('t')->plainTextToken)
            ->postJson('/api/customer/pricing/calculate', [
                'district_id' => $this->district->id,
                'items'       => [['ac_type' => 'split', 'tonnage' => '1.5', 'quantity' => 2]],
                'promo_code'  => 'FLAT100',
            ]);

        $response->assertStatus(200)
            ->assertJson(['subtotal' => 1000.0, 'discount_amount' => 100.0, 'total_amount' => 900.0]);
    }

    public function test_percentage_promo_discount(): void
    {
        PromoCode::factory()->create([
            'code'           => 'PCT10',
            'discount_type'  => 'percentage',
            'discount_value' => 10,
            'max_usage'      => 10,
            'expires_at'     => now()->addDays(7),
        ]);

        $response = $this->withToken($this->customer->createToken('t')->plainTextToken)
            ->postJson('/api/customer/pricing/calculate', [
                'district_id' => $this->district->id,
                'items'       => [['ac_type' => 'split', 'tonnage' => '1.5', 'quantity' => 2]],
                'promo_code'  => 'PCT10',
            ]);

        $response->assertStatus(200)
            ->assertJson(['discount_amount' => 100.0, 'total_amount' => 900.0]);
    }

    public function test_missing_pricing_rule_returns_422(): void
    {
        $response = $this->withToken($this->customer->createToken('t')->plainTextToken)
            ->postJson('/api/customer/pricing/calculate', [
                'district_id' => $this->district->id,
                'items'       => [['ac_type' => 'window', 'tonnage' => '2.0', 'quantity' => 1]],
            ]);

        $response->assertStatus(422);
    }

    public function test_expired_promo_returns_422(): void
    {
        PromoCode::factory()->expired()->create(['code' => 'EXPIRED']);

        $response = $this->withToken($this->customer->createToken('t')->plainTextToken)
            ->postJson('/api/customer/pricing/calculate', [
                'district_id' => $this->district->id,
                'items'       => [['ac_type' => 'split', 'tonnage' => '1.5', 'quantity' => 1]],
                'promo_code'  => 'EXPIRED',
            ]);

        $response->assertStatus(422);
    }

    public function test_exhausted_promo_returns_422(): void
    {
        PromoCode::factory()->exhausted()->create(['code' => 'USED']);

        $response = $this->withToken($this->customer->createToken('t')->plainTextToken)
            ->postJson('/api/customer/pricing/calculate', [
                'district_id' => $this->district->id,
                'items'       => [['ac_type' => 'split', 'tonnage' => '1.5', 'quantity' => 1]],
                'promo_code'  => 'USED',
            ]);

        $response->assertStatus(422);
    }
}
