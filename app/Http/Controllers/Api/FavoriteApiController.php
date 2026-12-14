<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FavoriteApiController extends Controller
{
    private function blockedResponse()
    {
        return response()->json([
            'success' => false,
            'message' => 'Akun pengguna tidak aktif atau diblokir.',
        ], 403);
    }

    // Mengambil daftar buku favorit milik pengguna yang sedang login
    public function index(Request $request)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $favorites = DB::table('buku_favorit')
            ->join('buku', 'buku_favorit.id_buku', '=', 'buku.id_buku')
            ->where('buku_favorit.id_user', $user->id)
            ->orderBy('buku_favorit.created_at', 'desc')
            ->select(
                'buku_favorit.id_favorit',
                'buku_favorit.created_at as favorited_at',
                'buku.*'
            )
            ->get();

        $hasil = [];
        $favoriteIds = [];

        foreach ($favorites as $item) {
            $favoriteIds[] = (int) $item->id_buku;

            $avgRating = DB::table('review')
                ->where('id_buku', $item->id_buku)
                ->avg('rating');

            $isbnClean = $item->isbn ? preg_replace('/[^0-9Xx]/', '', $item->isbn) : null;
            $coverUrl = $isbnClean
                ? "https://covers.openlibrary.org/b/isbn/{$isbnClean}-M.jpg?default=false"
                : null;

            $hasil[] = [
                'id_favorit' => (int) $item->id_favorit,
                'id_buku' => (int) $item->id_buku,
                'book_name' => $item->book_name ?? 'Tanpa Judul',
                'author' => $item->author ?? 'Penulis Tidak Diketahui',
                'genre' => $item->genre ?? '-',
                'country' => $item->country ?? '-',
                'tahun' => $item->release_date ? date('Y', strtotime($item->release_date)) : '-',
                'synopsis' => $item->synopsis ?? '',
                'page' => (int) ($item->page ?? 0),
                'isbn' => $item->isbn,
                'cover_url' => $coverUrl,
                'rating' => $avgRating ? round((float) $avgRating, 1) : 0.0,
            ];
        }

        return response()->json([
            'success' => true,
            'total' => count($hasil),
            'favorite_ids' => $favoriteIds,
            'data' => $hasil,
        ]);
    }

    // Menambah atau menghapus buku dari daftar favorit (toggle)
    public function toggle(Request $request)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $validated = $request->validate([
            'id_buku' => 'required|integer|exists:buku,id_buku',
        ]);

        $idBuku = (int) $validated['id_buku'];

        $existing = DB::table('buku_favorit')
            ->where('id_user', $user->id)
            ->where('id_buku', $idBuku)
            ->first();

        if ($existing) {
            DB::table('buku_favorit')
                ->where('id_favorit', $existing->id_favorit)
                ->delete();

            return response()->json([
                'success' => true,
                'is_favorite' => false,
                'message' => 'Buku dihapus dari daftar favorit.',
            ]);
        }

        DB::table('buku_favorit')->insert([
            'id_user' => $user->id,
            'id_buku' => $idBuku,
        ]);

        return response()->json([
            'success' => true,
            'is_favorite' => true,
            'message' => 'Buku ditambahkan ke daftar favorit.',
        ], 201);
    }
}
