<?php

namespace Database\Seeders;

use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use App\Services\FaanRuleDefinition;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FaanRuleSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Isi aturan faan default yang dipakai halaman point user.
     */
    public function run(): void
    {
        $aturan = Aturanmahjong::firstOrCreate(
            ['kode' => 'AM001'],
            [
                'nama_aturan' => 'HK Klasik Tanpa Pangkat',
                'sistem_penilaian' => 'hk',
                'is_active' => true,
            ],
        );

        if (! $aturan->is_active) {
            $aturan->update(['is_active' => true]);
        }

        Aturandasarfaan::firstOrCreate(
            ['id_aturanmahjong' => (string) $aturan->id],
            [
                'minimal_faan' => '3',
                'batas_faan' => '13',
            ],
        );

        $kategori = collect([
            'Combo Tangan',
            'Naga & Angin',
            'Cara Menang',
            'Bunga & Musim',
            'Limit hand',
            'Aturan Rumah',
        ])->mapWithKeys(fn (string $nama): array => [
            $nama => Kategorifaan::firstOrCreate(['nama' => $nama]),
        ]);

        foreach (FaanRuleDefinition::semua() as $kode => $definisi) {
            // Kejadian spesial HK New 18 ditambahkan lewat migration ke aturan
            // HK New 18, jangan ikut seeder HK Klasik.
            if (in_array($kode, [
                'fully concealed self draw',
                'single wait',
                'fully exposed',
                'four into one',
            ], true)) {
                continue;
            }

            $inggris = (string) $definisi['inggris'];
            $faanHand = Faanhand::query()
                ->where('id_aturanmahjong', (string) $aturan->id)
                ->where(function ($query) use ($kode, $inggris): void {
                    $query->where('kode', $kode)
                        ->orWhere('inggris', $inggris);
                })
                ->orderBy('id')
                ->first();

            $data = [
                'id_kategorifaan' => (string) $kategori[$definisi['kategori']]->id,
                'kode' => $kode,
                'nama_faan' => (string) $definisi['nama'],
                'inggris' => $inggris,
                'label_hasil' => (string) $definisi['label_hasil'],
                'faan_asli' => (string) $definisi['faan_asli'],
                'faan' => (string) $definisi['faan'],
                'syarat' => $definisi['syarat'] ?? null,
                'is_active' => true,
                'kelompok_eksklusif' => $definisi['kelompok_eksklusif'] ?? null,
                'menggantikan' => $definisi['menggantikan'] ?? null,
                'per_kejadian' => array_key_exists('per_kejadian', $definisi) ? (bool) $definisi['per_kejadian'] : null,
            ];

            if ($faanHand === null) {
                Faanhand::query()->create([
                    'id_aturanmahjong' => (string) $aturan->id,
                    ...$data,
                ]);

                continue;
            }

            $update = [];
            foreach ($data as $kolom => $nilai) {
                $nilaiLama = $faanHand->getAttribute($kolom);

                // Backfill hanya metadata/kolom baru yang kosong; jangan timpa edit admin.
                if (in_array($kolom, ['kode', 'label_hasil', 'kelompok_eksklusif', 'menggantikan', 'per_kejadian'], true)) {
                    if ($nilaiLama === null || $nilaiLama === '' || $nilaiLama === []) {
                        $update[$kolom] = $nilai;
                    }

                    continue;
                }

                if ($kolom === 'syarat' && ($nilaiLama === null || $nilaiLama === [])) {
                    $update[$kolom] = $nilai;
                }
            }

            if ($update !== []) {
                $faanHand->update($update);
            }
        }
    }
}
