<?php

namespace App\Services;

use App\Models\Aturanmahjong;
use App\Models\MahjongScan;
use App\Models\Meja;
use App\Models\MejaPemain;
use App\Models\MejaSesi;
use App\Models\MejaSesiHand;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MejaSesiService
{
    /**
     * Sesi aktif meja untuk tanggal berjalan.
     */
    public function aktifHariIni(Meja $meja, ?Carbon $tanggal = null): ?MejaSesi
    {
        $tanggal ??= Carbon::today();

        return MejaSesi::query()
            ->where('meja_id', $meja->id)
            ->where('status', MejaSesi::STATUS_AKTIF)
            ->whereDate('tanggal', $tanggal->toDateString())
            ->with('hands.mahjongScan')
            ->orderByDesc('urutan')
            ->first();
    }

    /**
     * Payload sesi aktif untuk halaman meja. Null bila belum ada hand hari ini.
     *
     * @return array<string, mixed>|null
     */
    public function payloadAktif(Meja $meja): ?array
    {
        $sesi = $this->aktifHariIni($meja);

        return $sesi ? $this->payload($sesi) : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(MejaSesi $sesi): array
    {
        $sesi->loadMissing('hands.mahjongScan');
        $pemainMeja = MejaPemain::query()
            ->where('meja_id', $sesi->meja_id)
            ->orderBy('kursi')
            ->get();

        return [
            'id' => $sesi->id,
            'tanggal' => $sesi->tanggal?->toDateString(),
            'urutan' => (int) $sesi->urutan,
            'status' => $sesi->status,
            'ringkasan' => $this->ringkasan($sesi->hands, $pemainMeja),
            'hands' => $sesi->hands
                ->map(fn (MejaSesiHand $hand): array => $this->payloadHand($hand, $pemainMeja))
                ->values()
                ->all(),
        ];
    }

    /**
     * Poin yang diterima tiap kursi untuk satu hand.
     *
     * @param  Collection<int, MejaPemain>|null  $pemainMeja
     * @return array<int, int> kursi => poin
     */
    public function pembagianHand(MejaSesiHand $hand, ?Collection $pemainMeja = null): array
    {
        $pemainMeja ??= MejaPemain::query()
            ->where('meja_id', $hand->meja_id)
            ->orderBy('kursi')
            ->get();

        $pembagian = [];

        foreach ($pemainMeja as $pemain) {
            $pembagian[(int) $pemain->kursi] = 0;
        }

        $kursiPemenang = (int) $hand->kursi;
        $pembagian[$kursiPemenang] = (int) $hand->points;

        if ((string) ($hand->scoring_mode ?? $hand->mode) !== PbOrmaScoringService::MODE) {
            return $pembagian;
        }

        $scan = $hand->relationLoaded('mahjongScan')
            ? $hand->mahjongScan
            : $hand->mahjongScan()->first();

        if ($scan === null || ($scan->sumber_kemenangan ?? '') !== 'makan_buangan') {
            return $pembagian;
        }

        $pengali = app(PbOrmaScoringService::class)->pengaliMatchOrma();
        $poinLain = (int) $hand->faan * (int) $pengali['lainnya'];
        $kursiPembuang = $this->kursiPembuangHand($hand, $pemainMeja);

        foreach ($pemainMeja as $pemain) {
            $kursi = (int) $pemain->kursi;

            if ($kursi === $kursiPemenang) {
                continue;
            }

            if ($kursiPembuang !== null && $kursi === $kursiPembuang) {
                $pembagian[$kursi] = 0;

                continue;
            }

            $pembagian[$kursi] = $poinLain;
        }

        return $pembagian;
    }

    /**
     * Kursi pembuang untuk hand ORAMA makan buangan.
     *
     * @param  Collection<int, MejaPemain>|null  $pemainMeja
     */
    public function kursiPembuangHand(MejaSesiHand $hand, ?Collection $pemainMeja = null): ?int
    {
        if ((string) ($hand->scoring_mode ?? $hand->mode) !== PbOrmaScoringService::MODE) {
            return null;
        }

        if ($hand->kursi_pembuang !== null) {
            return (int) $hand->kursi_pembuang;
        }

        $scan = $hand->relationLoaded('mahjongScan')
            ? $hand->mahjongScan
            : $hand->mahjongScan()->first();

        if ($scan === null || ($scan->sumber_kemenangan ?? '') !== 'makan_buangan'
            || $scan->id_pembuang === null) {
            return null;
        }

        $idPembuang = (string) $scan->id_pembuang;
        $pemainMeja ??= MejaPemain::query()
            ->where('meja_id', $hand->meja_id)
            ->orderBy('kursi')
            ->get();
        $pembuang = $pemainMeja->first(
            fn (MejaPemain $pemain): bool => $pemain->pengguna_id !== null
                && (string) $pemain->pengguna_id === $idPembuang
        );

        return $pembuang !== null ? (int) $pembuang->kursi : null;
    }

    /**
     * @param  Collection<int, MejaPemain>|null  $pemainMeja
     * @return array<string, mixed>
     */
    public function payloadHand(MejaSesiHand $hand, ?Collection $pemainMeja = null): array
    {
        return [
            'id' => $hand->id,
            'nomor' => (int) $hand->nomor,
            'nama_pemenang' => (string) $hand->nama_pemenang,
            'kursi' => (int) $hand->kursi,
            'faan' => (int) $hand->faan,
            'points' => (int) $hand->points,
            'pembagian' => $this->pembagianHand($hand, $pemainMeja),
            'kursi_pembuang' => $this->kursiPembuangHand($hand, $pemainMeja),
            'mode' => (string) $hand->mode,
            'scoring_mode' => $hand->scoring_mode,
            'concealed' => (bool) $hand->concealed,
            'nama_aturan' => $hand->nama_aturan,
            'id_aturanmahjong' => $hand->id_aturanmahjong,
            'tiles' => $hand->tiles ?? [],
            'faan_details' => $hand->faan_details ?? [],
            'combinations' => $hand->combinations ?? [],
            'unmatched' => $hand->unmatched ?? [],
            'is_winning_hand' => (bool) $hand->is_winning_hand,
            'message' => (string) ($hand->message ?? ''),
            'pengguna_id' => $hand->pengguna_id,
            'dibuat' => $hand->created_at?->toIso8601String(),
        ];
    }

    /**
     * Simpan hand selesai ke sesi aktif meja, atau buat sesi baru bila belum ada.
     * Bila data scan persetujuan diberikan, scan dibuat dalam transaksi yang sama.
     *
     * @param  array<string, mixed>  $hasil
     * @param  array<string, mixed>  $dataScan
     */
    public function simpanHand(
        Meja $meja,
        MejaPemain $pemain,
        Aturanmahjong $aturan,
        array $hasil,
        bool $concealed,
        array $dataScan = [],
    ): MejaSesiHand {
        return DB::transaction(function () use ($meja, $pemain, $aturan, $hasil, $concealed, $dataScan): MejaSesiHand {
            $mejaTerkunci = Meja::query()->whereKey($meja->id)->lockForUpdate()->firstOrFail();
            $hariIni = Carbon::today()->toDateString();

            MejaSesi::query()
                ->where('meja_id', $mejaTerkunci->id)
                ->where('status', MejaSesi::STATUS_AKTIF)
                ->whereDate('tanggal', '!=', $hariIni)
                ->update([
                    'status' => MejaSesi::STATUS_SELESAI,
                    'selesai_pada' => Carbon::now(),
                ]);

            $sesi = MejaSesi::query()
                ->where('meja_id', $mejaTerkunci->id)
                ->where('status', MejaSesi::STATUS_AKTIF)
                ->whereDate('tanggal', $hariIni)
                ->orderByDesc('urutan')
                ->lockForUpdate()
                ->first();

            if (! $sesi) {
                $urutan = ((int) MejaSesi::query()
                    ->where('meja_id', $mejaTerkunci->id)
                    ->whereDate('tanggal', $hariIni)
                    ->max('urutan')) + 1;

                $sesi = MejaSesi::create([
                    'meja_id' => $mejaTerkunci->id,
                    'tanggal' => $hariIni,
                    'urutan' => $urutan,
                    'status' => MejaSesi::STATUS_AKTIF,
                ]);
            }

            $nomor = ((int) MejaSesiHand::query()
                ->where('meja_sesi_id', $sesi->id)
                ->max('nomor')) + 1;

            $hand = MejaSesiHand::create([
                'meja_sesi_id' => $sesi->id,
                'meja_id' => $mejaTerkunci->id,
                'meja_pemain_id' => $pemain->id,
                'pengguna_id' => $pemain->pengguna_id,
                'id_aturanmahjong' => $aturan->id,
                'nomor' => $nomor,
                'kursi' => (int) $pemain->kursi,
                'kursi_pembuang' => isset($hasil['kursi_pembuang']) ? (int) $hasil['kursi_pembuang'] : null,
                'nama_pemenang' => (string) $pemain->nama,
                'nama_aturan' => (string) ($hasil['nama_aturan'] ?? ($aturan->nama_aturan ?: $aturan->kode)),
                'mode' => (string) ($hasil['mode'] ?? 'hk'),
                'scoring_mode' => $hasil['scoring_mode'] ?? null,
                'concealed' => $concealed,
                'is_winning_hand' => (bool) ($hasil['is_winning_hand'] ?? false),
                'faan' => (int) ($hasil['faan'] ?? 0),
                'points' => (int) ($hasil['points'] ?? 0),
                'tiles' => $hasil['tiles'] ?? [],
                'faan_details' => $hasil['faan_details'] ?? [],
                'combinations' => $hasil['combinations'] ?? [],
                'unmatched' => $hasil['unmatched'] ?? [],
                'message' => (string) ($hasil['message'] ?? ''),
            ]);

            if ($dataScan !== []) {
                MahjongScan::query()->create([
                    ...$dataScan,
                    'meja_id' => $mejaTerkunci->id,
                    'meja_sesi_hand_id' => $hand->id,
                ]);
            }

            return $hand;
        });
    }

    /**
     * Akhiri sesi aktif meja. Hand berikutnya akan memulai sesi baru.
     */
    public function kosongkan(Meja $meja): void
    {
        MejaSesi::query()
            ->where('meja_id', $meja->id)
            ->where('status', MejaSesi::STATUS_AKTIF)
            ->update([
                'status' => MejaSesi::STATUS_SELESAI,
                'selesai_pada' => Carbon::now(),
            ]);
    }

    /**
     * Ringkasan sesi: jumlah hand, pemain dengan skor tertinggi, dan hand tertinggi.
     *
     * @param  Collection<int, MejaSesiHand>  $hands
     * @param  Collection<int, MejaPemain>|null  $pemainMeja
     * @return array<string, mixed>
     */
    public function ringkasan(Collection $hands, ?Collection $pemainMeja = null): array
    {
        $pemain = [];

        foreach ($hands as $hand) {
            $nama = trim((string) $hand->nama_pemenang);
            $kunci = $hand->pengguna_id !== null
                ? 'pengguna:'.$hand->pengguna_id
                : 'nama:'.mb_strtolower($nama);

            if (! isset($pemain[$kunci])) {
                $pemain[$kunci] = [
                    'nama' => $nama,
                    'pengguna_id' => $hand->pengguna_id,
                    'menang' => 0,
                    'total_faan' => 0,
                    'total_points' => 0,
                    'tertinggi_faan' => 0,
                    'tertinggi_points' => 0,
                ];
            }

            $faan = (int) $hand->faan;
            $points = (int) $hand->points;

            $pemain[$kunci]['nama'] = $nama;
            $pemain[$kunci]['menang']++;
            $pemain[$kunci]['total_faan'] += $faan;
            $pemain[$kunci]['total_points'] += $points;
            $pemain[$kunci]['tertinggi_faan'] = max($pemain[$kunci]['tertinggi_faan'], $faan);
            $pemain[$kunci]['tertinggi_points'] = max($pemain[$kunci]['tertinggi_points'], $points);

            // Pemain lain yang ikut menerima poin (ORAMA HU) juga masuk ringkasan.
            foreach ($this->pembagianHand($hand, $pemainMeja) as $kursi => $poin) {
                if ($kursi === (int) $hand->kursi || $poin <= 0) {
                    continue;
                }

                $pemainKursi = $pemainMeja?->firstWhere('kursi', $kursi);

                if ($pemainKursi === null) {
                    continue;
                }

                $namaLain = trim((string) $pemainKursi->nama);
                $kunciLain = $pemainKursi->pengguna_id !== null
                    ? 'pengguna:'.$pemainKursi->pengguna_id
                    : 'nama:'.mb_strtolower($namaLain);

                if (! isset($pemain[$kunciLain])) {
                    $pemain[$kunciLain] = [
                        'nama' => $namaLain,
                        'pengguna_id' => $pemainKursi->pengguna_id,
                        'menang' => 0,
                        'total_faan' => 0,
                        'total_points' => 0,
                        'tertinggi_faan' => 0,
                        'tertinggi_points' => 0,
                    ];
                }

                $pemain[$kunciLain]['total_points'] += $poin;
                $pemain[$kunciLain]['tertinggi_points'] = max($pemain[$kunciLain]['tertinggi_points'], $poin);
            }
        }

        $daftarPemain = collect($pemain)
            ->values()
            ->sort(function (array $a, array $b): int {
                $banding = $b['total_points'] <=> $a['total_points']
                    ?: $b['total_faan'] <=> $a['total_faan']
                    ?: $b['menang'] <=> $a['menang'];

                return $banding !== 0 ? $banding : strcasecmp($a['nama'], $b['nama']);
            })
            ->values()
            ->all();

        $tertinggiFaan = $hands->reduce(function (?MejaSesiHand $terbaik, MejaSesiHand $hand): MejaSesiHand {
            return $terbaik === null || (int) $hand->faan > (int) $terbaik->faan ? $hand : $terbaik;
        });

        $tertinggiPoints = $hands->reduce(function (?MejaSesiHand $terbaik, MejaSesiHand $hand): MejaSesiHand {
            return $terbaik === null || (int) $hand->points > (int) $terbaik->points ? $hand : $terbaik;
        });

        return [
            'total_hand' => $hands->count(),
            'jumlah_pemain' => count($daftarPemain),
            'pemain' => $daftarPemain,
            'tertinggi_faan' => $tertinggiFaan ? [
                'nilai' => (int) $tertinggiFaan->faan,
                'nama_pemenang' => (string) $tertinggiFaan->nama_pemenang,
                'nomor' => (int) $tertinggiFaan->nomor,
            ] : null,
            'tertinggi_points' => $tertinggiPoints ? [
                'nilai' => (int) $tertinggiPoints->points,
                'nama_pemenang' => (string) $tertinggiPoints->nama_pemenang,
                'nomor' => (int) $tertinggiPoints->nomor,
            ] : null,
        ];
    }
}
