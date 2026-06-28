<?php

namespace Tests\Feature\Payments;

use App\Jobs\ProcessRazorpayWebhookJob;
use App\Models\District;
use App\Models\Order;
use App\Models\ProviderProfile;
use App\Models\ProviderWallet;
use App\Models\Setting;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(string $paymentMethod = 'cod', string $status = 'completed'): Order
    {
        $state    = State::factory()->create();
        $district = District::factory()->create(['state_id' => $state->id]);
        $customer = User::factory()->customer()->create();
        $provider = User::factory()->provider()->create();
        ProviderProfile::factory()->verified()->create(['user_id' => $provider->id]);

        return Order::factory()->create([
            'customer_id'     => $customer->id,
            'provider_id'     => $provider->id,
            'district_id'     => $district->id,
            'status'          => $status,
            'payment_method'  => $paymentMethod,
            'payment_status'  => 'pending',
            'subtotal'        => 500,
            'total_amount'    => 500,
            'discount_amount' => 0,
            'scheduled_at'    => now()->addDay(),
            'address_snapshot'=> [],
        ]);
    }

    public function test_cod_completion_sets_pending_collection(): void
    {
        Queue::fake();
        Setting::create(['key' => 'commission_rate', 'value' => '20']);

        $order    = $this->makeOrder('cod', 'in_progress');
        $provider = User::find($order->provider_id);
        ProviderProfile::where('user_id', $provider->id)->update(['is_online' => true]);

        $this->withToken($provider->createToken('t')->plainTextToken)
            ->patchJson("/api/provider/orders/{$order->id}/status", ['status' => 'completed'])
            ->assertStatus(200);

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'pending_collection']);
    }

    public function test_razorpay_webhook_dispatches_job(): void
    {
        Queue::fake();

        $secret  = 'test_secret';
        config(['services.razorpay.webhook_secret' => $secret]);

        $payload = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_123', 'order_id' => 'order_abc']]]]);
        $sig     = hash_hmac('sha256', $payload, $secret);

        $response = $this->postJson('/api/webhooks/razorpay', json_decode($payload, true), [
            'X-Razorpay-Signature' => $sig,
        ]);

        $response->assertStatus(200);
        Queue::assertPushed(ProcessRazorpayWebhookJob::class);
    }

    public function test_razorpay_webhook_invalid_signature_returns_400(): void
    {
        config(['services.razorpay.webhook_secret' => 'real_secret']);

        $response = $this->postJson('/api/webhooks/razorpay', ['event' => 'payment.captured'], [
            'X-Razorpay-Signature' => 'bad_signature',
        ]);

        $response->assertStatus(400);
    }
}
