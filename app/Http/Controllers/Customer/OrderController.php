<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): JsonResponse
    {
        $orders = Order::where('customer_id', $request->user()->id)
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->with(['items', 'statusHistory'])
            ->orderByDesc('created_at')
            ->paginate(15);

        return response()->json([
            'data' => OrderResource::collection($orders),
            'meta' => ['current_page' => $orders->currentPage(), 'last_page' => $orders->lastPage(), 'total' => $orders->total()],
        ]);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        abort_if($order->customer_id !== $request->user()->id, 403);
        return response()->json(new OrderResource($order->load(['items', 'statusHistory', 'provider'])));
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'district_id'              => 'required|exists:districts,id',
            'address_id'               => 'nullable|exists:customer_addresses,id',
            'scheduled_at'             => 'required|date|after:now',
            'payment_method'           => 'required|in:cod,online',
            'items'                    => 'required|array|min:1',
            'items.*.ac_company_id'    => 'required|exists:ac_companies,id',
            'items.*.ac_type'          => 'required|in:window,split,cassette',
            'items.*.tonnage'          => 'required|in:1.0,1.5,2.0',
            'items.*.quantity'         => 'required|integer|min:1|max:20',
            'promo_code'               => 'nullable|string',
            'notes'                    => 'nullable|string|max:500',
        ]);

        try {
            $order = $this->orderService->create($request->user(), $request->all());
        } catch (\App\Exceptions\PricingUnavailableException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(new OrderResource($order), 201);
    }

    public function destroy(Request $request, Order $order): JsonResponse
    {
        abort_if($order->customer_id !== $request->user()->id, 403);

        try {
            $this->orderService->cancel($order, $request->user());
        } catch (\App\Exceptions\InvalidTransitionException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json(['message' => 'Order cancelled.']);
    }

    public function addItems(Request $request, Order $order): JsonResponse
    {
        abort_if($order->customer_id !== $request->user()->id, 403);

        $request->validate([
            'items'                    => 'required|array|min:1',
            'items.*.ac_company_id'    => 'required|exists:ac_companies,id',
            'items.*.ac_type'          => 'required|in:window,split,cassette',
            'items.*.tonnage'          => 'required|in:1.0,1.5,2.0',
            'items.*.quantity'         => 'required|integer|min:1|max:20',
        ]);

        try {
            $order = $this->orderService->addItems($order, $request->items);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json(new OrderResource($order));
    }
}
