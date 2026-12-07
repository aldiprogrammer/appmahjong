<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PanggilanStaff extends Model
{
    public const STATUS_BARU = 'baru';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const JENIS_BANTUAN = 'bantuan';

    public const JENIS_TAGIHAN = 'tagihan';

    public const JENIS_PESAN_MAKANAN = 'pesan_makanan';

    public const JENIS_VALID = [
        self::JENIS_BANTUAN,
        self::JENIS_TAGIHAN,
        self::JENIS_PESAN_MAKANAN,
    ];

    protected $table = 'panggilan_staff';

    protected $fillable = [
        'kode_user',
        'vanue_id',
        'jenis_panggilan',
        'nomor_meja',
        'jam_panggilan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'jam_panggilan' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Pengguna, $this>
     */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'kode_user', 'kode_user');
    }

    /**
     * @return BelongsTo<Vanue, $this>
     */
    public function vanue(): BelongsTo
    {
        return $this->belongsTo(Vanue::class);
    }

    public function labelJenis(): string
    {
        return match ($this->jenis_panggilan) {
            self::JENIS_BANTUAN => 'Bantuan',
            self::JENIS_TAGIHAN => 'Tagihan',
            self::JENIS_PESAN_MAKANAN => 'Pesan Makanan',
            default => ucfirst(str_replace('_', ' ', (string) $this->jenis_panggilan)),
        };
    }
}
