<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PricingController extends Controller
{
    public function __construct(private readonly PricingService $pricingService) {}

    public function calculate(Request $request): JsonResponse
    {
        $request->validate([
            'district_id'          => 'required|exists:districts,id',
            'items'                => 'required|array|min:1',
            'items.*.ac_type'      => 'required|in:window,split,cassette',
            'items.*.tonnage'      => 'required|in:1.0,1.5,2.0',
            'items.*.quantity'     => 'required|integer|min:1|max:20',
            'promo_code'           => 'sometimes|string',
        ]);

        try {
            $result = $this->pricingService->calculate(
                $request->district_id,
                $request->items,
                $request->promo_code
            );
        } catch (\App\Exceptions\PricingUnavailableException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($result);
    }
}
