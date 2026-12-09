<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserProfileResource;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserFollowController extends Controller
{
    /**
     * Tampilkan profil publik pengguna lain beserta statistiknya.
     */
    public function show(Request $request, User $user): JsonResponse
    {
        $viewer = auth('sanctum')->user() ?: $request->user();
        $user->loadCount(['followers', 'following', 'feedPosts']);

        if ($viewer && $viewer->id !== $user->id) {
            $user->is_following = $viewer->following()
                ->where('following_id', $user->id)
                ->exists();
        }

        return response()->json([
            'success' => true,
            'data' => new UserProfileResource($user),
        ]);
    }

    /**
     * Ikuti atau berhenti mengikuti pengguna lain.
     */
    public function toggle(Request $request, User $user): JsonResponse
    {
        $currentUser = $request->user();

        if ($currentUser->id === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak dapat mengikuti akun Anda sendiri.',
            ], 422);
        }

        $result = $currentUser->following()->toggle($user->id);
        $isFollowing = ! empty($result['attached']);

        if ($isFollowing) {
            UserNotification::create([
                'user_id' => $user->id,
                'actor_id' => $currentUser->id,
                'type' => 'follow',
                'title' => "{$currentUser->name} mulai mengikuti Anda",
                'body' => $currentUser->username ? "@{$currentUser->username} sekarang mengikuti aktivitas membaca Anda." : null,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => $isFollowing
                ? "Anda sekarang mengikuti {$user->name}."
                : "Anda berhenti mengikuti {$user->name}.",
            'data' => [
                'is_following' => $isFollowing,
                'followers_count' => $user->followers()->count(),
                'following_count' => $currentUser->following()->count(),
            ],
        ]);
    }

    /**
     * Tampilkan daftar pengikut (followers) dari pengguna.
     */
    public function followers(Request $request, ?User $user = null): JsonResponse
    {
        $viewer = auth('sanctum')->user() ?: $request->user();
        $target = $user ?? $viewer;

        if (! $target) {
            return response()->json([
                'success' => false,
                'message' => 'Pengguna tidak ditemukan.',
            ], 404);
        }

        return $this->paginateConnections($target->followers(), $request, $viewer);
    }

    /**
     * Tampilkan daftar pengguna yang diikuti (following).
     */
    public function following(Request $request, ?User $user = null): JsonResponse
    {
        $viewer = auth('sanctum')->user() ?: $request->user();
        $target = $user ?? $viewer;

        if (! $target) {
            return response()->json([
                'success' => false,
                'message' => 'Pengguna tidak ditemukan.',
            ], 404);
        }

        return $this->paginateConnections($target->following(), $request, $viewer);
    }

    /**
     * @param  BelongsToMany<User, User>  $relation
     */
    private function paginateConnections($relation, Request $request, ?User $viewer): JsonResponse
    {
        $query = $relation->select('users.id', 'users.name', 'users.username', 'users.bio', 'users.avatar', 'users.is_verified');

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search): void {
                $q->where('users.name', 'like', "%{$search}%")
                    ->orWhere('users.username', 'like', "%{$search}%");
            });
        }

        $limit = min(50, max(1, (int) $request->input('limit', 20)));
        $users = $query->orderByDesc('user_follows.created_at')->paginate($limit);

        $viewerFollowingIds = $viewer
            ? $viewer->following()->pluck('users.id')->flip()
            : collect();

        $items = collect($users->items())->map(fn (User $item): array => [
            'id' => $item->id,
            'name' => $item->name,
            'username' => $item->username,
            'handle' => $item->username ? '@'.$item->username : null,
            'bio' => $item->bio,
            'avatar_url' => $item->avatar_url,
            'initial' => $item->initial,
            'is_verified' => (bool) $item->is_verified,
            'is_following' => $viewer ? $viewerFollowingIds->has($item->id) : false,
        ]);

        return response()->json([
            'success' => true,
            'data' => $items,
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'total' => $users->total(),
            ],
        ]);
    }
}
