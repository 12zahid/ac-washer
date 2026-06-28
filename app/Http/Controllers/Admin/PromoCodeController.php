<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PromoCodeResource;
use App\Models\PromoCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromoCodeController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(PromoCodeResource::collection(PromoCode::orderByDesc('created_at')->get()));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code'           => 'required|string|max:50|unique:promo_codes,code',
            'discount_type'  => 'required|in:flat,percentage',
            'discount_value' => 'required|numeric|min:0',
            'max_usage'      => 'required|integer|min:1',
            'expires_at'     => 'required|date|after:now',
        ]);

        $promo = PromoCode::create($data);
        return response()->json(new PromoCodeResource($promo), 201);
    }

    public function destroy(PromoCode $promoCode): JsonResponse
    {
        $promoCode->update(['is_active' => false]);
        return response()->json(['message' => 'Promo code deactivated.']);
    }
}
