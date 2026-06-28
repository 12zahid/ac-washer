<?php

namespace Tests\Feature\Orders;

use App\Jobs\MatchProvidersJob;
use App\Models\AcCompany;
use App\Models\District;
use App\Models\PricingRule;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderCreationTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private District $district;
    private AcCompany $company;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $state          = State::factory()->create();
        $this->district = District::factory()->create(['state_id' => $state->id]);
        $this->company  = AcCompany::factory()->create();
        $this->customer = User::factory()->customer()->create();

        PricingRule::factory()->create([
            'state_id'    => $state->id,
            'district_id' => $this->district->id,
            'ac_type'     => 'split',
            'tonnage'     => '1.5',
            'unit_price'  => 500,
        ]);
    }

    private function validOrderPayload(): array
    {
        return [
            'district_id'    => $this->district->id,
            'scheduled_at'   => now()->addDays(2)->toDateTimeString(),
            'payment_method' => 'cod',
            'items'          => [[
                'ac_company_id' => $this->company->id,
                'ac_type'       => 'split',
                'tonnage'       => '1.5',
                'quantity'      => 2,
            ]],
        ];
    }

    public function test_order_creation_returns_201_with_correct_total(): void
    {
        $response = $this->withToken($this->customer->createToken('t')->plainTextToken)
            ->postJson('/api/customer/orders', $this->validOrderPayload());

        $response->assertStatus(201)
            ->assertJson(['status' => 'pending', 'total_amount' => 1000.0]);

        $this->assertDatabaseHas('orders', ['customer_id' => $this->customer->id, 'status' => 'pending']);
    }

    public function test_order_creation_dispatches_match_providers_job(): void
    {
        $this->withToken($this->customer->createToken('t')->plainTextToken)
            ->postJson('/api/customer/orders', $this->validOrderPayload());

        Queue::assertPushed(MatchProvidersJob::class);
    }

    public function test_order_creation_with_invalid_ac_company_returns_422(): void
    {
        $payload                        = $this->validOrderPayload();
        $payload['items'][0]['ac_company_id'] = 99999;

        $response = $this->withToken($this->customer->createToken('t')->plainTextToken)
            ->postJson('/api/customer/orders', $payload);

        $response->assertStatus(422);
    }

    public function test_blocked_customer_cannot_create_order(): void
    {
        $blocked = User::factory()->customer()->blocked()->create();

        $response = $this->withToken($blocked->createToken('t')->plainTextToken)
            ->postJson('/api/customer/orders', $this->validOrderPayload());

        $response->assertStatus(403);
    }

    public function test_order_creates_pending_status_history(): void
    {
        $response = $this->withToken($this->customer->createToken('t')->plainTextToken)
            ->postJson('/api/customer/orders', $this->validOrderPayload());

        $orderId = $response->json('id');
        $this->assertDatabaseHas('order_status_history', ['order_id' => $orderId, 'status' => 'pending']);
    }
}
