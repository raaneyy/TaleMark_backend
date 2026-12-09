<?php

namespace App\Http\Resources;

use App\Models\FeedPost;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FeedPost
 */
class FeedPostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'activity_type' => $this->activity_type,
            'activity_label' => $this->activityLabel(),
            'page_number' => $this->page_number,
            'rating' => $this->rating !== null ? (float) $this->rating : null,
            'caption' => $this->caption,
            'marginalia' => $this->marginalia,
            'visibility' => $this->visibility,
            'shares_count' => (int) $this->shares_count,
            'likes_count' => (int) ($this->likes_count ?? 0),
            'comments_count' => (int) ($this->comments_count ?? 0),
            'bookmarks_count' => (int) ($this->bookmarks_count ?? 0),
            'is_liked' => (bool) ($this->is_liked ?? false),
            'is_bookmarked' => (bool) ($this->is_bookmarked ?? false),
            'created_at' => $this->created_at?->toIso8601String(),
            'time_ago' => $this->created_at?->diffForHumans(),
            'user' => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'username' => $this->user->username,
                'handle' => $this->user->username ? '@'.$this->user->username : null,
                'avatar_url' => $this->user->avatar_url,
                'initial' => $this->user->initial,
                'is_verified' => (bool) $this->user->is_verified,
            ] : null,
            'book' => $this->book ? [
                'id' => $this->book->id_buku,
                'id_buku' => $this->book->id_buku,
                'isbn' => $this->book->isbn,
                'title' => $this->book->book_name,
                'book_name' => $this->book->book_name,
                'author' => $this->book->author,
                'cover' => $this->book->cover,
                'cover_url' => $this->book->cover_url,
                'rating' => $this->book->rating,
            ] : null,
        ];
    }
}
