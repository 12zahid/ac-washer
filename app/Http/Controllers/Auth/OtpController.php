<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OtpController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function send(Request $request): JsonResponse
    {
        $request->validate(['phone' => 'required|string|max:20']);
        $this->authService->sendOtp($request->phone);
        return response()->json(['message' => 'OTP sent successfully.']);
    }

    public function verify(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string|max:20',
            'code'  => 'required|string|size:6',
            'role'  => 'required|in:customer,provider,admin',
        ]);

        try {
            $result = $this->authService->verifyOtp($request->phone, $request->code, $request->role);
        } catch (\App\Exceptions\OtpExpiredException $e) {
            return response()->json(['message' => 'OTP has expired. Please request a new one.'], 401);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 401);
        }

        return response()->json([
            'token' => $result['token'],
            'user'  => new UserResource($result['user']),
        ]);
    }
}
