<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Services\KycService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KycController extends Controller
{
    public function __construct(private readonly KycService $kycService) {}

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'govt_id' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'photo'   => 'required|file|mimes:jpg,jpeg,png|max:2048',
        ]);

        $this->kycService->submit(
            $request->user(),
            $request->file('govt_id'),
            $request->file('photo')
        );

        return response()->json(['message' => 'KYC submitted successfully.', 'kyc_status' => 'pending']);
    }
}
