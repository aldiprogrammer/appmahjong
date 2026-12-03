<?php

namespace Database\Seeders;

use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use Illuminate\Database\Seeder;

class SnakeFaanSeeder extends Seeder
{
    /**
     * Isi satu aturan snake (123 + 456 + 789 satu jenis) untuk aturan aktif.
     *
     * Pola ini memakai kondisi `straight` yang sudah ada, jadi tidak perlu
     * kondisi atau perubahan kode baru.
     */
    public function run(): void
    {
        $aturan = Aturanmahjong::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if ($aturan === null) {
            $this->command?->warn('Tidak ada aturan mahjong aktif. Aturan snake dilewati.');

            return;
        }

        $kategori = Kategorifaan::firstOrCreate(['nama' => 'Pola HK New 18']);

        Faanhand::query()->firstOrCreate(
            [
                'id_aturanmahjong' => (string) $aturan->id,
                'kode' => 'snake-hk18',
            ],
            [
                'id_kategorifaan' => (string) $kategori->id,
                'nama_faan' => 'Snake',
                'inggris' => 'Snake',
                'label_hasil' => 'Snake',
                'pola_kartu' => null,
                'syarat' => [
                    [
                        'grup' => 'set',
                        'kunci' => 'straight',
                        'opsi' => ['suit' => 'same'],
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
