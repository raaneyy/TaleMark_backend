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
     * Membentuk URL sampul buku yang valid (URL internet, path lokal server, atau fallback ISBN).
     */
    public static function resolveBookCoverUrl(
        ?string $rawUrl,
        ?string $rawCoverPath = null,
        ?string $isbn = null
    ): ?string {
        $url = trim((string) ($rawUrl ?? ''));
        if ($url !== '' && preg_match('/^https?:\/\//i', $url)) {
            return $url;
        }

        $path = trim((string) ($rawCoverPath ?? ''));
        if ($path !== '') {
            if (preg_match('/^https?:\/\//i', $path)) {
                return $path;
            }
            $base = request() ? rtrim(request()->getSchemeAndHttpHost(), '/') : '';
            if ($base !== '') {
                return $base . '/' . ltrim($path, '/');
            }
        }

        $cleanIsbn = preg_replace('/[^0-9Xx]/', '', (string) ($isbn ?? ''));
        if ($cleanIsbn !== '') {
            return "https://covers.openlibrary.org/b/isbn/{$cleanIsbn}-M.jpg?default=false";
        }

        return null;
    }

    /**
     * Mengubah kolom genres (berbentuk JSON array atau teks biasa) menjadi teks dipisahkan koma.
     */
    public static function parseGenresText($rawGenres): ?string
    {
        if ($rawGenres === null) {
            return null;
        }
        if (is_string($rawGenres)) {
            $trimmed = trim($rawGenres);
            if ($trimmed === '') {
                return null;
            }
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                $clean = array_values(array_filter(array_map('trim', array_map('strval', $decoded))));
                return !empty($clean) ? implode(', ', $clean) : null;
            }
            return $trimmed;
        }
        if (is_array($rawGenres)) {
            $clean = array_values(array_filter(array_map('trim', array_map('strval', $rawGenres))));
            return !empty($clean) ? implode(', ', $clean) : null;
        }
        return null;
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

