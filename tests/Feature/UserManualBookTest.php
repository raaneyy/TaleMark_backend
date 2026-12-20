<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\User;
use App\Models\UserBook;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class UserManualBookTest extends TestCase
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
        (require database_path('migrations/2026_12_01_000001_lengkapi_kolom_tabel_buku.php'))->up();
        (require database_path('migrations/2026_12_02_000001_lengkapi_tabel_user_books.php'))->up();
    }

    public function test_pengguna_belum_login_tidak_dapat_mengajukan_buku_manual(): void
    {
        $this->postJson('/api/books/manual', [
            'judul' => 'Pulang',
            'penulis' => 'Leila S. Chudori',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_menambahkan_buku_manual_menyimpan_ke_buku_dan_user_books_dengan_default_status(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $token = $user->createToken('talemark-mobile')->plainTextToken;

        $response = $this->withToken($token)->post('/api/books/manual', [
            'user_id' => $otherUser->id,
            'judul' => 'Laut Bercerita',
            'penulis' => 'Leila S. Chudori',
            'penerbit' => 'Kepustakaan Populer Gramedia',
            'isbn' => '978-602-424-694-5',
            'kategori' => 'Fiksi Sastra',
            'format' => 'Paperback',
            'halaman' => 379,
            'tahun_terbit' => 2017,
            'sinopsis' => 'Novel tentang persahabatan dan kehilangan.',
            'sampul' => UploadedFile::fake()->image('laut.jpg', 300, 450),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Buku berhasil ditambahkan ke pengajuan dan koleksi pribadi.')
            ->assertJsonPath('data.judul', 'Laut Bercerita')
            ->assertJsonPath('data.submitted_by_user_id', $user->id)
            ->assertJsonPath('data.status_validasi', Buku::STATUS_MENUNGGU)
            ->assertJsonPath('user_book.user_id', $user->id)
            ->assertJsonPath('user_book.status', UserBook::STATUS_MAU_DIBACA)
            ->assertJsonPath('user_book.current_page', 0)
            ->assertJsonPath('user_book.total_pages', 379)
            ->assertJsonPath('user_book.rating', null)
            ->assertJsonPath('user_book.finished_at', null);

        $buku = Buku::where('isbn', '9786024246945')->first();
        $this->assertNotNull($buku);
        $this->assertSame($user->id, $buku->submitted_by_user_id);
        $this->assertNull($buku->id_user);
        $this->assertNull($buku->id_admin);
        $this->assertSame(Buku::STATUS_MENUNGGU, $buku->status_validasi);
        Storage::disk('public')->assertExists($buku->cover);

        $this->assertDatabaseHas('user_books', [
            'user_id' => $user->id,
            'book_id' => $buku->id_buku,
            'status' => UserBook::STATUS_MAU_DIBACA,
            'current_page' => 0,
            'total_pages' => 379,
            'rating' => null,
            'finished_at' => null,
        ]);

        // Buku berstatus menunggu tidak boleh muncul di katalog utama
        $this->getJson('/api/books')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Muncul pada daftar pengajuan pengguna
        $this->withToken($token)
            ->getJson('/api/user/book-submissions')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status_validasi', Buku::STATUS_MENUNGGU);

        // Muncul pada koleksi pribadi pengguna
        $this->withToken($token)
            ->getJson('/api/user/books')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.book_id', $buku->id_buku)
            ->assertJsonPath('data.0.status', UserBook::STATUS_MAU_DIBACA);
    }

    #[TestWith(['Akan Dibaca (TBR)', UserBook::STATUS_MAU_DIBACA])]
    #[TestWith(['Sedang Dibaca', UserBook::STATUS_SEDANG_DIBACA])]
    #[TestWith(['Sudah Selesai', UserBook::STATUS_SUDAH_DIBACA])]
    public function test_pemetaan_status_flutter_tersimpan_sesuai_konstanta_user_book(string $inputStatus, string $expectedStatus): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('talemark-mobile')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/books/manual', [
            'judul' => 'Buku Status '.$expectedStatus,
            'penulis' => 'Penulis Uji',
            'status' => $inputStatus,
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user_book.status', $expectedStatus)
            ->assertJsonPath('user_book.current_page', 0)
            ->assertJsonPath('user_book.total_pages', 0)
            ->assertJsonPath('user_book.rating', null)
            ->assertJsonPath('user_book.finished_at', null);

        $this->assertDatabaseHas('user_books', [
            'user_id' => $user->id,
            'status' => $expectedStatus,
            'current_page' => 0,
            'total_pages' => 0,
        ]);
    }

    public function test_validasi_gagal_ketika_status_bacaan_tidak_valid(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('talemark-mobile')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/books/manual', [
            'judul' => 'Buku Uji Status Salah',
            'penulis' => 'Penulis Uji',
            'status' => 'Status Ngawur',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['status']);

        $this->assertSame(0, Buku::count());
        $this->assertSame(0, UserBook::count());
    }

    public function test_transaksi_dibatalkan_seluruhnya_ketika_penyimpanan_user_books_gagal(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $token = $user->createToken('talemark-mobile')->plainTextToken;

        UserBook::creating(function (): void {
            throw new RuntimeException('Simulasi kegagalan insert user_books');
        });

        try {
            $response = $this->withToken($token)->post('/api/books/manual', [
                'judul' => 'Buku Gagal Transaksi',
                'penulis' => 'Penulis Uji',
                'sampul' => UploadedFile::fake()->image('gagal.jpg', 300, 450),
            ], ['Accept' => 'application/json']);

            $response->assertStatus(500);
        } finally {
            UserBook::flushEventListeners();
        }

        $this->assertSame(0, Buku::count());
        $this->assertSame(0, UserBook::count());
        $this->assertSame([], Storage::disk('public')->allFiles('books'));
    }

    public function test_validasi_gagal_ketika_judul_kosong_dan_tidak_menyimpan_ke_database(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('talemark-mobile')->plainTextToken;

        $response = $this->withToken($token)
            ->postJson('/api/books/manual', [
                'judul' => '',
                'penulis' => 'Penulis Uji',
            ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['judul']);

        $this->assertSame(0, Buku::count());
        $this->assertSame(0, UserBook::count());
    }

    public function test_validasi_gagal_ketika_data_tidak_lengkap_atau_tidak_valid(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('talemark-mobile')->plainTextToken;

        $response = $this->withToken($token)
            ->postJson('/api/books/manual', [
                'isbn' => '123',
                'halaman' => 0,
            ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['judul', 'penulis', 'isbn', 'halaman']);

        $this->assertSame(0, Buku::count());
        $this->assertSame(0, UserBook::count());
    }

    public function test_mencegah_pengajuan_buku_ganda_dari_pengguna_yang_sama(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('talemark-mobile')->plainTextToken;

        $payload = [
            'judul' => 'Perahu Kertas',
            'penulis' => 'Dee Lestari',
        ];

        $this->withToken($token)->postJson('/api/books/manual', $payload)->assertCreated();

        $this->withToken($token)
            ->postJson('/api/books/manual', $payload)
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['judul']);

        $this->assertSame(1, Buku::count());
        $this->assertSame(1, UserBook::count());
    }

    public function test_manual_book_menyesuaikan_last_page_dan_progres(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('talemark-mobile')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/books/manual', [
            'judul' => 'Bumi Manusia',
            'penulis' => 'Pramoedya Ananta Toer',
            'halaman' => 200,
            'last_page' => 50,
            'status' => UserBook::STATUS_SEDANG_DIBACA,
        ]);

        $response->assertCreated()
            ->assertJsonPath('user_book.current_page', 50)
            ->assertJsonPath('user_book.last_page', 50)
            ->assertJsonPath('user_book.total_pages', 200)
            ->assertJsonPath('user_book.current_session_progress', 0.25);

        $this->assertDatabaseHas('user_books', [
            'user_id' => $user->id,
            'current_page' => 50,
            'total_pages' => 200,
        ]);

        $this->withToken($token)->postJson('/api/books/manual', [
            'judul' => 'Anak Semua Bangsa',
            'penulis' => 'Pramoedya Ananta Toer',
            'halaman' => 200,
            'last_page' => 201,
            'status' => UserBook::STATUS_SEDANG_DIBACA,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['current_page']);

        $finishedResponse = $this->withToken($token)->postJson('/api/books/manual', [
            'judul' => 'Jejak Langkah',
            'penulis' => 'Pramoedya Ananta Toer',
            'halaman' => 300,
            'last_page' => 40,
            'status' => UserBook::STATUS_SUDAH_DIBACA,
        ]);

        $finishedResponse->assertCreated()
            ->assertJsonPath('user_book.current_page', 300)
            ->assertJsonPath('user_book.last_page', 300)
            ->assertJsonPath('user_book.total_pages', 300)
            ->assertJsonPath('user_book.current_session_progress', 1);
    }
}
