<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Streak extends Model
{
    protected $table = 'streak';
    protected $primaryKey = 'id_streak';
    public $timestamps = false;

    protected $fillable = [
        'id_user', 'longest_streak', 'current_streak', 'last_read_date',
    ];
}