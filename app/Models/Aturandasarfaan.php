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
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hitung_kelipatan' => 'boolean',
        ];
    }

    public function aturanMahjong(): BelongsTo
    {
        return $this->belongsTo(Aturanmahjong::class, 'id_aturanmahjong');
    }
}
