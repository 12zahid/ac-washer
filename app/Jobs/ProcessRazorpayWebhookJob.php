<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\Setting;
use App\Services\WalletService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessRazorpayWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [10, 30, 60];

    public function __construct(public readonly array $payload) {}

    public function handle(WalletService $walletService): void
    {
        $event = $this->payload['event'] ?? null;

        if ($event !== 'payment.captured') {
            return;
        }

        $paymentEntity  = $this->payload['payload']['payment']['entity'] ?? [];
        $razorpayPayId  = $paymentEntity['id'] ?? null;
        $razorpayOrdId  = $paymentEntity['order_id'] ?? null;

        if (! $razorpayPayId || ! $razorpayOrdId) {
            Log::warning('Razorpay webhook missing payment/order ID.', $this->payload);
            return;
        }

        $order = Order::where('razorpay_order_id', $razorpayOrdId)->first();

        if (! $order) {
            Log::warning("Razorpay webhook: order not found for {$razorpayOrdId}");
            return;
        }

        // Idempotency check
        if ($order->razorpay_payment_id) {
            Log::info("Razorpay webhook: payment already recorded for order {$order->id}");
            return;
        }

        $order->update([
            'razorpay_payment_id' => $razorpayPayId,
            'payment_status'      => 'paid',
        ]);

        // Credit provider wallet
        if ($order->provider_id) {
            $commissionRate = (float) Setting::where('key', 'commission_rate')->value('value');
            $providerShare  = round($order->total_amount * (1 - $commissionRate / 100), 2);
            $provider       = \App\Models\User::find($order->provider_id);

            if ($provider) {
                $walletService->credit($provider, $order, $providerShare);
            }
        }
    }
}
