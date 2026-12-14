<?php

namespace App\Models;

use Database\Factories\LibraryBookFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LibraryBook extends Model
{
    /** @use HasFactory<LibraryBookFactory> */
    use HasFactory;

    public const STATUS_CURRENTLY_READING = 'Sedang Dibaca';

    public const STATUS_WANT_TO_READ = 'Akan Dibaca (TBR)';

    public const STATUS_FINISHED = 'Sudah Selesai';

    public const STATUSES = [
        self::STATUS_CURRENTLY_READING,
        self::STATUS_WANT_TO_READ,
        self::STATUS_FINISHED,
    ];

    public static function normalizeStatus(string $status): ?string
    {
        $normalized = strtolower(trim($status));
        $normalized = preg_replace('/[\s\-()]+/', '_', $normalized);
        $normalized = trim((string) $normalized, '_');

        return match ($normalized) {
            'sedang_dibaca', 'currently_read', 'currently_reading', 'reading' => self::STATUS_CURRENTLY_READING,
            'sudah_selesai', 'sudah_dibaca', 'read', 'finished', 'completed' => self::STATUS_FINISHED,
            'akan_dibaca_tbr', 'akan_dibaca', 'mau_dibaca', 'want_to_read', 'want_read', 'tbr' => self::STATUS_WANT_TO_READ,
            default => null,
        };
    }

    protected $fillable = [
        'open_library_key',
        'isbn',
        'title',
        'author',
        'publisher',
        'publication_year',
        'total_pages',
        'current_page',
        'language',
        'genres',
        'status',
        'rating',
        'description',
        'cover_url',
        'cover_image_path',
        'format',
        'readers',
        'is_favorite',
        'is_archive_pick',
        'quotes',
    ];

    protected function casts(): array
    {
        return [
            'publication_year' => 'integer',
            'total_pages' => 'integer',
            'current_page' => 'integer',
            'genres' => 'array',
            'rating' => 'float',
            'readers' => 'integer',
            'is_favorite' => 'boolean',
            'is_archive_pick' => 'boolean',
            'quotes' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
