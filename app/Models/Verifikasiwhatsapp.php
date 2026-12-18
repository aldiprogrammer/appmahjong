<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Verifikasiwhatsapp extends Model
{
    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    protected $fillable = [
        'nowa',
        'token',
        'status',
        'otp_aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'otp_aktif' => 'boolean',
        ];
    }

    /**
     * Token aktif yang dipakai pengiriman OTP. Baris terakhir yang aktif
     * menang bila ada lebih dari satu karena data lama.
     */
    public static function tokenAktif(): ?string
    {
        return static::query()
            ->aktif()
            ->latest('id')
            ->value('token');
    }

    /**
     * Nomor WhatsApp admin/gateway aktif dalam format internasional 62...,
     * dipakai sebagai tujuan pesan verifikasi pendaftaran (reverse OTP).
     */
    public static function nomorAdmin(): ?string
    {
        $nomor = static::query()
            ->aktif()
            ->latest('id')
            ->value('nowa') ?: config('services.fonnte.admin_number');

        return filled($nomor) ? Pengguna::normalisasiNomor((string) $nomor) : null;
    }

    /**
     * Tentukan apakah pengguna wajib memasukkan kode OTP. Bila belum ada
     * konfigurasi aktif, OTP tetap diwajibkan agar verifikasi tidak terbuka.
     */
    public static function otpDiaktifkan(): bool
    {
        $otpAktif = static::query()
            ->aktif()
            ->latest('id')
            ->value('otp_aktif');

        return $otpAktif === null ? true : (bool) $otpAktif;
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeAktif(Builder $query): void
    {
        $query->where('status', self::STATUS_AKTIF);
    }
}
