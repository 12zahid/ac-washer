<?php

namespace Tests\Feature\Admin;

use App\Models\District;
use App\Models\Order;
use App\Models\ProviderProfile;
use App\Models\Setting;
use App\Models\State;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $this->admin = User::factory()->admin()->create();
        Setting::create(['key' => 'commission_rate', 'value' => '20']);
        Setting::create(['key' => 'min_withdrawal_amount', 'value' => '100']);
    }

    public function test_dashboard_counts_match_db_state(): void
    {
        $state    = State::factory()->create();
        $district = District::factory()->create(['state_id' => $state->id]);
        $customer = User::factory()->customer()->create();
        $provider = User::factory()->provider()->create();
        ProviderProfile::factory()->verified()->create(['user_id' => $provider->id, 'is_online' => true]);

        Order::factory()->create([
            'customer_id' => $customer->id, 'district_id' => $district->id,
            'status' => 'pending', 'payment_method' => 'cod',
            'subtotal' => 500, 'total_amount' => 500, 'discount_amount' => 0,
            'scheduled_at' => now()->addDay(), 'address_snapshot' => [],
        ]);

        $response = $this->withToken($this->admin->createToken('t')->plainTextToken)
            ->getJson('/api/admin/dashboard');

        $response->assertStatus(200)
            ->assertJson([
                'orders_today'     => 1,
                'active_providers' => 1,
            ]);
    }

    public function test_block_customer(): void
    {
        $customer = User::factory()->customer()->create();

        $this->withToken($this->admin->createToken('t')->plainTextToken)
            ->patchJson("/api/admin/customers/{$customer->id}/block", ['is_blocked' => true])
            ->assertStatus(200);

        $this->assertDatabaseHas('users', ['id' => $customer->id, 'is_blocked' => true]);
    }

    public function test_unblock_customer(): void
    {
        $customer = User::factory()->customer()->blocked()->create();

        $this->withToken($this->admin->createToken('t')->plainTextToken)
            ->patchJson("/api/admin/customers/{$customer->id}/block", ['is_blocked' => false])
            ->assertStatus(200);

        $this->assertDatabaseHas('users', ['id' => $customer->id, 'is_blocked' => false]);
    }

    public function test_commission_rate_update(): void
    {
        $this->withToken($this->admin->createToken('t')->plainTextToken)
            ->patchJson('/api/admin/settings', ['commission_rate' => 25])
            ->assertStatus(200);

        $this->assertDatabaseHas('settings', ['key' => 'commission_rate', 'value' => '25']);
    }

    public function test_order_report_with_filters(): void
    {
        $state    = State::factory()->create();
        $district = District::factory()->create(['state_id' => $state->id]);
        $customer = User::factory()->customer()->create();

        Order::factory()->create([
            'customer_id' => $customer->id, 'district_id' => $district->id,
            'status' => 'completed', 'payment_method' => 'cod',
            'subtotal' => 500, 'total_amount' => 500, 'discount_amount' => 0,
            'scheduled_at' => now()->addDay(), 'address_snapshot' => [],
        ]);

        $response = $this->withToken($this->admin->createToken('t')->plainTextToken)
            ->getJson('/api/admin/orders?status=completed');

        $response->assertStatus(200)->assertJsonPath('meta.total', 1);
    }

    public function test_pending_withdrawal_list(): void
    {
        $provider = User::factory()->provider()->create();
        ProviderProfile::factory()->verified()->create(['user_id' => $provider->id]);

        Withdrawal::create([
            'provider_id' => $provider->id, 'amount' => 200, 'status' => 'pending',
            'bank_account_name' => 'Test', 'bank_account_number' => '123', 'bank_ifsc' => 'SBIN0001',
        ]);

        $response = $this->withToken($this->admin->createToken('t')->plainTextToken)
            ->getJson('/api/admin/withdrawals?status=pending');

        $response->assertStatus(200)->assertJsonPath('meta.total', 1);
    }
}
