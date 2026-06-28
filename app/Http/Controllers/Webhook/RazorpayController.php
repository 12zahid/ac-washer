<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RazorpayController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService) {}

    public function handle(Request $request): JsonResponse
    {
        $payload   = $request->getContent();
        $signature = $request->header('X-Razorpay-Signature', '');

        try {
            $this->paymentService->handleWebhook($payload, $signature);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        return response()->json(['status' => 'ok']);
    }
}
