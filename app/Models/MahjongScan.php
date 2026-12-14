<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MahjongScan extends Model
{
    protected $fillable = [
        'id_pengguna',
        'id_pemenang',
        'sumber_kemenangan',
        'id_pembuang',
        'kode_booking',
        'id_aturanmahjong',
        'aturan_main',
        'image_path',
        'tiles',
        'combinations',
        'unmatched',
        'message',
        'is_winning_hand',
        'points',
        'scoring_mode',
        'faan',
        'faan_details',
        'seat_wind',
        'round_wind',
        'is_self_draw',
        'is_concealed',
        'is_three_concealed_pungs',
        'is_using_joker',
        'winning_tile',
        'is_no_flowers',
        'is_last_tile',
        'is_robbing_kong',
        'is_kong_replacement',
        'is_double_kong',
        'is_bonus_replacement',
        'is_heavenly',
        'is_earthly',
        'is_blessing',
        'joker_count',
        'joker_kind',
        'status',
        'confirmed_at',
        'dihitung_at',
    ];

    protected function casts(): array
    {
        return [
            'tiles' => 'array',
            'combinations' => 'array',
            'unmatched' => 'array',
            'is_winning_hand' => 'boolean',
            'points' => 'integer',
            'faan' => 'integer',
            'faan_details' => 'array',
            'is_self_draw' => 'boolean',
            'is_concealed' => 'boolean',
            'is_three_concealed_pungs' => 'boolean',
            'is_using_joker' => 'boolean',
            'is_no_flowers' => 'boolean',
            'is_last_tile' => 'boolean',
            'is_robbing_kong' => 'boolean',
            'is_kong_replacement' => 'boolean',
            'is_double_kong' => 'boolean',
            'is_bonus_replacement' => 'boolean',
            'is_heavenly' => 'boolean',
            'is_earthly' => 'boolean',
            'is_blessing' => 'boolean',
            'joker_count' => 'integer',
            'confirmed_at' => 'datetime',
            'dihitung_at' => 'datetime',
        ];
    }

    /**
     * Foto baru tersimpan sebagai URL Cloudinary; path lokal lama tetap didukung.
     */
    public static function imageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset('storage/'.$path);
    }
}
