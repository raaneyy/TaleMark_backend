<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BlockHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommentApiController extends Controller
{
    private function blockedResponse()
    {
        return response()->json([
            'success' => false,
            'message' => 'Akun pengguna tidak aktif atau diblokir.',
        ], 403);
    }

    private function makeHandle($username, $email)
    {
        if (!empty($username)) {
            return '@' . $username;
        }
        $emailParts = explode('@', (string) $email);
        return '@' . ($emailParts[0] ?? 'reader');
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

    // Mengambil ID penulis dari baris balasan jika membawa format |#id (null untuk balasan lama)
    private function extractReplyUserId(string $line): ?int
    {
        if (preg_match('/^.+?\s*\[\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}\|#(\d+)\]:\s*/', $line, $m)) {
            return (int) $m[1];
        }
        return null;
    }

    // Mengecek apakah satu baris balasan dibuat oleh user yang sedang login
    private function isReplyOwner($line, $user)
    {
        if (preg_match('/^(.+?)\s*\[(\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2})(?:\|#(\d+))?\]:\s*(.*)$/', $line, $m)) {
            if (!empty($m[3])) {
                return (int) $m[3] === (int) $user->id;
            }
            $rawAuthor = trim($m[1]);
        } else {
            $sepPos = strpos($line, ': ');
            $rawAuthor = $sepPos !== false ? trim(substr($line, 0, $sepPos)) : '';
        }

        // Untuk balasan lama yang belum menyimpan ID, cocokkan namanya
        $cleanAuthor = trim(str_replace('· Penulis', '', $rawAuthor));
        return $cleanAuthor !== '' && strtolower($cleanAuthor) === strtolower(trim((string) ($user->name ?? '')));
    }

    // Memecah kolom 'reply' sambil menyaring akun terblokir TANPA menggeser nomor reply_index asli
    private function parseReplies($idKomentar, $replyRaw, $fallbackTimeAgo, $likeCounts, $myLikes, $currentUser, array $blockedIds = [])
    {
        $replies = [];
        $text = trim((string) $replyRaw);
        if ($text === '') {
            return $replies;
        }

        $lines = preg_split("/\r\n|\n|\r/", $text);
        $index = 0;
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            // Hanya saring balasan yang membawa |#id agar tidak salah sasaran pada nama kembar
            $replyUserId = $this->extractReplyUserId($line);
            if ($replyUserId !== null && in_array($replyUserId, $blockedIds, true)) {
                $index++; // Wajib tetap dinaikkan agar reply_index balasan berikutnya tetap asli
                continue;
            }

            $key = $idKomentar . ':' . $index;
            $likesCount = (int) ($likeCounts[$key] ?? 0);
            $isLiked = isset($myLikes[$key]);
            $isOwner = $this->isReplyOwner($line, $currentUser);

            if (preg_match('/^(.+?)\s*\[(\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2})(?:\|#(\d+))?\]:\s*(.*)$/', $line, $m)) {
                $replies[] = [
                    'reply_index' => $index,
                    'id_user' => $replyUserId,
                    'author_name' => trim($m[1]),
                    'time_ago' => $this->formatTimeAgo($m[2]),
                    'body' => trim($m[4]),
                    'likes_count' => $likesCount,
                    'is_liked' => $isLiked,
                    'is_owner' => $isOwner,
                ];
            } else {
                $sepPos = strpos($line, ': ');
                $replies[] = [
                    'reply_index' => $index,
                    'id_user' => null,
                    'author_name' => $sepPos !== false ? trim(substr($line, 0, $sepPos)) : 'Balasan',
                    'time_ago' => $fallbackTimeAgo,
                    'body' => $sepPos !== false ? trim(substr($line, $sepPos + 2)) : $line,
                    'likes_count' => $likesCount,
                    'is_liked' => $isLiked,
                    'is_owner' => $isOwner,
                ];
            }
            $index++;
        }

        return $replies;
    }

    // 1. Mengambil semua komentar beserta jumlah hati dari database (disaring dari akun terblokir)
    public function index(Request $request, $idPost)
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
                'message' => 'Kamu tidak memiliki izin melihat komentar unggahan ini.',
            ], 403);
        }

        $blockedIds = BlockHelper::getBlockedUserIds((int) $user->id);

        $comments = DB::table('komentar')
            ->join('users', 'komentar.id_user', '=', 'users.id')
            ->where('komentar.id_post', $idPost)
            ->when(!empty($blockedIds), function ($q) use ($blockedIds) {
                $q->whereNotIn('komentar.id_user', $blockedIds);
            })
            ->orderBy('komentar.created_at', 'asc')
            ->select(
                'komentar.id_komentar',
                'komentar.id_post',
                'komentar.id_user',
                'komentar.comment',
                'komentar.reply',
                'komentar.created_at',
                'users.name as author_name',
                'users.username as author_username',
                'users.email as author_email'
            )
            ->get();

        $commentIds = $comments->pluck('id_komentar')->all();
        $likeCounts = [];
        $myLikes = [];

        if (!empty($commentIds)) {
            $allLikes = DB::table('komentar_likes')
                ->whereIn('id_komentar', $commentIds)
                ->select('id_komentar', 'id_user', 'reply_index')
                ->get();

            foreach ($allLikes as $lk) {
                $key = $lk->id_komentar . ':' . $lk->reply_index;
                $likeCounts[$key] = ($likeCounts[$key] ?? 0) + 1;
                if ((int) $lk->id_user === (int) $user->id) {
                    $myLikes[$key] = true;
                }
            }
        }

        $hasil = [];
        foreach ($comments as $item) {
            $timeAgo = $this->formatTimeAgo($item->created_at);
            $mainKey = $item->id_komentar . ':-1';

            $hasil[] = [
                'id_komentar' => (int) $item->id_komentar,
                'id_post' => (int) $item->id_post,
                'id_user' => (int) $item->id_user,
                'author_name' => $item->author_name ?? 'Pengguna',
                'author_handle' => $this->makeHandle($item->author_username, $item->author_email),
                'comment' => $item->comment ?? '',
                'reply' => $item->reply,
                'likes_count' => (int) ($likeCounts[$mainKey] ?? 0),
                'is_liked' => isset($myLikes[$mainKey]),
                'replies' => $this->parseReplies(
                    (int) $item->id_komentar,
                    $item->reply,
                    $timeAgo,
                    $likeCounts,
                    $myLikes,
                    $user,
                    $blockedIds
                ),
                'created_at' => $item->created_at,
                'time_ago' => $timeAgo,
                'is_owner' => ((int) $item->id_user === (int) $user->id),
                'is_post_author' => ((int) $item->id_user === (int) $post->id_user),
            ];
        }

        return response()->json([
            'success' => true,
            'total' => count($hasil),
            'data' => $hasil,
        ]);
    }

    // 2. Menambah komentar baru
    public function store(Request $request, $idPost)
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
                'message' => 'Kamu tidak dapat mengomentari unggahan privat ini.',
            ], 403);
        }

        $validated = $request->validate([
            'comment' => 'required|string|max:1000',
        ]);

        $idKomentar = DB::table('komentar')->insertGetId([
            'id_post' => (int) $idPost,
            'id_user' => $user->id,
            'comment' => trim($validated['comment']),
            'reply' => null,
            'created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Komentar berhasil dikirim!',
            'data' => [
                'id_komentar' => (int) $idKomentar,
                'id_post' => (int) $idPost,
                'id_user' => (int) $user->id,
                'comment' => trim($validated['comment']),
            ],
        ], 201);
    }

    // 3. Membalas komentar yang sudah ada (menyimpan waktu + ID pemilik balasan)
    public function reply(Request $request, $idKomentar)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $komentar = DB::table('komentar')->where('id_komentar', $idKomentar)->first();
        if (!$komentar || BlockHelper::isBlockedBetween((int) $user->id, (int) $komentar->id_user)) {
            return BlockHelper::notAvailableResponse();
        }

        $post = DB::table('post')->where('id_post', $komentar->id_post)->first();
        if (!$post || !empty($post->disembunyikan_admin) || BlockHelper::isBlockedBetween((int) $user->id, (int) $post->id_user)) {
            return BlockHelper::notAvailableResponse();
        }

        if ($post->post_status === 'privat' && (int) $post->id_user !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak memiliki izin membalas komentar ini.',
            ], 403);
        }

        $validated = $request->validate([
            'reply' => 'required|string|max:1000',
        ]);

        $labelPenulis = ((int) $user->id === (int) $post->id_user) ? ' · Penulis' : '';
        $waktuBalas = now()->format('Y-m-d H:i:s');
        $barisBaru = ($user->name ?? 'Pengguna') . $labelPenulis . ' [' . $waktuBalas . '|#' . $user->id . ']: ' . trim($validated['reply']);

        $isiReply = empty($komentar->reply)
            ? $barisBaru
            : $komentar->reply . "\n" . $barisBaru;

        DB::table('komentar')
            ->where('id_komentar', $idKomentar)
            ->update(['reply' => $isiReply]);

        return response()->json([
            'success' => true,
            'message' => 'Balasan berhasil dikirim!',
        ]);
    }

    // 4. Menghapus satu balasan komentar milik sendiri
    public function destroyReply(Request $request, $idKomentar, $replyIndex)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $komentar = DB::table('komentar')->where('id_komentar', $idKomentar)->first();
        if (!$komentar) {
            return BlockHelper::notAvailableResponse();
        }

        $text = trim((string) ($komentar->reply ?? ''));
        $rawLines = $text === '' ? [] : preg_split("/\r\n|\n|\r/", $text);
        $validLines = [];
        foreach ($rawLines as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '') {
                $validLines[] = $trimmed;
            }
        }

        $idx = (int) $replyIndex;
        if ($idx < 0 || $idx >= count($validLines)) {
            return BlockHelper::notAvailableResponse();
        }

        if (!$this->isReplyOwner($validLines[$idx], $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak memiliki izin untuk menghapus balasan ini.',
            ], 403);
        }

        array_splice($validLines, $idx, 1);
        $updatedReply = count($validLines) > 0 ? implode("\n", $validLines) : null;

        DB::table('komentar')
            ->where('id_komentar', $idKomentar)
            ->update(['reply' => $updatedReply]);

        DB::table('komentar_likes')
            ->where('id_komentar', $idKomentar)
            ->where('reply_index', $idx)
            ->delete();

        $higherLikes = DB::table('komentar_likes')
            ->where('id_komentar', $idKomentar)
            ->where('reply_index', '>', $idx)
            ->orderBy('reply_index', 'asc')
            ->get();

        foreach ($higherLikes as $hl) {
            DB::table('komentar_likes')
                ->where('id', $hl->id)
                ->update(['reply_index' => $hl->reply_index - 1]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Balasan komentar berhasil dihapus.',
        ]);
    }

    // 5. Toggle suka / batal suka pada komentar utama atau balasan
    public function toggleLike(Request $request, $idKomentar)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $komentar = DB::table('komentar')->where('id_komentar', $idKomentar)->first();
        if (!$komentar || BlockHelper::isBlockedBetween((int) $user->id, (int) $komentar->id_user)) {
            return BlockHelper::notAvailableResponse();
        }

        $post = DB::table('post')->where('id_post', $komentar->id_post)->first();
        if (!$post || !empty($post->disembunyikan_admin) || BlockHelper::isBlockedBetween((int) $user->id, (int) $post->id_user)) {
            return BlockHelper::notAvailableResponse();
        }

        if ($post->post_status === 'privat' && (int) $post->id_user !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak memiliki izin menyukai komentar ini.',
            ], 403);
        }

        $validated = $request->validate([
            'reply_index' => 'nullable|integer|min:-1',
        ]);
        $replyIndex = (int) ($validated['reply_index'] ?? -1);

        // Jika menyukai balasan tertentu, pastikan balasan ada & bukan milik akun terblokir
        if ($replyIndex >= 0) {
            $text = trim((string) ($komentar->reply ?? ''));
            $rawLines = $text === '' ? [] : preg_split("/\r\n|\n|\r/", $text);
            $validLines = [];
            foreach ($rawLines as $line) {
                $trimmed = trim($line);
                if ($trimmed !== '') {
                    $validLines[] = $trimmed;
                }
            }

            if (!isset($validLines[$replyIndex])) {
                return BlockHelper::notAvailableResponse();
            }

            $replyUserId = $this->extractReplyUserId($validLines[$replyIndex]);
            if ($replyUserId !== null && BlockHelper::isBlockedBetween((int) $user->id, $replyUserId)) {
                return BlockHelper::notAvailableResponse();
            }
        }

        $existing = DB::table('komentar_likes')
            ->where('id_komentar', $idKomentar)
            ->where('id_user', $user->id)
            ->where('reply_index', $replyIndex)
            ->first();

        if ($existing) {
            DB::table('komentar_likes')->where('id', $existing->id)->delete();
            $liked = false;
        } else {
            DB::table('komentar_likes')->insert([
                'id_komentar' => (int) $idKomentar,
                'id_user' => $user->id,
                'reply_index' => $replyIndex,
                'created_at' => now(),
            ]);
            $liked = true;
        }

        $totalLikes = DB::table('komentar_likes')
            ->where('id_komentar', $idKomentar)
            ->where('reply_index', $replyIndex)
            ->count();

        return response()->json([
            'success' => true,
            'liked' => $liked,
            'likes_count' => (int) $totalLikes,
        ]);
    }

    // 6. Menghapus komentar utama milik sendiri
    public function destroy(Request $request, $idKomentar)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $komentar = DB::table('komentar')->where('id_komentar', $idKomentar)->first();
        if (!$komentar) {
            return BlockHelper::notAvailableResponse();
        }

        if ((int) $komentar->id_user !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak memiliki izin untuk menghapus komentar ini.',
            ], 403);
        }

        DB::table('komentar')->where('id_komentar', $idKomentar)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Komentar berhasil dihapus.',
        ]);
    }
}
