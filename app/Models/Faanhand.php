<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Faanhand extends Model
{
    protected $fillable = [
        'id_aturanmahjong',
        'id_kategorifaan',
        'kode',
        'nama_faan',
        'inggris',
        'label_hasil',
        'pola_kartu',
        'syarat',
        'is_active',
        'kelompok_eksklusif',
        'menggantikan',
        'per_kejadian',
        'faan_asli',
        'faan',
        'point_pakai_joker',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'syarat' => 'array',
        'menggantikan' => 'array',
        'is_active' => 'boolean',
        'per_kejadian' => 'boolean',
    ];

    public function aturanMahjong(): BelongsTo
    {
        return $this->belongsTo(Aturanmahjong::class, 'id_aturanmahjong');
    }

    public function kategoriFaan(): BelongsTo
    {
        return $this->belongsTo(Kategorifaan::class, 'id_kategorifaan');
    }
}
