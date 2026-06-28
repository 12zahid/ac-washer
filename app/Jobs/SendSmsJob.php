<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly string $phone,
        public readonly string $message,
    ) {}

    public function handle(): void
    {
        $apiKey   = config('services.sms.api_key');
        $senderId = config('services.sms.sender_id');

        if (! $apiKey) {
            Log::warning('SMS gateway not configured. Skipping SMS to ' . $this->phone);
            return;
        }

        Http::post('https://api.smsgateway.example/send', [
            'api_key'   => $apiKey,
            'sender_id' => $senderId,
            'to'        => $this->phone,
            'message'   => $this->message,
        ]);
    }
}
