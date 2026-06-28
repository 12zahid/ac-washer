<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Order $order): JsonResponse
    {
        abort_if($order->customer_id !== $request->user()->id, 403);

        if ($order->status !== 'completed') {
            return response()->json(['message' => 'Reviews can only be submitted for completed orders.'], 422);
        }

        if (Review::where('order_id', $order->id)->exists()) {
            return response()->json(['message' => 'Review already submitted for this order.'], 409);
        }

        $data = $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $review = Review::create([
            'order_id'    => $order->id,
            'customer_id' => $request->user()->id,
            'provider_id' => $order->provider_id,
            'rating'      => $data['rating'],
            'comment'     => $data['comment'] ?? null,
        ]);

        // Update provider average rating
        if ($order->provider_id) {
            $avg = Review::where('provider_id', $order->provider_id)->avg('rating');
            $count = Review::where('provider_id', $order->provider_id)->count();
            \App\Models\ProviderProfile::where('user_id', $order->provider_id)->update([
                'average_rating' => round($avg, 2),
                'total_reviews'  => $count,
            ]);
        }

        return response()->json(new ReviewResource($review), 201);
    }
}
