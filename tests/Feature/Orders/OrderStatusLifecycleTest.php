<?php

namespace Tests\Feature\Orders;

use App\Models\AcCompany;
use App\Models\District;
use App\Models\Order;
use App\Models\PricingRule;
use App\Models\ProviderNotification;
use App\Models\ProviderProfile;
use App\Models\ProviderServiceDistrict;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderStatusLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $provider;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();

        $state    = State::factory()->create();
        $district = District::factory()->create(['state_id' => $state->id]);
        $company  = AcCompany::factory()->create();

        PricingRule::factory()->create([
            'state_id' => $state->id, 'district_id' => $district->id,
            'ac_type' => 'split', 'tonnage' => '1.5', 'unit_price' => 500,
        ]);

        $this->customer = User::factory()->customer()->create();
        $this->provider = User::factory()->provider()->create();

        ProviderProfile::factory()->verified()->create(['user_id' => $this->provider->id]);
        ProviderServiceDistrict::create(['provider_id' => $this->provider->id, 'district_id' => $district->id]);

        $this->order = Order::factory()->create([
            'customer_id'    => $this->customer->id,
            'provider_id'    => $this->provider->id,
            'district_id'    => $district->id,
            'status'         => 'accepted',
            'payment_method' => 'cod',
            'subtotal'       => 500,
            'total_amount'   => 500,
            'discount_amount'=> 0,
            'scheduled_at'   => now()->addDay(),
            'address_snapshot' => [],
        ]);
    }

    public function test_valid_transition_on_the_way(): void
    {
        $response = $this->withToken($this->provider->createToken('t')->plainTextToken)
            ->patchJson("/api/provider/orders/{$this->order->id}/status", ['status' => 'on_the_way']);

        $response->assertStatus(200)->assertJson(['status' => 'on_the_way']);
        $this->assertDatabaseHas('order_status_history', ['order_id' => $this->order->id, 'status' => 'on_the_way']);
    }

    public function test_invalid_transition_returns_409(): void
    {
        // Try to jump from accepted directly to completed
        $response = $this->withToken($this->provider->createToken('t')->plainTextToken)
            ->patchJson("/api/provider/orders/{$this->order->id}/status", ['status' => 'completed']);

        $response->assertStatus(409);
    }

    public function test_cancel_from_accepted_succeeds(): void
    {
        $response = $this->withToken($this->customer->createToken('t')->plainTextToken)
            ->deleteJson("/api/customer/orders/{$this->order->id}");

        $response->assertStatus(200);
        $this->assertDatabaseHas('orders', ['id' => $this->order->id, 'status' => 'cancelled']);
    }

    public function test_cancel_from_in_progress_returns_409(): void
    {
        $this->order->update(['status' => 'in_progress']);

        $response = $this->withToken($this->customer->createToken('t')->plainTextToken)
            ->deleteJson("/api/customer/orders/{$this->order->id}");

        $response->assertStatus(409);
    }

    public function test_transition_from_completed_returns_409(): void
    {
        $this->order->update(['status' => 'completed']);

        $response = $this->withToken($this->provider->createToken('t')->plainTextToken)
            ->patchJson("/api/provider/orders/{$this->order->id}/status", ['status' => 'completed']);

        $response->assertStatus(409);
    }
}
