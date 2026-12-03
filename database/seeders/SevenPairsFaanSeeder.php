<?php

namespace Database\Seeders;

use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use Illuminate\Database\Seeder;

class SevenPairsFaanSeeder extends Seeder
{
    /**
     * Isi aturan tujuh pasang untuk aturan mahjong aktif.
     *
     * Tanpa aturan ini, tangan tujuh pasang tidak dianggap menang. Karena
     * syarat tujuh pasang memakai bentuk khusus, kondisi lain seperti
     * `lima_jenis` (All Types) tetap bisa ditumpuk.
     */
    public function run(): void
    {
        $aturan = Aturanmahjong::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if ($aturan === null) {
            $this->command?->warn('Tidak ada aturan mahjong aktif. Aturan tujuh pasang dilewati.');

            return;
        }

        $kategori = Kategorifaan::firstOrCreate(['nama' => 'Aturan Rumah']);

        Faanhand::query()->firstOrCreate(
            [
                'id_aturanmahjong' => (string) $aturan->id,
                'kode' => 'seven pairs',
            ],
            [
                'id_kategorifaan' => (string) $kategori->id,
                'nama_faan' => 'Tujuh pasang',
                'inggris' => 'Seven Pairs',
                'label_hasil' => 'Tujuh pasang (Seven Pairs)',
                'pola_kartu' => null,
                'syarat' => [
                    ['grup' => 'set', 'kunci' => 'bentuk', 'opsi' => ['shape' => 'seven-pairs']],
                ],
                'is_active' => true,
                'kelompok_eksklusif' => null,
                'menggantikan' => null,
                'per_kejadian' => false,
                'faan_asli' => '4',
                'faan' => '4',
            ],
        );
    }
}
