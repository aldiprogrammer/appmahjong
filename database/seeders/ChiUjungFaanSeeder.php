<?php

namespace Database\Seeders;

use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use Illuminate\Database\Seeder;

class ChiUjungFaanSeeder extends Seeder
{
    /**
     * Isi satu aturan chi 123 & 789 satu jenis untuk aturan mahjong aktif.
     */
    public function run(): void
    {
        $aturan = Aturanmahjong::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if ($aturan === null) {
            $this->command?->warn('Tidak ada aturan mahjong aktif. Aturan chi ujung dilewati.');

            return;
        }

        $kategori = Kategorifaan::firstOrCreate(['nama' => 'Pola HK New 18']);

        Faanhand::query()->firstOrCreate(
            [
                'id_aturanmahjong' => (string) $aturan->id,
                'kode' => 'chi-ujung-hk18',
            ],
            [
                'id_kategorifaan' => (string) $kategori->id,
                'nama_faan' => 'Chi 1-2-3 & 7-8-9',
                'inggris' => 'Terminal Chows 123 & 789',
                'label_hasil' => 'Chi 1-2-3 & 7-8-9',
                'pola_kartu' => null,
                'syarat' => [
                    [
                        'grup' => 'set',
                        'kunci' => 'chi_ujung',
                        'opsi' => ['op' => 'min', 'n' => 1],
                    ],
                ],
                'is_active' => true,
                'kelompok_eksklusif' => null,
                'menggantikan' => null,
                'per_kejadian' => false,
                'faan_asli' => '1',
                'faan' => '1',
            ],
        );
    }
}
