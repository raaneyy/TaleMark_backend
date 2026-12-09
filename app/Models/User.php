<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'status_akun',
        'google_id',
        'bio',
        'avatar',
        'is_verified',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Accessors appended to model arrays/JSON.
     *
     * @var list<string>
     */
    protected $appends = [
        'avatar_url',
        'initial',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_verified' => 'boolean',
        ];
    }

    /**
     * Resolve full avatar URL if stored locally or externally.
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->avatar) {
                return null;
            }

            if (Str::startsWith($this->avatar, ['http://', 'https://'])) {
                return $this->avatar;
            }

            return asset('storage/'.ltrim($this->avatar, '/'));
        });
    }

    /**
     * Single-letter uppercase initial used as default avatar.
     */
    protected function initial(): Attribute
    {
        return Attribute::get(function (): string {
            $source = trim((string) ($this->name ?: $this->username ?: 'U'));

            return Str::upper(Str::substr($source, 0, 1));
        });
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'user_follows', 'following_id', 'follower_id')
            ->withTimestamps();
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'user_follows', 'follower_id', 'following_id')
            ->withTimestamps();
    }

    public function feedPosts(): HasMany
    {
        return $this->hasMany(FeedPost::class, 'user_id');
    }

    public function likedPosts(): BelongsToMany
    {
        return $this->belongsToMany(FeedPost::class, 'post_likes', 'user_id', 'feed_post_id')
            ->withTimestamps();
    }

    public function bookmarkedPosts(): BelongsToMany
    {
        return $this->belongsToMany(FeedPost::class, 'post_bookmarks', 'user_id', 'feed_post_id')
            ->withTimestamps();
    }

    public function postComments(): HasMany
    {
        return $this->hasMany(PostComment::class, 'user_id');
    }

    public function userNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class, 'user_id');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class, 'user_id');
    }

    public function readingSessions(): HasMany
    {
        return $this->hasMany(ReadingSession::class, 'user_id');
    }

    /**
     * Count distinct books finished or read by this user across sessions, posts, and library.
     */
    public function booksReadCount(): int
    {
        $sessionBooks = $this->readingSessions()
            ->whereNotNull('book_title')
            ->pluck('book_title')
            ->map(fn (string $title): string => Str::lower(trim($title)));

        $finishedPostBooks = $this->feedPosts()
            ->where('activity_type', 'finished_book')
            ->whereNotNull('book_id')
            ->with('book:id_buku,book_name')
            ->get()
            ->pluck('book.book_name')
            ->filter()
            ->map(fn (string $title): string => Str::lower(trim($title)));

        $libraryBooks = collect();
        if (Schema::hasTable('library') && Schema::hasTable('buku')) {
            $libraryBooks = DB::table('library')
                ->join('buku', 'library.id_buku', '=', 'buku.id_buku')
                ->where('library.id_user', $this->id)
                ->whereIn('library.status_baca', ['sudah', 'selesai'])
                ->pluck('buku.book_name')
                ->filter()
                ->map(fn (string $title): string => Str::lower(trim($title)));
        }

        return $sessionBooks
            ->merge($finishedPostBooks)
            ->merge($libraryBooks)
            ->unique()
            ->count();
    }

    /**
     * Generate a unique username slug from a display name.
     */
    public static function generateUniqueUsername(string $name): string
    {
        $base = Str::of($name)
            ->lower()
            ->replaceMatches('/[^a-z0-9_]/', '')
            ->substr(0, 20)
            ->toString();

        if ($base === '') {
            $base = 'reader';
        }

        $candidate = $base;
        $counter = 1;
        while (self::where('username', $candidate)->exists()) {
            $candidate = Str::substr($base, 0, 16).$counter;
            $counter++;
        }

        return $candidate;
    }
}
