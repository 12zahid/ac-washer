<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatusController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $request->validate(['is_online' => 'required|boolean']);

        $request->user()->providerProfile()->update(['is_online' => $request->is_online]);

        return response()->json(['message' => 'Status updated.', 'is_online' => $request->is_online]);
    }
}
