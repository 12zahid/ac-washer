<?php

namespace Tests\Feature\Notifications;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_ordered_by_timestamp_desc(): void
    {
        Queue::fake();

        $user = User::factory()->customer()->create();

        $base = now();
        \Illuminate\Support\Facades\DB::table('notifications')->insert([
            ['user_id' => $user->id, 'type' => 'a', 'title' => 'First',  'body' => 'b', 'is_read' => 0, 'status' => 'pending', 'created_at' => $base->copy()->subHours(2), 'updated_at' => $base->copy()->subHours(2)],
            ['user_id' => $user->id, 'type' => 'b', 'title' => 'Second', 'body' => 'b', 'is_read' => 0, 'status' => 'pending', 'created_at' => $base->copy()->subHour(),   'updated_at' => $base->copy()->subHour()],
            ['user_id' => $user->id, 'type' => 'c', 'title' => 'Third',  'body' => 'b', 'is_read' => 0, 'status' => 'pending', 'created_at' => $base,                       'updated_at' => $base],
        ]);

        $response = $this->withToken($user->createToken('t')->plainTextToken)
            ->getJson('/api/common/notifications');

        $response->assertStatus(200);

        $titles = collect($response->json('data'))->pluck('title')->toArray();
        $this->assertEquals(['Third', 'Second', 'First'], $titles);
    }

    public function test_mark_as_read_updates_is_read(): void
    {
        Queue::fake();

        $user         = User::factory()->customer()->create();
        $notification = Notification::create([
            'user_id' => $user->id, 'type' => 'test',
            'title' => 'Test', 'body' => 'body', 'is_read' => false,
        ]);

        $this->withToken($user->createToken('t')->plainTextToken)
            ->patchJson("/api/common/notifications/{$notification->id}/read")
            ->assertStatus(200);

        $this->assertDatabaseHas('notifications', ['id' => $notification->id, 'is_read' => true]);
    }
}
