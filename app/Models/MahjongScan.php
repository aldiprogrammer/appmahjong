<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MahjongScan extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_DITOLAK = 'ditolak';

    protected $fillable = [
        'id_pengguna',
        'id_pemenang',
        'tipe_pemenang',
        'nama_pemenang',
        'sumber_kemenangan',
        'id_pembuang',
        'meja_id',
        'meja_sesi_hand_id',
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
        'is_single_wait',
        'is_fully_exposed',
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
        'distribusi_point',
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
            'is_single_wait' => 'boolean',
            'is_fully_exposed' => 'boolean',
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
            'distribusi_point' => 'array',
            'dihitung_at' => 'datetime',
        ];
    }

    /**
     * Pemilik scan (pemindai yang mengirim susunan mahjong).
     */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }

    /**
     * Pemain yang dipilih sebagai pemenang pada scan ini.
     */
    public function pemenang(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pemenang');
    }

    /**
     * Pemain yang membuang ubin pemenang (bila menang dari buangan).
     */
    public function pembuang(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pembuang');
    }

    /**
     * Meja tempat scan ini dicatat, bila berasal dari halaman meja.
     */
    public function meja(): BelongsTo
    {
        return $this->belongsTo(Meja::class);
    }

    /**
     * Hand sesi meja yang melahirkan scan ini.
     */
    public function mejaSesiHand(): BelongsTo
    {
        return $this->belongsTo(MejaSesiHand::class, 'meja_sesi_hand_id');
    }

    /**
     * Aturan mahjong yang dipakai pada scan ini.
     */
    public function aturanMahjong(): BelongsTo
    {
        return $this->belongsTo(Aturanmahjong::class, 'id_aturanmahjong');
    }

    /**
     * ID pengguna terdaftar yang duduk di meja asal scan ini.
     *
     * @return array<int, string>
     */
    public function idAnggotaMeja(): array
    {
        if ($this->meja_id === null) {
            return [];
        }

        return MejaPemain::query()
            ->where('meja_id', $this->meja_id)
            ->whereNotNull('pengguna_id')
            ->pluck('pengguna_id')
            ->map(fn ($id): string => (string) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Foto baru tersimpan sebagai URL Cloudinary; path lokal lama tetap didukung.
     */
    /**
     * Apakah pemenang scan ini tamu (tanpa akun pengguna).
     */
    public function pemenangTamu(): bool
    {
        if ($this->tipe_pemenang !== null) {
            return $this->tipe_pemenang === MejaPemain::TIPE_TAMU;
        }

        return $this->id_pemenang === null && filled($this->nama_pemenang);
    }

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
