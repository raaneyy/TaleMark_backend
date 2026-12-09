<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = auth('sanctum')->user() ?: $request->user();
        $isOwner = $viewer && $viewer->id === $this->id;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'handle' => $this->username ? '@'.$this->username : null,
            'email' => $this->when($isOwner, $this->email),
            'bio' => $this->bio,
            'avatar_url' => $this->avatar_url,
            'initial' => $this->initial,
            'is_verified' => (bool) $this->is_verified,
            'stats' => [
                'books_count' => $this->booksReadCount(),
                'followers_count' => (int) ($this->followers_count ?? $this->followers()->count()),
                'following_count' => (int) ($this->following_count ?? $this->following()->count()),
                'posts_count' => (int) ($this->feed_posts_count ?? $this->feedPosts()->count()),
                'unread_notifications_count' => $this->when(
                    $isOwner,
                    fn (): int => (int) ($this->unread_notifications_count ?? $this->userNotifications()->whereNull('read_at')->count())
                ),
            ],
            'is_following' => $this->when(
                $viewer && ! $isOwner,
                fn (): bool => (bool) ($this->is_following ?? $viewer->following()->where('following_id', $this->id)->exists())
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
