<?php

namespace App\Models;

use Database\Factories\TemanBermainFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemanBermain extends Model
{
    /** @use HasFactory<TemanBermainFactory> */
    use HasFactory;

    protected $fillable = [
        'id_pengguna',
        'id_teman',
        'kode_user',
        'kode_booking',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }

    public function teman(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_teman');
    }
}
