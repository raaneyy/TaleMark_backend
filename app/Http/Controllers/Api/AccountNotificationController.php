<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountNotificationController extends Controller
{
    /**
     * Tampilkan daftar notifikasi akun (ikon lonceng).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = UserNotification::where('user_id', $user->id)
            ->with([
                'actor:id,name,username,avatar,is_verified',
                'post:id,book_id,activity_type',
                'post.book:id_buku,book_name',
            ]);

        if ($request->boolean('unread')) {
            $query->whereNull('read_at');
        }

        $limit = min(50, max(1, (int) $request->input('limit', 20)));
        $notifications = $query->latest('id')->paginate($limit);

        $unreadCount = UserNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        $items = collect($notifications->items())->map(fn (UserNotification $notif): array => [
            'id' => $notif->id,
            'type' => $notif->type,
            'title' => $notif->title,
            'body' => $notif->body,
            'is_read' => $notif->isRead(),
            'read_at' => $notif->read_at?->toIso8601String(),
            'created_at' => $notif->created_at?->toIso8601String(),
            'time_ago' => $notif->created_at?->diffForHumans(),
            'feed_post_id' => $notif->feed_post_id,
            'actor' => $notif->actor ? [
                'id' => $notif->actor->id,
                'name' => $notif->actor->name,
                'username' => $notif->actor->username,
                'handle' => $notif->actor->username ? '@'.$notif->actor->username : null,
                'avatar_url' => $notif->actor->avatar_url,
                'initial' => $notif->actor->initial,
                'is_verified' => (bool) $notif->actor->is_verified,
            ] : null,
        ]);

        return response()->json([
            'success' => true,
            'data' => $items,
            'meta' => [
                'unread_count' => $unreadCount,
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    /**
     * Tandai satu notifikasi telah dibaca.
     */
    public function markAsRead(Request $request, UserNotification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke notifikasi ini.',
            ], 403);
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai sudah dibaca.',
            'meta' => [
                'unread_count' => UserNotification::where('user_id', $request->user()->id)
                    ->whereNull('read_at')
                    ->count(),
            ],
        ]);
    }

    /**
     * Tandai semua notifikasi telah dibaca.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        UserNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai sudah dibaca.',
            'meta' => [
                'unread_count' => 0,
            ],
        ]);
    }
}
