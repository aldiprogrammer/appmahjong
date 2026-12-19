<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MejaPemain extends Model
{
    public const TIPE_MEMBER = 'member';

    public const TIPE_TAMU = 'tamu';

    public const TIPE_BOOKING = 'booking';

    protected $fillable = [
        'meja_id',
        'kursi',
        'pengguna_id',
        'booking_id',
        'nama',
        'tipe',
    ];

    protected function casts(): array
    {
        return [
            'kursi' => 'integer',
        ];
    }

    public function meja(): BelongsTo
    {
        return $this->belongsTo(Meja::class);
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
