<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeedPostResource;
use App\Models\FeedPost;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeedPostController extends Controller
{
    /**
     * Ambil daftar postingan milik pengguna yang sedang login ("My Posts" di halaman Account).
     */
    public function myPosts(Request $request): JsonResponse
    {
        $request->merge(['scope' => 'mine']);

        return $this->accountFeed($request);
    }

    /**
     * Ambil daftar feed untuk tampilan Feed ("My Feed").
     * Mendukung scope: following (default: akun sendiri + yang diikuti), mine (hanya milik sendiri), all (publik).
     */
    public function accountFeed(Request $request): JsonResponse
    {
        $user = $request->user();
        $scope = $request->input('scope', 'following');

        $query = FeedPost::query()->withFeedDetails($user);

        if ($scope === 'mine') {
            $query->where('user_id', $user->id);
        } elseif ($scope === 'following') {
            $followingIds = $user->following()->pluck('users.id')->push($user->id)->unique();
            $query->whereIn('user_id', $followingIds)
                ->where(function ($q) use ($user): void {
                    $q->where('visibility', '!=', 'private')
                        ->orWhere('user_id', $user->id);
                });
        } else {
            $query->where(function ($q) use ($user): void {
                $q->where('visibility', 'public')
                    ->orWhere('user_id', $user->id);
            });
        }

        if ($request->filled('activity_type')) {
            $query->where('activity_type', $request->input('activity_type'));
        }

        $limit = min(50, max(1, (int) $request->input('limit', 15)));
        $posts = $query->latest('id')->paginate($limit);

        return response()->json([
            'success' => true,
            'data' => FeedPostResource::collection($posts->items()),
            'meta' => [
                'scope' => $scope,
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'total' => $posts->total(),
            ],
        ]);
    }

    /**
     * Ambil daftar postingan feed publik atau milik pengguna tertentu.
     */
    public function index(Request $request): JsonResponse
    {
        $viewer = auth('sanctum')->user() ?: $request->user();
        $query = FeedPost::query()->withFeedDetails($viewer);

        if ($request->filled('user_id')) {
            $targetUserId = (int) $request->input('user_id');
            $query->where('user_id', $targetUserId);

            if (! $viewer || $viewer->id !== $targetUserId) {
                $query->where('visibility', 'public');
            }
        } else {
            $query->where('visibility', 'public');
        }

        if ($request->filled('activity_type')) {
            $query->where('activity_type', $request->input('activity_type'));
        }

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search): void {
                $q->where('caption', 'like', "%{$search}%")
                    ->orWhereHas('book', function ($bookQuery) use ($search): void {
                        $bookQuery->where('book_name', 'like', "%{$search}%")
                            ->orWhere('author', 'like', "%{$search}%");
                    });
            });
        }

        $limit = min(50, max(1, (int) $request->input('limit', 15)));
        $posts = $query->latest('id')->paginate($limit);

        return response()->json([
            'success' => true,
            'data' => FeedPostResource::collection($posts->items()),
            'meta' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'total' => $posts->total(),
            ],
        ]);
    }

    /**
     * Buat postingan feed baru (misal: selesai baca buku, berbagi catatan, ulasan).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book_id' => ['nullable', 'integer', 'exists:buku,id_buku'],
            'activity_type' => ['sometimes', 'string', 'in:finished_book,shared_notes,started_book,review,quote'],
            'page_number' => ['nullable', 'integer', 'min:1'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'caption' => ['required_without:book_id', 'nullable', 'string', 'max:2000'],
            'marginalia' => ['nullable', 'string', 'max:1000'],
            'visibility' => ['sometimes', 'string', 'in:public,followers,private'],
        ]);

        $user = $request->user();

        $post = FeedPost::create([
            'user_id' => $user->id,
            'book_id' => $validated['book_id'] ?? null,
            'activity_type' => $validated['activity_type'] ?? 'finished_book',
            'page_number' => $validated['page_number'] ?? null,
            'rating' => $validated['rating'] ?? null,
            'caption' => $validated['caption'] ?? null,
            'marginalia' => $validated['marginalia'] ?? null,
            'visibility' => $validated['visibility'] ?? 'public',
        ]);

        $post = FeedPost::query()->withFeedDetails($user)->findOrFail($post->id);

        return response()->json([
            'success' => true,
            'message' => 'Postingan berhasil dibagikan ke feed.',
            'data' => new FeedPostResource($post),
        ], 201);
    }

    /**
     * Tampilkan detail satu postingan feed.
     */
    public function show(Request $request, int|string $post): JsonResponse
    {
        $viewer = auth('sanctum')->user() ?: $request->user();
        $feedPost = FeedPost::query()->withFeedDetails($viewer)->findOrFail($post);

        if ($feedPost->visibility === 'private' && (! $viewer || $viewer->id !== $feedPost->user_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Postingan ini bersifat pribadi.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => new FeedPostResource($feedPost),
        ]);
    }

    /**
     * Perbarui postingan milik sendiri.
     */
    public function update(Request $request, FeedPost $post): JsonResponse
    {
        $user = $request->user();

        if ($post->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk mengubah postingan ini.',
            ], 403);
        }

        $validated = $request->validate([
            'book_id' => ['nullable', 'integer', 'exists:buku,id_buku'],
            'activity_type' => ['sometimes', 'string', 'in:finished_book,shared_notes,started_book,review,quote'],
            'page_number' => ['nullable', 'integer', 'min:1'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'caption' => ['nullable', 'string', 'max:2000'],
            'marginalia' => ['nullable', 'string', 'max:1000'],
            'visibility' => ['sometimes', 'string', 'in:public,followers,private'],
        ]);

        $post->update($validated);
        $refreshed = FeedPost::query()->withFeedDetails($user)->findOrFail($post->id);

        return response()->json([
            'success' => true,
            'message' => 'Postingan berhasil diperbarui.',
            'data' => new FeedPostResource($refreshed),
        ]);
    }

    /**
     * Hapus postingan milik sendiri.
     */
    public function destroy(Request $request, FeedPost $post): JsonResponse
    {
        if ($post->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk menghapus postingan ini.',
            ], 403);
        }

        $post->delete();

        return response()->json([
            'success' => true,
            'message' => 'Postingan berhasil dihapus.',
        ]);
    }

    /**
     * Toggle suka (like) pada sebuah postingan.
     */
    public function toggleLike(Request $request, FeedPost $post): JsonResponse
    {
        $user = $request->user();
        $result = $post->likes()->toggle($user->id);
        $isLiked = ! empty($result['attached']);

        if ($isLiked && $post->user_id !== $user->id) {
            UserNotification::create([
                'user_id' => $post->user_id,
                'actor_id' => $user->id,
                'feed_post_id' => $post->id,
                'type' => 'like',
                'title' => "{$user->name} menyukai postingan Anda",
                'body' => $post->caption ? mb_strimwidth($post->caption, 0, 100, '...') : null,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => $isLiked ? 'Postingan disukai.' : 'Batal menyukai postingan.',
            'data' => [
                'is_liked' => $isLiked,
                'likes_count' => $post->likes()->count(),
            ],
        ]);
    }

    /**
     * Toggle simpan (bookmark) pada sebuah postingan.
     */
    public function toggleBookmark(Request $request, FeedPost $post): JsonResponse
    {
        $user = $request->user();
        $result = $post->bookmarks()->toggle($user->id);
        $isBookmarked = ! empty($result['attached']);

        return response()->json([
            'success' => true,
            'message' => $isBookmarked ? 'Postingan disimpan ke bookmark.' : 'Postingan dihapus dari bookmark.',
            'data' => [
                'is_bookmarked' => $isBookmarked,
                'bookmarks_count' => $post->bookmarks()->count(),
            ],
        ]);
    }

    /**
     * Catat aksi bagikan (share) postingan.
     */
    public function share(Request $request, FeedPost $post): JsonResponse
    {
        $post->increment('shares_count');
        $post->loadMissing(['user:id,name', 'book:id_buku,book_name,author']);

        $bookPart = $post->book ? " tentang \"{$post->book->book_name}\"" : '';
        $authorName = $post->user?->name ?? 'Pembaca TaleMark';

        return response()->json([
            'success' => true,
            'message' => 'Postingan siap dibagikan.',
            'data' => [
                'shares_count' => $post->shares_count,
                'share_url' => url("/api/posts/{$post->id}"),
                'share_text' => "{$authorName}{$bookPart} di TaleMark: ".($post->caption ?? ''),
            ],
        ]);
    }
}
