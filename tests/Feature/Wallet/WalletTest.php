<?php

namespace Tests\Feature\Wallet;

use App\Models\District;
use App\Models\Order;
use App\Models\ProviderProfile;
use App\Models\ProviderWallet;
use App\Models\Setting;
use App\Models\State;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();

        $this->provider = User::factory()->provider()->create();
        ProviderProfile::factory()->verified()->create(['user_id' => $this->provider->id]);
        ProviderWallet::create(['provider_id' => $this->provider->id, 'balance' => 1000]);

        Setting::create(['key' => 'commission_rate', 'value' => '20']);
        Setting::create(['key' => 'min_withdrawal_amount', 'value' => '100']);
    }

    public function test_wallet_balance_is_returned(): void
    {
        $response = $this->withToken($this->provider->createToken('t')->plainTextToken)
            ->getJson('/api/provider/wallet');

        $response->assertStatus(200)->assertJson(['balance' => '1000.00']);
    }

    public function test_withdrawal_below_minimum_returns_422(): void
    {
        $response = $this->withToken($this->provider->createToken('t')->plainTextToken)
            ->postJson('/api/provider/withdrawals', [
                'amount'              => 50,
                'bank_account_name'   => 'Test',
                'bank_account_number' => '123456',
                'bank_ifsc'           => 'SBIN0001',
            ]);

        $response->assertStatus(422);
    }

    public function test_withdrawal_above_balance_returns_422(): void
    {
        $response = $this->withToken($this->provider->createToken('t')->plainTextToken)
            ->postJson('/api/provider/withdrawals', [
                'amount'              => 9999,
                'bank_account_name'   => 'Test',
                'bank_account_number' => '123456',
                'bank_ifsc'           => 'SBIN0001',
            ]);

        $response->assertStatus(422);
    }

    public function test_valid_withdrawal_request_creates_record(): void
    {
        $response = $this->withToken($this->provider->createToken('t')->plainTextToken)
            ->postJson('/api/provider/withdrawals', [
                'amount'              => 500,
                'bank_account_name'   => 'Test User',
                'bank_account_number' => '123456789',
                'bank_ifsc'           => 'SBIN0001234',
            ]);

        $response->assertStatus(201)->assertJson(['status' => 'pending']);
        $this->assertDatabaseHas('withdrawals', ['provider_id' => $this->provider->id, 'amount' => 500]);
    }

    public function test_admin_approve_withdrawal_debits_wallet(): void
    {
        $admin      = User::factory()->admin()->create();
        $withdrawal = Withdrawal::create([
            'provider_id'          => $this->provider->id,
            'amount'               => 300,
            'status'               => 'pending',
            'bank_account_name'    => 'Test',
            'bank_account_number'  => '123',
            'bank_ifsc'            => 'SBIN0001',
        ]);

        $this->withToken($admin->createToken('t')->plainTextToken)
            ->patchJson("/api/admin/withdrawals/{$withdrawal->id}", ['action' => 'approve'])
            ->assertStatus(200);

        $this->assertDatabaseHas('withdrawals', ['id' => $withdrawal->id, 'status' => 'approved']);
        $this->assertDatabaseHas('provider_wallets', ['provider_id' => $this->provider->id, 'balance' => 700]);
    }

    public function test_admin_reject_withdrawal_sends_notification(): void
    {
        $admin      = User::factory()->admin()->create();
        $withdrawal = Withdrawal::create([
            'provider_id'          => $this->provider->id,
            'amount'               => 300,
            'status'               => 'pending',
            'bank_account_name'    => 'Test',
            'bank_account_number'  => '123',
            'bank_ifsc'            => 'SBIN0001',
        ]);

        $this->withToken($admin->createToken('t')->plainTextToken)
            ->patchJson("/api/admin/withdrawals/{$withdrawal->id}", ['action' => 'reject', 'note' => 'Invalid details'])
            ->assertStatus(200);

        $this->assertDatabaseHas('withdrawals', ['id' => $withdrawal->id, 'status' => 'rejected']);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->provider->id, 'type' => 'withdrawal.rejected']);
    }
}
