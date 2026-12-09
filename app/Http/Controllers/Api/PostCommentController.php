<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FeedPost;
use App\Models\PostComment;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostCommentController extends Controller
{
    /**
     * Tampilkan daftar komentar pada sebuah postingan.
     */
    public function index(Request $request, FeedPost $post): JsonResponse
    {
        $comments = PostComment::where('feed_post_id', $post->id)
            ->whereNull('parent_id')
            ->with([
                'user:id,name,username,avatar,is_verified',
                'replies' => fn ($q) => $q->with('user:id,name,username,avatar,is_verified')->oldest('id'),
            ])
            ->latest('id')
            ->get()
            ->map(fn (PostComment $comment): array => $this->formatComment($comment));

        return response()->json([
            'success' => true,
            'data' => $comments,
            'meta' => [
                'comments_count' => $post->comments()->count(),
            ],
        ]);
    }

    /**
     * Tambahkan komentar baru (atau balasan komentar) pada postingan.
     */
    public function store(Request $request, FeedPost $post): JsonResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'integer', 'exists:post_comments,id'],
        ], [
            'body.required' => 'Komentar tidak boleh kosong.',
            'body.max' => 'Komentar maksimal 1000 karakter.',
        ]);

        if (! empty($validated['parent_id'])) {
            $parentBelongsToPost = PostComment::where('id', $validated['parent_id'])
                ->where('feed_post_id', $post->id)
                ->exists();

            if (! $parentBelongsToPost) {
                return response()->json([
                    'success' => false,
                    'message' => 'Komentar induk tidak ditemukan pada postingan ini.',
                ], 422);
            }
        }

        $user = $request->user();

        $comment = PostComment::create([
            'feed_post_id' => $post->id,
            'user_id' => $user->id,
            'parent_id' => $validated['parent_id'] ?? null,
            'body' => $validated['body'],
        ]);

        $comment->load('user:id,name,username,avatar,is_verified');

        if ($post->user_id !== $user->id) {
            UserNotification::create([
                'user_id' => $post->user_id,
                'actor_id' => $user->id,
                'feed_post_id' => $post->id,
                'type' => 'comment',
                'title' => "{$user->name} mengomentari postingan Anda",
                'body' => mb_strimwidth($comment->body, 0, 100, '...'),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Komentar berhasil ditambahkan.',
            'data' => $this->formatComment($comment),
            'meta' => [
                'comments_count' => $post->comments()->count(),
            ],
        ], 201);
    }

    /**
     * Hapus komentar (hanya pemilik komentar atau pemilik postingan).
     */
    public function destroy(Request $request, PostComment $comment): JsonResponse
    {
        $user = $request->user();
        $comment->loadMissing('post:id,user_id');

        if ($comment->user_id !== $user->id && $comment->post?->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk menghapus komentar ini.',
            ], 403);
        }

        $postId = $comment->feed_post_id;
        $comment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Komentar berhasil dihapus.',
            'meta' => [
                'comments_count' => PostComment::where('feed_post_id', $postId)->count(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatComment(PostComment $comment): array
    {
        return [
            'id' => $comment->id,
            'feed_post_id' => $comment->feed_post_id,
            'parent_id' => $comment->parent_id,
            'body' => $comment->body,
            'created_at' => $comment->created_at?->toIso8601String(),
            'time_ago' => $comment->created_at?->diffForHumans(),
            'user' => $comment->user ? [
                'id' => $comment->user->id,
                'name' => $comment->user->name,
                'username' => $comment->user->username,
                'handle' => $comment->user->username ? '@'.$comment->user->username : null,
                'avatar_url' => $comment->user->avatar_url,
                'initial' => $comment->user->initial,
                'is_verified' => (bool) $comment->user->is_verified,
            ] : null,
            'replies' => $comment->relationLoaded('replies')
                ? $comment->replies->map(fn (PostComment $reply): array => $this->formatComment($reply))->values()
                : [],
        ];
    }
}
