<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VerifikasiRegistrasi extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_TERVERIFIKASI = 'terverifikasi';

    public const STATUS_TERPAKAI = 'terpakai';

    public const MASA_BERLAKU_MENIT = 10;

    public const MASA_BERLAKU_SETELAH_VERIFIKASI_MENIT = 30;

    /**
     * @return array<int, string>
     */
    public static function statusTersedia(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_TERVERIFIKASI,
            self::STATUS_TERPAKAI,
        ];
    }

    /**
     * Alfabet kode tanpa karakter yang mudah tertukar (0/O, 1/I).
     */
    private const ALFABET_KODE = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    protected $fillable = [
        'nowa',
        'nowa_pengirim',
        'kode',
        'status',
        'verified_at',
        'expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Buat kode unik 6 karakter yang belum dipakai pendaftaran lain.
     */
    public static function buatKodeUnik(): string
    {
        do {
            $kode = '';

            for ($i = 0; $i < 6; $i++) {
                $kode .= self::ALFABET_KODE[random_int(0, strlen(self::ALFABET_KODE) - 1)];
            }
        } while (self::query()->where('kode', $kode)->exists());

        return $kode;
    }

    public function sudahKedaluwarsa(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Tandai kode sudah dikirim dari WhatsApp pengguna ke WhatsApp admin.
     * Nomor pengirim yang dipakai sebagai nomor akun, sama seperti Tilerank.
     */
    public function tandaiTerverifikasi(string $nomorPengirim): void
    {
        $this->forceFill([
            'status' => self::STATUS_TERVERIFIKASI,
            'nowa_pengirim' => Pengguna::normalisasiNomor($nomorPengirim),
            'verified_at' => now(),
            'expires_at' => now()->addMinutes(self::MASA_BERLAKU_SETELAH_VERIFIKASI_MENIT),
        ])->save();
    }
}
