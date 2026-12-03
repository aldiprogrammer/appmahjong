<?php

namespace Database\Seeders;

use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use Illuminate\Database\Seeder;

class ChiKembarFaanSeeder extends Seeder
{
    /**
     * @var array<int, string>
     */
    private const KODE_LAMA = [
        'double-chow-123-w', 'double-chow-234-w', 'double-chow-345-w',
        'double-chow-456-w', 'double-chow-567-w', 'double-chow-678-w',
        'double-chow-789-w',
        'double-chow-123-t', 'double-chow-234-t', 'double-chow-345-t',
        'double-chow-456-t', 'double-chow-567-t', 'double-chow-678-t',
        'double-chow-789-t',
        'double-chow-123-b', 'double-chow-234-b', 'double-chow-345-b',
        'double-chow-456-b', 'double-chow-567-b', 'double-chow-678-b',
        'double-chow-789-b',
    ];

    /**
     * Isi satu aturan chi kembar untuk aturan mahjong aktif.
     *
     * Kondisi `chi_kembar` mencakup semua jenis dan semua angka, sehingga
     * tidak perlu lagi 21 aturan terpisah.
     */
    public function run(): void
    {
        $aturan = Aturanmahjong::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if ($aturan === null) {
            $this->command?->warn('Tidak ada aturan mahjong aktif. Aturan chi kembar dilewati.');

            return;
        }

        $idAturan = (string) $aturan->id;

        // Bersihkan aturan lama yang dibuat sebelum ada kondisi `chi_kembar`.
        Faanhand::query()
            ->where('id_aturanmahjong', $idAturan)
            ->whereIn('kode', self::KODE_LAMA)
            ->delete();

        $kategori = Kategorifaan::firstOrCreate(['nama' => 'Pola HK New 18']);

        Faanhand::query()->firstOrCreate(
            [
                'id_aturanmahjong' => $idAturan,
                'kode' => 'chi-kembar-hk18',
            ],
            [
                'id_kategorifaan' => (string) $kategori->id,
                'nama_faan' => 'Chi Kembar',
                'inggris' => 'Double Chow',
                'label_hasil' => 'Chi Kembar',
                'pola_kartu' => null,
                'syarat' => [
                    [
                        'grup' => 'set',
                        'kunci' => 'chi_kembar',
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
