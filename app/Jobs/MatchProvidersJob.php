<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\ProviderNotification;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class MatchProvidersJob implements ShouldQueue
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

        // Find online providers serving this district
        $providers = User::where('role', 'provider')
            ->where('is_blocked', false)
            ->whereHas('providerProfile', fn ($q) => $q->where('is_online', true)->where('kyc_status', 'verified'))
            ->whereHas('providerServiceDistricts', fn ($q) => $q->where('district_id', $order->district_id))
            ->with('providerProfile')
            ->orderByDesc(fn ($q) => $q->select('average_rating')
                ->from('provider_profiles')
                ->whereColumn('user_id', 'users.id')
                ->limit(1))
            ->limit(20)
            ->get();

        $now = now();

        foreach ($providers as $provider) {
            ProviderNotification::firstOrCreate(
                ['order_id' => $order->id, 'provider_id' => $provider->id],
                ['status' => 'sent', 'sent_at' => $now]
            );

            SendFcmJob::dispatch(
                $provider->id,
                'New Order Request',
                "New AC cleaning order in your area. Tap to accept.",
                ['order_id' => $order->id, 'type' => 'new_order']
            );
        }

        // Schedule expiry after 5 minutes (300 seconds).
        // NOTE: on sync queue connection, delayed jobs may run immediately,
        // so we skip delayed expiry here and let request listing enforce the
        // 5-minute visibility window.
        if (config('queue.default') !== 'sync') {
            ExpireProviderMatchJob::dispatch($order->id)->delay(now()->addSeconds(300));
        }
    }
}
