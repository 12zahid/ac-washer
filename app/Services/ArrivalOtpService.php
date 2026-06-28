<?php

namespace App\Services;

use App\Exceptions\OtpExpiredException;
use App\Models\Order;
use App\Models\User;

class ArrivalOtpService
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly NotificationService $notificationService,
        private readonly OrderService $orderService,
    ) {}

    /**
     * Generate arrival OTP when provider marks order as arrived.
     */
    public function generate(Order $order): void
    {
        $customer = User::findOrFail($order->customer_id);

        $otp = $this->otpService->generate($customer->phone, 'arrival', $order->id);

        $this->notificationService->send(
            $customer,
            'order.otp',
            'Provider Has Arrived',
            "Your service provider has arrived. Share this OTP to start: {$otp->code}",
            ['order_id' => $order->id, 'otp' => $otp->code]
        );
    }

    /**
     * Verify arrival OTP and transition order to in_progress.
     *
     * @throws \InvalidArgumentException  on wrong code
     * @throws OtpExpiredException        on expired OTP
     */
    public function verify(Order $order, string $code, User $provider): Order
    {
        $customer = User::findOrFail($order->customer_id);

        try {
            $valid = $this->otpService->verify($customer->phone, $code, 'arrival');
        } catch (OtpExpiredException $e) {
            throw $e;
        }

        if (! $valid) {
            throw new \InvalidArgumentException('Invalid OTP code.');
        }

        return $this->orderService->transition($order, 'in_progress', $provider);
    }
}
