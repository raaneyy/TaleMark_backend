<?php

namespace Tests\Feature;

use App\Models\Buku;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminBukuManualTest extends TestCase
{
    private int $adminId = 1;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('user_books');
        Schema::dropIfExists('buku');
        Schema::dropIfExists('user');
        Schema::dropIfExists('users');
        Schema::dropIfExists('admin');

        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();

        Schema::create('admin', function (Blueprint $table) {
            $table->increments('id_admin');
            $table->string('username', 50);
            $table->string('password');
            $table->string('nama', 100)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('foto')->nullable();
        });

        Schema::create('user', function (Blueprint $table) {
            $table->increments('id_user');
            $table->string('name', 100);
            $table->string('password');
            $table->string('email', 150);
            $table->string('status_akun')->default('aktif');
        });

        $migration = require database_path('migrations/2026_12_01_000001_lengkapi_kolom_tabel_buku.php');
        $migration->up();

        DB::table('admin')->insert([
            'id_admin' => $this->adminId,
            'username' => 'agus',
            'nama' => 'Agus Kurator',
            'email' => 'agus@talemark.test',
            'password' => Hash::make('password123'),
        ]);
    }

    public function test_tamu_tanpa_sesi_admin_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('admin.validasi-buku'))
            ->assertRedirect(route('admin.login'));

        $this->post(route('admin.buku.store'), $this->validPayload())
            ->assertRedirect(route('admin.login'));
    }

    public function test_halaman_validasi_buku_menampilkan_data_dan_jumlah_tab_dari_database(): void
    {
        $userId = DB::table('user')->insertGetId([
            'name' => 'Julian Mahesa',
            'email' => 'julian@talemark.test',
            'password' => Hash::make('secret123'),
            'status_akun' => 'aktif',
        ]);

        Buku::create([
            'id_user' => $userId,
            'book_name' => 'Buku Menunggu',
            'author' => 'Penulis Satu',
            'publisher' => 'Penerbit A',
            'isbn' => '9781111111111',
            'genre' => 'Fiksi Sastra',
            'format' => 'Paperback',
            'page' => 250,
            'status_validasi' => Buku::STATUS_MENUNGGU,
        ]);

        Buku::create([
            'id_admin' => $this->adminId,
            'book_name' => 'Buku Admin Manual',
            'author' => 'Penulis Dua',
            'publisher' => 'Penerbit B',
            'isbn' => '9782222222222',
            'genre' => 'Sastra Klasik & Kanon',
            'format' => 'Hardcover',
            'status_validasi' => Buku::STATUS_VALID,
        ]);

        Buku::create([
            'id_user' => $userId,
            'id_admin' => $this->adminId,
            'book_name' => 'Buku Ditolak',
            'author' => 'Penulis Tiga',
            'publisher' => 'Penerbit C',
            'isbn' => '9783333333333',
            'genre' => 'Esai & Kritik Sastra',
            'format' => 'E-book',
            'status_validasi' => Buku::STATUS_DITOLAK,
        ]);

        $response = $this->withSession(['admin_id' => $this->adminId])
            ->get(route('admin.validasi-buku'));

        $response->assertOk()
            ->assertViewHas('counts', [
                'semua' => 3,
                'menunggu' => 1,
                'disetujui' => 1,
            ])
            ->assertSee('Buku Menunggu')
            ->assertSee('Buku Admin Manual')
            ->assertSee('Buku Ditolak')
            ->assertSee('MENUNGGU VERIFIKASI')
            ->assertSee('DITAMBAHKAN ADMIN')
            ->assertSee('DITOLAK');
    }

    public function test_admin_dapat_menambahkan_buku_manual_tanpa_sampul(): void
    {
        $response = $this->withSession(['admin_id' => $this->adminId])
            ->post(route('admin.buku.store'), $this->validPayload());

        $buku = Buku::where('isbn', '9786024248901')->first();

        $this->assertNotNull($buku);
        $this->assertSame('Bumi Manusia', $buku->book_name);
        $this->assertSame('Pramoedya Ananta Toer', $buku->author);
        $this->assertSame('Lentera Dipantara', $buku->publisher);
        $this->assertSame('Sastra Klasik & Kanon', $buku->genre);
        $this->assertSame('Paperback', $buku->format);
        $this->assertSame(535, $buku->page);
        $this->assertSame('1980-01-01', $buku->release_date->format('Y-m-d'));
        $this->assertSame('Kisah Minke di era kolonial.', $buku->synopsis);
        $this->assertNull($buku->id_user);
        $this->assertSame($this->adminId, $buku->id_admin);
        $this->assertSame(Buku::STATUS_VALID, $buku->status_validasi);
        $this->assertNull($buku->cover);

        $response->assertRedirect(route('admin.validasi-buku'))
            ->assertSessionHas('success', '“Bumi Manusia” berhasil ditambahkan ke katalog.')
            ->assertSessionHas('buku_baru_id', $buku->id_buku);
    }

    public function test_admin_dapat_menambahkan_buku_manual_dengan_sampul(): void
    {
        Storage::fake('public');

        $payload = $this->validPayload([
            'isbn' => '978-602-03-0112-9',
            'sampul' => UploadedFile::fake()->image('sampul.jpg', 400, 600),
            'format' => 'Hardcover',
            'halaman' => null,
            'tahun_terbit' => null,
            'sinopsis' => null,
        ]);

        $response = $this->withSession(['admin_id' => $this->adminId])
            ->post(route('admin.buku.store'), $payload);

        $response->assertRedirect(route('admin.validasi-buku'));

        $buku = Buku::where('isbn', '9786020301129')->firstOrFail();
        $this->assertNotNull($buku->cover);
        $this->assertStringStartsWith('books/', $buku->cover);
        Storage::disk('public')->assertExists($buku->cover);
    }

    public function test_validasi_gagal_ketika_kolom_wajib_kosong(): void
    {
        $response = $this->from(route('admin.validasi-buku'))
            ->withSession(['admin_id' => $this->adminId])
            ->post(route('admin.buku.store'), []);

        $response->assertRedirect(route('admin.validasi-buku'))
            ->assertSessionHasErrors([
                'judul' => 'Judul buku wajib diisi.',
                'penulis' => 'Nama penulis wajib diisi.',
                'penerbit' => 'Penerbit wajib diisi.',
                'isbn' => 'ISBN wajib diisi.',
                'kategori' => 'Pilih kategori buku.',
                'format' => 'Pilih format buku.',
            ]);

        $this->assertSame(0, Buku::count());
    }

    #[TestWith(['12345'])]
    #[TestWith(['978-602-424-89a-1'])]
    public function test_validasi_menolak_format_isbn_yang_bukan_13_angka(string $isbn): void
    {
        $response = $this->from(route('admin.validasi-buku'))
            ->withSession(['admin_id' => $this->adminId])
            ->post(route('admin.buku.store'), $this->validPayload(['isbn' => $isbn]));

        $response->assertRedirect(route('admin.validasi-buku'))
            ->assertSessionHasErrors([
                'isbn' => 'ISBN-13 harus terdiri dari 13 angka.',
            ]);
    }

    public function test_validasi_menolak_isbn_yang_sudah_terdaftar(): void
    {
        Buku::create([
            'id_admin' => $this->adminId,
            'book_name' => 'Buku Lama',
            'author' => 'Penulis Lama',
            'publisher' => 'Penerbit Lama',
            'isbn' => '9786024248901',
            'genre' => 'Fiksi Sastra',
            'format' => 'Paperback',
            'status_validasi' => Buku::STATUS_VALID,
        ]);

        $response = $this->from(route('admin.validasi-buku'))
            ->withSession(['admin_id' => $this->adminId])
            ->post(route('admin.buku.store'), $this->validPayload(['isbn' => '978-602-424-890-1']));

        $response->assertRedirect(route('admin.validasi-buku'))
            ->assertSessionHasErrors([
                'isbn' => 'ISBN ini sudah terdaftar di katalog.',
            ]);

        $this->assertSame(1, Buku::count());
    }

    public function test_validasi_menolak_kategori_format_dan_sampul_tidak_valid(): void
    {
        Storage::fake('public');

        $response = $this->from(route('admin.validasi-buku'))
            ->withSession(['admin_id' => $this->adminId])
            ->post(route('admin.buku.store'), $this->validPayload([
                'kategori' => 'Komik Tidak Ada',
                'format' => 'Majalah',
                'sampul' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
                'halaman' => 0,
                'tahun_terbit' => 999,
            ]));

        $response->assertRedirect(route('admin.validasi-buku'))
            ->assertSessionHasErrors([
                'kategori' => 'Kategori buku tidak valid.',
                'format' => 'Format buku tidak valid.',
                'sampul' => 'Sampul harus berupa file gambar.',
                'halaman' => 'Jumlah halaman minimal 1.',
                'tahun_terbit' => 'Tahun terbit tidak valid.',
            ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'judul' => 'Bumi Manusia',
            'penulis' => 'Pramoedya Ananta Toer',
            'penerbit' => 'Lentera Dipantara',
            'isbn' => '978-602-424-890-1',
            'kategori' => 'Sastra Klasik & Kanon',
            'format' => 'Paperback',
            'halaman' => 535,
            'tahun_terbit' => 1980,
            'sinopsis' => 'Kisah Minke di era kolonial.',
        ], $overrides);
    }
}
