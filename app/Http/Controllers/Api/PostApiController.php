<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PostApiController extends Controller
{
    private function blockedResponse()
    {
        return response()->json([
            'success' => false,
            'message' => 'Akun pengguna tidak aktif atau diblokir.',
        ], 403);
    }

    // Daftar unggahan: semua yang 'public' + yang 'privat' milik sendiri
    public function index(Request $request)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $posts = DB::table('post')
            ->join('users', 'post.id_user', '=', 'users.id')
            ->leftJoin('kutipan', 'post.id_kutipan', '=', 'kutipan.id_kutipan')
            ->leftJoin('buku', 'kutipan.id_buku', '=', 'buku.id_buku')
            ->where(function ($query) use ($user) {
                $query->where('post.post_status', 'public')
                      ->orWhere('post.id_user', $user->id);
            })
            ->orderBy('post.created_at', 'desc')
            ->select(
                'post.id_post',
                'post.id_user',
                'post.id_kutipan',
                'post.post_status',
                'post.caption',
                'post.created_at',
                'post.update_at',
                'users.name as author_name',
                'users.email as author_email',
                'kutipan.isi_kutipan',
                'buku.book_name',
                'buku.author as book_author'
            )
            ->get();

        $hasil = [];
        foreach ($posts as $item) {
            // Handle sederhana dari depan email (nopal@gmail.com -> @nopal)
            $emailParts = explode('@', (string) $item->author_email);
            $handle = '@' . ($emailParts[0] ?? 'reader');

            $hasil[] = [
                'id_post' => (int) $item->id_post,
                'id_user' => (int) $item->id_user,
                'id_kutipan' => $item->id_kutipan ? (int) $item->id_kutipan : null,
                'post_status' => $item->post_status,
                'caption' => $item->caption ?? '',
                'created_at' => $item->created_at,
                'update_at' => $item->update_at,
                'author_name' => $item->author_name ?? 'Pengguna',
                'author_handle' => $handle,
                'isi_kutipan' => $item->isi_kutipan,
                'book_name' => $item->book_name,
                'book_author' => $item->book_author,
                'is_owner' => ((int) $item->id_user === (int) $user->id),
            ];
        }

        return response()->json([
            'success' => true,
            'total' => count($hasil),
            'data' => $hasil,
        ]);
    }

    // Membuat unggahan baru
    public function store(Request $request)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $validated = $request->validate([
            'caption' => 'required|string|max:2000',
            'post_status' => 'nullable|in:public,privat',
            'id_kutipan' => 'nullable|integer|exists:kutipan,id_kutipan',
        ]);

        $now = now();
        $idPost = DB::table('post')->insertGetId([
            'id_user' => $user->id,
            'id_kutipan' => $validated['id_kutipan'] ?? null,
            'post_status' => $validated['post_status'] ?? 'public',
            'caption' => trim($validated['caption']),
            'created_at' => $now,
            'update_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Unggahan berhasil dibagikan!',
            'data' => [
                'id_post' => (int) $idPost,
                'id_user' => (int) $user->id,
                'post_status' => $validated['post_status'] ?? 'public',
                'caption' => trim($validated['caption']),
            ],
        ], 201);
    }

    // Mengubah unggahan milik sendiri
    public function update(Request $request, $idPost)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $post = DB::table('post')->where('id_post', $idPost)->first();
        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Unggahan tidak ditemukan.',
            ], 404);
        }

        if ((int) $post->id_user !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak memiliki izin untuk mengubah unggahan ini.',
            ], 403);
        }

        $validated = $request->validate([
            'caption' => 'required|string|max:2000',
            'post_status' => 'nullable|in:public,privat',
        ]);

        DB::table('post')
            ->where('id_post', $idPost)
            ->update([
                'caption' => trim($validated['caption']),
                'post_status' => $validated['post_status'] ?? $post->post_status,
                'update_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Unggahan berhasil diperbarui!',
        ]);
    }

    // Menghapus unggahan milik sendiri
    public function destroy(Request $request, $idPost)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $post = DB::table('post')->where('id_post', $idPost)->first();
        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Unggahan tidak ditemukan.',
            ], 404);
        }

        if ((int) $post->id_user !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak memiliki izin untuk menghapus unggahan ini.',
            ], 403);
        }

        DB::table('post')->where('id_post', $idPost)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Unggahan berhasil dihapus.',
        ]);
    }
}
