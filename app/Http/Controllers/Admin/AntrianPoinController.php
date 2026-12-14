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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AntrianPoinController extends Controller
{
    use VanueScope;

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
                $query->whereIn('kode_booking', $this->kodeBookingVanue($vanueId));
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('kode_booking', 'like', "%{$search}%")
                        ->orWhereHas('pengguna', fn ($queryPengguna) => $this->cariPengguna($queryPengguna, $search))
                        ->orWhereHas('pemenang', fn ($queryPemenang) => $this->cariPengguna($queryPemenang, $search));
                });
            });

        $menunggu = (clone $dasar)
            ->where('status', MahjongScan::STATUS_MENUNGGU)
            ->with(['pengguna', 'pemenang', 'aturanMahjong'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (MahjongScan $scan): array => $this->payload($scan));

        $riwayat = (clone $dasar)
            ->whereIn('status', [MahjongScan::STATUS_CONFIRMED, MahjongScan::STATUS_DITOLAK])
            ->with(['pengguna', 'pemenang', 'aturanMahjong'])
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

    private function pastikanAkses(?Admin $admin): void
    {
        abort_unless($admin === null || $admin->bolehAksesMenu('antrian-poin'), 403);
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
        $pemenang = $scan->pemenang ?? $scan->pengguna;
        $aturan = $scan->aturanMahjong;

        return [
            'id' => $scan->id,
            'status' => $scan->status,
            'kode_booking' => $scan->kode_booking,
            'aturan_main' => $scan->aturan_main,
            'aturan' => [
                'id' => $scan->id_aturanmahjong,
                'kode' => $aturan?->kode,
                'nama' => $aturan?->nama_aturan ?? $scan->aturan_main,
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
            'pemenang' => $this->namaPengguna($pemenang),
            'kode_pemenang' => $pemenang?->kode_user,
            'sumber_kemenangan' => $scan->sumber_kemenangan,
            'seat_wind' => $scan->seat_wind,
            'dikirim_at' => $scan->created_at?->toIso8601String(),
            'diproses_at' => $scan->confirmed_at?->toIso8601String(),
        ];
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
