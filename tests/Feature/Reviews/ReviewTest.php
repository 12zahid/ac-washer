<?php

namespace Tests\Feature\Reviews;

use App\Models\District;
use App\Models\Order;
use App\Models\ProviderProfile;
use App\Models\Review;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ReviewTest extends TestCase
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

        $this->customer = User::factory()->customer()->create();
        $this->provider = User::factory()->provider()->create();
        ProviderProfile::factory()->verified()->create(['user_id' => $this->provider->id]);

        $this->order = Order::factory()->create([
            'customer_id'     => $this->customer->id,
            'provider_id'     => $this->provider->id,
            'district_id'     => $district->id,
            'status'          => 'completed',
            'payment_method'  => 'cod',
            'subtotal'        => 500,
            'total_amount'    => 500,
            'discount_amount' => 0,
            'scheduled_at'    => now()->subDay(),
            'address_snapshot'=> [],
        ]);
    }

    public function test_first_review_on_completed_order_succeeds(): void
    {
        $response = $this->withToken($this->customer->createToken('t')->plainTextToken)
            ->postJson("/api/customer/orders/{$this->order->id}/reviews", [
                'rating'  => 5,
                'comment' => 'Excellent!',
            ]);

        $response->assertStatus(201)->assertJson(['rating' => 5]);
        $this->assertDatabaseHas('reviews', ['order_id' => $this->order->id, 'rating' => 5]);
    }

    public function test_second_review_returns_409(): void
    {
        Review::create([
            'order_id'    => $this->order->id,
            'customer_id' => $this->customer->id,
            'provider_id' => $this->provider->id,
            'rating'      => 4,
        ]);

        $response = $this->withToken($this->customer->createToken('t')->plainTextToken)
            ->postJson("/api/customer/orders/{$this->order->id}/reviews", ['rating' => 5]);

        $response->assertStatus(409);
        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_average_rating_recalculates_after_review(): void
    {
        // Create a second order for same provider
        $order2 = Order::factory()->create([
            'customer_id'     => $this->customer->id,
            'provider_id'     => $this->provider->id,
            'district_id'     => $this->order->district_id,
            'status'          => 'completed',
            'payment_method'  => 'cod',
            'subtotal'        => 500,
            'total_amount'    => 500,
            'discount_amount' => 0,
            'scheduled_at'    => now()->subDay(),
            'address_snapshot'=> [],
        ]);

        $token = $this->customer->createToken('t')->plainTextToken;

        $this->withToken($token)->postJson("/api/customer/orders/{$this->order->id}/reviews", ['rating' => 4]);
        $this->withToken($token)->postJson("/api/customer/orders/{$order2->id}/reviews", ['rating' => 2]);

        $profile = $this->provider->providerProfile()->first();
        $this->assertEquals(3.00, (float) $profile->average_rating); // (4+2)/2 = 3
    }
}
