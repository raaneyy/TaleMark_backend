<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Buku;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminBukuApiTest extends TestCase
{
    use RefreshDatabase;

    private array $data = ['book_name' => 'Laut Bercerita', 'author' => 'Leila S. Chudori', 'isbn' => '9786024246945'];

    private function loginAdmin(): void
    {
        Sanctum::actingAs(Admin::create(['username' => 'penguji', 'password' => bcrypt('rahasia123')]));
    }

    public function test_get_semua_buku_200(): void
    {
        $this->loginAdmin();
        Buku::create($this->data);

        $this->getJson('/api/admin/buku')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_get_detail_buku_200(): void
    {
        $this->loginAdmin();
        $buku = Buku::create($this->data);

        $this->getJson("/api/admin/buku/{$buku->id_buku}")
            ->assertStatus(200)->assertJson(['data' => ['book_name' => 'Laut Bercerita']]);
    }

    public function test_tambah_buku_201(): void
    {
        $this->loginAdmin();

        $this->postJson('/api/admin/buku', $this->data)->assertCreated();
        $this->assertDatabaseHas('buku', ['isbn' => '9786024246945', 'status_validasi' => 'valid']);
    }

    public function test_update_buku_200(): void
    {
        $this->loginAdmin();
        $buku = Buku::create($this->data);

        $this->putJson("/api/admin/buku/{$buku->id_buku}", ['book_name' => 'Pulang'] + $this->data)->assertOk();
        $this->assertDatabaseHas('buku', ['book_name' => 'Pulang']);
    }

    public function test_hapus_buku_200(): void
    {
        $this->loginAdmin();
        $buku = Buku::create($this->data);

        $this->deleteJson("/api/admin/buku/{$buku->id_buku}")->assertOk();
        $this->assertDatabaseMissing('buku', ['id_buku' => $buku->id_buku]);
    }

    public function test_validasi_gagal_400(): void
    {
        $this->loginAdmin();

        $response = $this->postJson('/api/admin/buku', [])->assertStatus(400);
        $response->assertJsonValidationErrors(['book_name', 'author', 'isbn']);
    }

    public function test_buku_tidak_ditemukan_404(): void
    {
        $this->loginAdmin();

        $this->getJson('/api/admin/buku/999')->assertNotFound();
    }

    public function test_tanpa_token_401(): void
    {
        $this->getJson('/api/admin/buku')->assertUnauthorized();
    }
}
