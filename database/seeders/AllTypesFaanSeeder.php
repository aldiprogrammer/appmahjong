<?php

namespace Database\Seeders;

use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use Illuminate\Database\Seeder;

class AllTypesFaanSeeder extends Seeder
{
    /**
     * Isi aturan All Types: lima jenis lengkap dalam satu tangan.
     *
     * Karakter, bambu, bulat, angin, dan naga. Pasangan, pong, dan tangan
     * tujuh pasang sama-sama boleh. Memakai kondisi `lima_jenis`.
     */
    public function run(): void
    {
        $aturan = Aturanmahjong::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if ($aturan === null) {
            $this->command?->warn('Tidak ada aturan mahjong aktif. Aturan all types dilewati.');

            return;
        }

        $kategori = Kategorifaan::firstOrCreate(['nama' => 'Pola HK New 18']);

        Faanhand::query()->firstOrCreate(
            [
                'id_aturanmahjong' => (string) $aturan->id,
                'kode' => 'All types hk18',
            ],
            [
                'id_kategorifaan' => (string) $kategori->id,
                'nama_faan' => 'Lima Jenis Lengkap',
                'inggris' => 'All types',
                'label_hasil' => 'All types',
                'pola_kartu' => null,
                'syarat' => [[
                    'grup' => 'ubin',
                    'kunci' => 'lima_jenis',
                    'opsi' => [],
                ]],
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
