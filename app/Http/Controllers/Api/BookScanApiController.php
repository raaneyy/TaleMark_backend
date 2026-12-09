<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class BookScanApiController extends Controller
{
    /**
     * Tampilkan katalog buku yang tersedia / pernah discan dari tabel `buku`.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Book::query();

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search): void {
                $q->where('book_name', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('genre', 'like', "%{$search}%")
                    ->orWhere('country', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status_validasi')) {
            $query->where('status_validasi', $request->input('status_validasi'));
        }

        $limit = min(50, max(1, (int) $request->input('limit', 20)));
        $books = $query->latest('id_buku')->paginate($limit);

        return response()->json([
            'success' => true,
            'data' => $books->items(),
            'meta' => [
                'current_page' => $books->currentPage(),
                'last_page' => $books->lastPage(),
                'total' => $books->total(),
            ],
        ]);
    }

    /**
     * Cari buku berdasarkan ISBN (Tabel lokal `buku` -> Google Books API -> Open Library API -> Fallback).
     */
    public function scan(Request $request, string $isbn): JsonResponse
    {
        $cleanCode = preg_replace('/[^0-9X]/i', '', $isbn);

        // 1. Cek di tabel lokal `buku`
        $book = Book::where('isbn', $cleanCode)
            ->orWhere('isbn', $isbn)
            ->first();

        if ($book) {
            return response()->json([
                'success' => true,
                'source' => 'local_database',
                'data' => $book,
            ]);
        }

        $userId = auth('sanctum')->user()?->id;

        // 2. Coba cari di Google Books API
        try {
            $googleResponse = Http::timeout(4)->get('https://www.googleapis.com/books/v1/volumes', [
                'q' => "isbn:{$cleanCode}",
            ]);

            if ($googleResponse->successful()) {
                $gData = $googleResponse->json();
                if (! empty($gData['items'][0]['volumeInfo'])) {
                    $info = $gData['items'][0]['volumeInfo'];

                    $title = $info['title'] ?? "Buku ISBN {$isbn}";
                    $authors = isset($info['authors']) ? implode(', ', $info['authors']) : 'Penulis Buku';
                    $pages = $info['pageCount'] ?? 200;
                    $year = now()->year;

                    if (! empty($info['publishedDate']) && preg_match('/\b(19\d\d|20\d\d)\b/', $info['publishedDate'], $matches)) {
                        $year = (int) $matches[0];
                    }

                    $coverUrl = $info['imageLinks']['thumbnail']
                        ?? $info['imageLinks']['smallThumbnail']
                        ?? null;

                    if ($coverUrl) {
                        $coverUrl = str_replace('http://', 'https://', $coverUrl);
                    }

                    $newBook = Book::updateOrCreate(
                        ['isbn' => $cleanCode],
                        [
                            'id_user' => $userId,
                            'book_name' => $title,
                            'author' => mb_strimwidth($authors, 0, 150, ''),
                            'cover' => $coverUrl,
                            'synopsis' => $info['description'] ?? null,
                            'release_date' => sprintf('%04d-01-01', $year),
                            'page' => $pages,
                            'genre' => isset($info['categories'][0]) ? mb_strimwidth($info['categories'][0], 0, 100, '') : null,
                            'status_validasi' => 'valid',
                        ]
                    );

                    return response()->json([
                        'success' => true,
                        'source' => 'google_books',
                        'data' => $newBook,
                    ]);
                }
            }
        } catch (\Exception) {
            // Lanjut ke Open Library jika Google Books gagal
        }

        // 3. Coba cari di Open Library API
        try {
            $olResponse = Http::timeout(4)->get('https://openlibrary.org/api/books', [
                'bibkeys' => "ISBN:{$cleanCode}",
                'format' => 'json',
                'jscmd' => 'data',
            ]);

            if ($olResponse->successful()) {
                $data = $olResponse->json();
                $key = "ISBN:{$cleanCode}";

                if (isset($data[$key])) {
                    $b = $data[$key];
                    $author = isset($b['authors'][0]['name']) ? $b['authors'][0]['name'] : 'Penulis Buku';
                    $pages = $b['number_of_pages'] ?? 200;
                    $year = now()->year;

                    if (isset($b['publish_date']) && preg_match('/\b(19\d\d|20\d\d)\b/', $b['publish_date'], $matches)) {
                        $year = (int) $matches[0];
                    }

                    $coverUrl = $b['cover']['large'] ?? $b['cover']['medium'] ?? null;

                    $newBook = Book::updateOrCreate(
                        ['isbn' => $cleanCode],
                        [
                            'id_user' => $userId,
                            'book_name' => $b['title'] ?? "Buku ISBN {$isbn}",
                            'author' => mb_strimwidth($author, 0, 150, ''),
                            'cover' => $coverUrl,
                            'release_date' => sprintf('%04d-01-01', $year),
                            'page' => $pages,
                            'status_validasi' => 'valid',
                        ]
                    );

                    return response()->json([
                        'success' => true,
                        'source' => 'open_library',
                        'data' => $newBook,
                    ]);
                }
            }
        } catch (\Exception) {
            // Abaikan error jaringan
        }

        // 4. Fallback jika buku belum terdata secara online
        $fallbackBook = [
            'isbn' => $cleanCode ?: $isbn,
            'book_name' => "Buku ISBN {$isbn}",
            'title' => "Buku ISBN {$isbn}",
            'author' => 'Penulis Buku',
            'publisher' => 'PUSTAKA UMUM',
            'year' => (int) now()->year,
            'release_date' => now()->format('Y-01-01'),
            'page' => 200,
            'pages' => 200,
            'rating' => 4.5,
            'reviews' => 'Barcode Terdeteksi',
            'cover' => null,
            'cover_url' => null,
            'status_validasi' => 'menunggu',
        ];

        return response()->json([
            'success' => true,
            'source' => 'fallback',
            'data' => $fallbackBook,
        ]);
    }

    /**
     * Tampilkan detail satu buku berdasarkan `id_buku` atau `isbn`.
     */
    public function show(Request $request, int|string $id): JsonResponse
    {
        $book = Book::where('id_buku', $id)
            ->orWhere('isbn', $id)
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $book,
        ]);
    }

    /**
     * Simpan atau perbarui buku hasil scan ke tabel `buku`.
     */
    public function save(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'isbn' => 'required|string|max:20',
            'book_name' => 'required_without:title|nullable|string|max:255',
            'title' => 'required_without:book_name|nullable|string|max:255',
            'author' => 'required|string|max:150',
            'cover' => 'nullable|string|max:255',
            'cover_url' => 'nullable|string|max:255',
            'synopsis' => 'nullable|string',
            'release_date' => 'nullable|date',
            'year' => 'nullable|integer',
            'page' => 'nullable|integer|min:1',
            'pages' => 'nullable|integer|min:1',
            'country' => 'nullable|string|max:100',
            'genre' => 'nullable|string|max:100',
            'status_validasi' => 'nullable|in:menunggu,valid,ditolak',
        ]);

        $cleanCode = preg_replace('/[^0-9X]/i', '', $validated['isbn']) ?: $validated['isbn'];
        $cleanCode = mb_substr($cleanCode, 0, 20);

        $releaseDate = $validated['release_date'] ?? null;
        if (! $releaseDate && ! empty($validated['year'])) {
            $releaseDate = sprintf('%04d-01-01', (int) $validated['year']);
        }

        $attributes = [
            'id_user' => auth('sanctum')->user()?->id,
            'book_name' => $validated['book_name'] ?? $validated['title'],
            'author' => $validated['author'],
            'cover' => $validated['cover'] ?? $validated['cover_url'] ?? null,
            'synopsis' => $validated['synopsis'] ?? null,
            'release_date' => $releaseDate,
            'page' => $validated['page'] ?? $validated['pages'] ?? null,
            'country' => $validated['country'] ?? null,
            'genre' => $validated['genre'] ?? null,
            'status_validasi' => $validated['status_validasi'] ?? 'menunggu',
        ];

        $book = Book::updateOrCreate(['isbn' => $cleanCode], $attributes);

        return response()->json([
            'success' => true,
            'message' => 'Buku berhasil disimpan ke rak bacaan.',
            'data' => $book,
        ]);
    }
}
