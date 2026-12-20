<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserBookRequest;
use App\Models\Buku;
use App\Models\UserBook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Buku::query()
            ->where('status_validasi', Buku::STATUS_VALID)
            ->orderByDesc('id_buku');

        if ($request->filled('q') && is_string($request->query('q'))) {
            $keyword = '%'.trim($request->query('q')).'%';
            $query->where(function ($sub) use ($keyword): void {
                $sub->where('book_name', 'like', $keyword)
                    ->orWhere('author', 'like', $keyword)
                    ->orWhere('isbn', 'like', $keyword);
            });
        }

        $books = $query->get()->map(fn (Buku $buku): array => $this->formatBook($buku));

        return response()->json([
            'success' => true,
            'message' => 'Daftar katalog buku berhasil diambil.',
            'data' => $books,
        ]);
    }

    public function submissions(Request $request): JsonResponse
    {
        $books = Buku::query()
            ->where('submitted_by_user_id', $request->user()->id)
            ->orderByDesc('id_buku')
            ->get()
            ->map(fn (Buku $buku): array => $this->formatBook($buku));

        return response()->json([
            'success' => true,
            'message' => 'Daftar pengajuan buku berhasil diambil.',
            'data' => $books,
        ]);
    }

    public function storeManual(StoreUserBookRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $userId = (int) $request->user()->id;
        $coverPath = null;

        if ($request->hasFile('sampul')) {
            $coverPath = $request->file('sampul')->store('books', 'public');
        }

        $releaseDate = ! empty($validated['tahun_terbit'])
            ? sprintf('%04d-01-01', (int) $validated['tahun_terbit'])
            : null;

        try {
            /** @var array{buku: Buku, user_book: UserBook} $result */
            $result = DB::transaction(function () use ($validated, $userId, $coverPath, $releaseDate): array {
                $buku = Buku::create([
                    'id_user' => null,
                    'submitted_by_user_id' => $userId,
                    'id_admin' => null,
                    'book_name' => $validated['judul'],
                    'author' => $validated['penulis'],
                    'publisher' => $validated['penerbit'] ?? null,
                    'isbn' => $validated['isbn'] ?? null,
                    'genre' => $validated['kategori'] ?? null,
                    'format' => $validated['format'] ?? 'Paperback',
                    'page' => $validated['halaman'] ?? null,
                    'release_date' => $releaseDate,
                    'synopsis' => $validated['sinopsis'] ?? null,
                    'country' => $validated['negara'] ?? null,
                    'cover' => $coverPath,
                    'status_validasi' => Buku::STATUS_MENUNGGU,
                ]);

                $status = $validated['status'] ?? UserBook::STATUS_MAU_DIBACA;
                $totalPages = isset($validated['halaman']) ? (int) $validated['halaman'] : 0;
                $currentPage = isset($validated['current_page']) ? (int) $validated['current_page'] : 0;

                if ($status === UserBook::STATUS_SUDAH_DIBACA && $totalPages > 0) {
                    $currentPage = $totalPages;
                }

                $userBook = UserBook::create([
                    'user_id' => $userId,
                    'book_id' => $buku->id_buku,
                    'status' => $status,
                    'current_page' => $currentPage,
                    'total_pages' => $totalPages,
                    'rating' => null,
                    'finished_at' => null,
                ]);

                $persistedBuku = Buku::query()
                    ->where('id_buku', $buku->id_buku)
                    ->where('submitted_by_user_id', $userId)
                    ->firstOrFail();

                $persistedUserBook = UserBook::query()
                    ->where('id', $userBook->id)
                    ->where('user_id', $userId)
                    ->where('book_id', $buku->id_buku)
                    ->firstOrFail();

                return [
                    'buku' => $persistedBuku,
                    'user_book' => $persistedUserBook,
                ];
            });
        } catch (Throwable $e) {
            if ($coverPath !== null) {
                Storage::disk('public')->delete($coverPath);
            }

            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Buku berhasil ditambahkan ke pengajuan dan koleksi pribadi.',
            'data' => $this->formatBook($result['buku']),
            'user_book' => $this->formatUserBook($result['user_book']),
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatUserBook(UserBook $userBook): array
    {
        $totalPages = (int) $userBook->total_pages;
        $currentPage = (int) $userBook->current_page;

        return [
            'id' => $userBook->id,
            'user_id' => $userBook->user_id,
            'book_id' => $userBook->book_id,
            'status' => $userBook->status,
            'status_label' => $userBook->statusLabel(),
            'current_page' => $currentPage,
            'last_page' => $currentPage,
            'total_pages' => $totalPages,
            'current_session_progress' => $totalPages > 0
                ? round(min($currentPage, $totalPages) / $totalPages, 4)
                : 0.0,
            'rating' => $userBook->rating,
            'finished_at' => $userBook->finished_at?->toIso8601String(),
            'created_at' => $userBook->created_at?->toIso8601String(),
            'updated_at' => $userBook->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatBook(Buku $buku): array
    {
        $coverUrl = null;
        if (! empty($buku->cover)) {
            $coverUrl = str_starts_with($buku->cover, 'images/')
                ? asset($buku->cover)
                : asset('storage/'.$buku->cover);
        }

        return [
            'id_buku' => $buku->id_buku,
            'submitted_by_user_id' => $buku->submitted_by_user_id,
            'judul' => $buku->book_name,
            'penulis' => $buku->author,
            'penerbit' => $buku->publisher,
            'isbn' => $buku->isbn,
            'kategori' => $buku->genre,
            'format' => $buku->format,
            'halaman' => $buku->page,
            'tahun_terbit' => $buku->release_date?->year,
            'release_date' => $buku->release_date?->format('Y-m-d'),
            'sinopsis' => $buku->synopsis,
            'negara' => $buku->country,
            'sampul_url' => $coverUrl,
            'status_validasi' => $buku->status_validasi,
            'created_at' => $buku->created_at?->toIso8601String(),
        ];
    }
}
