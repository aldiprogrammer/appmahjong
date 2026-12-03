<?php

namespace Database\Seeders;

use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use Illuminate\Database\Seeder;

class ChiTigaJenisFaanSeeder extends Seeder
{
    /**
     * Isi satu aturan chi tiga jenis (angka sama di ketiga jenis).
     *
     * Cukup satu kondisi `chi_tertentu` dengan angka "Angka sama", sehingga
     * tidak perlu mendaftar 123 sampai 789 satu per satu.
     */
    public function run(): void
    {
        $aturan = Aturanmahjong::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if ($aturan === null) {
            $this->command?->warn('Tidak ada aturan mahjong aktif. Aturan chi tiga jenis dilewati.');

            return;
        }

        $kategori = Kategorifaan::firstOrCreate(['nama' => 'Pola HK New 18']);

        Faanhand::query()->firstOrCreate(
            [
                'id_aturanmahjong' => (string) $aturan->id,
                'kode' => 'chi-tiga-jenis-hk18',
            ],
            [
                'id_kategorifaan' => (string) $kategori->id,
                'nama_faan' => 'Chi Tiga Jenis',
                'inggris' => 'Three Suits Chi',
                'label_hasil' => 'Chi Tiga Jenis',
                'pola_kartu' => null,
                'syarat' => [[
                    'grup' => 'set',
                    'kunci' => 'chi_tertentu',
                    'opsi' => ['start' => 'same', 'suit' => 'each'],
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
