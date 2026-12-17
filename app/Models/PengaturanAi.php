<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanAi extends Model
{
    public const DETEKTOR_AUTO = 'auto';

    public const DETEKTOR_GEMINI = 'gemini';

    public const DETEKTOR_OPENAI = 'openai';

    protected $table = 'pengaturan_ais';

    protected $fillable = [
        'gemini_api_keys',
        'openai_api_keys',
        'detektor_aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gemini_api_keys' => 'encrypted:array',
            'openai_api_keys' => 'encrypted:array',
        ];
    }

    /**
     * Pengaturan tunggal. Baris dibuat saat admin pertama kali menyimpan.
     */
    public static function pengaturan(): ?self
    {
        return static::query()->first();
    }

    /**
     * Semua API key Gemini yang dicoba berurutan. Key dari database
     * diutamakan; bila kosong, fallback ke GEMINI_API_KEY di .env.
     *
     * @return array<int, string>
     */
    public static function geminiKeys(): array
    {
        $daftar = static::query()->first()?->gemini_api_keys;

        return static::gabungkanDenganEnv($daftar, 'services.gemini.key');
    }

    /**
     * Semua API key OpenAI yang dicoba berurutan. Key dari database
     * diutamakan; bila kosong, fallback ke OPENAI_API_KEY di .env.
     *
     * @return array<int, string>
     */
    public static function openaiKeys(): array
    {
        $daftar = static::query()->first()?->openai_api_keys;

        return static::gabungkanDenganEnv($daftar, 'services.openai.key');
    }

    public static function geminiKey(): ?string
    {
        return static::geminiKeys()[0] ?? null;
    }

    public static function openaiKey(): ?string
    {
        return static::openaiKeys()[0] ?? null;
    }

    public static function detektorAktif(): string
    {
        $nilai = static::query()->value('detektor_aktif');

        return in_array($nilai, [
            self::DETEKTOR_AUTO,
            self::DETEKTOR_GEMINI,
            self::DETEKTOR_OPENAI,
        ], true) ? $nilai : self::DETEKTOR_AUTO;
    }

    /**
     * Rapikan daftar key: buang yang kosong, duplikat, dan pertahankan urutan.
     *
     * @param  array<int, mixed>|null  $daftar
     * @return array<int, string>
     */
    public static function normalisasiDaftarKey(?array $daftar): array
    {
        $hasil = [];

        foreach ((array) $daftar as $key) {
            if (! is_string($key)) {
                continue;
            }

            $key = trim($key);

            if ($key !== '' && ! in_array($key, $hasil, true)) {
                $hasil[] = $key;
            }
        }

        return $hasil;
    }

    /**
     * @param  array<int, mixed>|null  $daftar
     * @return array<int, string>
     */
    private static function gabungkanDenganEnv(?array $daftar, string $configKey): array
    {
        $hasil = static::normalisasiDaftarKey($daftar);

        if ($hasil !== []) {
            return $hasil;
        }

        $bawaan = config($configKey);

        return filled($bawaan) ? [trim((string) $bawaan)] : [];
    }
}
