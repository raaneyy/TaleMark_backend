<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Buku extends Model
{
    protected $table = 'buku';
    protected $primaryKey = 'id_buku';
    public $timestamps = false;

    protected $fillable = [
        'id_admin', 'book_name', 'author', 'isbn', 'genre', 'page', 'status_validasi',
    ];
}
