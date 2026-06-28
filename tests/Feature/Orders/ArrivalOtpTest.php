<?php

namespace Tests\Feature\Orders;

use App\Models\District;
use App\Models\Order;
use App\Models\Otp;
use App\Models\ProviderProfile;
use App\Models\ProviderServiceDistrict;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ArrivalOtpTest extends TestCase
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

        $this->customer = User::factory()->customer()->create(['phone' => '9100000001']);
        $this->provider = User::factory()->provider()->create();

        ProviderProfile::factory()->verified()->create(['user_id' => $this->provider->id]);
        ProviderServiceDistrict::create(['provider_id' => $this->provider->id, 'district_id' => $district->id]);

        $this->order = Order::factory()->create([
            'customer_id'     => $this->customer->id,
            'provider_id'     => $this->provider->id,
            'district_id'     => $district->id,
            'status'          => 'on_the_way',
            'payment_method'  => 'cod',
            'subtotal'        => 500,
            'total_amount'    => 500,
            'discount_amount' => 0,
            'scheduled_at'    => now()->addDay(),
            'address_snapshot'=> [],
        ]);
    }

    public function test_arrived_transition_generates_otp(): void
    {
        $this->withToken($this->provider->createToken('t')->plainTextToken)
            ->patchJson("/api/provider/orders/{$this->order->id}/status", ['status' => 'arrived'])
            ->assertStatus(200);

        $this->assertDatabaseHas('otps', [
            'phone'    => $this->customer->phone,
            'type'     => 'arrival',
            'order_id' => $this->order->id,
        ]);
    }

    public function test_correct_otp_transitions_to_in_progress(): void
    {
        // First transition to arrived
        $this->withToken($this->provider->createToken('t')->plainTextToken)
            ->patchJson("/api/provider/orders/{$this->order->id}/status", ['status' => 'arrived']);

        $code = Otp::where('order_id', $this->order->id)->latest()->first()->code;

        $response = $this->withToken($this->provider->createToken('t')->plainTextToken)
            ->postJson("/api/provider/orders/{$this->order->id}/arrival-otp/verify", ['code' => $code]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('orders', ['id' => $this->order->id, 'status' => 'in_progress']);
    }

    public function test_incorrect_otp_returns_401(): void
    {
        $this->order->update(['status' => 'arrived']);

        Otp::create([
            'phone'      => $this->customer->phone,
            'code'       => '111111',
            'type'       => 'arrival',
            'order_id'   => $this->order->id,
            'expires_at' => now()->addMinutes(10),
        ]);

        $response = $this->withToken($this->provider->createToken('t')->plainTextToken)
            ->postJson("/api/provider/orders/{$this->order->id}/arrival-otp/verify", ['code' => '999999']);

        $response->assertStatus(401);
    }

    public function test_expired_otp_returns_410(): void
    {
        $this->order->update(['status' => 'arrived']);

        Otp::create([
            'phone'      => $this->customer->phone,
            'code'       => '222222',
            'type'       => 'arrival',
            'order_id'   => $this->order->id,
            'expires_at' => now()->subMinutes(1),
        ]);

        $response = $this->withToken($this->provider->createToken('t')->plainTextToken)
            ->postJson("/api/provider/orders/{$this->order->id}/arrival-otp/verify", ['code' => '222222']);

        $response->assertStatus(410);
    }
}
