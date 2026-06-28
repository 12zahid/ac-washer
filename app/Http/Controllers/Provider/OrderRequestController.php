<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\ProviderNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $providerId = $request->user()->id;
        $cutoff = now()->subMinutes(5);

        // Keep request status consistent even if delayed expiry job did not run
        // (e.g. sync queue connection in local/dev).
        ProviderNotification::query()
            ->where('provider_id', $providerId)
            ->where('status', 'sent')
            ->where('sent_at', '<', $cutoff)
            ->update(['status' => 'expired', 'responded_at' => now()]);

        $notifications = ProviderNotification::query()
            ->where('provider_id', $providerId)
            ->where('status', 'sent')
            ->where('sent_at', '>=', $cutoff)
            ->with([
                'order' => fn ($q) => $q
                    ->where('status', 'pending')
                    ->with(['items', 'customer']),
            ])
            ->orderByDesc('sent_at')
            ->limit(50)
            ->get()
            ->filter(fn ($n) => (bool) $n->order)
            ->values();

        return response()->json([
            'data' => $notifications->map(fn ($n) => [
                'id'          => $n->id,
                'status'      => $n->status,
                'sent_at'     => $n->sent_at?->toISOString(),
                'responded_at'=> $n->responded_at?->toISOString(),
                'order'       => new OrderResource($n->order),
            ]),
        ]);
    }
}

