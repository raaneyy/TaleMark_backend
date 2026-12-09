<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\FeedPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FeedPostApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_feed_supports_following_and_mine_scopes(): void
    {
        $calvin = User::factory()->create(['name' => 'calvin']);
        $agustina = User::factory()->create(['name' => 'Agustina']);
        $stranger = User::factory()->create(['name' => 'Stranger']);

        $calvin->following()->attach($agustina->id);

        $book = Book::create([
            'isbn' => '9789799731234',
            'book_name' => 'Bumi Manusia',
            'author' => 'Pramoedya Ananta Toer',
            'cover' => 'assets/images/bumi_manusia.jpg',
        ]);

        FeedPost::create([
            'user_id' => $agustina->id,
            'book_id' => $book->id_buku,
            'activity_type' => 'finished_book',
            'page_number' => 112,
            'rating' => 5.0,
            'caption' => 'Buku yang sangat membuka mata.',
        ]);

        FeedPost::create([
            'user_id' => $calvin->id,
            'activity_type' => 'shared_notes',
            'caption' => 'My personal reading note.',
        ]);

        FeedPost::create([
            'user_id' => $stranger->id,
            'activity_type' => 'quote',
            'caption' => 'Stranger post',
        ]);

        Sanctum::actingAs($calvin);

        $followingFeed = $this->getJson('/api/account/feed?scope=following');
        $followingFeed->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'activity_type',
                        'activity_label',
                        'page_number',
                        'rating',
                        'caption',
                        'likes_count',
                        'comments_count',
                        'bookmarks_count',
                        'shares_count',
                        'is_liked',
                        'is_bookmarked',
                        'user',
                        'book',
                    ],
                ],
            ]);

        $mineFeed = $this->getJson('/api/account/feed?scope=mine');
        $mineFeed->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.id', $calvin->id);

        $accountPosts = $this->getJson('/api/account/posts');
        $accountPosts->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.id', $calvin->id);
    }

    public function test_authenticated_user_can_create_update_and_delete_post(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $book = Book::create([
            'isbn' => '9786020324784',
            'book_name' => 'Hujan',
            'author' => 'Tere Liye',
            'cover' => 'assets/images/hujan.jpeg',
        ]);

        Sanctum::actingAs($user);

        $createRes = $this->postJson('/api/posts', [
            'book_id' => $book->id_buku,
            'activity_type' => 'finished_book',
            'page_number' => 320,
            'rating' => 4.5,
            'caption' => 'Cerita yang sangat menyentuh.',
            'marginalia' => 'Catatan penting di halaman terakhir.',
        ]);

        $createRes->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'activity_label' => 'finished a book',
                    'page_number' => 320,
                    'rating' => 4.5,
                    'marginalia' => 'Catatan penting di halaman terakhir.',
                    'book' => [
                        'title' => 'Hujan',
                        'book_name' => 'Hujan',
                        'cover_url' => 'assets/images/hujan.jpeg',
                    ],
                ],
            ]);

        $postId = $createRes->json('data.id');

        // Non-owner cannot update or delete
        Sanctum::actingAs($other);
        $this->putJson("/api/posts/{$postId}", ['caption' => 'Hacked'])->assertStatus(403);
        $this->deleteJson("/api/posts/{$postId}")->assertStatus(403);

        // Owner can update & delete
        Sanctum::actingAs($user);
        $this->putJson("/api/posts/{$postId}", ['caption' => 'Updated caption'])
            ->assertStatus(200)
            ->assertJsonPath('data.caption', 'Updated caption');

        $this->deleteJson("/api/posts/{$postId}")
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('feed_posts', ['id' => $postId]);
    }

    public function test_user_can_like_bookmark_and_share_post(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create(['name' => 'Calvin']);
        $post = FeedPost::create([
            'user_id' => $author->id,
            'activity_type' => 'finished_book',
            'caption' => 'Great book!',
        ]);

        Sanctum::actingAs($reader);

        // Like
        $this->postJson("/api/posts/{$post->id}/like")
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => ['is_liked' => true, 'likes_count' => 1],
            ]);

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $author->id,
            'actor_id' => $reader->id,
            'feed_post_id' => $post->id,
            'type' => 'like',
        ]);

        // Unlike
        $this->postJson("/api/posts/{$post->id}/like")
            ->assertStatus(200)
            ->assertJson([
                'data' => ['is_liked' => false, 'likes_count' => 0],
            ]);

        // Bookmark
        $this->postJson("/api/posts/{$post->id}/bookmark")
            ->assertStatus(200)
            ->assertJson([
                'data' => ['is_bookmarked' => true, 'bookmarks_count' => 1],
            ]);

        // Share
        $this->postJson("/api/posts/{$post->id}/share")
            ->assertStatus(200)
            ->assertJsonPath('data.shares_count', 1);
    }

    public function test_user_can_comment_reply_and_delete_comment(): void
    {
        $author = User::factory()->create();
        $commenter = User::factory()->create(['name' => 'Calvin']);
        $stranger = User::factory()->create();

        $post = FeedPost::create([
            'user_id' => $author->id,
            'activity_type' => 'shared_notes',
            'caption' => 'Sharing notes on page 112.',
        ]);

        Sanctum::actingAs($commenter);

        $commentRes = $this->postJson("/api/posts/{$post->id}/comments", [
            'body' => 'Keren banget ulasannya!',
        ]);

        $commentRes->assertStatus(201)
            ->assertJsonPath('data.body', 'Keren banget ulasannya!')
            ->assertJsonPath('meta.comments_count', 1);

        $commentId = $commentRes->json('data.id');

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $author->id,
            'actor_id' => $commenter->id,
            'feed_post_id' => $post->id,
            'type' => 'comment',
        ]);

        // Author replies
        Sanctum::actingAs($author);
        $this->postJson("/api/posts/{$post->id}/comments", [
            'body' => 'Terima kasih!',
            'parent_id' => $commentId,
        ])->assertStatus(201)
            ->assertJsonPath('meta.comments_count', 2);

        // List comments
        $this->getJson("/api/posts/{$post->id}/comments")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonCount(1, 'data.0.replies');

        // Stranger cannot delete comment
        Sanctum::actingAs($stranger);
        $this->deleteJson("/api/comments/{$commentId}")->assertStatus(403);

        // Commenter can delete own comment
        Sanctum::actingAs($commenter);
        $this->deleteJson("/api/comments/{$commentId}")->assertStatus(200);
        $this->assertDatabaseMissing('post_comments', ['id' => $commentId]);
    }
}
