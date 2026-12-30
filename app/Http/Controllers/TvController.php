<?php

namespace App\Http\Controllers;

use App\Models\MejaSesi;
use App\Models\MejaSesiHand;
use App\Models\PengaturanTv;
use App\Models\Pengguna;
use App\Models\Rank;
use App\Models\TvSlide;
use App\Models\Vanue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TvController extends Controller
{
    /**
     * Ambang point untuk "hand besar" yang dirayangkan layar TV.
     */
    private const POINT_HAND_BESAR = 50;

    /**
     * Hand besar masih dirayangkan selama ini (menit) setelah tercatat.
     */
    private const MENIT_HAND_BESAR = 30;

    /**
     * Layar TV publik (dibuka di TV/PC venue, tanpa login). Isinya
     * mengikuti pengaturan yang disimpan admin di /admin/tv.
     */
    public function index(Request $request): Response
    {
        $pengaturan = PengaturanTv::pengaturan();

        $periode = $this->periodeRequest($request, $pengaturan->periode);

        $aturanAktif = PengaturanTv::aturanAktif();
        $aturanDariAdmin = PengaturanTv::saringAturanAktif($pengaturan->aturan_tampil, $aturanAktif);
        $aturanTerpilih = $this->aturanTerpilih($request, $aturanAktif);
        $aturanDipakai = $aturanTerpilih !== null ? [$aturanTerpilih] : $aturanDariAdmin;

        $klasemenPerAturan = array_map(
            fn (string $aturan): array => [
                'aturan' => $aturan,
                'klasemen' => $this->klasemen($pengaturan, $periode, $aturan),
            ],
            $aturanDipakai,
        );

        return Inertia::render('Tv/Index', [
            'pengaturan' => [
                'papan_peringkat' => $pengaturan->papan_peringkat,
                'papan_meja' => $pengaturan->papan_meja,
                'slide_aktif' => $pengaturan->slide_aktif,
                'rotasi_otomatis' => $pengaturan->rotasi_otomatis,
                'detik_rotasi' => $pengaturan->detik_rotasi,
                'zoom' => $pengaturan->zoom,
                'rayain_hand_besar' => $pengaturan->rayain_hand_besar,
                'aturan_tampil' => array_values($pengaturan->aturan_tampil ?? []),
            ],
            'periode' => [
                'key' => $periode,
                'label' => PengaturanTv::labelPeriode()[$periode] ?? PengaturanTv::labelPeriode()[PengaturanTv::PERIODE_HARI_INI],
            ],
            'klasemen_per_aturan' => $klasemenPerAturan,
            'meja' => $this->papanMeja(),
            'slides' => $this->slides(),
            'rayain' => $pengaturan->rayain_hand_besar ? $this->handBesar($aturanDipakai) : null,
            'aturan' => $aturanDipakai,
            'vanue' => $this->vanue($request),
            'diperbarui_pada' => now()->toIso8601String(),
        ]);
    }

    /**
     * Periode dari query string (?period=), fallback ke pengaturan admin.
     */
    private function periodeRequest(Request $request, string $periodePengaturan): string
    {
        $periode = (string) $request->query('period', $periodePengaturan);

        return array_key_exists($periode, PengaturanTv::labelPeriode())
            ? $periode
            : $periodePengaturan;
    }

    /**
     * Filter satu aturan lewat ?aturan= untuk satu TV saja. Null berarti
     * semua aturan aktif ditampilkan bergantian.
     *
     * @param  array<int, string>  $aturanAktif
     */
    private function aturanTerpilih(Request $request, array $aturanAktif): ?string
    {
        $dariQuery = $request->query('aturan');

        return is_string($dariQuery) && in_array($dariQuery, $aturanAktif, true)
            ? $dariQuery
            : null;
    }

    /**
     * Klasemen peringkat periode terpilih untuk satu aturan mahjong,
     * sebanyak jumlah pemain yang diatur.
     *
     * @return array<int, array<string, mixed>>
     */
    private function klasemen(PengaturanTv $pengaturan, string $periode, string $aturan): array
    {
        $mulai = PengaturanTv::mulaiPeriode($periode);

        $baris = Rank::query()
            ->where('aturan_main', $aturan)
            ->when($mulai !== null, fn (Builder $query) => $query->where('created_at', '>=', $mulai))
            ->selectRaw('kode_user')
            ->selectRaw('COALESCE(SUM(point + 0), 0) as total_point')
            ->selectRaw('COALESCE(SUM(CASE WHEN point + 0 > 0 THEN 1 ELSE 0 END), 0) as total_kemenangan')
            ->groupBy('kode_user')
            ->orderByDesc('total_point')
            ->orderBy('kode_user')
            ->limit($pengaturan->jumlah_pemain)
            ->get();

        $penggunas = Pengguna::query()
            ->whereIn('kode_user', $baris->pluck('kode_user')->all())
            ->get(['kode_user', 'nama_depan', 'nama_balakang', 'avatar', 'status'])
            ->keyBy('kode_user');

        return $baris
            ->values()
            ->map(function ($item, int $indeks) use ($penggunas): array {
                $pengguna = $penggunas->get((string) $item->kode_user);
                $nama = trim((string) ($pengguna->nama_depan ?? '').' '.(string) ($pengguna->nama_balakang ?? ''));

                return [
                    'peringkat' => $indeks + 1,
                    'nama' => $nama !== '' ? $nama : 'Pemain',
                    'point' => (int) $item->total_point,
                    'total_kemenangan' => (int) $item->total_kemenangan,
                ];
            })
            ->all();
    }

    /**
     * Meja yang sedang main beserta hand terakhir yang tercatat.
     *
     * @return array<int, array<string, mixed>>
     */
    private function papanMeja(): array
    {
        $sesiAktif = MejaSesi::query()
            ->aktif()
            ->with('meja:id,kode_meja,nama_meja,vanue_id')
            ->withCount('hands')
            ->get();

        $handTerakhir = MejaSesiHand::query()
            ->whereIn('meja_sesi_id', $sesiAktif->pluck('id')->all())
            ->get()
            ->groupBy('meja_sesi_id')
            ->map(fn ($hands) => $hands->sortByDesc('nomor')->first());

        return $sesiAktif
            ->map(function (MejaSesi $sesi) use ($handTerakhir): array {
                $hand = $handTerakhir->get($sesi->id);

                return [
                    'kode_meja' => (string) ($sesi->meja?->kode_meja ?? ''),
                    'nama_meja' => (string) ($sesi->meja?->nama_meja ?? 'Meja'),
                    'jumlah_hand' => (int) $sesi->hands_count,
                    'aturan_terakhir' => (string) ($hand->nama_aturan ?? ''),
                    'pemenang_terakhir' => (string) ($hand->nama_pemenang ?? ''),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Slide promo aktif sesuai urutan.
     *
     * @return array<int, array<string, mixed>>
     */
    private function slides(): array
    {
        return TvSlide::query()
            ->aktif()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(fn (TvSlide $slide): array => [
                'id' => $slide->id,
                'judul' => $slide->judul,
                'gambar_url' => $slide->gambar_url,
            ])
            ->all();
    }

    /**
     * Hand besar terbaru yang masih layak dirayangkan di layar TV. Hanya hand
     * dari aturan yang sedang tampil di layar TV yang dihitung.
     *
     * @param  array<int, string>  $daftarAturan
     * @return array<string, mixed>|null
     */
    private function handBesar(array $daftarAturan): ?array
    {
        $hand = Rank::query()
            ->whereIn('aturan_main', $daftarAturan)
            ->where('created_at', '>=', now()->subMinutes(self::MENIT_HAND_BESAR))
            ->whereRaw('point + 0 >= ?', [self::POINT_HAND_BESAR])
            ->orderByDesc('created_at')
            ->first();

        if ($hand === null) {
            return null;
        }

        $pengguna = Pengguna::query()
            ->where('kode_user', $hand->kode_user)
            ->first(['nama_depan', 'nama_balakang']);

        $nama = trim((string) ($pengguna->nama_depan ?? '').' '.(string) ($pengguna->nama_balakang ?? ''));

        return [
            'nama' => $nama !== '' ? $nama : 'Pemain',
            'point' => (int) $hand->point,
            'aturan' => (string) ($hand->aturan_main ?? ''),
            'pada' => $hand->created_at?->format('H:i'),
        ];
    }

    /**
     * Branding venue untuk header layar TV.
     *
     * @return array<string, string|null>
     */
    private function vanue(Request $request): array
    {
        $vanueId = (int) $request->query('vanue', 0);

        $vanue = $vanueId > 0
            ? Vanue::query()->find($vanueId)
            : Vanue::query()
                ->where('status', '!=', Vanue::STATUS_NONAKTIF)
                ->orderBy('id')
                ->first()
                ?? Vanue::query()->orderBy('id')->first();

        return [
            'nama' => $vanue?->nama,
            'logo_url' => $vanue?->logo_url,
        ];
    }
}
