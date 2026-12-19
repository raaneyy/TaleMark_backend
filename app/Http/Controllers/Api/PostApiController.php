<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BlockHelper;
use App\Services\PostFeedService;
use Carbon\Carbon;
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

    private function formatTimeAgo($timestamp)
    {
        if (empty($timestamp)) {
            return 'Baru saja';
        }
        try {
            $waktu = Carbon::parse($timestamp);
            $selisihDetik = max(0, now()->timestamp - $waktu->timestamp);

            if ($selisihDetik < 60) {
                return 'Baru saja';
            }
            if ($selisihDetik < 3600) {
                return floor($selisihDetik / 60) . ' menit lalu';
            }
            if ($selisihDetik < 86400) {
                return floor($selisihDetik / 3600) . ' jam lalu';
            }
            $hari = (int) floor($selisihDetik / 86400);
            if ($hari === 1) {
                return 'Kemarin';
            }
            if ($hari < 7) {
                return $hari . ' hari lalu';
            }
            return $waktu->format('d M Y');
        } catch (\Throwable $e) {
            return 'Baru saja';
        }
    }

// Daftar unggahan: semua yang 'public' + yang 'privat' milik sendiri
public function index(Request $request)
{
    $user = $request->user();
    if (($user->status_akun ?? 'aktif') !== 'aktif') {
        return $this->blockedResponse();
    }

    $hasil = PostFeedService::fetchPosts($user, ['limit' => 50]);
    $blockedByMeIds = BlockHelper::getBlockedByMeIds((int) $user->id);

    // Cek apakah Feed kosong karena ada unggahan publik milik akun yang diblokir user login
    $hiddenByBlock = empty($hasil) && !empty($blockedByMeIds) && DB::table('post')
        ->join('users', 'post.id_user', '=', 'users.id')
        ->where('users.status_akun', 'aktif')
        ->where('post.post_status', 'public')
        ->where('post.disembunyikan_admin', false)
        ->whereIn('post.id_user', $blockedByMeIds)
        ->exists();

    return response()->json([
        'success' => true,
        'total' => count($hasil),
        'hidden_by_block' => $hiddenByBlock,
        'data' => $hasil,
    ]);
}

// GET /api/posts/search?q=... : mencari postingan di caption, kutipan, judul buku, atau penulis buku
    public function search(Request $request)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $keyword = trim((string) $request->query('q', ''));
        if (mb_strlen($keyword) < 2) {
            return response()->json([
                'success' => false,
                'message' => 'Kata kunci pencarian minimal 2 karakter.',
            ], 422);
        }

        if (mb_strlen($keyword) > 100) {
            return response()->json([
                'success' => false,
                'message' => 'Kata kunci pencarian maksimal 100 karakter.',
            ], 422);
        }

        $hasil = PostFeedService::fetchPosts($user, [
            'search' => $keyword,
            'limit' => 20,
        ]);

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

    // Toggle suka / batal suka pada postingan utama
    public function toggleLike(Request $request, $idPost)
    {
     $user = $request->user();
     if (($user->status_akun ?? 'aktif') !== 'aktif') {
         return $this->blockedResponse();
     }

     $post = DB::table('post')->where('id_post', $idPost)->first();
     if (!$post || !empty($post->disembunyikan_admin) || BlockHelper::isBlockedBetween((int) $user->id, (int) $post->id_user)) {
       return BlockHelper::notAvailableResponse();
    }

     if ($post->post_status === 'privat' && (int) $post->id_user !== (int) $user->id) {
         return response()->json([
             'success' => false,
             'message' => 'Kamu tidak memiliki izin menyukai unggahan ini.',
         ], 403);
     }

     $existing = DB::table('post_user_likes')
         ->where('id_post', $idPost)
         ->where('id_user', $user->id)
         ->first();

     if ($existing) {
         DB::table('post_user_likes')->where('id', $existing->id)->delete();
         $liked = false;
     } else {
         DB::table('post_user_likes')->insert([
             'id_post' => (int) $idPost,
             'id_user' => $user->id,
             'created_at' => now(),
         ]);
         $liked = true;
     }

     $totalLikes = DB::table('post_user_likes')
         ->where('id_post', $idPost)
         ->count();

     return response()->json([
         'success' => true,
         'liked' => $liked,
         'likes_count' => (int) $totalLikes,
     ]);
 }
}
