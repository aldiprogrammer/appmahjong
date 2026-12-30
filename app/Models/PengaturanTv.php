<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanTv extends Model
{
    public const PERIODE_HARI_INI = 'today';

    public const PERIODE_MINGGU_INI = 'week';

    public const PERIODE_BULAN_INI = 'month';

    public const PERIODE_SEMUA = 'all';

    /**
     * Nilai bila admin belum pernah menyimpan pengaturan layar TV.
     *
     * @var array<string, mixed>
     */
    public const DEFAULTS = [
        'papan_peringkat' => true,
        'papan_meja' => true,
        'slide_aktif' => false,
        'periode' => self::PERIODE_HARI_INI,
        'aturan_tampil' => null,
        'rotasi_otomatis' => false,
        'detik_rotasi' => 12,
        'zoom' => 100,
        'jumlah_pemain' => 10,
        'rayain_hand_besar' => false,
    ];

    protected $table = 'pengaturan_tvs';

    protected $fillable = [
        'papan_peringkat',
        'papan_meja',
        'slide_aktif',
        'periode',
        'aturan_tampil',
        'rotasi_otomatis',
        'detik_rotasi',
        'zoom',
        'jumlah_pemain',
        'rayain_hand_besar',
    ];

    protected function casts(): array
    {
        return [
            'papan_peringkat' => 'boolean',
            'papan_meja' => 'boolean',
            'slide_aktif' => 'boolean',
            'rotasi_otomatis' => 'boolean',
            'rayain_hand_besar' => 'boolean',
            'aturan_tampil' => 'array',
            'detik_rotasi' => 'integer',
            'zoom' => 'integer',
            'jumlah_pemain' => 'integer',
        ];
    }

    /**
     * Pengaturan tunggal. Mengembalikan pengaturan bawaan bila admin
     * belum pernah menyimpan, sehingga layar TV selalu punya isi.
     */
    public static function pengaturan(): self
    {
        return static::query()->first() ?? new static(self::DEFAULTS);
    }

    /**
     * Simpan pengaturan tunggal (buat bila belum ada).
     *
     * @param  array<string, mixed>  $atribut
     */
    public static function simpan(array $atribut): self
    {
        $pengaturan = static::query()->first();

        if ($pengaturan === null) {
            return static::query()->create($atribut);
        }

        $pengaturan->fill($atribut)->save();

        return $pengaturan;
    }

    /**
     * Label periode untuk judul papan peringkat di layar TV.
     *
     * @return array<string, string>
     */
    public static function labelPeriode(): array
    {
        return [
            self::PERIODE_HARI_INI => 'HARI INI',
            self::PERIODE_MINGGU_INI => 'MINGGU INI',
            self::PERIODE_BULAN_INI => 'BULAN INI',
            self::PERIODE_SEMUA => 'SEMUA WAKTU',
        ];
    }

    /**
     * Nama periode untuk halaman admin.
     *
     * @return array<string, string>
     */
    public static function namaPeriode(): array
    {
        return [
            self::PERIODE_HARI_INI => 'Hari ini',
            self::PERIODE_MINGGU_INI => 'Minggu ini',
            self::PERIODE_BULAN_INI => 'Bulan ini',
            self::PERIODE_SEMUA => 'Semua',
        ];
    }

    /**
     * Nama aturan mahjong yang aktif, unik, dan berurutan sesuai id.
     *
     * @return array<int, string>
     */
    public static function aturanAktif(): array
    {
        return Aturanmahjong::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['nama_aturan'])
            ->map(fn (Aturanmahjong $aturan): string => trim((string) $aturan->nama_aturan))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Aturan aktif yang dipilih admin untuk tampil di TV. Pilihan yang
     * aturannya sudah nonaktif diabaikan; kosong berarti semua aturan aktif.
     *
     * @param  array<int, string>|null  $tersimpan
     * @param  array<int, string>  $aturanAktif
     * @return array<int, string>
     */
    public static function saringAturanAktif(?array $tersimpan, array $aturanAktif): array
    {
        $dipilih = array_values(array_intersect($aturanAktif, $tersimpan ?? []));

        return $dipilih !== [] ? $dipilih : $aturanAktif;
    }

    /**
     * Awal periode klasemen untuk kunci periode tertentu, null bila
     * periode mencakup semua waktu.
     */
    public static function mulaiPeriode(string $periode): ?\DateTimeInterface
    {
        return match ($periode) {
            self::PERIODE_HARI_INI => now()->startOfDay(),
            self::PERIODE_MINGGU_INI => now()->startOfWeek(),
            self::PERIODE_BULAN_INI => now()->startOfMonth(),
            default => null,
        };
    }
}
