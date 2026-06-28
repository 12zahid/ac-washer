<?php

namespace App\Services;

use App\Jobs\ProcessRazorpayWebhookJob;
use App\Models\Order;
use Razorpay\Api\Api;

class PaymentService
{
    private Api $razorpay;

    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly WalletService $walletService,
    ) {
        $this->razorpay = new Api(
            config('services.razorpay.key_id'),
            config('services.razorpay.key_secret')
        );
    }

    /**
     * Initiate a Razorpay order for online payment.
     */
    public function initiate(Order $order): array
    {
        $rzpOrder = $this->razorpay->order->create([
            'amount'   => (int) ($order->total_amount * 100), // paise
            'currency' => 'INR',
            'receipt'  => 'order_' . $order->id,
        ]);

        $order->update(['razorpay_order_id' => $rzpOrder->id]);

        return [
            'razorpay_order_id' => $rzpOrder->id,
            'amount'            => $order->total_amount,
            'currency'          => 'INR',
            'key_id'            => config('services.razorpay.key_id'),
        ];
    }

    /**
     * Handle incoming Razorpay webhook — verify signature and dispatch job.
     *
     * @throws \InvalidArgumentException on bad signature
     */
    public function handleWebhook(string $payload, string $signature): void
    {
        $secret = config('services.razorpay.webhook_secret');

        $expectedSignature = hash_hmac('sha256', $payload, $secret);

        if (! hash_equals($expectedSignature, $signature)) {
            throw new \InvalidArgumentException('Invalid Razorpay webhook signature.');
        }

        ProcessRazorpayWebhookJob::dispatch(json_decode($payload, true));
    }

    /**
     * Mark a COD order as pending collection on completion.
     */
    public function confirmCod(Order $order): void
    {
        $order->update(['payment_status' => 'pending_collection']);
    }

    /**
     * Record a payment failure and notify the customer.
     */
    public function recordFailure(Order $order): void
    {
        $order->update(['payment_status' => 'failed']);

        $customer = \App\Models\User::find($order->customer_id);
        $this->notificationService->send(
            $customer,
            'payment.failed',
            'Payment Failed',
            "Payment for order #{$order->id} failed. Please retry.",
            ['order_id' => $order->id]
        );
    }
}
