<?php

namespace App\Services;

use App\Jobs\SendFcmJob;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NotificationService
{
    /**
     * Create a notification record and dispatch FCM push.
     */
    public function send(User $user, string $type, string $title, string $body, array $data = []): Notification
    {
        $notification = Notification::create([
            'user_id' => $user->id,
            'type'    => $type,
            'title'   => $title,
            'body'    => $body,
            'data'    => $data,
            'is_read' => false,
            'status'  => 'pending',
        ]);

        SendFcmJob::dispatch(
            $user->id,
            $title,
            $body,
            $data,
            $notification->id
        );

        return $notification;
    }

    /**
     * Mark a notification as read (validates ownership).
     *
     * @throws \InvalidArgumentException
     */
    public function markRead(Notification $notification, User $user): void
    {
        if ($notification->user_id !== $user->id) {
            throw new \InvalidArgumentException('Notification does not belong to this user.');
        }

        $notification->update(['is_read' => true]);
    }

    /**
     * Paginated notifications for a user, newest first.
     */
    public function listForUser(User $user, int $page = 1): LengthAwarePaginator
    {
        return Notification::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(20, ['*'], 'page', $page);
    }
}
