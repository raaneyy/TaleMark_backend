<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LibraryBook;
use App\Services\ReadingActivityRecorder;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LibraryBookController extends Controller
{
    public function __construct(private readonly ReadingActivityRecorder $recorder) {}

    public function index(Request $request): JsonResponse
    {
        $this->normalizeStatusInput($request);
        // FIX #2: terima "true"/"false" dari query string.
        $this->normalizeBooleanInput($request, ['is_favorite']);

        $validated = $request->validate([
            'status' => ['sometimes', 'string', Rule::in(LibraryBook::STATUSES)],
            'is_favorite' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'string', Rule::in(['recent', 'rating'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $userId = $this->userId($request);

        $query = LibraryBook::query()->where('user_id', $userId);

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (array_key_exists('is_favorite', $validated)) {
            $query->where('is_favorite', $validated['is_favorite']);
        }

        if (($validated['sort'] ?? 'recent') === 'rating') {
            $query->orderByDesc('rating');
        } else {
            $query->orderByDesc('created_at');
        }

        $paginator = $query
            ->orderByDesc('id')
            ->paginate((int) ($validated['per_page'] ?? 20));

        $statusCounts = LibraryBook::query()
            ->where('user_id', $userId)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return response()->json([
            'success' => true,
            'data' => $paginator->getCollection()
                ->map(fn (LibraryBook $book): array => $this->bookData($book))
                ->values(),
            'pagination' => [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
            'counts' => [
                'currently_reading' => (int) ($statusCounts[LibraryBook::STATUS_CURRENTLY_READING] ?? 0),
                'read' => (int) ($statusCounts[LibraryBook::STATUS_FINISHED] ?? 0),
                'want_to_read' => (int) ($statusCounts[LibraryBook::STATUS_WANT_TO_READ] ?? 0),
                'favorites' => LibraryBook::query()
                    ->where('user_id', $userId)
                    ->where('is_favorite', true)
                    ->count(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatedBookData($request);
        $userId = $this->userId($request);
        $coverImage = $validated['cover_image'] ?? null;
        unset($validated['cover_image']);

        $this->normalizeGenres($validated);
        $this->validatePageRange($validated);

        if (($validated['status'] ?? LibraryBook::STATUS_CURRENTLY_READING) === LibraryBook::STATUS_FINISHED
            && ($validated['total_pages'] ?? 0) > 0) {
            $validated['current_page'] = $validated['total_pages'];
        }

        if ($coverImage instanceof UploadedFile) {
            $validated['cover_image_path'] = $this->storeCoverImage($coverImage, $userId);
        }

        $book = new LibraryBook($validated);
        $book->user_id = $userId;
        $book->save();

        // FIX #6: konsisten dengan update() -- buku yang langsung "finished"
        // saat ditambahkan juga dicatat sebagai aktivitas membaca.
        // Hapus blok ini kalau memang tidak ingin dihitung.
        if ($book->status === LibraryBook::STATUS_FINISHED) {
            $this->recorder->record($userId, (int) $book->current_page, true);
        }

        return response()->json([
            'success' => true,
            'message' => 'Buku berhasil ditambahkan ke library.',
            'data' => $this->bookData($book),
        ], 201);
    }

    public function show(Request $request, int $libraryBook): JsonResponse
    {
        $book = $this->findForUser($request, $libraryBook);

        return response()->json([
            'success' => true,
            'data' => $this->bookData($book),
        ]);
    }

    public function update(Request $request, int $libraryBook): JsonResponse
    {
        $book = $this->findForUser($request, $libraryBook);
        $validated = $this->validatedBookData($request, $book);
        $coverImage = $validated['cover_image'] ?? null;
        unset($validated['cover_image']);

        $this->normalizeGenres($validated);
        $this->validatePageRange($validated, $book);

        if (($validated['status'] ?? null) === LibraryBook::STATUS_FINISHED) {
            $totalPages = $validated['total_pages'] ?? $book->total_pages;

            if ($totalPages > 0) {
                $validated['current_page'] = $totalPages;
            }
        }

        $oldCurrentPage = (int) $book->current_page;
        $oldStatus = (string) $book->status;
        $oldCoverImagePath = $book->cover_image_path;

        // FIX #1: kalau client mengirim balik cover_url hasil output kita
        // (URL storage), anggap itu "tidak berubah" -- jangan hapus cover upload.
        if (array_key_exists('cover_url', $validated)
            && $validated['cover_url'] === $this->resolveCoverUrl($book)) {
            unset($validated['cover_url']);
        }

        if ($coverImage instanceof UploadedFile) {
            $validated['cover_image_path'] = $this->storeCoverImage($coverImage, $this->userId($request));
        } elseif (array_key_exists('cover_url', $validated)) {
            // cover_url benar-benar diganti (URL eksternal baru atau null).
            $validated['cover_image_path'] = null;
        }

        $book->fill($validated);
        $book->save();

        $this->deleteOldCoverImage($oldCoverImagePath, $book->cover_image_path);

        $pagesRead = max(0, (int) $book->current_page - $oldCurrentPage);
        if ((int) $book->total_pages > 0) {
            $pagesRead = min($pagesRead, (int) $book->total_pages);
        }

        $bookFinished = $oldStatus !== LibraryBook::STATUS_FINISHED
            && $book->status === LibraryBook::STATUS_FINISHED;

        // FIX #4: hanya catat aktivitas kalau memang ada progres baca.
        // Ubah rating/favorit/deskripsi tidak dihitung sebagai membaca.
        if ($pagesRead > 0 || $bookFinished) {
            $this->recorder->record($this->userId($request), $pagesRead, $bookFinished);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data buku berhasil diperbarui.',
            'data' => $this->bookData($book),
        ]);
    }

    public function destroy(Request $request, int $libraryBook): JsonResponse
    {
        $book = $this->findForUser($request, $libraryBook);
        $coverImagePath = $book->cover_image_path;
        $book->delete();
        $this->deleteOldCoverImage($coverImagePath, null);

        return response()->json([
            'success' => true,
            'message' => 'Buku berhasil dihapus dari library.',
        ]);
    }

    private function validatedBookData(Request $request, ?LibraryBook $book = null): array
    {
        $this->normalizeStatusInput($request);
        // Form multipart (upload cover) mengirim boolean sebagai string.
        $this->normalizeBooleanInput($request, ['is_favorite', 'is_archive_pick']);
        $input = $request->all();

        if (! array_key_exists('total_pages', $input)) {
            foreach (['page', 'halaman', 'number_of_pages', 'number_of_pages_median'] as $pageField) {
                if (array_key_exists($pageField, $input)) {
                    $request->merge(['total_pages' => $input[$pageField]]);

                    break;
                }
            }
        }

        if (! array_key_exists('current_page', $input) && array_key_exists('last_page', $input)) {
            $request->merge(['current_page' => $input['last_page']]);
        }

        $openLibraryKeyRule = Rule::unique('library_books', 'open_library_key')
            ->where('user_id', $this->userId($request));

        if ($book !== null) {
            $openLibraryKeyRule->ignore($book->id);
        }

        return $request->validate([
            'open_library_key' => ['nullable', 'string', 'max:100', $openLibraryKeyRule],
            'isbn' => [
                'nullable',
                'string',
                'max:32',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }

                    $isbn = preg_replace('/[\s-]/', '', $value);

                    if (preg_match('/^\d{9}[\dXx]$/', $isbn) !== 1 && preg_match('/^\d{13}$/', $isbn) !== 1) {
                        $fail('ISBN harus terdiri dari 10 atau 13 digit.');
                    }
                },
            ],
            'title' => [$book === null ? 'required' : 'sometimes', 'string', 'max:255'],
            'author' => [$book === null ? 'required' : 'sometimes', 'string', 'max:255'],
            'publisher' => ['sometimes', 'nullable', 'string', 'max:255'],
            'publication_year' => ['sometimes', 'nullable', 'integer', 'min:1000', 'max:'.now()->year],
            'total_pages' => ['sometimes', 'integer', 'min:0', 'max:5000'],
            'current_page' => ['sometimes', 'integer', 'min:0', 'max:5000'],
            'language' => ['sometimes', 'nullable', 'string', 'max:80'],
            'genres' => ['sometimes', 'nullable', 'array', 'max:20'],
            'genres.*' => ['string', 'max:100', 'distinct'],
            'genre' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'string', Rule::in(LibraryBook::STATUSES)],
            'rating' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:5'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'cover_url' => ['sometimes', 'nullable', 'url:http,https', 'max:2048'],
            'cover_image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'format' => ['sometimes', 'nullable', 'string', 'max:50'],
            'readers' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'is_favorite' => ['sometimes', 'boolean'],
            'is_archive_pick' => ['sometimes', 'boolean'],
            'quotes' => ['sometimes', 'nullable', 'array', 'max:50'],
            'quotes.*.label' => ['required', 'string', 'max:100'],
            'quotes.*.text' => ['required', 'string', 'max:2000'],
        ]);
    }

    private function normalizeStatusInput(Request $request): void
    {
        $status = $request->input('status');

        if (! is_string($status)) {
            return;
        }

        $normalized = LibraryBook::normalizeStatus($status);

        if ($normalized !== null) {
            $request->merge(['status' => $normalized]);
        }
    }

    /**
     * Ubah string "true"/"false"/"yes"/"no"/"on"/"off" menjadi boolean asli
     * sebelum validasi. Nilai yang tidak dikenali dibiarkan agar tetap
     * ditolak oleh rule `boolean`.
     *
     * @param  array<int, string>  $fields
     */
    private function normalizeBooleanInput(Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            $value = $request->input($field);

            if (! is_string($value)) {
                continue;
            }

            $bool = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            if ($bool !== null) {
                $request->merge([$field => $bool]);
            }
        }
    }

    private function normalizeGenres(array &$validated): void
    {
        if (array_key_exists('genre', $validated) && ! array_key_exists('genres', $validated)) {
            $genre = $validated['genre'];
            $validated['genres'] = $genre === null || trim($genre) === '' ? [] : [$genre];
        }

        unset($validated['genre']);
    }

    private function validatePageRange(array $validated, ?LibraryBook $book = null): void
    {
        $totalPages = $validated['total_pages'] ?? $book?->total_pages ?? 0;
        $currentPage = $validated['current_page'] ?? $book?->current_page ?? 0;

        if ($totalPages > 0 && $currentPage > $totalPages) {
            throw ValidationException::withMessages([
                'current_page' => ['Halaman yang sedang dibaca tidak boleh melebihi total halaman.'],
            ]);
        }
    }

    private function findForUser(Request $request, int $libraryBook): LibraryBook
    {
        return LibraryBook::query()
            ->where('user_id', $this->userId($request))
            ->findOrFail($libraryBook);
    }

    private function userId(Request $request): int
    {
        return (int) $request->user()->getAuthIdentifier();
    }

    private function storeCoverImage(UploadedFile $image, int $userId): string
    {
        $path = $image->storePublicly("library-covers/{$userId}", 'public');

        if ($path === false) {
            throw new \RuntimeException('Cover image could not be stored.');
        }

        return $path;
    }

    private function deleteOldCoverImage(?string $oldPath, ?string $newPath): void
    {
        if ($oldPath !== null && $oldPath !== $newPath && ! Storage::disk('public')->delete($oldPath)) {
            Log::warning('A library book cover image could not be deleted.', [
                'path' => $oldPath,
            ]);
        }
    }

    /**
     * URL cover yang dilihat client: file upload (jika ada) atau URL eksternal.
     */
    private function resolveCoverUrl(LibraryBook $book): ?string
    {
        // Minor fix: pakai Storage::url() supaya tidak bergantung pada
        // scheme/host request (aman di belakang proxy).
        return $book->cover_image_path !== null
            ? Storage::disk('public')->url($book->cover_image_path)
            : $book->cover_url;
    }

    /**
     * @return array<string, mixed>
     */
    private function bookData(LibraryBook $book): array
    {
        $genres = $book->genres ?? [];
        $coverUrl = $this->resolveCoverUrl($book);
        $totalPages = (int) ($book->total_pages ?? 0);
        $currentPage = (int) ($book->current_page ?? 0);
        $progress = $totalPages > 0
            ? round(min($currentPage, $totalPages) / $totalPages, 4)
            : 0.0;

        return [
            'id' => $book->id,
            'open_library_key' => $book->open_library_key,
            'isbn' => $book->isbn,
            'title' => $book->title,
            'author' => $book->author,
            'publisher' => $book->publisher,
            'publication_year' => $book->publication_year,
            'year' => $book->publication_year,
            'total_pages' => $book->total_pages,
            'page' => $book->total_pages,
            'halaman' => $book->total_pages,
            'current_page' => $book->current_page,
            // FIX #3: pakai $progress yang sudah di-clamp.
            'progress' => $progress,
            'language' => $book->language,
            'genres' => $genres,
            'genre' => implode(', ', $genres),
            'status' => $book->status,
            'rating' => $book->rating,
            'description' => $book->description,
            'cover_url' => $coverUrl,
            'format' => $book->format,
            'readers' => $book->readers,
            'is_favorite' => $book->is_favorite,
            'is_archive_pick' => $book->is_archive_pick,
            'quotes' => $book->quotes ?? [],
            'created_at' => $book->created_at,
            'updated_at' => $book->updated_at,
        ];
    }
}