<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendFcmJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly int $userId,
        public readonly string $title,
        public readonly string $body,
        public readonly array $data = [],
        public readonly ?int $notificationId = null,
    ) {}

    public function handle(): void
    {
        $user = User::find($this->userId);

        if (! $user || ! $user->fcm_token) {
            Log::info("FCM skipped: user {$this->userId} has no FCM token.");
            $this->markStatus('failed');
            return;
        }

        $serverKey = config('services.fcm.server_key');

        if (! $serverKey) {
            Log::warning('FCM server key not configured.');
            $this->markStatus('failed');
            return;
        }

        $response = Http::withHeaders([
            'Authorization' => 'key=' . $serverKey,
            'Content-Type'  => 'application/json',
        ])->post('https://fcm.googleapis.com/fcm/send', [
            'to'           => $user->fcm_token,
            'notification' => [
                'title' => $this->title,
                'body'  => $this->body,
            ],
            'data' => $this->data,
        ]);

        $status = $response->successful() ? 'sent' : 'failed';
        $this->markStatus($status);
    }

    private function markStatus(string $status): void
    {
        if ($this->notificationId) {
            Notification::where('id', $this->notificationId)->update(['status' => $status]);
        }
    }
}
