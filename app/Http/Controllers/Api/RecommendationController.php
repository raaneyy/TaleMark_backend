<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
        $userGenres = [];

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
                $userGenres[$this->normalizeText($genre)] = true;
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
            ->map(function (array $group) use ($hasUserBooks, $userAuthors, $userGenres): array {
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

                            if (isset($userGenres[$normalizedGenre])) {
                                $score += 2;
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
                        'cover' => $this->resolveCoverUrl($book),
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
            return Storage::disk('public')->url($coverImagePath);
        }

        return null;
    }
}
