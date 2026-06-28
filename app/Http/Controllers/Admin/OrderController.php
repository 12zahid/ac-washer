<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function __construct(
        private readonly WalletService $walletService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->district_id, fn ($q) => $q->where('district_id', $request->district_id))
            ->when($request->payment_method, fn ($q) => $q->where('payment_method', $request->payment_method))
            ->when($request->from, fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->to, fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->with(['customer', 'provider'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json([
            'data' => OrderResource::collection($orders),
            'meta' => ['current_page' => $orders->currentPage(), 'last_page' => $orders->lastPage(), 'total' => $orders->total()],
        ]);
    }

    public function show(Order $order): JsonResponse
    {
        return response()->json(new OrderResource($order->load(['items', 'statusHistory', 'customer', 'provider'])));
    }

    public function collectCod(Order $order): JsonResponse
    {
        if ($order->payment_method !== 'cod') {
            return response()->json(['message' => 'This endpoint is only for COD orders.'], 422);
        }

        if ($order->payment_status !== 'pending_collection') {
            return response()->json(['message' => 'COD is not pending collection for this order.'], 422);
        }

        if (! $order->provider_id) {
            return response()->json(['message' => 'Provider is not assigned for this order.'], 422);
        }

        DB::transaction(function () use ($order) {
            $order->update(['payment_status' => 'paid']);

            $commissionRate = (float) Setting::where('key', 'commission_rate')->value('value');
            $providerShare = round((float) $order->total_amount * (1 - $commissionRate / 100), 2);

            $provider = User::find($order->provider_id);
            if ($provider) {
                $this->walletService->credit($provider, $order, $providerShare);
            }
        });

        return response()->json([
            'message' => 'COD collected and provider wallet credited.',
            'order' => new OrderResource($order->refresh()),
        ]);
    }
}
