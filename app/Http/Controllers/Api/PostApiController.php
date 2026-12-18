<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BlockHelper;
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
        $blockedIds = BlockHelper::getBlockedUserIds((int) $user->id);
        $blockedByMeIds = BlockHelper::getBlockedByMeIds((int) $user->id);

        $posts = DB::table('post')
            ->join('users', 'post.id_user', '=', 'users.id')
            ->leftJoin('kutipan', 'post.id_kutipan', '=', 'kutipan.id_kutipan')
            ->leftJoin('buku', 'kutipan.id_buku', '=', 'buku.id_buku')
            ->where(function ($query) use ($user) {
                $query->where('post.post_status', 'public')
                      ->orWhere('post.id_user', $user->id);
            })
            ->when(!empty($blockedIds), function ($query) use ($blockedIds) {
                $query->whereNotIn('post.id_user', $blockedIds);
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
                'users.username as author_username',
                'users.email as author_email',
                'kutipan.isi_kutipan',
                'buku.book_name',
                'buku.author as book_author'
            )
            ->get();

        // Hitung total komentar utama + seluruh balasan (reply) untuk setiap postingan
        $postIds = $posts->pluck('id_post')->all();

   // Hitung total komentar utama + balasan (tidak menghitung akun yang saling diblokir)
   $commentCounts = [];
   if (!empty($postIds)) {
       $allComments = DB::table('komentar')
           ->whereIn('id_post', $postIds)
           ->when(!empty($blockedIds), function ($q) use ($blockedIds) {
               $q->whereNotIn('id_user', $blockedIds);
           })
           ->select('id_post', 'reply')
           ->get();

       foreach ($allComments as $c) {
           $jumlah = 1; // Hitung 1 untuk komentar utama

           $replyText = trim((string) ($c->reply ?? ''));
           if ($replyText !== '') {
               $lines = preg_split("/\r\n|\n|\r/", $replyText);
               foreach ($lines as $line) {
                   $trimmed = trim($line);
                   if ($trimmed === '') {
                       continue;
                   }
                   // Saring balasan yang membawa |#id milik akun terblokir
                   if (
                       !empty($blockedIds) &&
                       preg_match('/^.+?\s*\[\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}\|#(\d+)\]:\s*/', $trimmed, $m) &&
                       in_array((int) $m[1], $blockedIds, true)
                   ) {
                       continue;
                   }
                   $jumlah++;
               }
           }

           $commentCounts[$c->id_post] = ($commentCounts[$c->id_post] ?? 0) + $jumlah;
       }
   }
        $likeCounts = [];
        $myLikes = [];

        if (!empty($postIds)) {
            $allLikes = DB::table('post_user_likes')
                ->whereIn('id_post', $postIds)
                ->select('id_post', 'id_user')
                ->get();

            foreach ($allLikes as $lk) {
                $likeCounts[$lk->id_post] = ($likeCounts[$lk->id_post] ?? 0) + 1;
                if ((int) $lk->id_user === (int) $user->id) {
                    $myLikes[$lk->id_post] = true;
                }
            }
        }

        // Ambil status laporan milik pengguna yang sedang login saja (menjaga kerahasiaan pelapor)
        $myReports = [];
        if (!empty($postIds)) {
            $reports = DB::table('laporan')
                ->where('id_user', $user->id)
                ->whereIn('id_post', $postIds)
                ->select('id_post', 'status_laporan')
                ->get();

            foreach ($reports as $rep) {
                $myReports[$rep->id_post] = $rep->status_laporan;
            }
        }

        $hasil = [];
        foreach ($posts as $item) {
            if (!empty($item->author_username)) {
                $handle = '@' . $item->author_username;
            } else {
                $emailParts = explode('@', (string) $item->author_email);
                $handle = '@' . ($emailParts[0] ?? 'reader');
            }

            $hasil[] = [
                'id_post' => (int) $item->id_post,
                'id_user' => (int) $item->id_user,
                'id_kutipan' => $item->id_kutipan ? (int) $item->id_kutipan : null,
                'post_status' => $item->post_status,
                'caption' => $item->caption ?? '',
                'created_at' => $item->created_at,
                'time_ago' => $this->formatTimeAgo($item->created_at),
                'update_at' => $item->update_at,
                'author_name' => $item->author_name ?? 'Pengguna',
                'author_handle' => $handle,
                'isi_kutipan' => $item->isi_kutipan,
                'book_name' => $item->book_name,
                'book_author' => $item->book_author,
                'comments_count' => (int) ($commentCounts[$item->id_post] ?? 0),
                'likes_count' => (int) ($likeCounts[$item->id_post] ?? 0),
                'is_liked' => isset($myLikes[$item->id_post]),
                'is_owner' => ((int) $item->id_user === (int) $user->id),
                'is_reported' => isset($myReports[$item->id_post]),
                'report_status' => $myReports[$item->id_post] ?? null,
            ];
        }

    //cek apakah Feed kosong karena ada unggahan publik milik akun yang diblokir user login
      $hiddenByBlock = empty($hasil) && !empty($blockedByMeIds) && DB::table('post')
          ->where('post_status', 'public')
          ->whereIn('id_user', $blockedByMeIds)
          ->exists();

      return response()->json([
          'success' => true,
          'total' => count($hasil),
          'hidden_by_block' => $hiddenByBlock,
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
     if (!$post || BlockHelper::isBlockedBetween((int) $user->id, (int) $post->id_user)) {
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
