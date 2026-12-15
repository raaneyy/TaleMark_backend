<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class BookApiController extends Controller
{
    /**
     * F009: Mengambil daftar buku & memfilter berdasarkan genre, negara, dan tahun
     */
    public function index(Request $request): JsonResponse
    {
        $query = DB::table('buku')
            ->whereIn('status_validasi', ['valid', 'disetujui']);

        if ($request->filled('genre') && $request->query('genre') !== 'All') {
            $query->where('genre', 'like', '%'.$request->query('genre').'%');
        }

        if ($request->filled('country') && $request->query('country') !== 'All') {
            $query->where('country', $request->query('country'));
        }

        if ($request->filled('year') && $request->query('year') !== 'All') {
            $query->whereYear('release_date', $request->query('year'));
        }

        if ($request->filled('search')) {
            $keyword = $request->query('search');
            $query->where(function ($query) use ($keyword) {
                $query->where('book_name', 'like', '%'.$keyword.'%')
                    ->orWhere('author', 'like', '%'.$keyword.'%');
            });
        }

        $books = $query->orderByDesc('id_buku')->get();
        $data = $books->map(function (object $book): array {
            $isbn = preg_replace('/[^0-9Xx]/', '', (string) $book->isbn);
            $coverUrl = ($book->cover_url ?? null) ?: (($book->cover ?? null) ?: (
                $isbn !== '' ? "https://covers.openlibrary.org/b/isbn/{$isbn}-M.jpg?default=false" : null
            ));
            if (! empty($book->cover)) {
                $coverUrl = str_starts_with($book->cover, 'http')
                    ? $book->cover
                    : asset($book->cover);
            } else {
                $coverUrl = $isbn !== ''
                    ? "https://covers.openlibrary.org/b/isbn/{$isbn}-M.jpg?default=false"
                    : null;
            }
            $averageRating = DB::table('review')
                ->where('id_buku', $book->id_buku)
                ->avg('rating');

            return [
                'id_buku' => $book->id_buku,
                'book_name' => $book->book_name,
                'author' => $book->author ?? 'Penulis Tidak Diketahui',
                'genre' => $book->genre ?? '-',
                'country' => $book->country ?? '-',
                'release_date' => $book->release_date,
                'tahun' => $book->release_date ? date('Y', strtotime($book->release_date)) : '-',
                'synopsis' => $book->synopsis ?? '',
                'page' => $book->page ?? 0,
                'isbn' => $book->isbn,
                'cover' => $coverUrl,
                'cover_url' => $coverUrl,
                'rating' => $averageRating !== null ? round((float) $averageRating, 1) : 0.0,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Daftar buku berhasil dimuat',
            'total' => $data->count(),
            'data' => $data,
        ]);
    }

    public function searchOpenLibrary(Request $request)
    {
        $keyword = $request->query('search');

        if (! $keyword) {
            return response()->json([
                'success' => false,
                'message' => 'Kata kunci wajib diisi',
            ], 422);
        }

        $response = Http::get(
            'https://openlibrary.org/search.json',
            [
                'q' => $keyword,
                'limit' => 20,
            ]
        );

        if ($response->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data Open Library',
            ], 502);
        }

        $books = collect($response->json()['docs'] ?? [])
            ->map(function ($book) {
                return [
                    'book_name' => $book['title'] ?? null,
                    'author' => $book['author_name'][0] ?? null,
                    'isbn' => $book['isbn'][0] ?? null,
                    'release_year' => $book['first_publish_year'] ?? null,
                    'cover_url' => isset($book['cover_i'])
                        ? 'https://covers.openlibrary.org/b/id/'
                            .$book['cover_i'].'-M.jpg'
                        : null,
                ];
            });

        return response()->json([
            'success' => true,
            'total' => $books->count(),
            'data' => $books,
        ]);
    }

    /**
     * Mengambil daftar unik Genre, Negara, dan Tahun dari tabel buku
     * untuk mengisi pilihan filter di aplikasi Flutter
     */
    public function filterOptions()
    {
        $genres = DB::table('buku')
            ->whereIn('status_validasi', ['valid', 'disetujui'])
            ->whereNotNull('genre')
            ->distinct()
            ->pluck('genre');

        $countries = DB::table('buku')
            ->whereIn('status_validasi', ['valid', 'disetujui'])
            ->whereNotNull('country')
            ->distinct()
            ->pluck('country');

        $years = DB::table('buku')
            ->whereIn('status_validasi', ['valid', 'disetujui'])
            ->whereNotNull('release_date')
            ->selectRaw('YEAR(release_date) as tahun')
            ->distinct()
            ->orderBy('tahun', 'desc')
            ->pluck('tahun');

        return response()->json([
            'success' => true,
            'genres' => $genres,
            'countries' => $countries,
            'years' => $years,
        ]);
    }
}
