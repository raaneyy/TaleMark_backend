<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookApiControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_returns_the_stored_cover_url_or_an_isbn_cover_url(): void
    {
        DB::table('buku')->insert([
            [
                'book_name' => 'Custom Cover',
                'cover_url' => 'https://example.com/custom-cover.jpg',
                'status_validasi' => 'valid',
            ],
            [
                'book_name' => 'ISBN Cover',
                'isbn' => '978-0-261-10221-7',
                'status_validasi' => 'valid',
            ],
        ]);

        $response = $this->getJson('/api/books');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.cover_url', 'https://covers.openlibrary.org/b/isbn/9780261102217-M.jpg?default=false')
            ->assertJsonPath('data.1.cover_url', 'https://example.com/custom-cover.jpg');
    }
}