$savedOnly = !empty($options['saved_only']);

        $posts = DB::table('post')
            ->join('users', 'post.id_user', '=', 'users.id')
            ->leftJoin('kutipan', 'post.id_kutipan', '=', 'kutipan.id_kutipan')
            ->leftJoin('buku', 'kutipan.id_buku', '=', 'buku.id_buku')
            ->leftJoin('buku as linked_buku', 'post.id_buku', '=', 'linked_buku.id_buku')
            ->leftJoin('library_books as linked_lib', 'post.library_book_id', '=', 'linked_lib.id')
            ->when($savedOnly, function ($query) use ($viewerId) {
                $query->join('post_saves', function ($join) use ($viewerId) {
                    $join->on('post.id_post', '=', 'post_saves.id_post')
                        ->where('post_saves.id_user', '=', $viewerId);
                });
            })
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
                        ->orWhere('buku.author', 'like', $pattern)
                        ->orWhere('post.book_title', 'like', $pattern)
                        ->orWhere('post.book_author', 'like', $pattern)
                        ->orWhere('linked_buku.book_name', 'like', $pattern)
                        ->orWhere('linked_buku.author', 'like', $pattern);
                });
            })
            ->when($savedOnly, function ($query) {
                $query->orderBy('post_saves.created_at', 'desc')
                    ->orderBy('post_saves.id', 'desc');
            }, function ($query) {
                $query->orderBy('post.created_at', 'desc');
            })
            ->limit($limit)
            ->select(
                'post.id_post',
                'post.id_user',
                'post.id_kutipan',
                'post.library_book_id',
                'post.id_buku',
                'post.book_source',
                'post.book_title as post_book_title',
                'post.book_author as post_book_author',
                'post.book_cover_url as post_book_cover_url',
                'post.book_year as post_book_year',
                'post.book_page as post_book_page',
                'post.book_genre as post_book_genre',
                'post.book_total_pages as post_book_total_pages',
                'post.book_isbn as post_book_isbn',
                'post.post_status',
                'post.caption',
                'post.created_at',
                'post.update_at',
                'users.name as author_name',
                'users.username as author_username',
                'users.email as author_email',
                'kutipan.isi_kutipan',
                'kutipan.id_buku as kutipan_id_buku',
                'buku.book_name as catalog_book_name',
                'buku.author as catalog_book_author',
                'buku.cover as catalog_book_cover',
                'buku.cover_url as catalog_book_cover_url',
                'buku.genre as catalog_book_genre',
                'buku.page as catalog_book_pages',
                'buku.release_date as catalog_book_release_date',
                'buku.isbn as catalog_book_isbn',
                'buku.synopsis as catalog_book_synopsis',
                'buku.format as catalog_book_format',
                'linked_buku.book_name as linked_book_name',
                'linked_buku.author as linked_book_author',
                'linked_buku.cover as linked_book_cover',
                'linked_buku.cover_url as linked_book_cover_url',
                'linked_buku.genre as linked_book_genre',
                'linked_buku.page as linked_book_pages',
                'linked_buku.release_date as linked_book_release_date',
                'linked_buku.isbn as linked_book_isbn',
                'linked_buku.synopsis as linked_book_synopsis',
                'linked_buku.format as linked_book_format',
                'linked_lib.genres as lib_genres',
                'linked_lib.total_pages as lib_total_pages',
                'linked_lib.current_page as lib_current_page',
                'linked_lib.status as lib_status',
                'linked_lib.rating as lib_rating',
                'linked_lib.description as lib_description',
                'linked_lib.format as lib_format',
                'linked_lib.is_favorite as lib_is_favorite'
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

        // Ambil status simpan (bookmark) khusus milik pengguna login
        $mySaves = [];
        if (!empty($postIds)) {
            $savedPostIds = DB::table('post_saves')
                ->where('id_user', $viewerId)
                ->whereIn('id_post', $postIds)
                ->pluck('id_post')
                ->all();

            foreach ($savedPostIds as $spId) {
                $mySaves[(int) $spId] = true;
            }
        }

        // Ambil rata-rata rating & status favorit khusus buku katalog resmi (1 kueri gabungan)
        $catalogBookIds = [];
        foreach ($posts as $p) {
            if (!empty($p->id_buku)) {
                $catalogBookIds[] = (int) $p->id_buku;
            } elseif (!empty($p->kutipan_id_buku)) {
                $catalogBookIds[] = (int) $p->kutipan_id_buku;
            }
        }
        $catalogBookIds = array_values(array_unique($catalogBookIds));

        $bookRatings = [];
        $myFavoriteBookIds = [];
        if (!empty($catalogBookIds)) {
            $ratingRows = DB::table('review')
                ->whereIn('id_buku', $catalogBookIds)
                ->select('id_buku', DB::raw('AVG(rating) as avg_rating'))
                ->groupBy('id_buku')
                ->get();

            foreach ($ratingRows as $rr) {
                $bookRatings[(int) $rr->id_buku] = round((float) $rr->avg_rating, 1);
            }

            $favIds = DB::table('buku_favorit')
                ->where('id_user', $viewerId)
                ->whereIn('id_buku', $catalogBookIds)
                ->pluck('id_buku')
                ->all();

            foreach ($favIds as $fid) {
                $myFavoriteBookIds[(int) $fid] = true;
            }
        }

        $hasil = [];
        foreach ($posts as $item) {
            $isOwner = ((int) $item->id_user === $viewerId);
            $effectiveIdBuku = !empty($item->id_buku)
                ? (int) $item->id_buku
                : (!empty($item->kutipan_id_buku) ? (int) $item->kutipan_id_buku : null);

            $bookName = !empty($item->post_book_title)
                ? $item->post_book_title
                : (!empty($item->linked_book_name) ? $item->linked_book_name : $item->catalog_book_name);
            $bookAuthor = !empty($item->post_book_author)
                ? $item->post_book_author
                : (!empty($item->linked_book_author) ? $item->linked_book_author : $item->catalog_book_author);

            $bookIsbn = !empty($item->post_book_isbn)
                ? $item->post_book_isbn
                : (!empty($item->linked_book_isbn) ? $item->linked_book_isbn : $item->catalog_book_isbn);

            $rawCoverUrl = !empty($item->post_book_cover_url)
                ? $item->post_book_cover_url
                : (!empty($item->linked_book_cover_url) ? $item->linked_book_cover_url : $item->catalog_book_cover_url);
            $rawCoverPath = !empty($item->linked_book_cover)
                ? $item->linked_book_cover
                : $item->catalog_book_cover;
            $bookCoverUrl = self::resolveBookCoverUrl($rawCoverUrl, $rawCoverPath, $bookIsbn);

            $bookYear = !empty($item->post_book_year) ? $item->post_book_year : null;
            if ($bookYear === null) {
                $relDate = $item->linked_book_release_date ?? $item->catalog_book_release_date ?? null;
                if (!empty($relDate) && preg_match('/\b(\d{4})\b/', (string) $relDate, $ym)) {
                    $bookYear = $ym[1];
                }
            }

            $bookPage = !empty($item->post_book_page) ? $item->post_book_page : null;
            $bookGenre = !empty($item->post_book_genre)
                ? $item->post_book_genre
                : (!empty($item->linked_book_genre)
                    ? $item->linked_book_genre
                    : (!empty($item->catalog_book_genre)
                        ? $item->catalog_book_genre
                        : self::parseGenresText($item->lib_genres ?? null)));

            $bookTotalPages = !empty($item->post_book_total_pages)
                ? (int) $item->post_book_total_pages
                : (!empty($item->linked_book_pages)
                    ? (int) $item->linked_book_pages
                    : (!empty($item->catalog_book_pages)
                        ? (int) $item->catalog_book_pages
                        : (int) ($item->lib_total_pages ?? 0)));

            $bookDescription = !empty($item->linked_book_synopsis)
                ? $item->linked_book_synopsis
                : (!empty($item->catalog_book_synopsis)
                    ? $item->catalog_book_synopsis
                    : ($item->lib_description ?? ''));

            $bookFormat = !empty($item->linked_book_format)
                ? $item->linked_book_format
                : (!empty($item->catalog_book_format)
                    ? $item->catalog_book_format
                    : ($item->lib_format ?? null));

            $bookRating = ($effectiveIdBuku !== null && isset($bookRatings[$effectiveIdBuku]))
                ? $bookRatings[$effectiveIdBuku]
                : ($item->lib_rating !== null ? round((float) $item->lib_rating, 1) : 0.0);

            $bookIsFavorite = $effectiveIdBuku !== null
                ? isset($myFavoriteBookIds[$effectiveIdBuku])
                : ($isOwner && !empty($item->lib_is_favorite));

            $hasil[] = [
                'id_post' => (int) $item->id_post,
                'id_user' => (int) $item->id_user,
                'id_kutipan' => $item->id_kutipan ? (int) $item->id_kutipan : null,
                // Privasi Library: library_book_id, progres, & status hanya diberikan ke pemilik postingan
                'library_book_id' => ($isOwner && $item->library_book_id) ? (int) $item->library_book_id : null,
                'id_buku' => $effectiveIdBuku,
                'book_source' => $item->book_source,
                'post_status' => $item->post_status,
                'caption' => $item->caption ?? '',
                'created_at' => $item->created_at,
                'time_ago' => self::formatTimeAgo($item->created_at),
                'update_at' => $item->update_at,
                'author_name' => $item->author_name ?? 'Pengguna',
                'author_handle' => self::makeHandle($item->author_username, $item->author_email),
                'isi_kutipan' => $item->isi_kutipan,
                'book_name' => $bookName,
                'book_author' => $bookAuthor,
                'book_cover_url' => $bookCoverUrl,
                'book_year' => $bookYear,
                'book_page' => $bookPage,
                'book_genre' => $bookGenre,
                'book_total_pages' => $bookTotalPages,
                'book_isbn' => $bookIsbn,
                'book_description' => $bookDescription,
                'book_format' => $bookFormat,
                'book_rating' => $bookRating,
                'book_is_favorite' => $bookIsFavorite,
                'book_current_page' => ($isOwner && $item->library_book_id) ? (int) ($item->lib_current_page ?? 0) : 0,
                'book_status' => ($isOwner && $item->library_book_id) ? $item->lib_status : null,
                'comments_count' => (int) ($commentCounts[$item->id_post] ?? 0),
                'likes_count' => (int) ($likeCounts[$item->id_post] ?? 0),
                'is_liked' => isset($myLikes[$item->id_post]),
                'is_owner' => $isOwner,
                'is_reported' => isset($myReports[$item->id_post]),
                'report_status' => $myReports[$item->id_post] ?? null,
                'is_saved' => isset($mySaves[(int) $item->id_post]),
            ];
        }
        return $hasil;
    }
}
