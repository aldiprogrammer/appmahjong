<?php

namespace Database\Seeders;

use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Aturanpembayaran;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use App\Services\McrRuleDefinition;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Membuat aturan MCR (Chinese Official) minimal 8 fan tanpa mengubah aturan
 * lain. Aturan dibuat nonaktif supaya perilaku aturan yang sudah dipakai
 * tidak berubah.
 */
class McrChineseOfficialSeeder extends Seeder
{
    use WithoutModelEvents;

    private const NAMA_ATURAN = 'MCR (Chinese Official) · min 8 fan';

    private const NAMA_PEMBAYARAN = 'MCR (Chinese Official) - Pembayaran';

    public function run(): void
    {
        DB::transaction(function (): void {
            $aturan = Aturanmahjong::query()
                ->where('nama_aturan', self::NAMA_ATURAN)
                ->first();

            if ($aturan === null) {
                $aturan = Aturanmahjong::query()->create([
                    'kode' => $this->kodeBaru(),
                    'nama_aturan' => self::NAMA_ATURAN,
                    'sistem_penilaian' => 'mcr',
                    'is_active' => false,
                ]);
            } else {
                $aturan->update([
                    'sistem_penilaian' => 'mcr',
                    'is_active' => false,
                ]);
            }

            Aturandasarfaan::query()->updateOrCreate(
                ['id_aturanmahjong' => (string) $aturan->id],
                [
                    'minimal_faan' => 8,
                    'batas_faan' => 999,
                    'hitung_kelipatan' => false,
                    'poin_dasar' => 1,
                    'pangkat' => 2,
                    'faan_dasar' => 0,
                    'minimal_point' => 0,
                    'maksimal_point' => null,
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

            foreach (McrRuleDefinition::semua() as $kode => $definisi) {
                Faanhand::query()->updateOrCreate(
                    [
                        'id_aturanmahjong' => (string) $aturan->id,
                        'kode' => $kode,
                    ],
                    [
                        'id_kategorifaan' => (string) $kategori[$definisi['kategori']]->id,
                        'nama_faan' => $definisi['nama'],
                        'inggris' => $definisi['inggris'],
                        'label_hasil' => $definisi['label'],
                        'pola_kartu' => null,
                        'syarat' => null,
                        'is_active' => true,
                        'kelompok_eksklusif' => null,
                        'menggantikan' => $definisi['menggantikan'],
                        'per_kejadian' => $definisi['per_kejadian'],
                        'faan_asli' => (string) $definisi['faan'],
                        'faan' => (string) $definisi['faan'],
                        'point_pakai_joker' => null,
                    ],
                );
            }

            Faanhand::query()
                ->where('id_aturanmahjong', (string) $aturan->id)
                ->whereNotIn('kode', array_keys(McrRuleDefinition::semua()))
                ->delete();

            Aturanpembayaran::query()
                ->where('id_aturanmahjong', (string) $aturan->id)
                ->where('nama', '!=', self::NAMA_PEMBAYARAN)
                ->update(['is_active' => false]);

            // MCR: pembuang membayar fan + 8, dua pemain lain 8; zimo tiap
            // lawan membayar fan + 8. `points` scan berisi fan, sehingga
            // pengali 1 dan tambahan tetap 8 menghasilkan rumus tersebut.
            Aturanpembayaran::query()->updateOrCreate(
                [
                    'id_aturanmahjong' => (string) $aturan->id,
                    'nama' => self::NAMA_PEMBAYARAN,
                ],
                [
                    'pengali_nilai' => 1,
                    'kali_tarik_sendiri' => 1,
                    'tetap_tarik_sendiri' => 8,
                    'kali_pembuang' => 1,
                    'tetap_pembuang' => 8,
                    'kali_lainnya' => 0,
                    'tetap_lainnya' => 8,
                    'mode_pembayaran' => Aturanpembayaran::MODE_TRANSFER,
                    'is_active' => true,
                ],
            );
        });
    }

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
