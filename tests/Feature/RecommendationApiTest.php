<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RecommendationApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate', [
            '--path' => 'database/migrations/0001_01_01_000000_create_users_table.php',
        ]);

        Schema::dropIfExists('library_books');
        Schema::create('library_books', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedBigInteger('user_id');
            $table->string('title');
            $table->string('author');
            $table->json('genres')->nullable();
            $table->string('status');
            $table->text('description')->nullable();
            $table->string('cover_url')->nullable();
        });
    }

    /**
     * @param  array<int, string>|string|null  $genres
     * @return array<string, mixed>
     */
    private function libraryBook(
        int $userId,
        string $title,
        string $author,
        array|string|null $genres = null,
        string $status = 'Sedang Dibaca',
        ?string $description = null,
        ?string $coverUrl = null
    ): array {
        return [
            'user_id' => $userId,
            'title' => $title,
            'author' => $author,
            'genres' => is_array($genres) ? json_encode($genres) : $genres,
            'status' => $status,
            'description' => $description,
            'cover_url' => $coverUrl,
        ];
    }

    public function test_unauthenticated_user_is_rejected(): void
    {
        $this->getJson('/api/recommendations')->assertStatus(401);
    }

    public function test_books_already_owned_by_user_are_excluded(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($user);

        DB::table('library_books')->insert([
            $this->libraryBook($user->id, 'Laskar Pelangi', 'Andrea Hirata', ['Drama'], 'Sudah Selesai'),
            $this->libraryBook($other->id, '  laskar pelangi ', ' ANDREA HIRATA ', ['Drama'], 'Sudah Selesai'),
            $this->libraryBook($other->id, 'Sang Pemimpi', 'Andrea Hirata', ['Drama'], 'Sedang Dibaca'),
        ]);

        $response = $this->getJson('/api/recommendations');

        $response->assertStatus(200)->assertJson(['success' => true]);

        $titles = collect($response->json('data'))->pluck('book_name')->all();

        $this->assertSame(['Sang Pemimpi'], $titles);
    }

    public function test_books_by_same_author_as_user_library_rank_highest(): void
    {
        $user = User::factory()->create();
        $otherA = User::factory()->create();
        $otherB = User::factory()->create();
        Sanctum::actingAs($user);

        DB::table('library_books')->insert([
            $this->libraryBook($user->id, 'Bumi', 'Tere Liye', ['Fantasi'], 'Sudah Selesai'),
            // Buku populer dari penulis berbeda (+0 author, +0 genre)
            $this->libraryBook($otherA->id, 'Atomic Habits', 'James Clear', ['Self Improvement']),
            $this->libraryBook($otherB->id, 'Atomic Habits', 'James Clear', ['Self Improvement']),
            // Buku dengan penulis yang sama (+3 author)
            $this->libraryBook($otherA->id, 'Bulan', 'tere liye ', ['Misteri']),
        ]);

        $response = $this->getJson('/api/recommendations');

        $response->assertStatus(200);

        $titles = collect($response->json('data'))->pluck('book_name')->all();

        $this->assertSame(['Bulan', 'Atomic Habits'], $titles);
    }

    public function test_new_user_without_books_gets_most_popular_books(): void
    {
        $user = User::factory()->create();
        $otherA = User::factory()->create();
        $otherB = User::factory()->create();
        Sanctum::actingAs($user);

        DB::table('library_books')->insert([
            $this->libraryBook($otherA->id, 'Filosofi Teras', 'Henry Manampiring'),
            $this->libraryBook($otherA->id, 'Laut Bercerita', 'Leila S. Chudori'),
            $this->libraryBook($otherB->id, 'Laut Bercerita', 'Leila S. Chudori'),
        ]);

        $response = $this->getJson('/api/recommendations');

        $response->assertStatus(200);

        $titles = collect($response->json('data'))->pluck('book_name')->all();

        $this->assertSame(['Laut Bercerita', 'Filosofi Teras'], $titles);
    }

    public function test_same_book_from_two_users_is_merged_once_with_popularity_two(): void
    {
        $user = User::factory()->create();
        $otherA = User::factory()->create();
        $otherB = User::factory()->create();
        Sanctum::actingAs($user);

        DB::table('library_books')->insert([
            $this->libraryBook($otherA->id, 'Dune', 'Frank Herbert', ['Sci-Fi']),
            $this->libraryBook($otherB->id, '  dune ', 'frank herbert ', ['Sci-Fi']),
        ]);

        $response = $this->getJson('/api/recommendations');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.book_name', 'Dune')
            ->assertJsonPath('data.0.popularitas', 2);
    }

    public function test_placeholder_genre_buku_and_invalid_json_do_not_affect_score(): void
    {
        $user = User::factory()->create();
        $otherA = User::factory()->create();
        $otherB = User::factory()->create();
        Sanctum::actingAs($user);

        DB::table('library_books')->insert([
            $this->libraryBook($user->id, 'Buku User', 'Penulis User', ['Buku', 'Fantasi']),
            // Hanya cocok placeholder "Buku" dan punya popularitas 2 -> skor tetap 0
            $this->libraryBook($otherA->id, 'Buku Placeholder', 'Penulis Lain', ['Buku']),
            $this->libraryBook($otherB->id, 'Buku Placeholder', 'Penulis Lain', ['buku']),
            // JSON rusak -> tidak error, skor 0
            $this->libraryBook($otherA->id, 'Buku Json Rusak', 'Penulis Lain', '{rusak'),
            // Cocok genre asli "fantasi" (+2) walau popularitas 1
            $this->libraryBook($otherA->id, 'Buku Fantasi', 'Penulis Lain 2', ['Buku', 'fantasi']),
        ]);

        $response = $this->getJson('/api/recommendations');

        $response->assertStatus(200);

        $data = collect($response->json('data'));

        $this->assertSame(
            ['Buku Fantasi', 'Buku Placeholder', 'Buku Json Rusak'],
            $data->pluck('book_name')->all()
        );
        $this->assertSame('fantasi', $data->firstWhere('book_name', 'Buku Fantasi')['genre']);
        $this->assertSame('', $data->firstWhere('book_name', 'Buku Placeholder')['genre']);
        $this->assertSame('', $data->firstWhere('book_name', 'Buku Json Rusak')['genre']);
    }

    public function test_response_item_structure_matches_expected_fields(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($user);

        $id = DB::table('library_books')->insertGetId($this->libraryBook(
            $other->id,
            'Pulang',
            'Leila S. Chudori',
            ['Buku', 'Sejarah'],
            'Sudah Selesai',
            'Kisah eksil politik Indonesia.',
            'https://example.com/pulang.jpg'
        ));

        $response = $this->getJson('/api/recommendations');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    [
                        'id_buku' => $id,
                        'book_name' => 'Pulang',
                        'author' => 'Leila S. Chudori',
                        'genre' => 'Sejarah',
                        'cover' => 'https://example.com/pulang.jpg',
                        'synopsis' => 'Kisah eksil politik Indonesia.',
                        'popularitas' => 1,
                    ],
                ],
            ]);

        $this->assertSame(
            ['id_buku', 'book_name', 'author', 'genre', 'cover', 'synopsis', 'popularitas'],
            array_keys($response->json('data.0'))
        );
    }
}
