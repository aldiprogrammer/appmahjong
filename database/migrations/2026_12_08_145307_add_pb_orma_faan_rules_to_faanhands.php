<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * 35 kombinasi canonical Poin 108 PB ORAMA. Baris lama di aturan ORAMA
     * tidak ditimpa; baris baru hanya ditambahkan bila belum ada.
     */
    public function up(): void
    {
        $combos = [
            ['all-chows', '4 Deret Urut', 'All Sequences', '4 Deret Urut (All Sequences)', 2, 2, false],
            ['all-pungs', '4 Trio', 'All Triplets', '4 Trio (All Triplets)', 3, 3, false],
            ['mixed-one-suit', 'Setengah Seragam', 'Mixed Flush', 'Setengah Seragam (Mixed Flush)', 3, 3, false],
            ['pure-straight', 'Urutan Lengkap', 'Pure Sequence', 'Urutan Lengkap (Pure Sequence)', 3, 3, false],
            ['mixed-terminals', 'Campuran Terminal', 'Mixed Terminals', 'Campuran Terminal (Mixed Terminals)', 3, 3, false],
            ['small-three-dragons', 'Tiga Surat Kecil', 'Small 3 Dragons', 'Tiga Surat Kecil (Small 3 Dragons)', 3, 3, false],
            ['seven-pairs', 'Tujuh Pasangan', 'Seven Pairs', 'Tujuh Pasangan (Seven Pairs)', 10, 20, false],
            ['pure-one-suit', 'Seragam Lengkap', 'All Flush', 'Seragam Lengkap (All Flush)', 15, 25, false],
            ['big-three-dragons', 'Tiga Surat Besar', 'Big 3 Dragons', 'Tiga Surat Besar (Big 3 Dragons)', 20, 30, false],
            ['all-honours', 'Semua Angin/Surat', 'All Honors', 'Semua Angin/Surat (All Honors)', 20, 30, false],
            ['all-terminals', 'Semua Terminal', 'All Terminals', 'Semua Terminal (All Terminals)', 20, 30, false],
            ['small-four-winds', 'Empat Angin Kecil', 'Small 4 Winds', 'Empat Angin Kecil (Small 4 Winds)', 25, 35, false],
            ['big-four-winds', 'Empat Angin Besar', 'Big 4 Winds', 'Empat Angin Besar (Big 4 Winds)', 30, 40, false],
            ['thirteen-orphans', '13 Pusaka', '13 Orphans', '13 Pusaka (13 Orphans)', 30, 40, false],
            ['nine-gates', '9 Pintu', '9 Gates', '9 Pintu (9 Gates)', 30, 40, false],
            ['all-kongs', 'Semua Kuartet', 'All Quads', 'Semua Kuartet (All Quads)', 40, 50, false],
            ['self-drawn', 'Menang Sendiri', 'Self Drawn / Zi-Mo', 'Menang Sendiri (Self Drawn / Zi-Mo)', 1, 1, false],
            ['concealed-hand', 'Tangan Tertutup', 'Closed Hand', 'Tangan Tertutup (Closed Hand)', 1, 1, false],
            ['j2-fully-concealed', 'Menang dari Dinding Seluruhnya', 'Pure Win from Wall', 'Menang dari Dinding Seluruhnya (Pure Win from Wall)', 3, 3, false],
            ['dragon-pung-red', 'Trio/Kuartet Surat Merah', 'Red Dragon Triplet/Quad', 'Trio/Kuartet Surat Merah (Red Dragon Triplet/Quad)', 2, 2, false],
            ['dragon-pung-green', 'Trio/Kuartet Surat Hijau', 'Green Dragon Triplet/Quad', 'Trio/Kuartet Surat Hijau (Green Dragon Triplet/Quad)', 1, 1, false],
            ['dragon-pung-white', 'Trio/Kuartet Surat Putih', 'White Dragon Triplet/Quad', 'Trio/Kuartet Surat Putih (White Dragon Triplet/Quad)', 1, 1, false],
            ['prevailing-wind-pung', 'Trio/Kuartet Angin Meja', 'Table Wind Triplet/Quad', 'Trio/Kuartet Angin Meja (Table Wind Triplet/Quad)', 1, 1, false],
            ['seat-wind-pung', 'Trio/Kuartet Angin Duduk', 'Seat Wind Triplet/Quad', 'Trio/Kuartet Angin Duduk (Seat Wind Triplet/Quad)', 1, 1, false],
            ['j2-pair-2-8', 'Pasangan Angka 2 atau 8', 'Pair of 2 or 8', 'Pasangan Angka 2 atau 8 (Pair of 2 or 8)', 1, 1, false],
            ['j2-joker', 'Setiap Joker', 'Each Joker', '百搭 (Setiap Joker)', 1, 1, true],
            ['j2-no-joker', 'Tanpa Joker', 'No Joker', '無百搭 (Tanpa Joker)', 2, 2, false],
            ['j2-joker-pair', 'Pasangan Joker', '2 Jokers as a Pair', '百搭將 (Pasangan Joker)', 10, 10, false],
            ['j2-joker-pung', 'Trio Joker', '3 Jokers as a Triplet', '百搭刻 (Trio Joker)', 20, 20, false],
            ['j2-joker-instant', '4 Joker', '4 Jokers', '四百搭 (4 Joker)', 10, 10, false],
            ['red-bonus', 'Bunga Merah', 'Red Flower', 'Bunga Merah (Red Flower)', 1, 1, true],
            ['own-bonus', 'Bunga Nomor Sesuai Tempat Duduk', 'Flower of Own Seat', 'Bunga Nomor Sesuai Tempat Duduk (Flower of Own Seat)', 1, 1, true],
            ['j2-black-set', '4 Bunga Hitam', '4 Black Flowers', '4 Bunga Hitam (4 Black Flowers)', 3, 3, false],
            ['j2-red-set', '4 Bunga Merah', '4 Red Flowers', '4 Bunga Merah (4 Red Flowers)', 7, 7, false],
            ['j2-all-bonus', '8 Bunga Lengkap', 'All 8 Flowers', '8 Bunga Lengkap (All 8 Flowers)', 10, 10, false],
            ['j2-no-bonus-no-honours', 'Tanpa Bunga, Tanpa Surat, Tanpa Angin', 'No Flowers, No Dragons, No Winds', 'Tanpa Bunga, Tanpa Surat, Tanpa Angin (No Flowers, No Dragons, No Winds)', 2, 2, false],
        ];

        $aturanIds = DB::table('aturanmahjongs')
            ->where(function ($query): void {
                $query->where('sistem_penilaian', 'pb_orama')
                    ->orWhere('nama_aturan', 'like', '%ORAMA%');
            })
            ->pluck('id');

        if ($aturanIds->isEmpty()) {
            return;
        }

        $kategoriId = DB::table('kategorifaans')->where('nama', 'Aturan Rumah')->value('id');

        if ($kategoriId === null) {
            $kategoriId = DB::table('kategorifaans')->insertGetId(['nama' => 'Aturan Rumah', 'created_at' => now(), 'updated_at' => now()]);
        }

        foreach ($aturanIds as $aturanId) {
            foreach ($combos as [$kode, $nama, $inggris, $label, $faan, $faanAsli, $perKejadian]) {
                $sudahAda = DB::table('faanhands')
                    ->where('id_aturanmahjong', (string) $aturanId)
                    ->where(function ($query) use ($kode): void {
                        $query->where('kode', $kode);

                        if ($kode === 'j2-joker') {
                            $query->orWhere('kode', 'each joker');
                        }
                    })
                    ->exists();

                if ($sudahAda) {
                    continue;
                }

                DB::table('faanhands')->insert([
                    'id_aturanmahjong' => (string) $aturanId,
                    'id_kategorifaan' => (string) $kategoriId,
                    'kode' => $kode,
                    'nama_faan' => $nama,
                    'inggris' => $inggris,
                    'label_hasil' => $label,
                    'syarat' => json_encode([], JSON_UNESCAPED_UNICODE),
                    'is_active' => true,
                    'per_kejadian' => $perKejadian,
                    'faan_asli' => (string) $faanAsli,
                    'faan' => (string) $faan,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Jangan hapus baris yang mungkin sudah diubah admin.
    }
};
