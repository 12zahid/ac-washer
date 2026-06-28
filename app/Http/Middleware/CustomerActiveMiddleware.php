<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CustomerActiveMiddleware
{
    public function handle(Request $request, Closure $next): mixed
    {
        if ($request->user()->is_blocked) {
            return response()->json(['message' => 'Your account has been blocked.'], 403);
        }

        return $next($request);
    }
}
