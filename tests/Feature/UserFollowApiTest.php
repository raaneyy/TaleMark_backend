<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserFollowApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_follow_and_unfollow_another_user(): void
    {
        $calvin = User::factory()->create(['name' => 'calvin', 'username' => 'calvin']);
        $agustina = User::factory()->create(['name' => 'Agustina', 'username' => 'agustina']);

        Sanctum::actingAs($calvin);

        // Follow
        $followRes = $this->postJson("/api/users/{$agustina->id}/follow");
        $followRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'is_following' => true,
                    'followers_count' => 1,
                    'following_count' => 1,
                ],
            ]);

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $agustina->id,
            'actor_id' => $calvin->id,
            'type' => 'follow',
        ]);

        // Unfollow
        $unfollowRes = $this->postJson("/api/users/{$agustina->id}/follow");
        $unfollowRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'is_following' => false,
                    'followers_count' => 0,
                    'following_count' => 0,
                ],
            ]);
    }

    public function test_user_cannot_follow_self(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/users/{$user->id}/follow")
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_can_view_public_profile_with_follow_status(): void
    {
        $viewer = User::factory()->create();
        $target = User::factory()->create(['name' => 'Agustina', 'username' => 'agustina']);
        $viewer->following()->attach($target->id);

        Sanctum::actingAs($viewer);

        $response = $this->getJson("/api/users/{$target->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $target->id,
                    'name' => 'Agustina',
                    'is_following' => true,
                    'stats' => [
                        'followers_count' => 1,
                    ],
                ],
            ]);
    }

    public function test_can_list_followers_and_following_with_search(): void
    {
        $calvin = User::factory()->create(['name' => 'calvin', 'username' => 'calvin']);
        $agustina = User::factory()->create(['name' => 'Agustina', 'username' => 'agustina']);
        $budi = User::factory()->create(['name' => 'Budi Santoso', 'username' => 'budi']);

        $agustina->following()->attach($calvin->id);
        $calvin->following()->attach([$agustina->id, $budi->id]);

        Sanctum::actingAs($calvin);

        $followersRes = $this->getJson('/api/account/followers');
        $followersRes->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.username', 'agustina')
            ->assertJsonPath('data.0.is_following', true);

        $followingRes = $this->getJson('/api/account/following?q=Budi');
        $followingRes->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.username', 'budi');
    }
}
