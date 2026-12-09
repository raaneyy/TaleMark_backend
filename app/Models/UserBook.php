<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'book_id',
    'status',
    'current_page',
    'total_pages',
    'rating',
    'finished_at',
])]
class UserBook extends Model
{
    use HasFactory;

    protected $table = 'user_books';

    /**
     * Status buku yang dianggap sudah selesai dibaca.
     *
     * @var array<int, string>
     */
    public const COMPLETED_STATUSES = ['completed', 'selesai', 'finished', 'read'];

    /**
     * Status buku yang sedang dibaca.
     *
     * @var array<int, string>
     */
    public const READING_STATUSES = ['reading', 'sedang_dibaca', 'currently_reading'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'current_page' => 'integer',
            'total_pages'  => 'integer',
            'rating'       => 'float',
            'finished_at'  => 'datetime',
        ];
    }

    /**
     * Relasi ke model User.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Scope untuk buku yang sudah selesai dibaca.
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->whereIn('status', self::COMPLETED_STATUSES);
    }

    /**
     * Scope untuk buku yang sedang dibaca.
     */
    public function scopeCurrentlyReading(Builder $query): Builder
    {
        return $query->whereIn('status', self::READING_STATUSES);
    }
}
