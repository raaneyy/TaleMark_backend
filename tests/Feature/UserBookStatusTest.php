<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\User;
use App\Models\UserBook;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class UserBookStatusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('user_books');
        Schema::dropIfExists('buku');
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');

        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
        (require database_path('migrations/2026_10_30_082711_create_personal_access_tokens_table.php'))->up();
        (require database_path('migrations/2026_12_07_100000_add_status_akun_to_users_table.php'))->up();

        Schema::create('user', function (Blueprint $table) {
            $table->increments('id_user');
            $table->string('name', 100);
            $table->string('password');
            $table->string('email', 150);
            $table->string('status_akun')->default('aktif');
        });

        (require database_path('migrations/2026_12_01_000001_lengkapi_kolom_tabel_buku.php'))->up();
        (require database_path('migrations/2026_12_02_000001_lengkapi_tabel_user_books.php'))->up();
    }

    public function test_pengguna_belum_login_tidak_dapat_mengubah_status_bacaan(): void
    {
        $buku = $this->createValidBook();

        $this->putJson("/api/user/books/{$buku->id_buku}/status", [
            'status' => 'Mau Dibaca',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_pengguna_dapat_mengubah_status_bacaan_secara_berurutan_tanpa_duplikat(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('talemark-mobile')->plainTextToken;
        $buku = $this->createValidBook(['page' => 320]);

        // 1. Mau Dibaca -> 201 Created
        $res1 = $this->withToken($token)
            ->putJson("/api/user/books/{$buku->id_buku}/status", [
                'status' => 'Mau Dibaca',
            ]);

        $res1->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', UserBook::STATUS_MAU_DIBACA)
            ->assertJsonPath('data.status_label', 'Mau Dibaca');

        $this->assertDatabaseHas('user_books', [
            'user_id' => $user->id,
            'book_id' => $buku->id_buku,
            'status' => UserBook::STATUS_MAU_DIBACA,
        ]);

        // 2. Sedang Dibaca -> 200 OK (memperbarui record yang sama)
        $res2 = $this->withToken($token)
            ->putJson("/api/user/books/{$buku->id_buku}/status", [
                'status' => 'Sedang Dibaca',
                'current_page' => 125,
            ]);

        $res2->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', UserBook::STATUS_SEDANG_DIBACA)
            ->assertJsonPath('data.status_label', 'Sedang Dibaca')
            ->assertJsonPath('data.current_page', 125);

        // 3. Sudah Dibaca -> 200 OK
        $res3 = $this->withToken($token)
            ->putJson("/api/user/books/{$buku->id_buku}/status", [
                'status' => 'Sudah Dibaca',
            ]);

        $res3->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', UserBook::STATUS_SUDAH_DIBACA)
            ->assertJsonPath('data.status_label', 'Sudah Dibaca')
            ->assertJsonPath('data.current_page', 320);

        $this->assertSame(1, UserBook::where('user_id', $user->id)->where('book_id', $buku->id_buku)->count());

        // 4. Mengambil ulang daftar buku pengguna (simulasi aplikasi dibuka kembali)
        $listRes = $this->withToken($token)->getJson('/api/user/books');
        $listRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.book_id', $buku->id_buku)
            ->assertJsonPath('data.0.status', UserBook::STATUS_SUDAH_DIBACA);
    }

    public function test_progres_sesi_mengembalikan_halaman_terakhir_dan_rasio_bacaan(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('talemark-mobile')->plainTextToken;
        $buku = $this->createValidBook(['page' => 80]);

        $response = $this->withToken($token)
            ->putJson("/api/user/books/{$buku->id_buku}/status", [
                'status' => UserBook::STATUS_SEDANG_DIBACA,
                'current_page' => 20,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.current_page', 20)
            ->assertJsonPath('data.last_page', 20)
            ->assertJsonPath('data.total_pages', 80)
            ->assertJsonPath('data.current_session_progress', 0.25);

        $this->assertDatabaseHas('user_books', [
            'user_id' => $user->id,
            'book_id' => $buku->id_buku,
            'current_page' => 20,
            'total_pages' => 80,
        ]);
    }

    public function test_halaman_terakhir_tidak_boleh_melebihi_total_halaman_buku(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('talemark-mobile')->plainTextToken;
        $buku = $this->createValidBook(['page' => 80]);

        $response = $this->withToken($token)
            ->putJson("/api/user/books/{$buku->id_buku}/status", [
                'status' => UserBook::STATUS_SEDANG_DIBACA,
                'current_page' => 81,
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['current_page'])
            ->assertJsonPath(
                'errors.current_page.0',
                'Halaman saat ini tidak boleh melebihi total halaman buku.',
            );

        $this->assertDatabaseCount('user_books', 0);
    }

    public function test_status_selesai_menetapkan_halaman_terakhir_dan_progres_penuh(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('talemark-mobile')->plainTextToken;
        $buku = $this->createValidBook(['page' => 80]);

        $response = $this->withToken($token)
            ->putJson("/api/user/books/{$buku->id_buku}/status", [
                'status' => UserBook::STATUS_SUDAH_DIBACA,
                'current_page' => 20,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.current_page', 80)
            ->assertJsonPath('data.last_page', 80)
            ->assertJsonPath('data.current_session_progress', 1);

        $this->assertDatabaseHas('user_books', [
            'user_id' => $user->id,
            'book_id' => $buku->id_buku,
            'current_page' => 80,
            'total_pages' => 80,
        ]);
    }

    #[TestWith(['currently read', UserBook::STATUS_SEDANG_DIBACA])]
    #[TestWith(['read', UserBook::STATUS_SUDAH_DIBACA])]
    #[TestWith(['want to read', UserBook::STATUS_MAU_DIBACA])]
    public function test_status_bahasa_inggris_dinormalisasi_dan_total_halaman_ditampilkan(
        string $inputStatus,
        string $expectedStatus,
    ): void {
        $user = User::factory()->create();
        $token = $user->createToken('talemark-mobile')->plainTextToken;
        $buku = $this->createValidBook(['page' => 320]);

        $response = $this->withToken($token)
            ->putJson("/api/user/books/{$buku->id_buku}/status", [
                'status' => $inputStatus,
                'current_page' => 125,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', $expectedStatus)
            ->assertJsonPath('data.total_pages', 320)
            ->assertJsonPath('data.book.total_pages', 320)
            ->assertJsonPath('data.book.page', 320)
            ->assertJsonPath('data.book.halaman', 320);

        $this->withToken($token)
            ->getJson('/api/user/books?'.http_build_query(['status' => $inputStatus]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', $expectedStatus);
    }

    public function test_status_pengguna_berbeda_terisolasi_dan_tidak_saling_memengaruhi(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $buku = $this->createValidBook();

        $this->withToken($userA->createToken('talemark-mobile')->plainTextToken)
            ->putJson("/api/user/books/{$buku->id_buku}/status", ['status' => 'Sudah Dibaca'])
            ->assertCreated();

        $this->app['auth']->forgetGuards();

        $this->withToken($userB->createToken('talemark-mobile')->plainTextToken)
            ->putJson("/api/user/books/{$buku->id_buku}/status", ['status' => 'Mau Dibaca'])
            ->assertCreated();

        $this->assertDatabaseHas('user_books', [
            'user_id' => $userA->id,
            'book_id' => $buku->id_buku,
            'status' => UserBook::STATUS_SUDAH_DIBACA,
        ]);

        $this->assertDatabaseHas('user_books', [
            'user_id' => $userB->id,
            'book_id' => $buku->id_buku,
            'status' => UserBook::STATUS_MAU_DIBACA,
        ]);
    }

    public function test_pengguna_tidak_dapat_mengubah_status_buku_pending_milik_pengguna_lain(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $pendingBook = Buku::create([
            'submitted_by_user_id' => $owner->id,
            'book_name' => 'Buku Rahasia Pending',
            'author' => 'Penulis',
            'status_validasi' => Buku::STATUS_MENUNGGU,
        ]);

        $this->withToken($other->createToken('talemark-mobile')->plainTextToken)
            ->putJson("/api/user/books/{$pendingBook->id_buku}/status", ['status' => 'Mau Dibaca'])
            ->assertForbidden()
            ->assertJsonPath('success', false);

        $this->assertSame(0, UserBook::count());
    }

    public function test_mengembalikan_404_jika_id_buku_tidak_ditemukan_dan_422_jika_status_tidak_valid(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('talemark-mobile')->plainTextToken;
        $buku = $this->createValidBook();

        $this->withToken($token)
            ->putJson('/api/user/books/99999/status', ['status' => 'Mau Dibaca'])
            ->assertNotFound()
            ->assertJsonPath('success', false);

        $this->withToken($token)
            ->putJson("/api/user/books/{$buku->id_buku}/status", ['status' => 'Status Tidak Valid'])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['status']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createValidBook(array $overrides = []): Buku
    {
        return Buku::create(array_merge([
            'book_name' => 'Laskar Pelangi',
            'author' => 'Andrea Hirata',
            'publisher' => 'Bentang Pustaka',
            'isbn' => '9786000000011',
            'genre' => 'Fiksi Sastra',
            'format' => 'Paperback',
            'page' => 529,
            'status_validasi' => Buku::STATUS_VALID,
        ], $overrides));
    }
}
