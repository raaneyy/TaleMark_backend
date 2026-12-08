<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FavoriteApiController extends Controller
{
    /**
     * Menyelaraskan akun login Sanctum (tabel users) dengan tabel user (id_user)
     * agar memenuhi relasi Foreign Key pada tabel buku_favorit.
     */
    private function resolveAppUserId($authUser): ?int
    {
        $appUser = DB::table('user')
            ->where('email', $authUser->email)
            ->first();

        if ($appUser) {
            if ($appUser->status_akun !== 'aktif') {
                return null;
            }

            return (int) $appUser->id_user;
        }

        return (int) DB::table('user')->insertGetId([
            'name' => $authUser->name,
            'email' => $authUser->email,
            'password' => $authUser->password ?? bcrypt(Str::random(16)),
            'status_akun' => 'aktif',
        ]);
    }

    // Mengambil daftar buku favorit milik pengguna yang sedang login
    public function index(Request $request)
    {
        $idUser = $this->resolveAppUserId($request->user());
        if ($idUser === null) {
            return response()->json([
                'success' => false,
                'message' => 'Akun pengguna tidak aktif atau diblokir.',
            ], 403);
        }

        $favorites = DB::table('buku_favorit')
            ->join('buku', 'buku_favorit.id_buku', '=', 'buku.id_buku')
            ->where('buku_favorit.id_user', $idUser)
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

            $isbnClean = preg_replace('/[^0-9Xx]/', '', (string) $item->isbn);
            $coverUrl = $item->cover_url ?: ($item->cover ?: (
                $isbnClean !== ''
                    ? "https://covers.openlibrary.org/b/isbn/{$isbnClean}-M.jpg?default=false"
                    : null
            ));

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
        $validated = $request->validate([
            'id_buku' => 'required|integer|exists:buku,id_buku',
        ]);

        $idUser = $this->resolveAppUserId($request->user());
        if ($idUser === null) {
            return response()->json([
                'success' => false,
                'message' => 'Akun pengguna tidak aktif atau diblokir.',
            ], 403);
        }

        $idBuku = (int) $validated['id_buku'];

        $existing = DB::table('buku_favorit')
            ->where('id_user', $idUser)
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
            'id_user' => $idUser,
            'id_buku' => $idBuku,
        ]);

        return response()->json([
            'success' => true,
            'is_favorite' => true,
            'message' => 'Buku ditambahkan ke daftar favorit.',
        ], 201);
    }
}
