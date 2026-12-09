<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Book extends Model
{
    use HasFactory;

    protected $table = 'buku';

    protected $primaryKey = 'id_buku';

    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'id_admin',
        'book_name',
        'cover',
        'synopsis',
        'release_date',
        'author',
        'page',
        'country',
        'genre',
        'isbn',
        'status_validasi',
    ];

    /**
     * Alias kompatibilitas API agar Flutter dan tabel `buku` tetap sinkron.
     *
     * @var list<string>
     */
    protected $appends = [
        'id',
        'title',
        'cover_url',
        'pages',
        'year',
        'rating',
        'reviews',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_buku' => 'integer',
            'id_user' => 'integer',
            'id_admin' => 'integer',
            'release_date' => 'date:Y-m-d',
            'page' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    protected function id(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->id_buku);
    }

    protected function title(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->book_name);
    }

    protected function coverUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->cover) {
                return null;
            }

            if (Str::startsWith($this->cover, ['http://', 'https://', 'assets/'])) {
                return $this->cover;
            }

            return asset('storage/'.ltrim($this->cover, '/'));
        });
    }

    protected function pages(): Attribute
    {
        return Attribute::get(fn (): int => (int) ($this->page ?? 0));
    }

    protected function year(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->release_date ? (int) $this->release_date->format('Y') : null);
    }

    protected function rating(): Attribute
    {
        return Attribute::get(function (): float {
            if (array_key_exists('reviews_avg_rating', $this->attributes) && $this->attributes['reviews_avg_rating'] !== null) {
                return round((float) $this->attributes['reviews_avg_rating'], 1);
            }

            if ($this->id_buku && Schema::hasTable('review')) {
                $avg = DB::table('review')
                    ->where('id_buku', $this->id_buku)
                    ->avg('rating');

                if ($avg !== null) {
                    return round((float) $avg, 1);
                }
            }

            return 4.5;
        });
    }

    protected function reviews(): Attribute
    {
        return Attribute::get(function (): string {
            if (array_key_exists('reviews_count', $this->attributes)) {
                $count = (int) $this->attributes['reviews_count'];

                return $count > 0 ? "{$count} ulasan" : 'Terverifikasi';
            }

            if ($this->id_buku && Schema::hasTable('review')) {
                $count = DB::table('review')
                    ->where('id_buku', $this->id_buku)
                    ->count();

                if ($count > 0) {
                    return "{$count} ulasan";
                }
            }

            return 'Terverifikasi';
        });
    }
}
