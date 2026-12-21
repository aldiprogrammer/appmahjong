<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\VanueScope;
use App\Http\Controllers\Controller;
use App\Http\Controllers\User\PointController;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\MahjongScan;
use App\Models\Meja;
use App\Models\Pengguna;
use App\Models\Rank;
use App\Services\PbOrmaScoringService;
use App\Services\PembayaranPointService;
use App\Services\TemanBermainService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AntrianPoinController extends Controller
{
    use VanueScope;

    public function __construct(
        private readonly PembayaranPointService $pembayaran,
        private readonly PbOrmaScoringService $pbOrma,
        private readonly TemanBermainService $temanBermain,
    ) {}

    /**
     * Daftar permintaan poin yang menunggu persetujuan admin, lengkap dengan
     * riwayat terakhir dan ringkasan jumlahnya.
     */
    public function index(Request $request): Response
    {
        $admin = $this->adminAktif($request);
        $this->pastikanAkses($admin);

        $vanueTerbatas = $this->vanueTerbatas($admin);
        $vanueIdFilter = $this->vanueFilter($request);
        $vanueId = $vanueTerbatas ?? $vanueIdFilter;
        $search = trim((string) $request->query('search', ''));

        $dasar = MahjongScan::query()
            ->when($vanueId !== null, function ($query) use ($vanueId): void {
                $query->where(function ($query) use ($vanueId): void {
                    $query->whereIn('kode_booking', $this->kodeBookingVanue($vanueId))
                        ->orWhereIn('meja_id', $this->idMejaVanue($vanueId));
                });
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('kode_booking', 'like', "%{$search}%")
                        ->orWhere('nama_pemenang', 'like', "%{$search}%")
                        ->orWhereHas('pengguna', fn ($queryPengguna) => $this->cariPengguna($queryPengguna, $search))
                        ->orWhereHas('pemenang', fn ($queryPemenang) => $this->cariPengguna($queryPemenang, $search));
                });
            });

        $menunggu = (clone $dasar)
            ->where('status', MahjongScan::STATUS_MENUNGGU)
            ->with(['pengguna', 'pemenang', 'aturanMahjong', 'mejaSesiHand'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (MahjongScan $scan): array => $this->payload($scan));

        $riwayat = (clone $dasar)
            ->whereIn('status', [MahjongScan::STATUS_CONFIRMED, MahjongScan::STATUS_DITOLAK])
            ->with(['pengguna', 'pemenang', 'aturanMahjong', 'mejaSesiHand'])
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(fn (MahjongScan $scan): array => $this->payload($scan));

        return Inertia::render('Admin/AntrianPoin/Index', [
            'scans' => $menunggu,
            'riwayat' => $riwayat,
            'ringkasan' => [
                'menunggu' => (clone $dasar)->where('status', MahjongScan::STATUS_MENUNGGU)->count(),
                'disetujui_hari_ini' => (clone $dasar)
                    ->where('status', MahjongScan::STATUS_CONFIRMED)
                    ->whereDate('confirmed_at', today())
                    ->count(),
                'ditolak_hari_ini' => (clone $dasar)
                    ->where('status', MahjongScan::STATUS_DITOLAK)
                    ->whereDate('updated_at', today())
                    ->count(),
            ],
            'vanues' => $this->daftarVanueTersedia($request),
            'bolehPilihVanue' => $vanueTerbatas === null,
            'filters' => [
                'search' => $search,
                'vanue_id' => $vanueIdFilter,
            ],
        ]);
    }

    /**
     * Setujui permintaan poin. Point baru ditambahkan ke pengguna setelah
     * admin menyetujui, bukan saat user mengklaim.
     */
    public function setujui(Request $request, MahjongScan $scan): RedirectResponse
    {
        $this->pastikanAkses($this->adminAktif($request));

        if ($scan->status !== MahjongScan::STATUS_MENUNGGU) {
            return back()->with('error', 'Scan ini tidak sedang menunggu persetujuan.');
        }

        return app(PointController::class)->setujui($scan);
    }

    /**
     * Tolak permintaan poin. Point tidak ditambahkan ke pengguna.
     */
    public function tolak(Request $request, MahjongScan $scan): RedirectResponse
    {
        $this->pastikanAkses($this->adminAktif($request));

        if ($scan->status !== MahjongScan::STATUS_MENUNGGU) {
            return back()->with('error', 'Scan ini tidak sedang menunggu persetujuan.');
        }

        $scan->update(['status' => MahjongScan::STATUS_DITOLAK]);

        return back()->with('success', 'Permintaan poin ditolak. Point tidak ditambahkan.');
    }

    /**
     * Tarik kembali poin yang sudah disetujui. Poin yang sempat masuk ke
     * akun para pemain dikurangi sesuai rincian saat persetujuan, lalu
     * permintaan dikembalikan ke antrian agar bisa diproses ulang.
     */
    public function tarik(Request $request, MahjongScan $scan): RedirectResponse
    {
        $this->pastikanAkses($this->adminAktif($request));

        if ($scan->status !== MahjongScan::STATUS_CONFIRMED) {
            return back()->with('error', 'Hanya permintaan poin yang sudah disetujui yang bisa ditarik.');
        }

        $rincian = $scan->distribusi_point ?? [];
        $poin = collect($rincian['poin'] ?? [])
            ->map(fn (mixed $jumlah): int => (int) $jumlah)
            ->filter(fn (int $jumlah): bool => $jumlah !== 0);

        if ($poin->isEmpty()) {
            return back()->with('error', 'Rincian poin permintaan ini tidak tersedia, poin belum bisa ditarik.');
        }

        $ditolak = DB::transaction(function () use ($scan, $rincian, $poin): ?string {
            $fresh = MahjongScan::query()->whereKey($scan->id)->lockForUpdate()->first();

            if (! $fresh || $fresh->status !== MahjongScan::STATUS_CONFIRMED) {
                return 'Permintaan ini sudah tidak dalam status disetujui.';
            }

            $pemain = Pengguna::query()
                ->whereIn('kode_user', $poin->keys()->all())
                ->lockForUpdate()
                ->get()
                ->keyBy(fn (Pengguna $item): string => (string) $item->kode_user);

            foreach ($poin as $kodeUser => $jumlah) {
                if (! $pemain->has((string) $kodeUser)) {
                    return 'Salah satu pemain penerima poin tidak ditemukan. Poin belum ditarik.';
                }
            }

            $aturanMain = $rincian['aturan_main'] ?? null;

            foreach ($poin as $kodeUser => $jumlah) {
                $penerima = $pemain->get((string) $kodeUser);

                $penerima->decrement('points', $jumlah);
                Rank::create([
                    'kode_user' => $penerima->kode_user,
                    'point' => (string) (-$jumlah),
                    'aturan_main' => $aturanMain,
                ]);
            }

            $fresh->update([
                'status' => MahjongScan::STATUS_MENUNGGU,
                'confirmed_at' => null,
                'distribusi_point' => null,
            ]);

            return null;
        });

        if ($ditolak !== null) {
            return back()->with('error', $ditolak);
        }

        return back()->with('success', 'Poin berhasil ditarik dan permintaan dikembalikan ke antrian persetujuan.');
    }

    private function pastikanAkses(?Admin $admin): void
    {
        abort_unless($admin === null || $admin->bolehAksesMenu('antrian-poin'), 403);
    }

    /**
     * ID meja milik venue tertentu, agar scan dari halaman meja tetap terlihat
     * oleh admin venue walaupun tidak memakai kode booking.
     *
     * @return array<int, int>
     */
    private function idMejaVanue(int $vanueId): array
    {
        return Meja::query()
            ->where('vanue_id', $vanueId)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Kode booking dari venue tertentu, agar admin venue hanya melihat poin
     * dari meja miliknya sendiri.
     *
     * @return array<int, string>
     */
    private function kodeBookingVanue(int $vanueId): array
    {
        $idMejas = Meja::query()
            ->where('vanue_id', $vanueId)
            ->get(['id', 'kode_meja'])
            ->flatMap(fn (Meja $meja): array => [(string) $meja->id, (string) $meja->kode_meja])
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($idMejas === []) {
            return [];
        }

        return Booking::query()
            ->whereIn('id_meja', $idMejas)
            ->pluck('kode_booking')
            ->filter()
            ->map(fn ($kode): string => (string) $kode)
            ->unique()
            ->values()
            ->all();
    }

    private function cariPengguna($query, string $search): void
    {
        $query->where('nama_depan', 'like', "%{$search}%")
            ->orWhere('nama_balakang', 'like', "%{$search}%")
            ->orWhere('kode_user', 'like', "%{$search}%")
            ->orWhere('email', 'like', "%{$search}%");
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(MahjongScan $scan): array
    {
        $pemenangTamu = $scan->pemenangTamu();
        $pemenang = $pemenangTamu ? null : ($scan->pemenang ?? $scan->pengguna);
        $namaPemenang = $pemenangTamu
            ? ($scan->nama_pemenang ?: $scan->mejaSesiHand?->nama_pemenang ?: 'Tamu')
            : $this->namaPengguna($pemenang);
        $aturan = $scan->aturanMahjong;

        return [
            'id' => $scan->id,
            'status' => $scan->status,
            'tipe_pemenang' => $pemenangTamu ? 'tamu' : 'member',
            'is_tamu' => $pemenangTamu,
            'kode_booking' => $scan->kode_booking,
            'aturan_main' => $scan->aturan_main,
            'aturan' => [
                'id' => $scan->id_aturanmahjong,
                'kode' => $aturan?->kode,
                'nama' => $aturan?->nama_aturan ?: ($scan->aturan_main ?: $this->labelMode($scan->scoring_mode)),
                'aturan_main' => $scan->aturan_main,
                'mode' => $scan->scoring_mode,
                'mode_label' => $this->labelMode($scan->scoring_mode),
                'satuan' => $scan->scoring_mode === 'pb_orama' ? 'point' : 'faan',
            ],
            'scoring_mode' => $scan->scoring_mode,
            'points' => (int) $scan->points,
            'faan' => (int) $scan->faan,
            'is_winning_hand' => (bool) $scan->is_winning_hand,
            'jumlah_ubin' => count($scan->tiles ?? []),
            'tiles' => $scan->tiles ?? [],
            'combinations' => $scan->combinations ?? [],
            'faan_details' => $scan->faan_details ?? [],
            'image_url' => MahjongScan::imageUrl($scan->image_path),
            'pengguna' => $this->namaPengguna($scan->pengguna),
            'kode_pengguna' => $scan->pengguna?->kode_user,
            'pemenang' => $namaPemenang,
            'kode_pemenang' => $pemenang?->kode_user,
            'sumber_kemenangan' => $scan->sumber_kemenangan,
            'seat_wind' => $scan->seat_wind,
            'dikirim_at' => $scan->created_at?->toIso8601String(),
            'diproses_at' => $scan->confirmed_at?->toIso8601String(),
            'bisa_ditarik' => $scan->status === MahjongScan::STATUS_CONFIRMED
                && ! empty($scan->distribusi_point['poin'] ?? []),
            'pembagian_point' => $this->rincianPoin($scan),
        ];
    }

    /**
     * Rincian dari siapa saja point pemenang diterima dan berapa besar.
     *
     * @return array{jenis: string, keterangan: string|null, total_diterima: int, total_dibayar: int, rincian: array<int, array{nama: string|null, kode_user: string|null, jumlah: int, peran: string}>}
     */
    private function rincianPoin(MahjongScan $scan): array
    {
        if ($scan->pemenangTamu()) {
            return $this->rincianTamu($scan);
        }

        $dariDistribusi = $this->rincianDariDistribusi($scan);

        if ($dariDistribusi !== null) {
            return $dariDistribusi;
        }

        $pengguna = $scan->pengguna;
        $idPemenang = (string) ($scan->id_pemenang ?? $pengguna?->id ?? $scan->id_pengguna ?? '');
        $anggotaMeja = $scan->meja_id !== null
            ? $scan->idAnggotaMeja()
            : ($pengguna !== null
                ? array_values(array_unique(array_map(strval(...), $this->temanBermain->idAnggotaMeja($pengguna))))
                : []);

        if ($anggotaMeja === [] && $idPemenang !== '') {
            $anggotaMeja = [$idPemenang];
        }

        if (($scan->scoring_mode ?? '') === PbOrmaScoringService::MODE) {
            return $this->rincianPbOrma($scan, $anggotaMeja, $idPemenang);
        }

        $hasil = $this->pembayaran->hitung($scan, $anggotaMeja, $idPemenang, $scan->aturanMahjong);

        if ($hasil !== null && ! $hasil['ok']) {
            return [
                'jenis' => 'Belum bisa dihitung',
                'keterangan' => $hasil['message'],
                'total_diterima' => 0,
                'total_dibayar' => 0,
                'rincian' => [],
            ];
        }

        if ($hasil === null) {
            $rincian = $idPemenang !== ''
                ? [$this->barisPemain($idPemenang, (int) $scan->points, 'penerima')]
                : [];

            return [
                'jenis' => 'Point langsung ke pemenang',
                'keterangan' => 'Aturan pembayaran tidak aktif untuk scan ini; point hanya ditambahkan ke pemenang tanpa potongan lawan.',
                'total_diterima' => max(0, (int) $scan->points),
                'total_dibayar' => 0,
                'rincian' => $rincian,
            ];
        }

        $transfer = $hasil['transfers'];
        $total = (int) $hasil['total'];
        $rincian = [];

        if ($idPemenang !== '' && $total !== 0) {
            $rincian[] = $this->barisPemain($idPemenang, $total, 'penerima');
        }

        foreach ($transfer as $id => $jumlah) {
            $rincian[] = $this->barisPemain((string) $id, -(int) $jumlah, 'pembayar');
        }

        $makanBuangan = ($scan->sumber_kemenangan ?? '') === 'makan_buangan';

        return [
            'jenis' => $makanBuangan ? 'Makan buangan (HU)' : 'Zimo (tarik sendiri)',
            'keterangan' => $total > 0 && $transfer === []
                ? 'Nilai tetap Chicken Hand; lawan tidak ikut membayar.'
                : null,
            'total_diterima' => max(0, $total),
            'total_dibayar' => (int) collect($transfer)->sum(),
            'rincian' => $rincian,
        ];
    }

    /**
     * Rincian untuk pemenang tamu yang tidak memiliki akun pengguna.
     *
     * @return array{jenis: string, keterangan: string|null, total_diterima: int, total_dibayar: int, rincian: array<int, array{nama: string|null, kode_user: string|null, jumlah: int, peran: string}>}
     */
    private function rincianTamu(MahjongScan $scan): array
    {
        $nama = trim((string) ($scan->nama_pemenang ?: $scan->mejaSesiHand?->nama_pemenang ?: 'Tamu'));

        return [
            'jenis' => 'Tamu tanpa akun',
            'keterangan' => 'Pemenang tamu tidak memiliki akun pengguna. Point kemenangan hanya tercatat di antrian dan tidak mengubah saldo pemain.',
            'total_diterima' => max(0, (int) $scan->points),
            'total_dibayar' => 0,
            'rincian' => [
                [
                    'nama' => $nama,
                    'kode_user' => null,
                    'jumlah' => (int) $scan->points,
                    'peran' => 'tamu',
                ],
            ],
        ];
    }

    /**
     * @return array{jenis: string, keterangan: string|null, total_diterima: int, total_dibayar: int, rincian: array<int, array{nama: string|null, kode_user: string|null, jumlah: int, peran: string}>}|null
     */
    private function rincianDariDistribusi(MahjongScan $scan): ?array
    {
        $poin = $scan->distribusi_point['poin'] ?? null;

        if (! is_array($poin) || $poin === []) {
            return null;
        }

        $poin = collect($poin)
            ->mapWithKeys(fn (mixed $jumlah, mixed $kodeUser): array => [(string) $kodeUser => (int) $jumlah])
            ->filter(fn (int $jumlah): bool => $jumlah !== 0);

        if ($poin->isEmpty()) {
            return null;
        }

        $pemain = Pengguna::query()
            ->whereIn('kode_user', $poin->keys()->all())
            ->get(['id', 'kode_user', 'nama_depan', 'nama_balakang'])
            ->keyBy(fn (Pengguna $item): string => (string) $item->kode_user);

        $rincian = $poin
            ->map(function (int $jumlah, mixed $kodeUser) use ($pemain): array {
                $kode = (string) $kodeUser;
                $orang = $pemain->get($kode);

                return [
                    'nama' => $this->namaPengguna($orang) ?? $kode,
                    'kode_user' => $kode,
                    'jumlah' => $jumlah,
                    'peran' => $jumlah > 0 ? 'penerima' : 'pembayar',
                ];
            })
            ->sort(function (array $a, array $b): int {
                $urutanA = [$a['peran'] === 'penerima' ? 0 : 1, -$a['jumlah']];
                $urutanB = [$b['peran'] === 'penerima' ? 0 : 1, -$b['jumlah']];

                return $urutanA <=> $urutanB;
            })
            ->values()
            ->all();

        return [
            'jenis' => $this->labelPembagian($scan),
            'keterangan' => 'Rincian sesuai saat persetujuan.',
            'total_diterima' => (int) collect($rincian)
                ->filter(fn (array $baris): bool => $baris['peran'] === 'penerima')
                ->sum('jumlah'),
            'total_dibayar' => abs((int) collect($rincian)
                ->filter(fn (array $baris): bool => $baris['peran'] === 'pembayar')
                ->sum('jumlah')),
            'rincian' => $rincian,
        ];
    }

    /**
     * @param  array<int, string>  $anggotaMeja
     * @return array{jenis: string, keterangan: string|null, total_diterima: int, total_dibayar: int, rincian: array<int, array{nama: string|null, kode_user: string|null, jumlah: int, peran: string}>}
     */
    private function rincianPbOrma(MahjongScan $scan, array $anggotaMeja, string $idPemenang): array
    {
        $poinTotal = (int) $scan->faan;
        $makanBuangan = ($scan->sumber_kemenangan ?? '') === 'makan_buangan';
        $idPembuang = (string) ($scan->id_pembuang ?? '');
        $pengali = $this->pbOrma->pengaliMatchOrma();
        $matchPoints = $poinTotal * $pengali[$makanBuangan ? 'makan_buangan' : 'zimo'];

        $rincian = [];

        if ($idPemenang !== '') {
            $rincian[] = $this->barisPemain($idPemenang, $matchPoints, 'penerima');
        }

        if ($makanBuangan) {
            $lainnya = array_values(array_filter(
                $anggotaMeja,
                fn (string $id): bool => $id !== $idPemenang && $id !== $idPembuang,
            ));

            foreach ($lainnya as $id) {
                $rincian[] = $this->barisPemain($id, $poinTotal * $pengali['lainnya'], 'penerima');
            }
        }

        $rincian = array_values(array_filter($rincian, fn (array $baris): bool => $baris['jumlah'] !== 0));

        return [
            'jenis' => $makanBuangan ? 'ORAMA · Makan buangan (HU)' : 'ORAMA · Zimo',
            'keterangan' => 'Penambahan poin ORAMA tanpa pengurangan; penerima lain mendapat poin dari meja.',
            'total_diterima' => (int) collect($rincian)->sum('jumlah'),
            'total_dibayar' => 0,
            'rincian' => $rincian,
        ];
    }

    /**
     * @return array{nama: string|null, kode_user: string|null, jumlah: int, peran: string}
     */
    private function barisPemain(string $id, int $jumlah, string $peran): array
    {
        $orang = Pengguna::query()->find($id);

        return [
            'nama' => $this->namaPengguna($orang) ?? $id,
            'kode_user' => $orang?->kode_user,
            'jumlah' => $jumlah,
            'peran' => $peran,
        ];
    }

    private function labelPembagian(MahjongScan $scan): string
    {
        $makanBuangan = ($scan->sumber_kemenangan ?? '') === 'makan_buangan';

        if (($scan->scoring_mode ?? '') === PbOrmaScoringService::MODE) {
            return $makanBuangan ? 'ORAMA · Makan buangan (HU)' : 'ORAMA · Zimo';
        }

        return $makanBuangan ? 'Makan buangan (HU)' : 'Zimo (tarik sendiri)';
    }

    private function labelMode(?string $mode): string
    {
        return match ($mode) {
            'hk' => 'HK Klasik',
            'mcr' => 'MCR (Chinese Official)',
            'pb_orama' => 'PB ORAMA',
            'chicken' => 'Chicken Hand',
            default => 'Tidak diketahui',
        };
    }

    private function namaPengguna(?Pengguna $pengguna): ?string
    {
        if ($pengguna === null) {
            return null;
        }

        $nama = trim(($pengguna->nama_depan ?? '').' '.($pengguna->nama_balakang ?? ''));

        return $nama !== '' ? $nama : (string) $pengguna->kode_user;
    }
}
