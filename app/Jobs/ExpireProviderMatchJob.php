<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\ProviderNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExpireProviderMatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [5, 30];

    public function __construct(public readonly int $orderId) {}

    public function handle(): void
    {
        $order = Order::find($this->orderId);

        if (! $order || $order->status !== 'pending') {
            return;
        }

        // Mark all sent notifications as expired
        ProviderNotification::where('order_id', $this->orderId)
            ->where('status', 'sent')
            ->update(['status' => 'expired', 'responded_at' => now()]);

        // Flag the order
        $order->update(['no_provider_found' => true]);
    }
}
