<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountNotificationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_list_and_filter_unread_notifications(): void
    {
        $user = User::factory()->create();
        $actor = User::factory()->create(['name' => 'Agustina']);

        UserNotification::create([
            'user_id' => $user->id,
            'actor_id' => $actor->id,
            'type' => 'follow',
            'title' => 'Agustina mulai mengikuti Anda',
        ]);

        UserNotification::create([
            'user_id' => $user->id,
            'type' => 'system',
            'title' => 'Sudah dibaca',
            'read_at' => now(),
        ]);

        Sanctum::actingAs($user);

        $allRes = $this->getJson('/api/account/notifications');
        $allRes->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.unread_count', 1);

        $unreadRes = $this->getJson('/api/account/notifications?unread=1');
        $unreadRes->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_read', false);
    }

    public function test_user_can_mark_single_and_all_notifications_as_read(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $notif1 = UserNotification::create([
            'user_id' => $user->id,
            'type' => 'like',
            'title' => 'Notif 1',
        ]);

        $notif2 = UserNotification::create([
            'user_id' => $user->id,
            'type' => 'comment',
            'title' => 'Notif 2',
        ]);

        $otherNotif = UserNotification::create([
            'user_id' => $other->id,
            'type' => 'system',
            'title' => 'Notif other',
        ]);

        Sanctum::actingAs($user);

        // Cannot read another user's notification
        $this->putJson("/api/account/notifications/{$otherNotif->id}/read")
            ->assertStatus(403);

        // Mark single as read
        $this->putJson("/api/account/notifications/{$notif1->id}/read")
            ->assertStatus(200)
            ->assertJsonPath('meta.unread_count', 1);

        $this->assertNotNull($notif1->fresh()->read_at);

        // Mark all as read
        $this->putJson('/api/account/notifications/read-all')
            ->assertStatus(200)
            ->assertJsonPath('meta.unread_count', 0);

        $this->assertNotNull($notif2->fresh()->read_at);
    }
}
