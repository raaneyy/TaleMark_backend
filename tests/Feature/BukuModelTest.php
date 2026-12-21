<?php

namespace Tests\Feature;

use App\Models\Buku;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BukuModelTest extends TestCase
{
    use RefreshDatabase;

    private function buatBuku(): Buku
    {
        return Buku::create(['book_name' => 'Laut Bercerita', 'author' => 'Leila S. Chudori', 'isbn' => '9786024246945']);
    }

    public function test_create_buku(): void
    {
        $this->buatBuku();

        $this->assertDatabaseHas('buku', ['isbn' => '9786024246945']);
    }

    public function test_read_buku(): void
    {
        $buku = $this->buatBuku();

        $this->assertEquals('Laut Bercerita', Buku::find($buku->id_buku)->book_name);
    }

    public function test_update_buku(): void
    {
        $this->buatBuku()->update(['book_name' => 'Pulang']);

        $this->assertDatabaseHas('buku', ['book_name' => 'Pulang']);
    }

    public function test_delete_buku(): void
    {
        $this->buatBuku()->delete();

        $this->assertDatabaseMissing('buku', ['isbn' => '9786024246945']);
        $this->assertDatabaseCount('buku', 0);
    }
}
