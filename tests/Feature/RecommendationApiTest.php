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

        Schema::dropIfExists('buku');
        Schema::create('buku', function (Blueprint $table): void {
            $table->unsignedInteger('id_buku')->primary();
            $table->string('book_name');
            $table->string('author')->nullable();
            $table->string('genre')->nullable();
            $table->string('cover')->nullable();
            $table->text('synopsis')->nullable();
            $table->string('status_validasi')->default('valid');
        });

        Schema::dropIfExists('library');
        Schema::create('library', function (Blueprint $table): void {
            $table->increments('id_library');
            $table->unsignedBigInteger('id_user');
            $table->unsignedInteger('id_buku');
            $table->string('status_baca');
        });

        Schema::dropIfExists('review');
        Schema::create('review', function (Blueprint $table): void {
            $table->increments('id_review');
            $table->unsignedBigInteger('id_user');
            $table->unsignedInteger('id_buku');
            $table->unsignedTinyInteger('rating');
        });
    }

    private function buku(int $id, string $genre, string $status = 'valid'): array
    {
        return [
            'id_buku' => $id,
            'book_name' => 'Buku '.$id,
            'author' => 'Penulis '.$id,
            'genre' => $genre,
            'status_validasi' => $status,
        ];
    }

    public function test_unauthenticated_user_is_rejected(): void
    {
        $this->getJson('/api/recommendations')->assertStatus(401);
    }

    public function test_recommends_books_from_favorite_genre_and_skips_owned_or_unvalidated(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($user);

        DB::table('buku')->insert([
            $this->buku(1, 'Fantasi'),               // sudah dibaca user
            $this->buku(2, 'Fantasi'),               // kandidat utama
            $this->buku(3, 'Fantasi', 'menunggu'),   // belum divalidasi admin
            $this->buku(4, 'Sains'),                 // genre lain, hanya pengisi
            $this->buku(5, 'Fantasi'),               // sudah ada di library user
        ]);

        DB::table('library')->insert([
            ['id_user' => $user->id, 'id_buku' => 1, 'status_baca' => 'sudah'],
            ['id_user' => $user->id, 'id_buku' => 5, 'status_baca' => 'belum'],
            ['id_user' => $other->id, 'id_buku' => 4, 'status_baca' => 'sudah'],
        ]);

        $response = $this->getJson('/api/recommendations');

        $response->assertStatus(200)->assertJson(['success' => true]);

        $ids = collect($response->json('data'))->pluck('id_buku')->all();

        $this->assertEquals([2, 4], $ids);
    }

    public function test_new_user_gets_popular_valid_books(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $another = User::factory()->create();
        Sanctum::actingAs($user);

        DB::table('buku')->insert([
            $this->buku(1, 'Fantasi'),
            $this->buku(2, 'Sains'),
            $this->buku(3, 'Fantasi', 'menunggu'),
        ]);

        DB::table('library')->insert([
            ['id_user' => $other->id, 'id_buku' => 1, 'status_baca' => 'sudah'],
            ['id_user' => $another->id, 'id_buku' => 1, 'status_baca' => 'sudah'],
            ['id_user' => $other->id, 'id_buku' => 2, 'status_baca' => 'sudah'],
            ['id_user' => $other->id, 'id_buku' => 3, 'status_baca' => 'sudah'],
        ]);

        $response = $this->getJson('/api/recommendations');

        $response->assertStatus(200);

        $ids = collect($response->json('data'))->pluck('id_buku')->all();

        $this->assertEquals([1, 2], $ids);
    }

    public function test_high_rating_review_influences_favorite_genre(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($user);

        DB::table('buku')->insert([
            $this->buku(1, 'Fantasi'),  // ada di library user (belum), tapi dinilai 5
            $this->buku(2, 'Fantasi'),  // seharusnya direkomendasikan lebih dulu
            $this->buku(3, 'Sains'),    // lebih populer, tapi genre lain
        ]);

        DB::table('library')->insert([
            ['id_user' => $user->id, 'id_buku' => 1, 'status_baca' => 'belum'],
            ['id_user' => $other->id, 'id_buku' => 3, 'status_baca' => 'sudah'],
            ['id_user' => $other->id, 'id_buku' => 3, 'status_baca' => 'sudah'],
        ]);

        DB::table('review')->insert([
            ['id_user' => $user->id, 'id_buku' => 1, 'rating' => 5],
        ]);

        $response = $this->getJson('/api/recommendations');

        $response->assertStatus(200);

        $ids = collect($response->json('data'))->pluck('id_buku')->all();

        $this->assertEquals([2, 3], $ids);
    }
}