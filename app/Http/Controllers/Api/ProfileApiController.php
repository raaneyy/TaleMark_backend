<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BlockHelper;
use App\Services\PostFeedService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileApiController extends Controller
{
    private function blockedAccountResponse()
    {
        return response()->json([
            'success' => false,
            'message' => 'Akun pengguna tidak aktif atau diblokir.',
        ], 403);
    }

    private function formatJoinedLabel($timestamp): ?string
    {
        if (empty($timestamp)) {
            return null;
        }
        try {
            $dt = Carbon::parse($timestamp);
            $bulan = [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Maret',
                4 => 'April',
                5 => 'Mei',
                6 => 'Juni',
                7 => 'Juli',
                8 => 'Agustus',
                9 => 'September',
                10 => 'Oktober',
                11 => 'November',
                12 => 'Desember',
            ];
            $namaBulan = $bulan[(int) $dt->month] ?? $dt->format('M');
            return 'Bergabung sejak ' . $namaBulan . ' ' . $dt->year;
        } catch (\Throwable $e) {
            return null;
        }
    }

private function countActiveFollowers(int $targetId, array $blockedIds): int
    {
        return (int) DB::table('user_follows')
            ->join('users', 'user_follows.follower_id', '=', 'users.id')
            ->where('user_follows.following_id', $targetId)
            ->where('users.status_akun', 'aktif')
            ->when(!empty($blockedIds), function ($q) use ($blockedIds) {
                $q->whereNotIn('users.id', $blockedIds);
            })
            ->count();
    }

    private function countActiveFollowing(int $targetId, array $blockedIds): int
    {
        return (int) DB::table('user_follows')
            ->join('users', 'user_follows.following_id', '=', 'users.id')
            ->where('user_follows.follower_id', $targetId)
            ->where('users.status_akun', 'aktif')
            ->when(!empty($blockedIds), function ($q) use ($blockedIds) {
                $q->whereNotIn('users.id', $blockedIds);
            })
            ->count();
    }

    // GET /api/users/{idUser}/profile : menampilkan profil pengguna + statistik + postingan + ulasan
    public function show(Request $request, $idUser)
    {
        $viewer = $request->user();
        if (($viewer->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedAccountResponse();
        }

        $targetId = (int) $idUser;
        if ($targetId <= 0) {
            return BlockHelper::notAvailableResponse();
        }

        // Ambil hanya kolom yang dibutuhkan (email dipakai internal untuk fallback handle, tidak dikirim ke JSON)
        $target = DB::table('users')
            ->where('id', $targetId)
            ->select('id', 'name', 'username', 'email', 'bio', 'status_akun', 'created_at')
            ->first();

        // Respon 404 semua jika akun nggak ada, nggak aktif, atau terblokir dua arah
        if (
            !$target ||
            ($target->status_akun ?? 'aktif') !== 'aktif' ||
            BlockHelper::isBlockedBetween((int) $viewer->id, $targetId)
        ) {
            return BlockHelper::notAvailableResponse();
        }

        $isSelf = ((int) $viewer->id === $targetId);

        // Daftar postingan diambil dari layanan bersama PostFeedService (maks 50 terbaru)
        $posts = PostFeedService::fetchPosts($viewer, [
            'author_id' => $targetId,
            'limit' => 50,
        ]);

        // Statistik profil dari data asli database
        $booksCount = (int) DB::table('library_books')
            ->where('user_id', $targetId)
            ->count();

        $postsCount = (int) DB::table('post')
            ->where('id_user', $targetId)
            ->where('disembunyikan_admin', false)
            ->when(!$isSelf, function ($q) {
                $q->where('post_status', 'public');
            })
            ->count();

        // Hitung pengikut & mengikuti dengan penyaring yang sama persis dengan daftar (aktif & bebas blokir)
        $blockedIds = BlockHelper::getBlockedUserIds((int) $viewer->id);
        $followersCount = $this->countActiveFollowers($targetId, $blockedIds);
        $followingCount = $this->countActiveFollowing($targetId, $blockedIds);

        $isFollowing = false;
        if (!$isSelf) {
            $isFollowing = DB::table('user_follows')
                ->where('follower_id', $viewer->id)
                ->where('following_id', $targetId)
                ->exists();
        }

        // Daftar ulasan buku yang pernah ditulis pengguna (maks 50 terbaru)
        $reviewRows = DB::table('review')
            ->join('buku', 'review.id_buku', '=', 'buku.id_buku')
            ->where('review.id_user', $targetId)
            ->orderBy('review.created_at', 'desc')
            ->limit(50)
            ->select(
                'review.id_review',
                'review.id_buku',
                'review.rating',
                'review.review',
                'review.created_at',
                'buku.book_name',
                'buku.author as book_author'
            )
            ->get();

        $reviews = [];
        foreach ($reviewRows as $r) {
            $reviews[] = [
                'id_review' => (int) $r->id_review,
                'id_buku' => (int) $r->id_buku,
                'book_name' => $r->book_name ?? 'Buku',
                'book_author' => $r->book_author ?? '',
                'rating' => (int) $r->rating,
                'review' => $r->review ?? '',
                'created_at' => $r->created_at,
                'time_ago' => PostFeedService::formatTimeAgo($r->created_at),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'profile' => [
                    'id_user' => (int) $target->id,
                    'name' => $target->name ?? 'Pengguna',
                    'handle' => PostFeedService::makeHandle($target->username, $target->email),
                    'bio' => $target->bio,
                    'created_at' => $target->created_at,
                    'joined_label' => $this->formatJoinedLabel($target->created_at),
                    'is_self' => $isSelf,
                    'is_following' => $isFollowing,
                    'stats' => [
                        'books_count' => $booksCount,
                        'posts_count' => $postsCount,
                        'followers_count' => $followersCount,
                        'following_count' => $followingCount,
                    ],
                ],
                'posts' => $posts,
                'reviews' => $reviews,
            ],
        ]);
    }

    // POST /api/users/{idUser}/follow : mengikuti pengguna lain (idempoten)
    public function follow(Request $request, $idUser)
    {
        $viewer = $request->user();
        if (($viewer->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedAccountResponse();
        }

        $targetId = (int) $idUser;
        if ($targetId <= 0) {
            return BlockHelper::notAvailableResponse();
        }

        if ($targetId === (int) $viewer->id) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak dapat mengikuti akunmu sendiri.',
            ], 422);
        }

        $target = DB::table('users')
            ->where('id', $targetId)
            ->select('id', 'name', 'status_akun')
            ->first();

        // Respon 404 seragam jika akun tidak ada, tidak aktif, atau terblokir dua arah
        if (
            !$target ||
            ($target->status_akun ?? 'aktif') !== 'aktif' ||
            BlockHelper::isBlockedBetween((int) $viewer->id, $targetId)
        ) {
            return BlockHelper::notAvailableResponse();
        }

        // Idempoten & aman terhadap ketukan ganda bersamaan (race condition)
        $inserted = DB::table('user_follows')->insertOrIgnore([
            'follower_id' => $viewer->id,
            'following_id' => $targetId,
            'created_at' => now(),
        ]);

        $blockedIds = BlockHelper::getBlockedUserIds((int) $viewer->id);
        $followersCount = $this->countActiveFollowers($targetId, $blockedIds);

        $targetName = $target->name ?? 'pengguna ini';

        return response()->json([
            'success' => true,
            'is_following' => true,
            'followers_count' => $followersCount,
            'message' => $inserted > 0
                ? 'Sekarang kamu mengikuti ' . $targetName . '.'
                : 'Kamu sudah mengikuti ' . $targetName . '.',
        ], $inserted > 0 ? 201 : 200);
    }

    // DELETE /api/users/{idUser}/follow : berhenti mengikuti pengguna (idempoten)
    public function unfollow(Request $request, $idUser)
    {
        $viewer = $request->user();
        if (($viewer->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedAccountResponse();
        }

        $targetId = (int) $idUser;
        if ($targetId <= 0) {
            return BlockHelper::notAvailableResponse();
        }

        if ($targetId === (int) $viewer->id) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak dapat berhenti mengikuti akunmu sendiri.',
            ], 422);
        }

        $target = DB::table('users')
            ->where('id', $targetId)
            ->select('id', 'name', 'status_akun')
            ->first();

        // Respon 404 seragam jika akun tidak ada, tidak aktif, atau terblokir dua arah
        if (
            !$target ||
            ($target->status_akun ?? 'aktif') !== 'aktif' ||
            BlockHelper::isBlockedBetween((int) $viewer->id, $targetId)
        ) {
            return BlockHelper::notAvailableResponse();
        }

        DB::table('user_follows')
            ->where('follower_id', $viewer->id)
            ->where('following_id', $targetId)
            ->delete();

        $blockedIds = BlockHelper::getBlockedUserIds((int) $viewer->id);
        $followersCount = $this->countActiveFollowers($targetId, $blockedIds);

        $targetName = $target->name ?? 'pengguna ini';

        return response()->json([
            'success' => true,
            'is_following' => false,
            'followers_count' => $followersCount,
            'message' => 'Berhenti mengikuti ' . $targetName . '.',
        ]);
    }

    // GET /api/users/search?q=... : mencari akun aktif berdasarkan nama atau username (tanpa email)
    public function searchUsers(Request $request)
    {
        $viewer = $request->user();
        if (($viewer->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedAccountResponse();
        }

        $rawQuery = trim((string) $request->query('q', ''));
        $cleanHandle = str_starts_with($rawQuery, '@')
            ? trim(mb_substr($rawQuery, 1))
            : $rawQuery;

        if (mb_strlen($rawQuery) < 2 || mb_strlen($cleanHandle) < 2) {
            return response()->json([
                'success' => false,
                'message' => 'Kata kunci pencarian minimal 2 karakter.',
            ], 422);
        }

        if (mb_strlen($rawQuery) > 100) {
            return response()->json([
                'success' => false,
                'message' => 'Kata kunci pencarian maksimal 100 karakter.',
            ], 422);
        }

        $viewerId = (int) $viewer->id;
        $blockedIds = BlockHelper::getBlockedUserIds($viewerId);
        $namePattern = '%' . PostFeedService::escapeLike($rawQuery) . '%';
        $handlePattern = '%' . PostFeedService::escapeLike($cleanHandle) . '%';

        // Hanya mencari di kolom name dan username (tidak pernah menyentuh kolom email di WHERE)
        $rows = DB::table('users')
            ->where('status_akun', 'aktif')
            ->when(!empty($blockedIds), function ($q) use ($blockedIds) {
                $q->whereNotIn('id', $blockedIds);
            })
            ->where(function ($q) use ($namePattern, $handlePattern) {
                $q->where('name', 'like', $namePattern)
                    ->orWhere('username', 'like', $handlePattern);
            })
            ->orderBy('name', 'asc')
            ->limit(20)
            ->select('id', 'name', 'username', 'email', 'bio')
            ->get();

        $userIds = $rows->pluck('id')->all();
        $followingMap = [];
        if (!empty($userIds)) {
            $followedIds = DB::table('user_follows')
                ->where('follower_id', $viewerId)
                ->whereIn('following_id', $userIds)
                ->pluck('following_id')
                ->all();

            foreach ($followedIds as $fid) {
                $followingMap[(int) $fid] = true;
            }
        }

        $hasil = [];
        foreach ($rows as $row) {
            $id = (int) $row->id;
            $isSelf = ($id === $viewerId);
            $hasil[] = [
                'id_user' => $id,
                'name' => $row->name ?? 'Pengguna',
                'handle' => PostFeedService::makeHandle($row->username, $row->email),
                'bio' => $row->bio,
                'is_self' => $isSelf,
                'is_following' => !$isSelf && isset($followingMap[$id]),
            ];
        }

        return response()->json([
            'success' => true,
            'total' => count($hasil),
            'data' => $hasil,
        ]);
    }

    // GET /api/users/{idUser}/followers?page=1&per_page=20
    public function followers(Request $request, $idUser)
    {
        return $this->buildFollowListResponse($request, $idUser, 'followers');
    }

    // GET /api/users/{idUser}/following?page=1&per_page=20
    public function following(Request $request, $idUser)
    {
        return $this->buildFollowListResponse($request, $idUser, 'following');
    }

    private function buildFollowListResponse(Request $request, $idUser, string $type)
    {
        $viewer = $request->user();
        if (($viewer->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedAccountResponse();
        }

        $targetId = (int) $idUser;
        if ($targetId <= 0) {
            return BlockHelper::notAvailableResponse();
        }

        $viewerId = (int) $viewer->id;
        $target = DB::table('users')
            ->where('id', $targetId)
            ->select('id', 'status_akun')
            ->first();

        // Respon 404 seragam jika akun tidak ada, tidak aktif, atau terblokir dua arah
        if (
            !$target ||
            ($target->status_akun ?? 'aktif') !== 'aktif' ||
            BlockHelper::isBlockedBetween($viewerId, $targetId)
        ) {
            return BlockHelper::notAvailableResponse();
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = (int) $request->query('per_page', 20);
        if ($perPage < 1) {
            $perPage = 20;
        } elseif ($perPage > 50) {
            $perPage = 50;
        }
        $offset = ($page - 1) * $perPage;

        $blockedIds = BlockHelper::getBlockedUserIds($viewerId);

        $baseQuery = DB::table('user_follows');
        if ($type === 'followers') {
            $baseQuery
                ->join('users', 'user_follows.follower_id', '=', 'users.id')
                ->where('user_follows.following_id', $targetId);
        } else {
            $baseQuery
                ->join('users', 'user_follows.following_id', '=', 'users.id')
                ->where('user_follows.follower_id', $targetId);
        }

        $baseQuery
            ->where('users.status_akun', 'aktif')
            ->when(!empty($blockedIds), function ($q) use ($blockedIds) {
                $q->whereNotIn('users.id', $blockedIds);
            });

        $total = (int) (clone $baseQuery)->count();

        $rows = (clone $baseQuery)
            ->orderBy('user_follows.created_at', 'desc')
            ->orderBy('user_follows.id', 'desc')
            ->offset($offset)
            ->limit($perPage)
            ->select('users.id', 'users.name', 'users.username', 'users.email', 'users.bio')
            ->get();

        $userIds = $rows->pluck('id')->all();
        $followingMap = [];
        if (!empty($userIds)) {
            $followedIds = DB::table('user_follows')
                ->where('follower_id', $viewerId)
                ->whereIn('following_id', $userIds)
                ->pluck('following_id')
                ->all();

            foreach ($followedIds as $fid) {
                $followingMap[(int) $fid] = true;
            }
        }

        $hasil = [];
        foreach ($rows as $row) {
            $id = (int) $row->id;
            $isSelf = ($id === $viewerId);
            $hasil[] = [
                'id_user' => $id,
                'name' => $row->name ?? 'Pengguna',
                'handle' => PostFeedService::makeHandle($row->username, $row->email),
                'bio' => $row->bio,
                'is_self' => $isSelf,
                'is_following' => !$isSelf && isset($followingMap[$id]),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $hasil,
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'has_more' => ($offset + count($hasil)) < $total,
            ],
        ]);
    }
}
