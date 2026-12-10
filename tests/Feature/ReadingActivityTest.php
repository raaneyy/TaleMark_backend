<?php

namespace Tests\Feature;

use App\Models\LibraryBook;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReadingActivityTest extends TestCase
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
            $table->string('open_library_key')->nullable();
            $table->string('title');
            $table->string('author');
            $table->integer('total_pages')->default(0);
            $table->integer('current_page')->default(0);
            $table->string('status')->default(LibraryBook::STATUS_CURRENTLY_READING);
            $table->string('cover_url')->nullable();
            $table->string('cover_image_path')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('statistik_user');
        Schema::create('statistik_user', function (Blueprint $table): void {
            $table->increments('id_statistik_user');
            $table->unsignedBigInteger('id_user');
            $table->unsignedInteger('page_total')->default(0);
            $table->unsignedInteger('book_total')->default(0);
            $table->date('date');
        });

        Schema::dropIfExists('streak');
        Schema::create('streak', function (Blueprint $table): void {
            $table->increments('id_streak');
            $table->unsignedBigInteger('id_user');
            $table->unsignedInteger('longest_streak')->default(0);
            $table->unsignedInteger('current_streak')->default(0);
            $table->date('last_read_date')->nullable();
            $table->dateTime('update_at')->nullable();
        });
    }

    private function createLibraryBook(
        User $user,
        int $currentPage = 0,
        int $totalPages = 200,
        string $status = LibraryBook::STATUS_CURRENTLY_READING
    ): int {
        return DB::table('library_books')->insertGetId([
            'user_id' => $user->id,
            'title' => 'Laskar Pelangi',
            'author' => 'Andrea Hirata',
            'total_pages' => $totalPages,
            'current_page' => $currentPage,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_updating_current_page_from_10_to_30_adds_20_pages_and_sets_streak_to_1(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00'));

        $user = User::factory()->create();
        $bookId = $this->createLibraryBook($user, currentPage: 10, totalPages: 200);
        Sanctum::actingAs($user);

        $response = $this->putJson("/api/library-books/{$bookId}", [
            'current_page' => 30,
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('statistik_user', [
            'id_user' => $user->id,
            'page_total' => 20,
            'book_total' => 0,
            'date' => '2026-12-10',
        ]);

        $this->assertDatabaseHas('streak', [
            'id_user' => $user->id,
            'current_streak' => 1,
            'longest_streak' => 1,
            'last_read_date' => '2026-12-10',
        ]);
    }

    public function test_two_updates_on_same_day_accumulate_pages_in_one_row_and_keep_streak_1(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 09:00:00'));

        $user = User::factory()->create();
        $bookId = $this->createLibraryBook($user, currentPage: 10, totalPages: 200);
        Sanctum::actingAs($user);

        $this->putJson("/api/library-books/{$bookId}", ['current_page' => 30])->assertOk();

        $this->travelTo(Carbon::parse('2026-12-10 21:00:00'));

        $this->putJson("/api/library-books/{$bookId}", ['current_page' => 55])->assertOk();

        $this->assertSame(
            1,
            DB::table('statistik_user')->where('id_user', $user->id)->count()
        );

        $this->assertDatabaseHas('statistik_user', [
            'id_user' => $user->id,
            'page_total' => 45,
            'book_total' => 0,
            'date' => '2026-12-10',
        ]);

        $this->assertDatabaseHas('streak', [
            'id_user' => $user->id,
            'current_streak' => 1,
            'longest_streak' => 1,
            'last_read_date' => '2026-12-10',
        ]);
    }

    public function test_update_on_next_day_increments_current_streak_and_longest_streak_to_2(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00'));

        $user = User::factory()->create();
        $bookId = $this->createLibraryBook($user, currentPage: 0, totalPages: 200);
        Sanctum::actingAs($user);

        $this->putJson("/api/library-books/{$bookId}", ['current_page' => 15])->assertOk();

        $this->travelTo(Carbon::parse('2026-12-11 08:30:00'));

        $this->putJson("/api/library-books/{$bookId}", ['current_page' => 40])->assertOk();

        $this->assertDatabaseHas('streak', [
            'id_user' => $user->id,
            'current_streak' => 2,
            'longest_streak' => 2,
            'last_read_date' => '2026-12-11',
        ]);
    }

    public function test_update_after_skipping_a_full_day_resets_current_streak_to_1_but_keeps_longest_streak(): void
    {
        $user = User::factory()->create();
        $bookId = $this->createLibraryBook($user, currentPage: 0, totalPages: 300);
        Sanctum::actingAs($user);

        $this->travelTo(Carbon::parse('2026-12-08 10:00:00'));
        $this->putJson("/api/library-books/{$bookId}", ['current_page' => 20])->assertOk();

        $this->travelTo(Carbon::parse('2026-12-09 10:00:00'));
        $this->putJson("/api/library-books/{$bookId}", ['current_page' => 40])->assertOk();

        // Lewati 2026-12-10 penuh, baca lagi pada 2026-12-11
        $this->travelTo(Carbon::parse('2026-12-11 10:00:00'));
        $this->putJson("/api/library-books/{$bookId}", ['current_page' => 60])->assertOk();

        $this->assertDatabaseHas('streak', [
            'id_user' => $user->id,
            'current_streak' => 1,
            'longest_streak' => 2,
            'last_read_date' => '2026-12-11',
        ]);
    }

    public function test_changing_status_to_finished_increments_book_total_once_only(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 14:00:00'));

        $user = User::factory()->create();
        $bookId = $this->createLibraryBook(
            $user,
            currentPage: 80,
            totalPages: 100,
            status: LibraryBook::STATUS_CURRENTLY_READING
        );
        Sanctum::actingAs($user);

        $this->putJson("/api/library-books/{$bookId}", [
            'status' => LibraryBook::STATUS_FINISHED,
        ])->assertOk();

        $this->assertDatabaseHas('statistik_user', [
            'id_user' => $user->id,
            'page_total' => 20,
            'book_total' => 1,
            'date' => '2026-12-10',
        ]);

        // Update berikutnya dengan status tetap Sudah Selesai tidak menambah book_total
        $this->putJson("/api/library-books/{$bookId}", [
            'status' => LibraryBook::STATUS_FINISHED,
            'title' => 'Laskar Pelangi (Edisi Revisi)',
        ])->assertOk();

        $this->assertDatabaseHas('statistik_user', [
            'id_user' => $user->id,
            'page_total' => 20,
            'book_total' => 1,
            'date' => '2026-12-10',
        ]);
    }

    public function test_decreasing_current_page_does_not_record_anything(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 14:00:00'));

        $user = User::factory()->create();
        $bookId = $this->createLibraryBook($user, currentPage: 50, totalPages: 200);
        Sanctum::actingAs($user);

        $this->putJson("/api/library-books/{$bookId}", [
            'current_page' => 20,
        ])->assertOk();

        $this->assertDatabaseCount('statistik_user', 0);
        $this->assertDatabaseCount('streak', 0);
    }

    public function test_update_without_page_or_status_change_does_not_create_statistik_user_row(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 14:00:00'));

        $user = User::factory()->create();
        $bookId = $this->createLibraryBook($user, currentPage: 10, totalPages: 200);
        Sanctum::actingAs($user);

        $this->putJson("/api/library-books/{$bookId}", [
            'title' => 'Judul Diperbarui',
        ])->assertOk();

        $this->assertDatabaseCount('statistik_user', 0);
        $this->assertDatabaseCount('streak', 0);
    }

    public function test_other_users_data_is_not_affected(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 14:00:00'));

        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $bookId = $this->createLibraryBook($user, currentPage: 0, totalPages: 200);

        DB::table('statistik_user')->insert([
            'id_user' => $otherUser->id,
            'page_total' => 75,
            'book_total' => 3,
            'date' => '2026-12-10',
        ]);

        DB::table('streak')->insert([
            'id_user' => $otherUser->id,
            'current_streak' => 4,
            'longest_streak' => 9,
            'last_read_date' => '2026-12-09',
            'update_at' => '2026-12-09 20:00:00',
        ]);

        Sanctum::actingAs($user);

        $this->putJson("/api/library-books/{$bookId}", [
            'current_page' => 25,
        ])->assertOk();

        $this->assertDatabaseHas('statistik_user', [
            'id_user' => $otherUser->id,
            'page_total' => 75,
            'book_total' => 3,
            'date' => '2026-12-10',
        ]);

        $this->assertDatabaseHas('streak', [
            'id_user' => $otherUser->id,
            'current_streak' => 4,
            'longest_streak' => 9,
            'last_read_date' => '2026-12-09',
        ]);
    }

    public function test_recorded_pages_do_not_exceed_total_pages(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 14:00:00'));

        $user = User::factory()->create();
        $bookId = $this->createLibraryBook($user, currentPage: 0, totalPages: 80);
        Sanctum::actingAs($user);

        // Permintaan melebihi total_pages ditolak validasi dan tidak mencatat statistik
        $this->putJson("/api/library-books/{$bookId}", [
            'current_page' => 120,
        ])->assertStatus(422);

        $this->assertDatabaseCount('statistik_user', 0);

        // Menandai selesai membatasi halaman yang dicatat maksimal sebesar total_pages (80)
        $this->putJson("/api/library-books/{$bookId}", [
            'status' => LibraryBook::STATUS_FINISHED,
        ])->assertOk();

        $this->assertDatabaseHas('statistik_user', [
            'id_user' => $user->id,
            'page_total' => 80,
            'book_total' => 1,
            'date' => '2026-12-10',
        ]);
    }
}
