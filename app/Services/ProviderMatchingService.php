<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Order;
use App\Models\ProviderNotification;
use App\Models\User;
use App\Jobs\SendFcmJob;
use Illuminate\Support\Facades\DB;

class ProviderMatchingService
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

    /**
     * Accept an order on behalf of a provider.
     *
     * @throws \InvalidArgumentException
     */
    public function accept(Order $order, User $provider): Order
    {
        $notification = ProviderNotification::where('order_id', $order->id)
            ->where('provider_id', $provider->id)
            ->where('status', 'sent')
            ->first();

        if (! $notification) {
            throw new \InvalidArgumentException('No pending order notification found for this provider.');
        }

        return DB::transaction(function () use ($order, $provider, $notification) {
            // Assign provider and transition status
            $order->update([
                'provider_id' => $provider->id,
                'status'      => 'accepted',
            ]);

            $order->statusHistory()->create([
                'status'     => 'accepted',
                'changed_by' => $provider->id,
            ]);

            // Mark this notification accepted
            $notification->update(['status' => 'accepted', 'responded_at' => now()]);

            // Reject all other pending notifications for this order
            ProviderNotification::where('order_id', $order->id)
                ->where('status', 'sent')
                ->update(['status' => 'rejected', 'responded_at' => now()]);

            // Notify customer
            $this->notificationService->send(
                User::find($order->customer_id),
                'order.accepted',
                'Order Accepted',
                "Your order has been accepted by {$provider->name}. They are on the way.",
                ['order_id' => $order->id]
            );

            return $order->refresh();
        });
    }
}
