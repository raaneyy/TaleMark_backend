<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PostFeedService
{
    /**
     * Membentuk handle @username (fallback ke potongan depan email jika username masih kosong).
     * Alamat email tidak pernah dikembalikan ke respons JSON.
     */
    public static function makeHandle($username, $email): string
    {
        if (!empty($username)) {
            return '@' . $username;
        }
        $emailParts = explode('@', (string) $email);
        return '@' . ($emailParts[0] ?? 'reader');
    }

    /**
     * Memformat stempel waktu menjadi teks relatif singkat dalam bahasa Indonesia.
     */
    public static function formatTimeAgo($timestamp): string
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

    /**
     * Melakukan escape pada karakter khusus SQL LIKE (\, %, _)
     * agar input pengguna tidak berubah menjadi wildcard pola.
     */
    public static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * Mengambil dan memformat daftar postingan untuk Feed, Profil, dan Pencarian.
     * Penyaring keamanan dasar dikunci otomatis di dalam layanan ini:
     * - Penulis berstatus aktif
     * - Tidak disembunyikan admin (disembunyikan_admin = 0)
     * - Tidak terblokir dua arah dengan pengguna login
     * - Hanya postingan public atau milik pengguna login sendiri
     */
    public static function fetchPosts(object $viewer, array $options = []): array
    {
        $viewerId = (int) $viewer->id;
        $blockedIds = BlockHelper::getBlockedUserIds($viewerId);
        $limit = isset($options['limit']) ? (int) $options['limit'] : 50;
        if ($limit < 1) {
            $limit = 50;
        }

        $posts = DB::table('post')
            ->join('users', 'post.id_user', '=', 'users.id')
            ->leftJoin('kutipan', 'post.id_kutipan', '=', 'kutipan.id_kutipan')
            ->leftJoin('buku', 'kutipan.id_buku', '=', 'buku.id_buku')
            ->where('users.status_akun', 'aktif')
            ->where('post.disembunyikan_admin', false)
            ->when(!empty($blockedIds), function ($query) use ($blockedIds) {
                $query->whereNotIn('post.id_user', $blockedIds);
            })
            ->where(function ($query) use ($viewerId) {
                $query->where('post.post_status', 'public')
                    ->orWhere('post.id_user', $viewerId);
            })
            ->when(isset($options['author_id']), function ($query) use ($options) {
                $query->where('post.id_user', (int) $options['author_id']);
            })
            ->when(isset($options['search']) && trim((string) $options['search']) !== '', function ($query) use ($options) {
                $pattern = '%' . self::escapeLike(trim((string) $options['search'])) . '%';
                $query->where(function ($sub) use ($pattern) {
                    $sub->where('post.caption', 'like', $pattern)
                        ->orWhere('kutipan.isi_kutipan', 'like', $pattern)
                        ->orWhere('buku.book_name', 'like', $pattern)
                        ->orWhere('buku.author', 'like', $pattern);
                });
            })
            ->orderBy('post.created_at', 'desc')
            ->limit($limit)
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

        $postIds = $posts->pluck('id_post')->all();

        // Hitung total komentar utama + balasan hanya untuk postingan yang dimuat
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
                $jumlah = 1;

                $replyText = trim((string) ($c->reply ?? ''));
                if ($replyText !== '') {
                    $lines = preg_split("/\r\n|\n|\r/", $replyText);
                    foreach ($lines as $line) {
                        $trimmed = trim($line);
                        if ($trimmed === '') {
                            continue;
                        }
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

        // Ambil jumlah suka & status suka pengguna login
        $likeCounts = [];
        $myLikes = [];
        if (!empty($postIds)) {
            $allLikes = DB::table('post_user_likes')
                ->whereIn('id_post', $postIds)
                ->select('id_post', 'id_user')
                ->get();

            foreach ($allLikes as $lk) {
                $likeCounts[$lk->id_post] = ($likeCounts[$lk->id_post] ?? 0) + 1;
                if ((int) $lk->id_user === $viewerId) {
                    $myLikes[$lk->id_post] = true;
                }
            }
        }

        // Ambil status laporan khusus milik pengguna login (menjaga kerahasiaan pelapor)
        $myReports = [];
        if (!empty($postIds)) {
            $reports = DB::table('laporan')
                ->where('id_user', $viewerId)
                ->whereIn('id_post', $postIds)
                ->select('id_post', 'status_laporan')
                ->get();

            foreach ($reports as $rep) {
                $myReports[$rep->id_post] = $rep->status_laporan;
            }
        }

        $hasil = [];
        foreach ($posts as $item) {
            $hasil[] = [
                'id_post' => (int) $item->id_post,
                'id_user' => (int) $item->id_user,
                'id_kutipan' => $item->id_kutipan ? (int) $item->id_kutipan : null,
                'post_status' => $item->post_status,
                'caption' => $item->caption ?? '',
                'created_at' => $item->created_at,
                'time_ago' => self::formatTimeAgo($item->created_at),
                'update_at' => $item->update_at,
                'author_name' => $item->author_name ?? 'Pengguna',
                'author_handle' => self::makeHandle($item->author_username, $item->author_email),
                'isi_kutipan' => $item->isi_kutipan,
                'book_name' => $item->book_name,
                'book_author' => $item->book_author,
                'comments_count' => (int) ($commentCounts[$item->id_post] ?? 0),
                'likes_count' => (int) ($likeCounts[$item->id_post] ?? 0),
                'is_liked' => isset($myLikes[$item->id_post]),
                'is_owner' => ((int) $item->id_user === $viewerId),
                'is_reported' => isset($myReports[$item->id_post]),
                'report_status' => $myReports[$item->id_post] ?? null,
            ];
        }

        return $hasil;
    }
}
