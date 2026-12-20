<?php

namespace Tests\Feature;

use App\Models\LibraryBook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LibraryBookTest extends TestCase
{
    use RefreshDatabase;

    public function test_library_requires_authentication(): void
    {
        $this->getJson('/api/library')->assertUnauthorized();

        $this->postJson('/api/library', [
            'title' => 'The Hobbit',
            'author' => 'J. R. R. Tolkien',
        ])->assertUnauthorized();
    }

    public function test_library_lists_only_the_authenticated_users_books_and_counts_statuses(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        LibraryBook::factory()->for($user)->create([
            'title' => 'Currently Reading',
            'status' => LibraryBook::STATUS_CURRENTLY_READING,
        ]);
        LibraryBook::factory()->for($user)->create([
            'title' => 'Want to Read',
            'status' => LibraryBook::STATUS_WANT_TO_READ,
            'is_favorite' => true,
        ]);
        LibraryBook::factory()->for($otherUser)->create([
            'title' => 'Another User Book',
        ]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/library?per_page=10');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'Want to Read')
            ->assertJsonPath('counts.currently_reading', 1)
            ->assertJsonPath('counts.want_to_read', 1)
            ->assertJsonPath('counts.favorites', 1)
            ->assertJsonPath('pagination.total', 2)
            ->assertJsonMissing(['title' => 'Another User Book']);
    }

    public function test_user_can_add_a_book_and_its_reading_data_to_their_library(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/library', [
            'open_library_key' => '/works/OL123W',
            'isbn' => '978-0-261-10221-7',
            'title' => 'The Hobbit',
            'author' => 'J. R. R. Tolkien',
            'publisher' => 'George Allen & Unwin',
            'publication_year' => 1937,
            'total_pages' => 100,
            'current_page' => 25,
            'language' => 'English',
            'genres' => ['Fantasy', 'Adventure'],
            'status' => LibraryBook::STATUS_CURRENTLY_READING,
            'rating' => 4.5,
            'description' => 'A fantasy novel.',
            'cover_url' => 'https://covers.openlibrary.org/b/id/123-M.jpg',
            'format' => 'Paperback',
            'readers' => 120,
            'is_favorite' => true,
            'quotes' => [
                ['label' => 'PAGE 25', 'text' => 'A saved quote.'],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.title', 'The Hobbit')
            ->assertJsonPath('data.genres.0', 'Fantasy')
            ->assertJsonPath('data.genre', 'Fantasy, Adventure')
            ->assertJsonPath('data.progress', 0.25)
            ->assertJsonPath('data.quotes.0.text', 'A saved quote.')
            ->assertJsonPath('data.is_favorite', true)
            ->assertJsonPath('data.cover_url', 'https://covers.openlibrary.org/b/id/123-M.jpg');

        $this->assertDatabaseHas('library_books', [
            'user_id' => $user->id,
            'open_library_key' => '/works/OL123W',
            'title' => 'The Hobbit',
            'current_page' => 25,
            'cover_url' => 'https://covers.openlibrary.org/b/id/123-M.jpg',
        ]);
    }

    #[TestWith(['currently read', LibraryBook::STATUS_CURRENTLY_READING])]
    #[TestWith(['read', LibraryBook::STATUS_FINISHED])]
    #[TestWith(['want to read', LibraryBook::STATUS_WANT_TO_READ])]
    public function test_library_accepts_english_statuses_and_returns_page_counts_in_details(
        string $inputStatus,
        string $expectedStatus,
    ): void {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/library', [
            'title' => 'Book status '.$expectedStatus,
            'author' => 'Test Author',
            'page' => 250,
            'current_page' => 40,
            'status' => $inputStatus,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', $expectedStatus)
            ->assertJsonPath('data.total_pages', 250)
            ->assertJsonPath('data.page', 250)
            ->assertJsonPath('data.halaman', 250);

        $libraryBookId = $response->json('data.id');

        $this->getJson("/api/library/{$libraryBookId}")
            ->assertOk()
            ->assertJsonPath('data.status', $expectedStatus)
            ->assertJsonPath('data.total_pages', 250)
            ->assertJsonPath('data.page', 250)
            ->assertJsonPath('data.halaman', 250);

        $this->getJson('/api/library?'.http_build_query(['status' => $inputStatus]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', $expectedStatus);
    }

    public function test_user_can_upload_a_cover_image_for_a_library_book(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->post('/api/library', [
            'title' => 'The Hobbit',
            'author' => 'J. R. R. Tolkien',
            'cover_image' => UploadedFile::fake()->image('cover.png'),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('success', true);

        $storedFiles = Storage::disk('public')->allFiles("library-covers/{$user->id}");

        $this->assertCount(1, $storedFiles);
        $this->assertSame(
            Storage::disk('public')->url($storedFiles[0]),
            $response->json('data.cover_url'),
        );

        $this->deleteJson('/api/library/'.$response->json('data.id'))->assertOk();
        Storage::disk('public')->assertMissing($storedFiles[0]);
    }

    public function test_user_cannot_save_the_same_open_library_work_twice(): void
    {
        $user = User::factory()->create();
        LibraryBook::factory()->for($user)->create([
            'open_library_key' => '/works/OL123W',
        ]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/library', [
            'open_library_key' => '/works/OL123W',
            'title' => 'The Hobbit',
            'author' => 'J. R. R. Tolkien',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['open_library_key']);

        $this->assertDatabaseCount('library_books', 1);
    }

    public function test_library_rejects_a_reading_page_beyond_the_books_total_pages(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/library', [
            'title' => 'The Hobbit',
            'author' => 'J. R. R. Tolkien',
            'total_pages' => 100,
            'current_page' => 101,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['current_page'])
            ->assertJsonPath(
                'errors.current_page.0',
                'Halaman yang sedang dibaca tidak boleh melebihi total halaman.',
            );

        $this->assertDatabaseCount('library_books', 0);
    }

    public function test_user_can_update_and_delete_their_book_but_cannot_read_another_users_book(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $book = LibraryBook::factory()->for($user)->create([
            'total_pages' => 100,
            'current_page' => 0,
        ]);
        $otherBook = LibraryBook::factory()->for($otherUser)->create();
        Sanctum::actingAs($user);

        $this->getJson("/api/library/{$otherBook->id}")->assertNotFound();
        $this->patchJson("/api/library/{$otherBook->id}", [
            'title' => 'Updated by another user',
        ])->assertNotFound();
        $this->deleteJson("/api/library/{$otherBook->id}")->assertNotFound();

        $this->patchJson("/api/library/{$book->id}", [
            'current_page' => 30,
            'is_favorite' => true,
        ])->assertOk()
            ->assertJsonPath('data.current_page', 30)
            ->assertJsonPath('data.progress', 0.3)
            ->assertJsonPath('data.is_favorite', true);

        $this->deleteJson("/api/library/{$book->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('library_books', ['id' => $book->id]);
        $this->assertDatabaseHas('library_books', ['id' => $otherBook->id]);
    }

    public function test_library_accepts_and_returns_last_page_for_api_and_manual_books(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $apiBook = $this->postJson('/api/library', [
            'open_library_key' => '/works/OL999W',
            'title' => 'Dune',
            'author' => 'Frank Herbert',
            'number_of_pages_median' => 400,
            'last_page' => 100,
            'status' => LibraryBook::STATUS_CURRENTLY_READING,
        ]);

        $apiBook->assertCreated()
            ->assertJsonPath('data.total_pages', 400)
            ->assertJsonPath('data.current_page', 100)
            ->assertJsonPath('data.last_page', 100)
            ->assertJsonPath('data.progress', 0.25)
            ->assertJsonPath('data.current_session_progress', 0.25);

        $manualBook = $this->postJson('/api/library', [
            'title' => 'Laskar Pelangi',
            'author' => 'Andrea Hirata',
            'total_pages' => 200,
        ]);

        $manualBook->assertCreated()
            ->assertJsonPath('data.total_pages', 200)
            ->assertJsonPath('data.current_page', 0)
            ->assertJsonPath('data.last_page', 0)
            ->assertJsonPath('data.progress', 0)
            ->assertJsonPath('data.current_session_progress', 0);

        $manualId = $manualBook->json('data.id');

        $this->patchJson("/api/library/{$manualId}", [
            'last_page' => 50,
        ])->assertOk()
            ->assertJsonPath('data.current_page', 50)
            ->assertJsonPath('data.last_page', 50)
            ->assertJsonPath('data.progress', 0.25)
            ->assertJsonPath('data.current_session_progress', 0.25);

        $this->postJson('/api/library', [
            'title' => 'Too Far',
            'author' => 'Tester',
            'total_pages' => 100,
            'last_page' => 101,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['current_page']);

        $finishedBook = $this->postJson('/api/library', [
            'title' => 'Finished Book',
            'author' => 'Tester',
            'total_pages' => 150,
            'last_page' => 20,
            'status' => LibraryBook::STATUS_FINISHED,
        ]);

        $finishedBook->assertCreated()
            ->assertJsonPath('data.current_page', 150)
            ->assertJsonPath('data.last_page', 150)
            ->assertJsonPath('data.progress', 1)
            ->assertJsonPath('data.current_session_progress', 1);
    }
}
