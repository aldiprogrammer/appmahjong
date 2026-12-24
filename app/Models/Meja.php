<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meja extends Model
{
    protected $fillable = [
        'kode_meja',
        'nama_meja',
        'vanue_id',
        'aturan_main_mode',
        'aturan_main',
        'aturan_main_options',
        'aturan_main_terpilih',
        'dealer_kursi',
        'round_wind',
    ];

    protected function casts(): array
    {
        return [
            'aturan_main_options' => 'array',
            'dealer_kursi' => 'integer',
        ];
    }

    public function vanue(): BelongsTo
    {
        return $this->belongsTo(Vanue::class);
    }

    public function sesi(): HasMany
    {
        return $this->hasMany(MejaSesi::class)
            ->orderByDesc('tanggal')
            ->orderByDesc('urutan');
    }

    /**
     * Resolusi aturan main efektif untuk meja ini.
     *
     * @return array{mode:string, fixed:?string, options:array<int,string>}
     */
    public function aturanMainEfektif(): array
    {
        $mode = (string) ($this->aturan_main_mode ?: 'ikut_venue');

        if ($mode === 'ikut_venue') {
            $vanue = $this->relationLoaded('vanue') ? $this->vanue : $this->vanue()->first();
            $vanueMode = (string) ($vanue?->aturan_main_mode ?: 'tetap');

            if ($vanueMode === 'bebas') {
                return [
                    'mode' => 'bebas',
                    'fixed' => null,
                    'options' => $this->normalisasiDaftarAturan($vanue?->aturan_main_options),
                ];
            }

            return [
                'mode' => 'tetap',
                'fixed' => $this->normalisasiTeksAturan($vanue?->aturan_main_default),
                'options' => [],
            ];
        }

        if ($mode === 'bebas') {
            return [
                'mode' => 'bebas',
                'fixed' => null,
                'options' => $this->normalisasiDaftarAturan($this->aturan_main_options),
            ];
        }

        return [
            'mode' => 'tetap',
            'fixed' => $this->normalisasiTeksAturan($this->aturan_main),
            'options' => [],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function normalisasiDaftarAturan(mixed $daftar): array
    {
        if (! is_array($daftar)) {
            return [];
        }

        return collect($daftar)
            ->map(fn ($item) => $this->normalisasiTeksAturan(is_string($item) ? $item : null))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function normalisasiTeksAturan(?string $teks): ?string
    {
        $teks = trim((string) $teks);

        return $teks !== '' ? $teks : null;
    }
}
