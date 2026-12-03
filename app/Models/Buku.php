<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Buku extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_VALID = 'valid';

    public const STATUS_DITOLAK = 'ditolak';

    public const KATEGORI_LIST = [
        'Sastra Klasik & Kanon',
        'Fiksi Sastra',
        'Fiksi Filsafat & Realisme',
        'Esai & Kritik Sastra',
        'Catatan Esai & Humaniora',
        'Antologi Puisi & Sajak',
    ];

    public const FORMAT_LIST = [
        'Paperback',
        'Hardcover',
        'E-book',
    ];

    protected $table = 'buku';

    protected $primaryKey = 'id_buku';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_user',
        'submitted_by_user_id',
        'id_admin',
        'book_name',
        'author',
        'publisher',
        'isbn',
        'genre',
        'format',
        'page',
        'release_date',
        'synopsis',
        'cover',
        'country',
        'status_validasi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_user' => 'integer',
            'submitted_by_user_id' => 'integer',
            'id_admin' => 'integer',
            'page' => 'integer',
            'release_date' => 'date',
        ];
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    public function userBooks(): HasMany
    {
        return $this->hasMany(UserBook::class, 'book_id', 'id_buku');
    }
}
