<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookSearchTest extends TestCase
{
    public function test_search_returns_open_library_books_and_pagination(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'openlibrary.org/search.json*' => Http::response([
                'numFound' => 42,
                'docs' => [
                    [
                        'key' => '/works/OL123W',
                        'title' => 'The Hobbit',
                        'author_name' => ['J. R. R. Tolkien'],
                        'first_publish_year' => 1937,
                        'number_of_pages_median' => 310,
                        'cover_i' => 12345,
                        'edition_count' => 20,
                        'isbn' => ['9780000000001'],
                    ],
                ],
            ]),
        ]);

        $response = $this->getJson('/api/books/search?q=The+Hobbit&page=2&per_page=5');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.key', '/works/OL123W')
            ->assertJsonPath('data.0.title', 'The Hobbit')
            ->assertJsonPath('data.0.authors.0', 'J. R. R. Tolkien')
            ->assertJsonPath('data.0.first_publish_year', 1937)
            ->assertJsonPath('data.0.total_pages', 310)
            ->assertJsonPath('data.0.page', 310)
            ->assertJsonPath('data.0.number_of_pages_median', 310)
            ->assertJsonPath('data.0.cover_url', 'https://covers.openlibrary.org/b/id/12345-M.jpg?default=false')
            ->assertJsonPath('data.0.edition_count', 20)
            ->assertJsonPath('data.0.isbn.0', '9780000000001')
            ->assertJsonPath('pagination.page', 2)
            ->assertJsonPath('pagination.per_page', 5)
            ->assertJsonPath('pagination.total', 42);

        Http::assertSent(function (Request $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $parameters);

            return $request->method() === 'GET'
                && parse_url($request->url(), PHP_URL_HOST) === 'openlibrary.org'
                && ($parameters['q'] ?? null) === 'The Hobbit'
                && ($parameters['page'] ?? null) === '2'
                && ($parameters['limit'] ?? null) === '5';
        });
    }

    public function test_search_requires_query_and_rejects_invalid_page_size(): void
    {
        Http::preventStrayRequests();

        $response = $this->getJson('/api/books/search?per_page=101');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['q', 'per_page'])
            ->assertJsonPath('errors.q.0', 'Kata kunci pencarian wajib diisi.')
            ->assertJsonPath('errors.per_page.0', 'Jumlah hasil per halaman maksimal 100.');

        Http::assertNothingSent();
    }

    public function test_search_accepts_the_search_query_parameter(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'openlibrary.org/search.json*' => Http::response([
                'numFound' => 1,
                'docs' => [
                    ['title' => 'The Hobbit'],
                ],
            ]),
        ]);

        $response = $this->getJson('/api/books/search?search=The+Hobbit');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.title', 'The Hobbit');

        Http::assertSent(function (Request $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $parameters);

            return ($parameters['q'] ?? null) === 'The Hobbit';
        });
    }

    public function test_search_accepts_an_isbn_from_a_scanned_barcode(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'openlibrary.org/search.json*' => Http::response([
                'numFound' => 1,
                'docs' => [
                    [
                        'title' => 'The Hobbit',
                        'isbn' => ['9780345339683'],
                    ],
                ],
            ]),
        ]);

        $response = $this->getJson('/api/books/search?isbn=9780345339683');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.title', 'The Hobbit')
            ->assertJsonPath('data.0.isbn.0', '9780345339683');

        Http::assertSent(function (Request $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $parameters);

            return ($parameters['q'] ?? null) === '9780345339683';
        });
    }

    public function test_search_rejects_an_invalid_scanned_barcode(): void
    {
        Http::preventStrayRequests();

        $response = $this->getJson('/api/books/search?isbn=1234567890123');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['isbn'])
            ->assertJsonPath('errors.isbn.0', 'Format barcode harus berupa ISBN-10 atau ISBN-13.');

        Http::assertNothingSent();
    }

    public function test_search_returns_bad_gateway_when_open_library_fails(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'openlibrary.org/search.json*' => Http::response([], 503),
        ]);

        $response = $this->getJson('/api/books/search?q=upstream-error-case');

        $response->assertStatus(502)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Layanan pencarian buku sedang tidak tersedia.');
    }

    public function test_search_returns_bad_gateway_when_open_library_cannot_be_reached(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'openlibrary.org/search.json*' => Http::failedConnection(),
        ]);

        $response = $this->getJson('/api/books/search?q=connection-error-case');

        $response->assertStatus(502)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Layanan pencarian buku sedang tidak tersedia.');
    }

    public function test_search_returns_bad_gateway_for_an_invalid_open_library_response(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'openlibrary.org/search.json*' => Http::response(['unexpected' => true]),
        ]);

        $response = $this->getJson('/api/books/search?q=invalid-response-case');

        $response->assertStatus(502)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Layanan pencarian buku sedang tidak tersedia.');
    }
}
