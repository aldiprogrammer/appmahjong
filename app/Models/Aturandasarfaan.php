<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Aturandasarfaan extends Model
{
    protected $fillable = [
        'id_aturanmahjong',
        'minimal_faan',
        'batas_faan',
        'hitung_kelipatan',
        'poin_dasar',
        'pangkat',
        'faan_dasar',
        'minimal_point',
        'maksimal_point',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hitung_kelipatan' => 'boolean',
            'poin_dasar' => 'integer',
            'pangkat' => 'float',
            'faan_dasar' => 'integer',
            'minimal_point' => 'integer',
            'maksimal_point' => 'integer',
        ];
    }

    public function aturanMahjong(): BelongsTo
    {
        return $this->belongsTo(Aturanmahjong::class, 'id_aturanmahjong');
    }
}
