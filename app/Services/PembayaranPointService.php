<?php

namespace App\Services;

use App\Models\Aturanmahjong;
use App\Models\Aturanpembayaran;
use App\Models\MahjongScan;

class PembayaranPointService
{
    private const MAKAN_BUANGAN = 'makan_buangan';

    private bool $dimuat = false;

    private ?Aturanpembayaran $aturanAktif = null;

    /**
     * Aturan pembayaran yang dipakai adalah aturan aktif yang menempel pada
     * aturan mahjong yang sedang aktif. Tanpa itu, poin hanya ditambahkan ke
     * pemenang seperti perilaku lama.
     */
    public function aturanAktif(?Aturanmahjong $aturan = null): ?Aturanpembayaran
    {
        if ($aturan !== null) {
            $pembayaran = Aturanpembayaran::query()
                ->where('is_active', true)
                ->where('id_aturanmahjong', (string) $aturan->id)
                ->first();

            if ($pembayaran !== null) {
                return $pembayaran;
            }
        }

        if (! $this->dimuat) {
            $this->aturanAktif = Aturanpembayaran::query()
                ->where('is_active', true)
                ->whereHas('aturanMahjong', function ($query): void {
                    $query->where('is_active', true);
                })
                ->orderBy('id')
                ->first();
            $this->dimuat = true;
        }

        return $this->aturanAktif;
    }

    /**
     * @param  array<int, string>  $anggotaMeja
     * @return array{ok: bool, message: string|null, transfers: array<string, int>, total: int}|null
     */
    public function hitung(MahjongScan $scan, array $anggotaMeja, string $idPemenang, ?Aturanmahjong $aturan = null): ?array
    {
        $aturan = $this->aturanAktif($aturan);

        if ($aturan === null) {
            return null;
        }

        // ORAMA menghitung score printed `deltas` per pemain, bukan transfer
        // berkurang antar lawan. Conversion `points` scan sudah merupakan match
        // score pemenang; jangan kalikan lagi dengan pengali admin HK.
        if (($aturan->aturanMahjong?->sistem_penilaian ?? '') === PbOrmaScoringService::MODE) {
            return null;
        }

        $anggota = array_values(array_unique(array_map(
            fn (mixed $id): string => (string) $id,
            $anggotaMeja,
        )));
        $nilaiDasar = (int) $scan->points;
        $transfer = [];

        if ($scan->sumber_kemenangan === self::MAKAN_BUANGAN) {
            $idPembuang = (string) ($scan->id_pembuang ?? '');

            if ($idPembuang === '' || ! in_array($idPembuang, $anggota, true)) {
                return [
                    'ok' => false,
                    'message' => 'Pemain yang membuang tidak lagi terdaftar di meja ini. Point belum dibagikan.',
                    'transfers' => [],
                    'total' => 0,
                ];
            }

            if ($idPembuang === $idPemenang) {
                return [
                    'ok' => false,
                    'message' => 'Pemain yang membuang tidak boleh sama dengan pemenang. Point belum dibagikan.',
                    'transfers' => [],
                    'total' => 0,
                ];
            }

            foreach ($anggota as $id) {
                if ($id === $idPemenang) {
                    continue;
                }

                $jumlah = $id === $idPembuang
                    ? $nilaiDasar * (int) $aturan->kali_pembuang + (int) $aturan->tetap_pembuang
                    : $nilaiDasar * (int) $aturan->kali_lainnya + (int) $aturan->tetap_lainnya;

                if ($jumlah > 0) {
                    $transfer[$id] = $jumlah;
                }
            }
        } else {
            foreach ($anggota as $id) {
                if ($id === $idPemenang) {
                    continue;
                }

                $jumlah = $nilaiDasar * (int) $aturan->kali_tarik_sendiri + (int) $aturan->tetap_tarik_sendiri;

                if ($jumlah > 0) {
                    $transfer[$id] = $jumlah;
                }
            }
        }

        return [
            'ok' => true,
            'message' => null,
            'transfers' => $transfer,
            'total' => array_sum($transfer),
        ];
    }

    /**
     * @return array{nama: string, nilai: string, tarikSendiri: string, pembuang: string, lainnya: string}|null
     */
    public function ringkasan(?Aturanmahjong $aturan = null): ?array
    {
        $aturan = $this->aturanAktif($aturan);

        if ($aturan === null) {
            return null;
        }

        if (($aturan->aturanMahjong?->sistem_penilaian ?? '') === PbOrmaScoringService::MODE) {
            $kaliZimo = max(0, (int) ($aturan->orama_kali_zimo ?? 8));
            $kaliMakanBuangan = max(0, (int) ($aturan->orama_kali_makan_buangan ?? 6));
            $kaliLainnya = max(0, (int) ($aturan->orama_kali_lainnya ?? 1));

            return [
                'nama' => (string) $aturan->nama,
                'nilai' => 'Poin kombinasi ORAMA; tanpa pengurangan',
                'tarikSendiri' => 'Pemenang +'.$kaliZimo.'× poin; lawan tidak berkurang',
                'pembuang' => 'Makan Buangan (HU): pemenang +'.$kaliMakanBuangan.'× poin; pembuang 0; dua pemain lain +'.$kaliLainnya.'×',
                'lainnya' => 'Dua pemain lain mendapat +'.$kaliLainnya.'× poin saat HU; pemenang +'.$kaliMakanBuangan.'×',
            ];
        }

        return [
            'nama' => (string) $aturan->nama,
            'nilai' => 'Point hasil scan',
            'tarikSendiri' => $this->rumus((int) $aturan->kali_tarik_sendiri, (int) $aturan->tetap_tarik_sendiri),
            'pembuang' => $this->rumus((int) $aturan->kali_pembuang, (int) $aturan->tetap_pembuang),
            'lainnya' => $this->rumus((int) $aturan->kali_lainnya, (int) $aturan->tetap_lainnya),
        ];
    }

    private function rumus(int $kali, int $tetap): string
    {
        return $kali.'× nilai'.($tetap > 0 ? ' + '.$tetap : '');
    }
}
