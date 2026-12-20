<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class OpenLibraryService
{
    private const SEARCH_ENDPOINT = 'https://openlibrary.org/search.json';

    /**
     * @return array{
     *     data: list<array{
     *         key: ?string,
     *         title: string,
     *         authors: list<string>,
     *         first_publish_year: ?int,
     *         total_pages: int,
     *         page: int,
     *         number_of_pages_median: int,
     *         cover_url: ?string,
     *         edition_count: ?int,
     *         isbn: list<string>
     *     }>,
     *     pagination: array{page: int, per_page: int, total: int}
     * }
     *
     * @throws ConnectionException
     * @throws RequestException
     * @throws UnexpectedValueException
     */
    public function search(string $query, int $page, int $perPage): array
    {
        $cacheKey = 'open-library-search:'.hash(
            'sha256',
            mb_strtolower(trim($query))."|{$page}|{$perPage}",
        );

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($query, $page, $perPage): array {
            $payload = Http::acceptJson()
                ->withUserAgent('TaleMark/1.0')
                ->connectTimeout(3)
                ->timeout(8)
                ->get(self::SEARCH_ENDPOINT, [
                    'q' => $query,
                    'page' => $page,
                    'limit' => $perPage,
                    'fields' => 'key,title,author_name,first_publish_year,number_of_pages_median,cover_i,edition_count,isbn',
                ])
                ->throw()
                ->json();

            if (! is_array($payload) || ! is_array($payload['docs'] ?? null) || ! is_numeric($payload['numFound'] ?? null)) {
                throw new UnexpectedValueException('Open Library returned an invalid search response.');
            }

            $books = [];

            foreach ($payload['docs'] as $book) {
                if (! is_array($book) || ! is_string($book['title'] ?? null)) {
                    continue;
                }

                $coverId = isset($book['cover_i']) && is_numeric($book['cover_i'])
                    ? (int) $book['cover_i']
                    : null;
                $authors = is_array($book['author_name'] ?? null) ? $book['author_name'] : [];
                $isbns = is_array($book['isbn'] ?? null) ? $book['isbn'] : [];

                $totalPages = is_numeric($book['number_of_pages_median'] ?? null)
                    ? max(0, (int) $book['number_of_pages_median'])
                    : 0;

                $books[] = [
                    'key' => is_string($book['key'] ?? null) ? $book['key'] : null,
                    'title' => $book['title'],
                    'authors' => array_values(array_filter($authors, is_string(...))),
                    'first_publish_year' => is_numeric($book['first_publish_year'] ?? null)
                        ? (int) $book['first_publish_year']
                        : null,
                    'total_pages' => $totalPages,
                    'page' => $totalPages,
                    'number_of_pages_median' => $totalPages,
                    'cover_url' => $coverId === null
                        ? null
                        : "https://covers.openlibrary.org/b/id/{$coverId}-M.jpg?default=false",
                    'edition_count' => is_numeric($book['edition_count'] ?? null)
                        ? (int) $book['edition_count']
                        : null,
                    'isbn' => array_values(array_filter($isbns, is_string(...))),
                ];
            }

            return [
                'data' => $books,
                'pagination' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => (int) $payload['numFound'],
                ],
            ];
        });
    }
}
