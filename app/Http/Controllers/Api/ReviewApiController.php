<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReviewApiController extends Controller
{
    // Sama seperti di FavoriteApiController: mencari id_user di tabel `user`
    // berdasarkan email akun yang sedang login.
    private function resolveAppUserId($authUser): ?int
    {
        $appUser = DB::table('user')->where('email', $authUser->email)->first();

        if ($appUser) {
            return $appUser->status_akun === 'aktif' ? (int) $appUser->id_user : null;
        }

        return (int) DB::table('user')->insertGetId([
            'name' => $authUser->name,
            'email' => $authUser->email,
            'password' => $authUser->password ?? bcrypt(Str::random(16)),
            'status_akun' => 'aktif',
        ]);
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
        $myId = null;
        if ($authUser) {
            $row = DB::table('user')->where('email', $authUser->email)->first();
            $myId = $row ? (int) $row->id_user : null;
        }

        $rows = DB::table('review')
            ->join('user', 'review.id_user', '=', 'user.id_user')
            ->where('review.id_buku', $idBuku)
            ->orderBy('review.created_at', 'desc')
            ->select('review.id_review', 'review.id_user', 'review.rating', 'review.review', 'review.created_at', 'user.name')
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

        $idUser = $this->resolveAppUserId($request->user());
        if ($idUser === null) {
            return response()->json(['success' => false, 'message' => 'Akun pengguna tidak aktif atau diblokir.'], 403);
        }

        $existing = DB::table('review')
            ->where('id_user', $idUser)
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
            'id_user' => $idUser,
            'id_buku' => $idBuku,
            'rating' => $validated['rating'],
            'review' => $validated['review'] ?? null,
        ]);

        return response()->json(['success' => true, 'message' => 'Ulasan berhasil disimpan.'], 201);
    }

    // DELETE /api/reviews/{idReview} : hapus ulasan milik sendiri
    public function destroy(Request $request, $idReview)
    {
        $idUser = $this->resolveAppUserId($request->user());
        if ($idUser === null) {
            return response()->json(['success' => false, 'message' => 'Akun pengguna tidak aktif atau diblokir.'], 403);
        }

        $deleted = DB::table('review')
            ->where('id_review', (int) $idReview)
            ->where('id_user', $idUser) // hanya boleh menghapus milik sendiri
            ->delete();

        if (!$deleted) {
            return response()->json(['success' => false, 'message' => 'Ulasan tidak ditemukan.'], 404);
        }

        return response()->json(['success' => true, 'message' => 'Ulasan dihapus.']);
    }
}
