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
}
