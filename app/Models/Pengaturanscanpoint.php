<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturanscanpoint extends Model
{
    /**
     * Toleransi bawaan setelah jam main berakhir (dalam menit).
     */
    public const TOLERANSI_MENIT_DEFAULT = 30;

    protected $fillable = [
        'wajib_kode_booking',
        'toleransi_menit',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'wajib_kode_booking' => 'boolean',
            'toleransi_menit' => 'integer',
        ];
    }

    /**
     * Pengaturan tunggal. Baris dibuat saat admin pertama kali menyimpan,
     * sehingga pembacaan cukup memakai baris yang sudah ada.
     */
    public static function pengaturan(): ?self
    {
        return static::query()->first();
    }

    public static function wajibKodeBooking(): bool
    {
        $nilai = static::query()->value('wajib_kode_booking');

        return $nilai === null ? true : (bool) $nilai;
    }

    public static function toleransiMenit(): int
    {
        $nilai = static::query()->value('toleransi_menit');

        return $nilai === null
            ? self::TOLERANSI_MENIT_DEFAULT
            : max(0, (int) $nilai);
    }

    /**
     * Nilai bawaan untuk pengaturan yang belum pernah disimpan.
     *
     * @return array{wajib_kode_booking: bool, toleransi_menit: int}
     */
    public static function nilaiBawaan(): array
    {
        return [
            'wajib_kode_booking' => true,
            'toleransi_menit' => self::TOLERANSI_MENIT_DEFAULT,
        ];
    }
}
