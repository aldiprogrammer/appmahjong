<?php

namespace Database\Seeders;

use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use Illuminate\Database\Seeder;

class PongTigaJenisFaanSeeder extends Seeder
{
    /**
     * Isi satu aturan pong angka sama di ketiga jenis (Three Suits Pong).
     *
     * Memakai kondisi `pung_berurutan` dengan susunan "Angka sama di beberapa
     * jenis" dan jumlah 3, jadi tidak perlu kode baru.
     */
    public function run(): void
    {
        $aturan = Aturanmahjong::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if ($aturan === null) {
            $this->command?->warn('Tidak ada aturan mahjong aktif. Aturan pong tiga jenis dilewati.');

            return;
        }

        $kategori = Kategorifaan::firstOrCreate(['nama' => 'Pola HK New 18']);

        Faanhand::query()->firstOrCreate(
            [
                'id_aturanmahjong' => (string) $aturan->id,
                'kode' => 'pong-tiga-jenis-hk18',
            ],
            [
                'id_kategorifaan' => (string) $kategori->id,
                'nama_faan' => 'Pong Tiga Jenis',
                'inggris' => 'Three Suits Pong',
                'label_hasil' => 'Pong Tiga Jenis',
                'pola_kartu' => null,
                'syarat' => [[
                    'grup' => 'set',
                    'kunci' => 'pung_berurutan',
                    'opsi' => ['shape' => 'same-number', 'n' => 3],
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
