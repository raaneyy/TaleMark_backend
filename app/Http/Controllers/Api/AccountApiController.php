<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AccountApiController extends Controller
{
    public static function notify(int $userId, string $title, ?string $body = null): void
    {
        DB::table('user_notifications')->insert([
            'user_id' => $userId,
            'title' => $title,
            'body' => $body,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // ---------- helper ----------
    private function ago($v): string
    {
        return $v ? Carbon::parse($v)->locale('id')->diffForHumans() : '';
    }

    private function media(?string $path): ?string
    {
        if (!$path) return null;
        if (str_starts_with($path, 'http')) return $path;
        return asset('storage/' . ltrim($path, '/')); // sesuaikan kalau gambar ada di public/
    }

    private function handleOf($u): string
    {
        $name = $u->username ?: explode('@', (string) $u->email)[0];
        return '@' . $name;
    }

    private function initialOf(?string $name): string
    {
        return mb_strtoupper(mb_substr(trim($name ?: 'U'), 0, 1));
    }

    private function profilePayload($u): array
    {
        $id = (int) $u->id;
        return [
            'id' => $id,
            'name' => $u->name,
            'username' => $u->username ?? '',
            'handle' => $this->handleOf($u),
            'bio' => $u->bio ?? '',
            'avatar_url' => $this->media($u->avatar),
            'initial' => $this->initialOf($u->name),
            'is_verified' => $u->email_verified_at !== null,
            'stats' => [
                'books_count' => DB::table('library_books')->where('user_id', $id)->count(),
                'followers_count' => DB::table('follows')->where('following_id', $id)->count(),
                'following_count' => DB::table('follows')->where('follower_id', $id)->count(),
                'posts_count' => DB::table('feed_posts')->where('user_id', $id)->count(),
                'unread_notifications_count' => DB::table('user_notifications')
                    ->where('user_id', $id)->whereNull('read_at')->count(),
            ],
        ];
    }

    // ---------- profil ----------
    public function profile(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->profilePayload($request->user()->fresh()),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $request->merge(['username' => ltrim((string) $request->input('username', ''), '@')]);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => [
                'nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9._]+$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'bio' => 'nullable|string|max:300',
        ]);

        DB::table('users')->where('id', $user->id)->update([
            'name' => trim($data['name']),
            'username' => $data['username'] ?: null,
            'bio' => $data['bio'] ?? null,
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => $this->profilePayload($user->fresh()),
        ]);
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($data['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi saat ini salah.',
                'errors' => ['current_password' => ['Kata sandi saat ini salah.']],
            ], 422);
        }

        DB::table('users')->where('id', $user->id)->update([
            'password' => Hash::make($data['password']),
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'Kata sandi berhasil diubah.']);
    }

    // ---------- feed ----------
    public function feed(Request $request)
    {
        $me = (int) $request->user()->id;
        $scope = $request->query('scope', 'following');

        $q = DB::table('feed_posts as fp')
            ->join('users as u', 'u.id', '=', 'fp.user_id')
            ->leftJoin('buku as b', 'b.id_buku', '=', 'fp.book_id')
            ->select(
                'fp.*',
                'u.name as user_name',
                'u.avatar as user_avatar',
                'b.book_name',
                'b.author as book_author',
                'b.cover as book_cover'
            )
            ->selectRaw('(select count(*) from post_likes x where x.feed_post_id = fp.id) as likes_count')
            ->selectRaw('(select count(*) from post_comments x where x.feed_post_id = fp.id) as comments_count')
            ->selectRaw('(select count(*) from post_bookmarks x where x.feed_post_id = fp.id) as bookmarks_count')
            ->selectRaw('exists(select 1 from post_likes x where x.feed_post_id = fp.id and x.user_id = ?) as is_liked', [$me])
            ->selectRaw('exists(select 1 from post_bookmarks x where x.feed_post_id = fp.id and x.user_id = ?) as is_bookmarked', [$me]);

        if ($scope === 'mine') {
            $q->where('fp.user_id', $me);
        } else {
            $ids = DB::table('follows')->where('follower_id', $me)->pluck('following_id')->push($me)->all();
            $q->whereIn('fp.user_id', $ids)
              ->where(fn ($w) => $w->where('fp.visibility', 'public')->orWhere('fp.user_id', $me));
        }

        $rows = $q->orderByDesc('fp.created_at')->limit(50)->get();

        $data = $rows->map(function ($r) {
            $labels = [
                'finished_book' => 'selesai membaca',
                'shared_notes' => 'membagikan catatan',
            ];
            return [
                'id' => (int) $r->id,
                'activity_type' => $r->activity_type,
                'activity_label' => $labels[$r->activity_type] ?? 'membagikan sesuatu',
                'page_number' => $r->page_number !== null ? (int) $r->page_number : null,
                'rating' => (float) ($r->rating ?? 0),
                'caption' => $r->caption ?? '',
                'marginalia' => $r->marginalia,
                'likes_count' => (int) $r->likes_count,
                'comments_count' => (int) $r->comments_count,
                'bookmarks_count' => (int) $r->bookmarks_count,
                'shares_count' => (int) $r->shares_count,
                'is_liked' => (bool) $r->is_liked,
                'is_bookmarked' => (bool) $r->is_bookmarked,
                'time_ago' => $this->ago($r->created_at),
                'user' => [
                    'name' => $r->user_name,
                    'initial' => $this->initialOf($r->user_name),
                    'avatar_url' => $this->media($r->user_avatar),
                ],
                'book' => [
                    'title' => $r->book_name ?? 'Buku TaleMark',
                    'author' => $r->book_author ?? 'Penulis',
                    'cover_url' => $this->media($r->book_cover),
                ],
            ];
        })->values();

        return response()->json(['success' => true, 'data' => $data]);
    }

    // ---------- notifikasi ----------
    public function notifications(Request $request)
    {
        $me = (int) $request->user()->id;
        $rows = DB::table('user_notifications')->where('user_id', $me)
            ->orderByDesc('created_at')->limit(50)->get();

        return response()->json([
            'success' => true,
            'data' => $rows->map(fn ($n) => [
                'id' => (int) $n->id,
                'title' => $n->title,
                'body' => $n->body,
                'is_read' => $n->read_at !== null,
                'time_ago' => $this->ago($n->created_at),
            ])->values(),
            'meta' => ['unread_count' => $this->unread($me)],
        ]);
    }

    public function markNotificationRead(Request $request, $id)
    {
        $me = (int) $request->user()->id;
        DB::table('user_notifications')->where('id', $id)->where('user_id', $me)
            ->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['success' => true, 'meta' => ['unread_count' => $this->unread($me)]]);
    }

    public function markAllNotificationsRead(Request $request)
    {
        $me = (int) $request->user()->id;
        DB::table('user_notifications')->where('user_id', $me)
            ->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['success' => true, 'meta' => ['unread_count' => 0]]);
    }

    private function unread(int $me): int
    {
        return DB::table('user_notifications')->where('user_id', $me)->whereNull('read_at')->count();
    }

    // ---------- follow ----------
    public function followers(Request $request)
    {
        $me = (int) $request->user()->id;
        $users = DB::table('follows as f')
            ->join('users as u', 'u.id', '=', 'f.follower_id')
            ->where('f.following_id', $me)
            ->select('u.id', 'u.name', 'u.username', 'u.email')
            ->selectRaw('exists(select 1 from follows y where y.follower_id = ? and y.following_id = u.id) as is_following', [$me])
            ->get();

        return response()->json(['success' => true, 'data' => $this->userList($users)]);
    }

    public function following(Request $request)
    {
        $me = (int) $request->user()->id;
        $users = DB::table('follows as f')
            ->join('users as u', 'u.id', '=', 'f.following_id')
            ->where('f.follower_id', $me)
            ->select('u.id', 'u.name', 'u.username', 'u.email')
            ->selectRaw('1 as is_following')
            ->get();

        return response()->json(['success' => true, 'data' => $this->userList($users)]);
    }

    private function userList($users)
    {
        return $users->map(fn ($u) => [
            'id' => (int) $u->id,
            'name' => $u->name,
            'handle' => $this->handleOf($u),
            'initial' => $this->initialOf($u->name),
            'is_following' => (bool) $u->is_following,
        ])->values();
    }

    public function toggleFollow(Request $request, $userId)
    {
        $me = $request->user();
        if ((int) $userId === (int) $me->id) {
            return response()->json(['success' => false, 'message' => 'Tidak bisa mengikuti diri sendiri.'], 422);
        }
        if (!DB::table('users')->where('id', $userId)->exists()) {
            return response()->json(['success' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
        }

        $q = DB::table('follows')->where('follower_id', $me->id)->where('following_id', $userId);
        if ($q->exists()) {
            $q->delete();
            $following = false;
        } else {
            DB::table('follows')->insert([
                'follower_id' => $me->id,
                'following_id' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            self::notify((int) $userId, 'Pengikut baru', $me->name . ' mulai mengikuti kamu.');
            $following = true;
        }

        return response()->json(['success' => true, 'data' => ['is_following' => $following]]);
    }
}