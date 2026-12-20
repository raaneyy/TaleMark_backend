<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BlockHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewApiController extends Controller
{
    // Akun yang tidak aktif/diblokir tidak boleh menulis atau menghapus ulasan
    private function akunAktif($user): bool
    {
        return ($user->status_akun ?? 'aktif') === 'aktif';
    }

    // Cek apakah buku ada dan sudah valid
    private function bukuValid(int $idBuku): bool
    {
        return DB::table('buku')
            ->where('id_buku', $idBuku)
            ->where('status_validasi', 'valid')
            ->exists();
    }

    // GET /api/books/{idBuku}/reviews : daftar ulasan + rata-rata rating
    public function index(Request $request, $idBuku)
    {
        $idBuku = (int) $idBuku;

        if (!$this->bukuValid($idBuku)) {
            return response()->json(['success' => false, 'message' => 'Buku tidak ditemukan.'], 404);
        }

        // Kalau Flutter mengirim token, kita tahu mana ulasan milik pengguna ini
        $authUser = $request->user('sanctum');
        $myId = $authUser ? (int) $authUser->id : null;
        $blockedIds = $myId !== null ? BlockHelper::getBlockedUserIds($myId) : [];

        $rows = DB::table('review')
            ->join('users', 'review.id_user', '=', 'users.id')
            ->where('review.id_buku', $idBuku)
            ->when(!empty($blockedIds), function ($q) use ($blockedIds) {
             $q->whereNotIn('review.id_user', $blockedIds);
            })
            ->orderBy('review.created_at', 'desc')
            ->select(
                'review.id_review',
                'review.id_user',
                'review.rating',
                'review.review',
                'review.created_at',
                'users.name'
            )
            ->get();

        $data = [];
        $myReview = null;

        foreach ($rows as $r) {
            $item = [
                'id_review' => (int) $r->id_review,
                'name' => $r->name,
                'rating' => (int) $r->rating,
                'review' => $r->review ?? '',
                'created_at' => $r->created_at,
                'is_mine' => $myId !== null && (int) $r->id_user === $myId,
            ];
            if ($item['is_mine']) {
                $myReview = $item;
            }
            $data[] = $item;
        }

        $avg = DB::table('review')->where('id_buku', $idBuku)->avg('rating');

        return response()->json([
            'success' => true,
            'total' => count($data),
            'average_rating' => $avg ? round((float) $avg, 1) : 0.0,
            'my_review' => $myReview,
            'data' => $data,
        ]);
    }

    // POST /api/books/{idBuku}/reviews : simpan ulasan (baru atau perbarui)
    public function store(Request $request, $idBuku)
    {
        $idBuku = (int) $idBuku;

        $validated = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'review' => 'nullable|string|max:2000',
        ], [
            'rating.required' => 'Rating wajib diisi.',
            'rating.integer' => 'Rating harus berupa angka.',
            'rating.between' => 'Rating harus antara 1 sampai 5.',
            'review.max' => 'Ulasan maksimal 2000 karakter.',
        ]);

        if (!$this->bukuValid($idBuku)) {
            return response()->json(['success' => false, 'message' => 'Buku tidak ditemukan.'], 404);
        }

        $user = $request->user();
        if (!$this->akunAktif($user)) {
            return response()->json(['success' => false, 'message' => 'Akun pengguna tidak aktif atau diblokir.'], 403);
        }

        $existing = DB::table('review')
            ->where('id_user', $user->id)
            ->where('id_buku', $idBuku)
            ->first();

        if ($existing) {
            DB::table('review')->where('id_review', $existing->id_review)->update([
                'rating' => $validated['rating'],
                'review' => $validated['review'] ?? null,
            ]);

            return response()->json(['success' => true, 'message' => 'Ulasan berhasil diperbarui.']);
        }

        DB::table('review')->insert([
            'id_user' => $user->id,
            'id_buku' => $idBuku,
            'rating' => $validated['rating'],
            'review' => $validated['review'] ?? null,
        ]);

        return response()->json(['success' => true, 'message' => 'Ulasan berhasil disimpan.'], 201);
    }

    // DELETE /api/reviews/{idReview} : hapus ulasan milik sendiri
    public function destroy(Request $request, $idReview)
    {
        $user = $request->user();
        if (!$this->akunAktif($user)) {
            return response()->json(['success' => false, 'message' => 'Akun pengguna tidak aktif atau diblokir.'], 403);
        }

        $deleted = DB::table('review')
            ->where('id_review', (int) $idReview)
            ->where('id_user', $user->id) // hanya boleh menghapus milik sendiri
            ->delete();

        if (!$deleted) {
            return response()->json(['success' => false, 'message' => 'Ulasan tidak ditemukan.'], 404);
        }

        return response()->json(['success' => true, 'message' => 'Ulasan dihapus.']);
    }
}
