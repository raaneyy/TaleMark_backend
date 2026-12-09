<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeedPost extends Model
{
    use HasFactory;

    public const ACTIVITY_LABELS = [
        'finished_book' => 'finished a book',
        'shared_notes' => 'shared notes',
        'started_book' => 'started reading',
        'review' => 'reviewed a book',
        'quote' => 'shared a quote',
    ];

    protected $fillable = [
        'user_id',
        'book_id',
        'activity_type',
        'page_number',
        'rating',
        'caption',
        'marginalia',
        'visibility',
        'shares_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page_number' => 'integer',
            'rating' => 'float',
            'shares_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'book_id', 'id_buku');
    }

    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'post_likes', 'feed_post_id', 'user_id')
            ->withTimestamps();
    }

    public function bookmarks(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'post_bookmarks', 'feed_post_id', 'user_id')
            ->withTimestamps();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(PostComment::class, 'feed_post_id');
    }

    public function activityLabel(): string
    {
        return self::ACTIVITY_LABELS[$this->activity_type] ?? 'shared an update';
    }

    /**
     * Eager load author, book, counts, and viewer interaction flags.
     */
    public function scopeWithFeedDetails(Builder $query, ?User $viewer = null): Builder
    {
        $query->with([
            'user:id,name,username,avatar,is_verified',
            'book:id_buku,isbn,book_name,author,cover',
        ])->withCount(['likes', 'comments', 'bookmarks']);

        if ($viewer) {
            $query->withExists([
                'likes as is_liked' => fn (Builder $q) => $q->where('user_id', $viewer->id),
                'bookmarks as is_bookmarked' => fn (Builder $q) => $q->where('user_id', $viewer->id),
            ]);
        }

        return $query;
    }
}
