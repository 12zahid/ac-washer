<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ProviderVerifiedMiddleware
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();

        if ($user->is_blocked) {
            return response()->json(['message' => 'Your account has been blocked.'], 403);
        }

        $profile = $user->providerProfile;

        if (!$profile || $profile->kyc_status !== 'verified') {
            return response()->json(['message' => 'KYC verification required to perform this action.'], 403);
        }

        return $next($request);
    }
}
