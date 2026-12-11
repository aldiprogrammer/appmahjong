<?php

namespace Database\Seeders;

use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Aturanpembayaran;
use App\Models\Faanhand;
use App\Services\MahjongCombinationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Membuat aturan "Chicken Hand": sistem penilaian chicken, nilai faan tidak
 * dihitung (0), dan susunan kartu yang sah langsung menentukan kemenangan.
 * Pembayaran memakai nilai tetap: zimo 6 per lawan, HU 6 dari pembuang + 4
 * dari dua pemain lain.
 */
class ChickenHandSeeder extends Seeder
{
    private const NAMA_ATURAN = 'Chicken Hand';

    private const NAMA_PEMBAYARAN = 'Chicken Hand - Pembayaran';

    public function run(): void
    {
        $sumber = Aturanmahjong::query()
            ->where('kode', 'AM001')
            ->first()
            ?? Aturanmahjong::query()
                ->where('sistem_penilaian', MahjongCombinationService::MODE_HK)
                ->orderBy('id')
                ->first();
        if ($sumber === null) {
            $this->command?->warn('Aturan HK sumber tidak ditemukan. Chicken Hand tidak dibuat.');

            return;
        }

        DB::transaction(function () use ($sumber): void {
            $aturan = Aturanmahjong::query()
                ->where('nama_aturan', self::NAMA_ATURAN)
                ->first();

            if ($aturan === null) {
                $aturan = Aturanmahjong::query()->create([
                    'kode' => $this->kodeBaru(),
                    'nama_aturan' => self::NAMA_ATURAN,
                    'sistem_penilaian' => MahjongCombinationService::MODE_CHICKEN,
                    'is_active' => true,
                ]);
            } else {
                // Pastikan aturan lama yang sempat dibuat sebagai HK Klasik
                // ikut memakai sistem Chicken Hand.
                $aturan->update([
                    'sistem_penilaian' => MahjongCombinationService::MODE_CHICKEN,
                    'is_active' => true,
                ]);
            }

            Aturandasarfaan::query()->updateOrCreate(
                ['id_aturanmahjong' => (string) $aturan->id],
                [
                    'minimal_faan' => 0,
                    'batas_faan' => 0,
                    'hitung_kelipatan' => false,
                    'poin_dasar' => 1,
                    'pangkat' => 2,
                    'faan_dasar' => 0,
                    'minimal_point' => 0,
                    'maksimal_point' => null,
                ],
            );

            $kodeTersalin = Faanhand::query()
                ->where('id_aturanmahjong', (string) $aturan->id)
                ->pluck('kode')
                ->filter()
                ->all();

            // Faan tetap disalin supaya bentuk khusus HK (tujuh pasang,
            // tiga belas yatim, sembilan gerbang) tetap dikenali sebagai
            // tangan menang. Nilainya dibuat 0 karena fan tidak dihitung.
            foreach (Faanhand::query()
                ->where('id_aturanmahjong', (string) $sumber->id)
                ->orderBy('id')
                ->get() as $faanSumber) {
                if ($faanSumber->kode !== null && in_array($faanSumber->kode, $kodeTersalin, true)) {
                    continue;
                }

                Faanhand::query()->create([
                    'id_aturanmahjong' => (string) $aturan->id,
                    'id_kategorifaan' => $faanSumber->id_kategorifaan,
                    'kode' => $faanSumber->kode,
                    'nama_faan' => $faanSumber->nama_faan,
                    'inggris' => $faanSumber->inggris,
                    'label_hasil' => $faanSumber->label_hasil,
                    'pola_kartu' => $faanSumber->pola_kartu,
                    'syarat' => $faanSumber->syarat,
                    'is_active' => true,
                    'kelompok_eksklusif' => $faanSumber->kelompok_eksklusif,
                    'menggantikan' => $faanSumber->menggantikan,
                    'per_kejadian' => $faanSumber->per_kejadian,
                    'faan_asli' => $faanSumber->faan_asli,
                    'faan' => '0',
                    'point_pakai_joker' => 0,
                ]);
            }

            Aturanpembayaran::query()
                ->where('id_aturanmahjong', (string) $aturan->id)
                ->where('nama', '!=', self::NAMA_PEMBAYARAN)
                ->update(['is_active' => false]);

            Aturanpembayaran::query()->updateOrCreate(
                [
                    'id_aturanmahjong' => (string) $aturan->id,
                    'nama' => self::NAMA_PEMBAYARAN,
                ],
                [
                    'pengali_nilai' => 1,
                    'is_active' => true,
                    ...Aturanpembayaran::POLA_BUANGAN['pembuang_6_lainnya_4']['nilai'],
                    ...Aturanpembayaran::POLA_ZIMO['tiap_6']['nilai'],
                ],
            );
        });
    }

    /**
     * Kode aturan berurutan, sama seperti pembuatan lewat wizard admin.
     */
    private function kodeBaru(): string
    {
        $nomor = 1;

        do {
            $kode = sprintf('AM%03d', $nomor);
            $nomor++;
        } while (Aturanmahjong::query()->where('kode', $kode)->exists());

        return $kode;
    }
}
