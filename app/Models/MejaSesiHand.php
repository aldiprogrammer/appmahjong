<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MejaSesiHand extends Model
{
    protected $fillable = [
        'meja_sesi_id',
        'meja_id',
        'meja_pemain_id',
        'pengguna_id',
        'id_aturanmahjong',
        'nomor',
        'kursi',
        'kursi_pembuang',
        'nama_pemenang',
        'nama_aturan',
        'mode',
        'scoring_mode',
        'concealed',
        'is_winning_hand',
        'faan',
        'points',
        'tiles',
        'faan_details',
        'combinations',
        'unmatched',
        'message',
    ];

    protected function casts(): array
    {
        return [
            'nomor' => 'integer',
            'kursi' => 'integer',
            'kursi_pembuang' => 'integer',
            'concealed' => 'boolean',
            'is_winning_hand' => 'boolean',
            'faan' => 'integer',
            'points' => 'integer',
            'tiles' => 'array',
            'faan_details' => 'array',
            'combinations' => 'array',
            'unmatched' => 'array',
        ];
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(MejaSesi::class, 'meja_sesi_id');
    }

    public function meja(): BelongsTo
    {
        return $this->belongsTo(Meja::class);
    }

    public function mejaPemain(): BelongsTo
    {
        return $this->belongsTo(MejaPemain::class);
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class);
    }

    public function aturanMahjong(): BelongsTo
    {
        return $this->belongsTo(Aturanmahjong::class, 'id_aturanmahjong');
    }

    /**
     * Scan persetujuan poin yang dibuat dari hand ini, bila pemenang punya akun.
     */
    public function mahjongScan(): HasOne
    {
        return $this->hasOne(MahjongScan::class, 'meja_sesi_hand_id');
    }
}
