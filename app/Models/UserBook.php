<?php

namespace App\Models;

<<<<<<< HEAD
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
=======
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserBook extends Model
{
    public const STATUS_MAU_DIBACA = 'mau_dibaca';

    public const STATUS_SEDANG_DIBACA = 'sedang_dibaca';

    public const STATUS_SUDAH_DIBACA = 'sudah_dibaca';

    /**
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_MAU_DIBACA => 'Mau Dibaca',
        self::STATUS_SEDANG_DIBACA => 'Sedang Dibaca',
        self::STATUS_SUDAH_DIBACA => 'Sudah Dibaca',
    ];
>>>>>>> backend_tyanz

    protected $table = 'user_books';

    /**
<<<<<<< HEAD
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
=======
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'book_id',
        'status',
        'current_page',
        'total_pages',
        'rating',
        'finished_at',
    ];

    /**
>>>>>>> backend_tyanz
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
<<<<<<< HEAD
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
=======
            'user_id' => 'integer',
            'book_id' => 'integer',
            'current_page' => 'integer',
            'total_pages' => 'integer',
            'rating' => 'decimal:1',
            'finished_at' => 'datetime',
        ];
    }

    public static function normalizeStatus(string $input): ?string
    {
        $normalized = strtolower(trim($input));
        $normalized = preg_replace('/[\s\-()]+/', '_', $normalized);
        $normalized = trim((string) $normalized, '_');

        return match ($normalized) {
            'mau_dibaca', 'akan_dibaca_tbr', 'akan_dibaca', 'tbr', 'belum', 'want_to_read' => self::STATUS_MAU_DIBACA,
            'sedang_dibaca', 'reading' => self::STATUS_SEDANG_DIBACA,
            'sudah_dibaca', 'sudah_selesai', 'selesai', 'sudah', 'finished', 'completed' => self::STATUS_SUDAH_DIBACA,
            default => null,
        };
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class, 'book_id', 'id_buku');
>>>>>>> backend_tyanz
    }
}
