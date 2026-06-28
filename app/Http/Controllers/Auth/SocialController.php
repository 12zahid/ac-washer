<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SocialController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'provider' => 'required|in:google,apple,facebook',
            'token'    => 'required|string',
            'role'     => 'required|in:customer,provider,admin',
        ]);

        try {
            $result = $this->authService->socialLogin($request->provider, $request->token, $request->role);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Social token verification failed.'], 401);
        }

        return response()->json([
            'token' => $result['token'],
            'user'  => new UserResource($result['user']),
        ]);
    }
}
