<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Relasi ke daftar buku pengguna (user_books).
     */
    public function userBooks(): HasMany
    {
        return $this->hasMany(UserBook::class, 'user_id');
    }

    /**
     * Relasi ke streak membaca pengguna (reading_streaks).
     */
    public function readingStreak(): HasOne
    {
        return $this->hasOne(ReadingStreak::class, 'user_id');
    }

    /**
     * Relasi riwayat streak membaca pengguna jika multi-record.
     */
    public function readingStreaks(): HasMany
    {
        return $this->hasMany(ReadingStreak::class, 'user_id');
    }
}
