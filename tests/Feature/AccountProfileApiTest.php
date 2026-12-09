<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\FeedPost;
use App\Models\ReadingSession;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountProfileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_account_profile(): void
    {
        $response = $this->getJson('/api/account/profile');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_view_account_profile_and_stats(): void
    {
        $user = User::factory()->create([
            'name' => 'calvin',
            'username' => 'agussmahtuah',
            'bio' => 'Collecting editions, marginalia, and quiet hours.',
            'is_verified' => true,
        ]);

        $follower = User::factory()->create();
        $following = User::factory()->create();

        $follower->following()->attach($user->id);
        $user->following()->attach($following->id);

        $book = Book::create([
            'isbn' => '9789799731234',
            'book_name' => 'Bumi Manusia',
            'author' => 'Pramoedya Ananta Toer',
        ]);

        $libraryBook = Book::create([
            'isbn' => '9789792219463',
            'book_name' => 'Laskar Pelangi',
            'author' => 'Andrea Hirata',
        ]);

        DB::table('library')->insert([
            'id_user' => $user->id,
            'id_buku' => $libraryBook->id_buku,
            'status_baca' => 'sudah',
            'current_page' => 529,
        ]);

        FeedPost::create([
            'user_id' => $user->id,
            'book_id' => $book->id_buku,
            'activity_type' => 'finished_book',
            'caption' => 'Finished reading!',
        ]);

        ReadingSession::create([
            'user_id' => $user->id,
            'book_title' => 'Hujan',
            'duration_seconds' => 1200,
            'pages_read' => 20,
            'session_date' => now()->toDateString(),
        ]);

        UserNotification::create([
            'user_id' => $user->id,
            'type' => 'system',
            'title' => 'Welcome',
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/account/profile');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'name' => 'calvin',
                    'username' => 'agussmahtuah',
                    'handle' => '@agussmahtuah',
                    'bio' => 'Collecting editions, marginalia, and quiet hours.',
                    'initial' => 'C',
                    'is_verified' => true,
                    'stats' => [
                        'books_count' => 3,
                        'followers_count' => 1,
                        'following_count' => 1,
                        'posts_count' => 1,
                        'unread_notifications_count' => 1,
                    ],
                ],
            ]);
    }

    public function test_user_can_update_profile_information(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'username' => 'old_user',
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/account/profile', [
            'name' => 'Calvin Valentino',
            'username' => 'Calvin_V',
            'bio' => 'Reading Indonesian classics.',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Calvin Valentino',
                    'username' => 'calvin_v',
                    'handle' => '@calvin_v',
                    'bio' => 'Reading Indonesian classics.',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'username' => 'calvin_v',
            'bio' => 'Reading Indonesian classics.',
        ]);
    }

    public function test_update_profile_validates_unique_and_valid_username(): void
    {
        User::factory()->create(['username' => 'taken_name']);
        $user = User::factory()->create(['username' => 'my_name']);

        Sanctum::actingAs($user);

        $this->putJson('/api/account/profile', ['username' => 'taken_name'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['username']);

        $this->putJson('/api/account/profile', ['username' => 'invalid name!'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['username']);
    }

    public function test_user_can_upload_and_delete_avatar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $file = UploadedFile::fake()->image('avatar.jpg', 200, 200);

        $uploadResponse = $this->postJson('/api/account/avatar', [
            'avatar' => $file,
        ]);

        $uploadResponse->assertStatus(200)
            ->assertJson(['success' => true]);

        $user->refresh();
        $this->assertNotNull($user->avatar);
        Storage::disk('public')->assertExists($user->avatar);

        $deleteResponse = $this->deleteJson('/api/account/avatar');
        $deleteResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => ['avatar_url' => null],
            ]);
    }

    public function test_user_can_change_password_with_valid_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('oldpassword123'),
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/account/password', [
            'current_password' => 'wrongpassword',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['current_password']);

        $this->putJson('/api/account/password', [
            'current_password' => 'oldpassword123',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }

    public function test_user_can_view_bookmarked_posts(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();
        $post = FeedPost::create([
            'user_id' => $author->id,
            'activity_type' => 'shared_notes',
            'caption' => 'Important literary note.',
        ]);

        $user->bookmarkedPosts()->attach($post->id);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/account/bookmarks');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $post->id)
            ->assertJsonPath('data.0.is_bookmarked', true);
    }

    public function test_blocked_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'blocked@example.com',
            'password' => Hash::make('secret123'),
            'status_akun' => 'diblokir',
        ]);

        $this->postJson('/api/login', [
            'email' => 'blocked@example.com',
            'password' => 'secret123',
        ])->assertStatus(403)
            ->assertJson(['success' => false]);
    }
}
