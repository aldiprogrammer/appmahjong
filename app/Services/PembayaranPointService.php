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

            // ORAMA tidak boleh jatuh ke aturan pembayaran HK yang aktif.
            if ((string) ($aturan->sistem_penilaian ?? '') === PbOrmaScoringService::MODE) {
                return null;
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
        if ($aturan !== null && (string) ($aturan->sistem_penilaian ?? '') === PbOrmaScoringService::MODE) {
            return null;
        }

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

        // Chicken Hand additive: pemenang menerima nilai tetap, tidak ada
        // pemotongan ke pembuang/pemain lain. Baik Zimo maupun HU bisa
        // memiliki total masuk sendiri sesuai aturan admin.
        if ($this->modeAdditive($aturan)) {
            $total = $scan->sumber_kemenangan === self::MAKAN_BUANGAN
                ? max(0, (int) $aturan->tetap_pembuang)
                : max(0, (int) $aturan->tetap_tarik_sendiri);

            return [
                'ok' => true,
                'message' => null,
                'transfers' => [],
                'total' => $total,
            ];
        }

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

    private function modeAdditive(Aturanpembayaran $aturan): bool
    {
        return ($aturan->mode_pembayaran ?? Aturanpembayaran::MODE_TRANSFER) === Aturanpembayaran::MODE_ADDITIVE
            && ($aturan->aturanMahjong?->sistem_penilaian ?? '') === MahjongCombinationService::MODE_CHICKEN;
    }

    /**
     * Pratinjau nilai yang akan dibayar pada scan ini tanpa mengubah point.
     * Dipakai halaman hasil agar pemain melihat hitungan zimo/HU sebelum
     * konfirmasi. Nilai mengikuti aturan pembayaran yang aktif.
     *
     * @param  array<int, string>  $anggotaMeja
     * @return array{jenis: string, label: string, mode?: string, tanpa_minus?: bool, per_lawan?: int, jumlah_lawan?: int, pembuang?: int, lainnya?: int, jumlah_lainnya?: int, total: int}|null
     */
    public function pratinjau(MahjongScan $scan, ?Aturanmahjong $aturan = null, array $anggotaMeja = []): ?array
    {
        if ($aturan !== null && (string) ($aturan->sistem_penilaian ?? '') === PbOrmaScoringService::MODE) {
            return null;
        }

        $aturan = $this->aturanAktif($aturan);

        if ($aturan === null || ! $scan->is_winning_hand) {
            return null;
        }

        if (($aturan->aturanMahjong?->sistem_penilaian ?? '') === PbOrmaScoringService::MODE) {
            return null;
        }

        $anggota = array_values(array_unique(array_map(
            fn (mixed $id): string => (string) $id,
            $anggotaMeja,
        )));

        // Tanpa daftar peserta, pakai meja penuh. Pemanggilan nyata dari
        // halaman user mengirim daftar main supaya pembagian mengikuti
        // jumlah pemain yang benar.
        $jumlahPemain = count($anggota) > 0 ? count($anggota) : 4;

        $makanBuangan = $scan->sumber_kemenangan === self::MAKAN_BUANGAN;

        if ($this->modeAdditive($aturan)) {
            $total = max(0, (int) ($makanBuangan ? $aturan->tetap_pembuang : $aturan->tetap_tarik_sendiri));

            return [
                'jenis' => $makanBuangan ? self::MAKAN_BUANGAN : 'tarik_sendiri',
                'label' => $makanBuangan ? 'Makan buangan (HU)' : 'Zimo (tarik sendiri)',
                'mode' => Aturanpembayaran::MODE_ADDITIVE,
                'tanpa_minus' => true,
                'total' => $total,
            ];
        }

        $nilaiDasar = (int) $scan->points;

        if ($makanBuangan) {
            $pembuang = max(0, $nilaiDasar * (int) $aturan->kali_pembuang + (int) $aturan->tetap_pembuang);
            $lainnya = max(0, $nilaiDasar * (int) $aturan->kali_lainnya + (int) $aturan->tetap_lainnya);
            $jumlahLainnya = max(0, $jumlahPemain - 2);

            return [
                'jenis' => self::MAKAN_BUANGAN,
                'label' => 'Makan buangan (HU)',
                'pembuang' => $pembuang,
                'lainnya' => $lainnya,
                'jumlah_lainnya' => $jumlahLainnya,
                'total' => $pembuang + ($lainnya * $jumlahLainnya),
            ];
        }

        $perLawan = max(0, $nilaiDasar * (int) $aturan->kali_tarik_sendiri + (int) $aturan->tetap_tarik_sendiri);
        $jumlahLawan = max(0, $jumlahPemain - 1);

        return [
            'jenis' => 'tarik_sendiri',
            'label' => 'Zimo (tarik sendiri)',
            'per_lawan' => $perLawan,
            'jumlah_lawan' => $jumlahLawan,
            'total' => $perLawan * $jumlahLawan,
        ];
    }

    /**
     * @return array{nama: string, nilai: string, tarikSendiri: string, pembuang: string, lainnya: string}|null
     */
    public function ringkasan(?Aturanmahjong $aturan = null): ?array
    {
        $aturanMahjong = $aturan;

        if ($aturanMahjong !== null && (string) ($aturanMahjong->sistem_penilaian ?? '') === PbOrmaScoringService::MODE) {
            $pembayaran = Aturanpembayaran::query()
                ->where('is_active', true)
                ->where('id_aturanmahjong', (string) $aturanMahjong->id)
                ->first();

            $kaliZimo = max(0, (int) ($pembayaran?->orama_kali_zimo ?? 8));
            $kaliMakanBuangan = max(0, (int) ($pembayaran?->orama_kali_makan_buangan ?? 6));
            $kaliLainnya = max(0, (int) ($pembayaran?->orama_kali_lainnya ?? 1));

            return [
                'nama' => (string) ($pembayaran?->nama ?? $aturanMahjong->nama_aturan),
                'nilai' => 'Poin kombinasi ORAMA; tanpa pengurangan',
                'tarikSendiri' => 'Pemenang +'.$kaliZimo.'× poin; lawan tidak berkurang',
                'pembuang' => 'Makan Buangan (HU): pemenang +'.$kaliMakanBuangan.'× poin; pembuang 0; setiap pemain lain +'.$kaliLainnya.'× poin',
                'lainnya' => 'Setiap pemain lain mendapat +'.$kaliLainnya.'× poin saat HU; pemenang +'.$kaliMakanBuangan.'×',
            ];
        }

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
                'pembuang' => 'Makan Buangan (HU): pemenang +'.$kaliMakanBuangan.'× poin; pembuang 0; setiap pemain lain +'.$kaliLainnya.'× poin',
                'lainnya' => 'Setiap pemain lain mendapat +'.$kaliLainnya.'× poin saat HU; pemenang +'.$kaliMakanBuangan.'×',
            ];
        }

        if (($aturan->mode_pembayaran ?? Aturanpembayaran::MODE_TRANSFER) === Aturanpembayaran::MODE_ADDITIVE
            && ($aturan->aturanMahjong?->sistem_penilaian ?? '') === MahjongCombinationService::MODE_CHICKEN) {
            return [
                'nama' => (string) $aturan->nama,
                'nilai' => 'Pemenang +X; tidak ada pengurangan pemain lain',
                'tarikSendiri' => 'Zimo pemenang +'.(int) $aturan->tetap_tarik_sendiri,
                'pembuang' => 'Makan buangan pemenang +'.(int) $aturan->tetap_pembuang.'; pembuang/pemain lain tidak minus',
                'lainnya' => 'Tidak ada pembayaran keluar',
            ];
        }

        if (($aturan->aturanMahjong?->sistem_penilaian ?? '') === MahjongCombinationService::MODE_CHICKEN) {
            return [
                'nama' => (string) $aturan->nama,
                'nilai' => 'Nilai tetap (faan tidak dihitung)',
                'tarikSendiri' => 'Tiap lawan membayar '.(int) $aturan->tetap_tarik_sendiri,
                'pembuang' => 'Pembuang membayar '.(int) $aturan->tetap_pembuang,
                'lainnya' => 'Dua pemain lain masing-masing membayar '.(int) $aturan->tetap_lainnya,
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
