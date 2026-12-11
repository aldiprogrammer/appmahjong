<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rank extends Model
{
    protected $fillable = [
        'kode_user',
        'point',
        'aturan_main',
    ];
}
