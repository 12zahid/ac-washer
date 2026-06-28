<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\ArrivalOtpService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ProviderMatchingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly ArrivalOtpService $arrivalOtpService,
        private readonly ProviderMatchingService $matchingService,
        private readonly PaymentService $paymentService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $orders = Order::where('provider_id', $request->user()->id)
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->with(['items', 'customer'])
            ->orderByDesc('created_at')
            ->paginate(15);

        return response()->json([
            'data' => OrderResource::collection($orders),
            'meta' => ['current_page' => $orders->currentPage(), 'last_page' => $orders->lastPage(), 'total' => $orders->total()],
        ]);
    }

    /**
     * Pending orders available for this provider to accept.
     */
    public function available(Request $request): JsonResponse
    {
        $providerNotifiedOrderIds = \App\Models\ProviderNotification::where('provider_id', $request->user()->id)
            ->where('status', 'sent')
            ->pluck('order_id');

        $orders = Order::whereIn('id', $providerNotifiedOrderIds)
            ->where('status', 'pending')
            ->with(['items', 'customer'])
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => OrderResource::collection($orders)]);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        abort_if($order->provider_id !== $request->user()->id, 403);
        return response()->json(new OrderResource($order->load(['items', 'statusHistory', 'customer'])));
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:accepted,on_the_way,arrived,in_progress,completed',
        ]);

        $provider = $request->user();
        $newStatus = $request->status;

        try {
            // Accepting an order goes through matching service
            if ($newStatus === 'accepted') {
                $order = $this->matchingService->accept($order, $provider);
            } else {
                abort_if($order->provider_id !== $provider->id, 403);
                $order = $this->orderService->transition($order, $newStatus, $provider);

                // Generate arrival OTP when provider marks arrived
                if ($newStatus === 'arrived') {
                    $this->arrivalOtpService->generate($order);
                }

                // Handle payment on completion
                if ($newStatus === 'completed') {
                    if ($order->payment_method === 'cod') {
                        $this->paymentService->confirmCod($order);
                    }
                }
            }
        } catch (\App\Exceptions\InvalidTransitionException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(new OrderResource($order->load('statusHistory')));
    }

    public function verifyArrivalOtp(Request $request, Order $order): JsonResponse
    {
        abort_if($order->provider_id !== $request->user()->id, 403);

        $request->validate(['code' => 'required|string|size:6']);

        try {
            $order = $this->arrivalOtpService->verify($order, $request->code, $request->user());
        } catch (\App\Exceptions\OtpExpiredException $e) {
            return response()->json(['message' => 'OTP expired. Please re-trigger arrived status.'], 410);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => 'Invalid OTP code.'], 401);
        }

        return response()->json(['message' => 'OTP verified. Order is now in progress.', 'order' => new OrderResource($order)]);
    }
}
