<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookScanApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_scan_existing_book_from_local_database(): void
    {
        Book::create([
            'isbn' => '9786020324784',
            'book_name' => 'Hujan',
            'author' => 'Tere Liye',
            'release_date' => '2016-01-01',
            'page' => 320,
            'cover' => 'assets/images/hujan.jpeg',
            'status_validasi' => 'valid',
        ]);

        $response = $this->getJson('/api/books/scan/9786020324784');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'source' => 'local_database',
                'data' => [
                    'isbn' => '9786020324784',
                    'book_name' => 'Hujan',
                    'title' => 'Hujan',
                    'author' => 'Tere Liye',
                    'cover' => 'assets/images/hujan.jpeg',
                    'cover_url' => 'assets/images/hujan.jpeg',
                    'pages' => 320,
                    'year' => 2016,
                ],
            ]);
    }

    public function test_can_scan_book_with_fallback_when_external_api_has_no_match(): void
    {
        $response = $this->getJson('/api/books/scan/9999999999999');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'isbn' => '9999999999999',
                ],
            ]);
    }

    public function test_can_save_scanned_book_to_catalog(): void
    {
        $payload = [
            'isbn' => '9789792219463',
            'title' => 'Laskar Pelangi',
            'author' => 'Andrea Hirata',
            'year' => 2005,
            'pages' => 529,
            'cover_url' => 'https://example.com/laskar.jpg',
            'genre' => 'Fiksi',
            'country' => 'Indonesia',
        ];

        $response = $this->postJson('/api/books/scan/save', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Buku berhasil disimpan ke rak bacaan.',
                'data' => [
                    'isbn' => '9789792219463',
                    'book_name' => 'Laskar Pelangi',
                    'title' => 'Laskar Pelangi',
                    'cover' => 'https://example.com/laskar.jpg',
                    'cover_url' => 'https://example.com/laskar.jpg',
                ],
            ]);

        $this->assertDatabaseHas('buku', [
            'isbn' => '9789792219463',
            'book_name' => 'Laskar Pelangi',
            'cover' => 'https://example.com/laskar.jpg',
        ]);
    }

    public function test_can_list_books_catalog_with_search(): void
    {
        Book::create([
            'isbn' => '9789799731234',
            'book_name' => 'Bumi Manusia',
            'author' => 'Pramoedya Ananta Toer',
        ]);

        Book::create([
            'isbn' => '9780143105244',
            'book_name' => 'The Metamorphosis',
            'author' => 'Franz Kafka',
        ]);

        $response = $this->getJson('/api/books?q=Pramoedya');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.book_name', 'Bumi Manusia')
            ->assertJsonPath('data.0.title', 'Bumi Manusia');
    }

    public function test_can_show_book_detail(): void
    {
        $book = Book::create([
            'isbn' => '9780679720201',
            'book_name' => 'The Stranger',
            'author' => 'Albert Camus',
        ]);

        $response = $this->getJson("/api/books/{$book->id_buku}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id_buku' => $book->id_buku,
                    'book_name' => 'The Stranger',
                    'title' => 'The Stranger',
                ],
            ]);
    }
}
