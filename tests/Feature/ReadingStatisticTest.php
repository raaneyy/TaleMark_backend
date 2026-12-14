<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReadingStatisticTest extends TestCase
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
        });

        Schema::dropIfExists('streak');
        Schema::create('streak', function (Blueprint $table): void {
            $table->increments('id_streak');
            $table->unsignedBigInteger('id_user');
            $table->integer('longest_streak')->default(0);
            $table->integer('current_streak')->default(0);
            $table->date('last_read_date')->nullable();
            $table->timestamp('update_at')->nullable();
        });

        Schema::dropIfExists('statistik_user');
        Schema::create('statistik_user', function (Blueprint $table): void {
            $table->increments('id_statistik_user');
            $table->unsignedBigInteger('id_user');
            $table->integer('page_total')->default(0);
            $table->integer('book_total')->default(0);
            $table->date('date');
        });

        Schema::dropIfExists('review');
        Schema::create('review', function (Blueprint $table): void {
            $table->increments('id_review');
            $table->unsignedBigInteger('id_user');
            $table->unsignedInteger('id_buku');
            $table->unsignedTinyInteger('rating');
            $table->text('review')->nullable();
            $table->dateTime('created_at')->nullable();
        });
    }

    public function test_unauthenticated_user_without_token_is_rejected(): void
    {
        $response = $this->getJson('/api/reading-statistics');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_retrieve_reading_statistics(): void
    {
        $this->travelTo(Carbon::parse('2026-12-05 12:00:00'));

        $user = User::factory()->create([
            'name' => 'Test Reader',
            'email' => 'reader@talemark.com',
        ]);

        $otherUser = User::factory()->create([
            'name' => 'Other Reader',
            'email' => 'other@talemark.com',
        ]);

        Sanctum::actingAs($user);

        DB::table('statistik_user')->insert([
            // Dalam rentang 7 hari terakhir (2026-11-29..2026-12-05), bulan November
            [
                'id_user' => $user->id,
                'page_total' => 50,
                'book_total' => 1,
                'date' => '2026-11-30',
            ],
            // Dalam rentang 7 hari terakhir & bulan Desember
            [
                'id_user' => $user->id,
                'page_total' => 90,
                'book_total' => 1,
                'date' => '2026-12-03',
            ],
            // Dalam rentang 7 hari terakhir & Desember, page_total = 0 (tidak aktif di days_this_week)
            [
                'id_user' => $user->id,
                'page_total' => 0,
                'book_total' => 0,
                'date' => '2026-12-05',
            ],
            // Di luar 7 hari terakhir, masih bulan Desember
            [
                'id_user' => $user->id,
                'page_total' => 30,
                'book_total' => 1,
                'date' => '2026-12-01',
            ],
            // Data lama (Oktober) -> masuk all_time saja
            [
                'id_user' => $user->id,
                'page_total' => 200,
                'book_total' => 2,
                'date' => '2026-10-15',
            ],
            // Milik user lain -> tidak boleh ikut terhitung
            [
                'id_user' => $otherUser->id,
                'page_total' => 999,
                'book_total' => 9,
                'date' => '2026-12-04',
            ],
        ]);

        // Catatan: 2026-12-01 juga masuk rentang 7 hari terakhir (2026-11-29..2026-12-05).
        // Jadi 7 hari terakhir = 50 + 30 + 90 + 0 = 170 halaman, 3 buku.
        // Bulan Desember = 30 + 90 + 0 = 120 halaman, 2 buku.
        // All-time = 50 + 30 + 90 + 0 + 200 = 370 halaman, 5 buku.

        DB::table('streak')->insert([
            [
                'id_user' => $user->id,
                'current_streak' => 5,
                'longest_streak' => 12,
                'last_read_date' => '2026-12-04',
                'update_at' => '2026-12-03 20:00:00',
            ],
            [
                'id_user' => $otherUser->id,
                'current_streak' => 99,
                'longest_streak' => 99,
                'last_read_date' => '2026-12-05',
                'update_at' => '2026-12-05 20:00:00',
            ],
        ]);

        DB::table('library_books')->insert([
            ['user_id' => $user->id, 'title' => 'Buku 1', 'author' => 'Penulis 1', 'status' => 'Sedang Dibaca'],
            ['user_id' => $user->id, 'title' => 'Buku 2', 'author' => 'Penulis 2', 'status' => 'Sedang Dibaca'],
            ['user_id' => $user->id, 'title' => 'Buku 3', 'author' => 'Penulis 3', 'status' => 'Sudah Selesai'],
            ['user_id' => $user->id, 'title' => 'Buku 4', 'author' => 'Penulis 4', 'status' => 'Akan Dibaca (TBR)'],
            ['user_id' => $otherUser->id, 'title' => 'Buku 5', 'author' => 'Penulis 5', 'status' => 'Sedang Dibaca'],
        ]);

        $response = $this->getJson('/api/reading-statistics');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => 'Test Reader',
                        'email' => 'reader@talemark.com',
                    ],
                    'weekly' => [
                        'label' => 'Minggu Ini',
                        'start_date' => '2026-11-29',
                        'end_date' => '2026-12-05',
                        'completed_books' => 3,
                        'total_pages_read' => 170,
                        'average_pages_per_day' => round(170 / 7, 1),
                    ],
                    'monthly' => [
                        'label' => 'Bulan Ini',
                        'start_date' => '2026-12-01',
                        'end_date' => '2026-12-31',
                        'completed_books' => 2,
                        'total_pages_read' => 120,
                        'average_pages_per_day' => round(120 / 31, 1),
                    ],
                    'streak' => [
                        'current_streak' => 5,
                        'longest_streak' => 12,
                        'last_read_date' => '2026-12-04',
                    ],
                    'all_time' => [
                        'total_completed_books' => 5,
                        'total_pages_read' => 370,
                        'currently_reading_books' => 2,
                        'books_by_status' => [
                            'Sedang Dibaca' => 2,
                            'Sudah Selesai' => 1,
                            'Akan Dibaca (TBR)' => 1,
                        ],
                    ],
                ],
            ]);

        $daysThisWeek = $response->json('data.streak.days_this_week');
        $this->assertCount(7, $daysThisWeek);

        $activeMap = collect($daysThisWeek)->pluck('active', 'full_date')->all();
        $this->assertSame([
            '2026-11-29' => false,
            '2026-11-30' => true,
            '2026-12-01' => true,
            '2026-12-02' => false,
            '2026-12-03' => true,
            '2026-12-04' => false,
            '2026-12-05' => false,
        ], $activeMap);
    }

    public function test_empty_data_returns_zeros_without_error(): void
    {
        $this->travelTo(Carbon::parse('2026-12-05 12:00:00'));

        $user = User::factory()->create([
            'name' => 'New Reader',
            'email' => 'new@talemark.com',
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/reading-statistics');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'streak' => [
                        'current_streak' => 0,
                        'longest_streak' => 0,
                        'last_read_date' => null,
                    ],
                    'weekly' => [
                        'completed_books' => 0,
                        'total_pages_read' => 0,
                        'average_pages_per_day' => 0,
                    ],
                    'monthly' => [
                        'completed_books' => 0,
                        'total_pages_read' => 0,
                        'average_pages_per_day' => 0,
                    ],
                    'all_time' => [
                        'total_completed_books' => 0,
                        'total_pages_read' => 0,
                        'currently_reading_books' => 0,
                        'books_by_status' => [],
                    ],
                ],
            ]);

        $daysThisWeek = $response->json('data.streak.days_this_week');
        $this->assertCount(7, $daysThisWeek);
        foreach ($daysThisWeek as $day) {
            $this->assertFalse($day['active']);
        }
    }

    public function test_user_id_query_parameter_cannot_be_used_without_token_or_to_impersonate(): void
    {
        $user = User::factory()->create([
            'name' => 'Authenticated Reader',
            'email' => 'auth@talemark.com',
        ]);

        $targetUser = User::factory()->create([
            'name' => 'Target Reader',
            'email' => 'target@talemark.com',
        ]);

        DB::table('statistik_user')->insert([
            'id_user' => $targetUser->id,
            'page_total' => 150,
            'book_total' => 2,
            'date' => Carbon::now()->toDateString(),
        ]);

        $unauthResponse = $this->getJson('/api/reading-statistics?user_id='.$targetUser->id);
        $unauthResponse->assertStatus(401);

        Sanctum::actingAs($user);
        $authResponse = $this->getJson('/api/reading-statistics?user_id='.$targetUser->id);
        $authResponse->assertStatus(200)
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.all_time.total_pages_read', 0);
    }

    public function test_genre_preferences_count_sort_ignore_placeholders_and_group_lainnya(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        DB::table('library_books')->insert([
            // Duplikat 'Fantasi' dan 'Buku' + kosong di satu buku: Fantasi dihitung 1x
            [
                'user_id' => $user->id,
                'title' => 'Buku 1',
                'author' => 'Penulis 1',
                'genres' => json_encode(['Buku', 'fantasi', 'FANTASI', '', '   ']),
                'status' => 'Sedang Dibaca',
            ],
            [
                'user_id' => $user->id,
                'title' => 'Buku 2',
                'author' => 'Penulis 2',
                'genres' => json_encode(['Fantasi', 'Misteri']),
                'status' => 'Sudah Selesai',
            ],
            [
                'user_id' => $user->id,
                'title' => 'Buku 3',
                'author' => 'Penulis 3',
                'genres' => json_encode(['misteri', 'drama']),
                'status' => 'Sudah Selesai',
            ],
            [
                'user_id' => $user->id,
                'title' => 'Buku 4',
                'author' => 'Penulis 4',
                'genres' => json_encode(['self improvement', 'sejarah']),
                'status' => 'Akan Dibaca (TBR)',
            ],
            // Null & JSON rusak tidak menyebabkan error
            [
                'user_id' => $user->id,
                'title' => 'Buku 5',
                'author' => 'Penulis 5',
                'genres' => null,
                'status' => 'Akan Dibaca (TBR)',
            ],
            [
                'user_id' => $user->id,
                'title' => 'Buku 6',
                'author' => 'Penulis 6',
                'genres' => '{json-rusak',
                'status' => 'Akan Dibaca (TBR)',
            ],
            // Data user lain tidak boleh ikut dihitung
            [
                'user_id' => $otherUser->id,
                'title' => 'Buku User Lain',
                'author' => 'Penulis Lain',
                'genres' => json_encode(['Horor', 'Horor', 'Fantasi']),
                'status' => 'Sedang Dibaca',
            ],
        ]);

        // Kemunculan valid user:
        // fantasi: 2, misteri: 2, drama: 1, sejarah: 1, self improvement: 1 -> total = 7
        // Top 3 (jumlah desc, nama asc): Fantasi (2), Misteri (2), Drama (1)
        // Sisa (sejarah: 1 + self improvement: 1) -> Lainnya (2)
        // Persen mentah: 2/7=29, 2/7=29, 1/7=14, 2/7=29 -> jumlah 101 -> -1 ke item terbesar (Fantasi) -> 28, 29, 14, 29
        $response = $this->getJson('/api/reading-statistics');

        $response->assertStatus(200)
            ->assertJsonPath('data.genre_preferences', [
                ['name' => 'Fantasi', 'books' => 2, 'percent' => 28],
                ['name' => 'Misteri', 'books' => 2, 'percent' => 29],
                ['name' => 'Drama', 'books' => 1, 'percent' => 14],
                ['name' => 'Lainnya', 'books' => 2, 'percent' => 29],
            ]);

        $preferences = $response->json('data.genre_preferences');
        $this->assertSame(100, array_sum(array_column($preferences, 'percent')));
    }

    public function test_genre_preferences_returns_empty_for_new_user_or_only_placeholder_genres(): void
    {
        $newUser = User::factory()->create();
        Sanctum::actingAs($newUser);

        $this->getJson('/api/reading-statistics')
            ->assertStatus(200)
            ->assertJsonPath('data.genre_preferences', []);

        $placeholderUser = User::factory()->create();
        DB::table('library_books')->insert([
            [
                'user_id' => $placeholderUser->id,
                'title' => 'Buku Placeholder',
                'author' => 'Penulis',
                'genres' => json_encode(['Buku', 'buku', '', '  ']),
                'status' => 'Sedang Dibaca',
            ],
            [
                'user_id' => $placeholderUser->id,
                'title' => 'Buku Tanpa Genre',
                'author' => 'Penulis',
                'genres' => null,
                'status' => 'Akan Dibaca (TBR)',
            ],
            [
                'user_id' => $placeholderUser->id,
                'title' => 'Buku Json Rusak',
                'author' => 'Penulis',
                'genres' => '[invalid',
                'status' => 'Sudah Selesai',
            ],
        ]);

        Sanctum::actingAs($placeholderUser);

        $this->getJson('/api/reading-statistics')
            ->assertStatus(200)
            ->assertJsonPath('data.genre_preferences', []);
    }

    public function test_yearly_summary_counts_current_year_only_and_returns_zero_when_empty(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 10:00:00'));

        $emptyUser = User::factory()->create();
        Sanctum::actingAs($emptyUser);

        $this->getJson('/api/reading-statistics')
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'yearly' => [
                        'label' => 'Tahun Ini',
                        'year' => 2026,
                        'start_date' => '2026-01-01',
                        'end_date' => '2026-12-31',
                        'completed_books' => 0,
                        'total_pages_read' => 0,
                        'average_pages_per_day' => 0,
                    ],
                ],
            ]);

        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        DB::table('statistik_user')->insert([
            // Tahun lalu -> tidak masuk yearly, tetap masuk all_time
            [
                'id_user' => $user->id,
                'page_total' => 500,
                'book_total' => 4,
                'date' => '2025-12-31',
            ],
            // Awal tahun berjalan
            [
                'id_user' => $user->id,
                'page_total' => 120,
                'book_total' => 1,
                'date' => '2026-01-10',
            ],
            // Akhir tahun berjalan
            [
                'id_user' => $user->id,
                'page_total' => 245,
                'book_total' => 2,
                'date' => '2026-12-11',
            ],
            // User lain
            [
                'id_user' => $otherUser->id,
                'page_total' => 999,
                'book_total' => 10,
                'date' => '2026-06-01',
            ],
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/reading-statistics');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'yearly' => [
                        'label' => 'Tahun Ini',
                        'year' => 2026,
                        'start_date' => '2026-01-01',
                        'end_date' => '2026-12-31',
                        'completed_books' => 3,
                        'total_pages_read' => 365,
                        'average_pages_per_day' => 1.0,
                    ],
                    'all_time' => [
                        'total_completed_books' => 7,
                        'total_pages_read' => 865,
                    ],
                ],
            ]);
    }

    public function test_book_reviews_counts_per_period_and_isolates_user(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 12:00:00'));

        $emptyUser = User::factory()->create();
        Sanctum::actingAs($emptyUser);

        $this->getJson('/api/reading-statistics')
            ->assertStatus(200)
            ->assertJsonPath('data.weekly.book_reviews', 0)
            ->assertJsonPath('data.monthly.book_reviews', 0)
            ->assertJsonPath('data.yearly.book_reviews', 0)
            ->assertJsonPath('data.all_time.book_reviews', 0);

        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        DB::table('review')->insert([
            // Dalam 7 hari terakhir (2026-12-05..2026-12-11), bulan Desember, tahun 2026
            [
                'id_user' => $user->id,
                'id_buku' => 1,
                'rating' => 5,
                'review' => 'Bagus sekali',
                'created_at' => '2026-12-11 09:00:00',
            ],
            [
                'id_user' => $user->id,
                'id_buku' => 2,
                'rating' => 4,
                'review' => 'Menarik',
                'created_at' => '2026-12-05 23:59:59',
            ],
            // Bulan Desember & tahun 2026, di luar 7 hari terakhir
            [
                'id_user' => $user->id,
                'id_buku' => 3,
                'rating' => 4,
                'review' => null,
                'created_at' => '2026-12-02 10:00:00',
            ],
            // Tahun 2026, di luar Desember
            [
                'id_user' => $user->id,
                'id_buku' => 4,
                'rating' => 3,
                'review' => 'Cukup baik',
                'created_at' => '2026-05-15 10:00:00',
            ],
            // Tahun sebelumnya -> hanya masuk all_time
            [
                'id_user' => $user->id,
                'id_buku' => 5,
                'rating' => 5,
                'review' => 'Klasik',
                'created_at' => '2025-11-20 10:00:00',
            ],
            // Milik user lain -> tidak boleh ikut terhitung
            [
                'id_user' => $otherUser->id,
                'id_buku' => 1,
                'rating' => 5,
                'review' => 'Review user lain',
                'created_at' => '2026-12-11 10:00:00',
            ],
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/reading-statistics')
            ->assertStatus(200)
            ->assertJsonPath('data.weekly.book_reviews', 2)
            ->assertJsonPath('data.monthly.book_reviews', 3)
            ->assertJsonPath('data.yearly.book_reviews', 4)
            ->assertJsonPath('data.all_time.book_reviews', 5);
    }
}
