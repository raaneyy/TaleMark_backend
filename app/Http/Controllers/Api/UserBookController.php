<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateReadingStatusRequest;
use App\Models\Buku;
use App\Models\UserBook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class UserBookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = UserBook::query()
            ->with('buku')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if ($request->filled('status') && is_string($request->query('status'))) {
            $normalized = UserBook::normalizeStatus($request->query('status'));

            if ($normalized !== null) {
                $query->where('status', $normalized);
            }
        }

        $items = $query->get()->map(fn (UserBook $item): array => $this->formatUserBook($item));

        return response()->json([
            'success' => true,
            'message' => 'Daftar status bacaan buku berhasil diambil.',
            'data' => $items,
        ]);
    }

    public function updateStatus(UpdateReadingStatusRequest $request, Buku $buku): JsonResponse
    {
        $userId = (int) $request->user()->id;

        if ($buku->status_validasi !== Buku::STATUS_VALID && (int) $buku->submitted_by_user_id !== $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk mengatur status buku ini.',
                'errors' => new stdClass,
            ], 403);
        }

        $validated = $request->validated();
        $status = $validated['status'];

        $result = DB::transaction(function () use ($userId, $buku, $status, $validated): array {
            $existing = UserBook::query()
                ->where('user_id', $userId)
                ->where('book_id', $buku->id_buku)
                ->lockForUpdate()
                ->first();

            $created = $existing === null;

            $totalPages = $existing?->total_pages ?: (int) ($buku->page ?? 0);
            $currentPage = (int) ($validated['current_page'] ?? ($existing?->current_page ?? 0));

            if ($totalPages > 0
                && array_key_exists('current_page', $validated)
                && $validated['current_page'] !== null
                && $validated['current_page'] > $totalPages) {
                throw ValidationException::withMessages([
                    'current_page' => ['Halaman saat ini tidak boleh melebihi total halaman buku.'],
                ]);
            }

            if ($totalPages > 0) {
                $currentPage = min($currentPage, $totalPages);
            }

            if ($status === UserBook::STATUS_SUDAH_DIBACA && $totalPages > 0) {
                $currentPage = $totalPages;
            }

            $finishedAt = $status === UserBook::STATUS_SUDAH_DIBACA
                ? ($existing?->finished_at ?? now())
                : null;

            $userBook = UserBook::updateOrCreate(
                [
                    'user_id' => $userId,
                    'book_id' => $buku->id_buku,
                ],
                [
                    'status' => $status,
                    'current_page' => $currentPage,
                    'total_pages' => $totalPages,
                    'finished_at' => $finishedAt,
                ],
            );

            $persisted = UserBook::query()
                ->with('buku')
                ->where('id', $userBook->id)
                ->where('user_id', $userId)
                ->where('book_id', $buku->id_buku)
                ->firstOrFail();

            return [
                'created' => $created,
                'record' => $persisted,
            ];
        });

        /** @var UserBook $persisted */
        $persisted = $result['record'];
        $httpStatus = $result['created'] ? 201 : 200;

        return response()->json([
            'success' => true,
            'message' => $result['created']
                ? 'Status bacaan buku berhasil disimpan.'
                : 'Status bacaan buku berhasil diperbarui.',
            'data' => $this->formatUserBook($persisted),
        ], $httpStatus);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatUserBook(UserBook $item): array
    {
        $totalPages = (int) ($item->total_pages ?: $item->buku?->page ?: 0);
        $currentPage = (int) $item->current_page;

        return [
            'id' => $item->id,
            'user_id' => $item->user_id,
            'book_id' => $item->book_id,
            'status' => $item->status,
            'status_label' => $item->statusLabel(),
            'current_page' => $currentPage,
            'last_page' => $currentPage,
            'total_pages' => $totalPages,
            'current_session_progress' => $totalPages > 0
                ? round(min($currentPage, $totalPages) / $totalPages, 4)
                : 0.0,
            'finished_at' => $item->finished_at?->toIso8601String(),
            'updated_at' => $item->updated_at?->toIso8601String(),
            'book' => $item->buku ? [
                'id_buku' => $item->buku->id_buku,
                'judul' => $item->buku->book_name,
                'penulis' => $item->buku->author,
                'penerbit' => $item->buku->publisher,
                'isbn' => $item->buku->isbn,
                'kategori' => $item->buku->genre,
                'total_pages' => $totalPages,
                'page' => $totalPages,
                'halaman' => $totalPages,
                'status_validasi' => $item->buku->status_validasi,
            ] : null,
        ];
    }
}
