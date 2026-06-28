<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PricingRuleResource;
use App\Models\PricingRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PricingRuleController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(PricingRuleResource::collection(PricingRule::all()));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'state_id'    => 'required|exists:states,id',
            'district_id' => 'required|exists:districts,id',
            'ac_type'     => 'required|in:window,split,cassette',
            'tonnage'     => 'required|in:1.0,1.5,2.0',
            'unit_price'  => 'required|numeric|min:0',
        ]);

        $rule = PricingRule::create($data);
        return response()->json(new PricingRuleResource($rule), 201);
    }

    public function update(Request $request, PricingRule $pricingRule): JsonResponse
    {
        $data = $request->validate(['unit_price' => 'required|numeric|min:0']);
        $pricingRule->update($data);
        return response()->json(new PricingRuleResource($pricingRule->fresh()));
    }

    public function destroy(PricingRule $pricingRule): JsonResponse
    {
        $pricingRule->delete();
        return response()->json(['message' => 'Pricing rule deleted.']);
    }
}
