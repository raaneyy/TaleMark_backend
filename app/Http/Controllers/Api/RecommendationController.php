<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecommendationController extends Controller
{
    private const LIMIT = 10;

    public function index(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $userBooks = DB::table('library_books')
            ->where('user_id', $userId)
            ->get();

        $otherBooks = DB::table('library_books')
            ->where('user_id', '!=', $userId)
            ->orderBy('id')
            ->get();

        $ownedBookKeys = [];
        $ownedOpenLibraryKeys = [];
        $userAuthors = [];
        $userGenreCounts = [];

        foreach ($userBooks as $book) {
            $ownedBookKeys[$this->bookKey($book->title ?? '', $book->author ?? '')] = true;

            $openLibraryKey = trim((string) ($book->open_library_key ?? ''));
            if ($openLibraryKey !== '') {
                $ownedOpenLibraryKeys[$openLibraryKey] = true;
            }

            $normalizedAuthor = $this->normalizeText($book->author ?? '');
            if ($normalizedAuthor !== '') {
                $userAuthors[$normalizedAuthor] = true;
            }

            foreach ($this->extractValidGenres($book->genres ?? null) as $genre) {
                $normalizedGenre = $this->normalizeText($genre);
                if ($normalizedGenre !== '') {
                    $userGenreCounts[$normalizedGenre] = ($userGenreCounts[$normalizedGenre] ?? 0) + 1;
                }
            }
        }

        $groupedCandidates = [];

        foreach ($otherBooks as $book) {
            $openLibraryKey = trim((string) ($book->open_library_key ?? ''));
            $key = $this->bookKey($book->title ?? '', $book->author ?? '');

            if (isset($ownedBookKeys[$key]) || ($openLibraryKey !== '' && isset($ownedOpenLibraryKeys[$openLibraryKey]))) {
                continue;
            }

            $validGenres = $this->extractValidGenres($book->genres ?? null);

            if (! isset($groupedCandidates[$key])) {
                $groupedCandidates[$key] = [
                    'representative' => $book,
                    'user_ids' => [],
                    'genres' => $validGenres,
                ];
            } else {
                $groupedCandidates[$key]['genres'] = array_values(array_unique(array_merge(
                    $groupedCandidates[$key]['genres'],
                    $validGenres
                )));
            }

            $groupedCandidates[$key]['user_ids'][(int) $book->user_id] = true;
        }

        $hasUserBooks = $userBooks->isNotEmpty();

        $scoredCandidates = collect($groupedCandidates)
            ->map(function (array $group) use ($hasUserBooks, $userAuthors, $userGenreCounts): array {
                $book = $group['representative'];
                $genres = $group['genres'];
                $popularity = count($group['user_ids']);
                $score = 0;

                if ($hasUserBooks) {
                    $normalizedAuthor = $this->normalizeText($book->author ?? '');
                    if ($normalizedAuthor !== '' && isset($userAuthors[$normalizedAuthor])) {
                        $score += 3;
                    }

                    $seenGenreKeys = [];
                    foreach ($genres as $genre) {
                        $normalizedGenre = $this->normalizeText($genre);
                        if ($normalizedGenre !== '' && ! isset($seenGenreKeys[$normalizedGenre])) {
                            $seenGenreKeys[$normalizedGenre] = true;

                            if (isset($userGenreCounts[$normalizedGenre])) {
                                // Bobot skor berdasarkan seberapa sering genre dibaca pengguna
                                $score += 2 * $userGenreCounts[$normalizedGenre];
                            }
                        }
                    }
                }

                return [
                    'score' => $score,
                    'popularitas' => $popularity,
                    'item' => [
                        'id_buku' => (int) $book->id,
                        'book_name' => (string) $book->title,
                        'author' => $book->author,
                        'genre' => $genres[0] ?? '',
                        'page' => $book->total_pages ?? null,
                        'tahun' => $book->publication_year ?? null,
                        'cover' => $this->resolveCoverUrl($book),
                        'rating' => (float) ($book->rating ?? 0),
                        'synopsis' => $book->description ?? null,
                        'popularitas' => $popularity,
                    ],
                ];
            })
            ->sort(function (array $a, array $b): int {
                if ($a['score'] !== $b['score']) {
                    return $b['score'] <=> $a['score'];
                }

                if ($a['popularitas'] !== $b['popularitas']) {
                    return $b['popularitas'] <=> $a['popularitas'];
                }

                return strcmp(
                    $this->normalizeText($a['item']['book_name']),
                    $this->normalizeText($b['item']['book_name'])
                );
            })
            ->take(self::LIMIT)
            ->pluck('item')
            ->values();

        return response()->json([
            'success' => true,
            'data' => $scoredCandidates,
        ]);
    }

    /**
     * Buku trending: buku yang paling banyak dibaca oleh seluruh pengguna.
     */
    public function trending(Request $request): JsonResponse
    {
        $allBooks = DB::table('library_books')
            ->orderBy('id')
            ->get();

        $grouped = [];

        foreach ($allBooks as $book) {
            $key = $this->bookKey($book->title ?? '', $book->author ?? '');
            $validGenres = $this->extractValidGenres($book->genres ?? null);

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'representative' => $book,
                    'user_ids' => [],
                    'genres' => $validGenres,
                ];
            } else {
                $grouped[$key]['genres'] = array_values(array_unique(array_merge(
                    $grouped[$key]['genres'],
                    $validGenres
                )));
            }

            $grouped[$key]['user_ids'][(int) $book->user_id] = true;
        }

        $trendingBooks = collect($grouped)
            ->map(function (array $group): array {
                $book = $group['representative'];
                $genres = $group['genres'];
                $readersCount = count($group['user_ids']);

                return [
                    'readers_count' => $readersCount,
                    'item' => [
                        'id' => (int) $book->id,
                        'book_name' => (string) $book->title,
                        'author' => $book->author,
                        'genre' => $genres[0] ?? 'Buku',
                        'cover_url' => $this->resolveCoverUrl($book),
                        'tahun' => $book->publication_year ?? null,
                        'page' => $book->total_pages ?? null,
                        'rating' => (float) ($book->rating ?? 0),
                        'synopsis' => $book->description ?? null,
                        'readers_count' => $readersCount,
                        'note' => $readersCount > 1
                            ? "$readersCount pembaca membaca ini"
                            : 'Sedang dibaca',
                    ],
                ];
            })
            ->sort(function (array $a, array $b): int {
                if ($a['readers_count'] !== $b['readers_count']) {
                    return $b['readers_count'] <=> $a['readers_count'];
                }

                return strcmp(
                    $this->normalizeText($a['item']['book_name']),
                    $this->normalizeText($b['item']['book_name'])
                );
            })
            ->take(self::LIMIT)
            ->pluck('item')
            ->values();

        return response()->json([
            'success' => true,
            'data' => $trendingBooks,
        ]);
    }

    private function normalizeText(?string $value): string
    {
        return mb_strtolower(trim((string) $value), 'UTF-8');
    }

    private function bookKey(?string $title, ?string $author): string
    {
        return $this->normalizeText($title)."\0".$this->normalizeText($author);
    }

    /**
     * @return array<int, string>
     */
    private function extractValidGenres(mixed $rawGenres): array
    {
        if ($rawGenres === null || $rawGenres === '') {
            return [];
        }

        $decoded = is_array($rawGenres)
            ? $rawGenres
            : json_decode((string) $rawGenres, true);

        if (! is_array($decoded)) {
            return [];
        }

        $genres = [];

        foreach ($decoded as $item) {
            if (! is_string($item)) {
                continue;
            }

            $trimmed = trim($item);
            if ($trimmed === '' || $this->normalizeText($trimmed) === 'buku') {
                continue;
            }

            $genres[] = $trimmed;
        }

        return array_values(array_unique($genres));
    }

    private function resolveCoverUrl(object $book): ?string
    {
        $coverUrl = isset($book->cover_url) ? trim((string) $book->cover_url) : '';
        if ($coverUrl !== '') {
            return $coverUrl;
        }

        $coverImagePath = isset($book->cover_image_path) ? trim((string) $book->cover_image_path) : '';
        if ($coverImagePath !== '') {
            return request()->getSchemeAndHttpHost().'/storage/'.ltrim($coverImagePath, '/');
        }

        return null;
    }
}
