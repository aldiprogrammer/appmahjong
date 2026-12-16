<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Models\Rank;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class LeaderboardController extends Controller
{
    /**
     * Jumlah baris klasemen yang ditampilkan per halaman.
     */
    private const PER_PAGE = 15;

    /**
     * Jumlah aturan main yang ditampilkan pada ringkasan distribusi.
     */
    private const BATAS_DISTRIBUSI = 6;

    public function index(Request $request): Response
    {
        $aturanMain = trim((string) $request->query('aturan_main', ''));
        $search = trim((string) $request->query('search', ''));

        $daftarAturanMain = $this->daftarAturanMain();
        $podium = $this->ambilPodium($aturanMain);
        $ringkasan = $this->ringkasan($aturanMain, $podium);
        $klasemen = $this->klasemen($aturanMain, $search);

        return Inertia::render('Leaderboard/Index', [
            'podium' => $podium,
            'klasemen' => $klasemen,
            'ringkasan' => $ringkasan,
            'distribusiAturan' => $this->distribusiAturan(),
            'filters' => [
                'aturan_main' => $aturanMain,
                'search' => $search,
            ],
            'daftarAturanMain' => $daftarAturanMain,
        ]);
    }

    /**
     * Daftar aturan main yang memiliki riwayat ranking.
     *
     * @return array<int, string>
     */
    private function daftarAturanMain(): array
    {
        return Rank::query()
            ->whereNotNull('aturan_main')
            ->where('aturan_main', '!=', '')
            ->select('aturan_main')
            ->distinct()
            ->orderBy('aturan_main')
            ->pluck('aturan_main')
            ->map(fn ($item): string => trim((string) $item))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Query dasar agregasi point per pengguna.
     */
    private function queryPeringkat(string $aturanMain): Builder
    {
        return Rank::query()
            ->when($aturanMain !== '', fn (Builder $query) => $query->where('aturan_main', $aturanMain))
            ->selectRaw('kode_user')
            ->selectRaw('COALESCE(SUM(point + 0), 0) as total_point')
            ->selectRaw('COALESCE(SUM(CASE WHEN point + 0 > 0 THEN 1 ELSE 0 END), 0) as total_kemenangan')
            ->selectRaw('MAX(created_at) as terakhir_main')
            ->groupBy('kode_user');
    }

    /**
     * Tiga pemain teratas berdasarkan aturan main yang dipilih.
     *
     * @return array<int, array<string, mixed>>
     */
    private function ambilPodium(string $aturanMain): array
    {
        $peringkat = $this->queryPeringkat($aturanMain)
            ->orderByDesc('total_point')
            ->orderBy('kode_user')
            ->limit(3)
            ->get();

        $penggunas = $this->penggunaUntuk($peringkat->pluck('kode_user')->all());

        return $peringkat
            ->values()
            ->map(fn ($item, int $index): array => $this->formatPeringkat($item, $index + 1, $penggunas))
            ->all();
    }

    /**
     * Klasemen lengkap dengan pencarian dan pagination.
     */
    private function klasemen(string $aturanMain, string $search): LengthAwarePaginator
    {
        $query = $this->queryPeringkat($aturanMain)
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->whereIn('kode_user', Pengguna::query()
                    ->select('kode_user')
                    ->where(function (Builder $query) use ($search) {
                        $query->where('nama_depan', 'like', "%{$search}%")
                            ->orWhere('nama_balakang', 'like', "%{$search}%")
                            ->orWhere('kode_user', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    }));
            })
            ->orderByDesc('total_point')
            ->orderBy('kode_user');

        $paginator = $query->paginate(self::PER_PAGE)->withQueryString();

        $penggunas = $this->penggunaUntuk(
            $paginator->getCollection()->pluck('kode_user')->all(),
        );

        $mulai = $paginator->firstItem() ?? 1;

        return $paginator->through(
            fn ($item, int $index): array => $this->formatPeringkat($item, $mulai + $index, $penggunas),
        );
    }

    /**
     * Ringkasan angka besar untuk kartu statistik.
     *
     * @param  array<int, array<string, mixed>>  $podium
     * @return array<string, int>
     */
    private function ringkasan(string $aturanMain, array $podium): array
    {
        $agregat = Rank::query()
            ->when($aturanMain !== '', fn (Builder $query) => $query->where('aturan_main', $aturanMain))
            ->selectRaw('COUNT(DISTINCT kode_user) as total_pemain')
            ->selectRaw('COALESCE(SUM(point + 0), 0) as total_point')
            ->selectRaw('COALESCE(SUM(CASE WHEN point + 0 > 0 THEN 1 ELSE 0 END), 0) as total_kemenangan')
            ->first();

        return [
            'total_pemain' => (int) ($agregat->total_pemain ?? 0),
            'total_point' => (int) ($agregat->total_point ?? 0),
            'total_kemenangan' => (int) ($agregat->total_kemenangan ?? 0),
            'point_tertinggi' => (int) ($podium[0]['point'] ?? 0),
            'pemain_teratas' => (string) ($podium[0]['nama'] ?? ''),
        ];
    }

    /**
     * Sebaran point dan pemain untuk tiap aturan main.
     *
     * @return array<int, array<string, mixed>>
     */
    private function distribusiAturan(): array
    {
        $distribusi = Rank::query()
            ->whereNotNull('aturan_main')
            ->where('aturan_main', '!=', '')
            ->selectRaw('aturan_main')
            ->selectRaw('COUNT(DISTINCT kode_user) as jumlah_pemain')
            ->selectRaw('COALESCE(SUM(point + 0), 0) as total_point')
            ->groupBy('aturan_main')
            ->orderByDesc('total_point')
            ->limit(self::BATAS_DISTRIBUSI)
            ->get();

        $tertinggi = max(1, (int) $distribusi->max('total_point'));

        return $distribusi
            ->map(fn ($item): array => [
                'aturan_main' => trim((string) $item->aturan_main) ?: 'Tanpa aturan',
                'jumlah_pemain' => (int) $item->jumlah_pemain,
                'total_point' => (int) $item->total_point,
                'persentase' => (int) round(((int) $item->total_point / $tertinggi) * 100),
            ])
            ->all();
    }

    /**
     * Ambil data pengguna untuk kumpulan kode user sekaligus.
     *
     * @param  array<int, string>  $kodeUsers
     * @return Collection<string, Pengguna>
     */
    private function penggunaUntuk(array $kodeUsers)
    {
        return Pengguna::query()
            ->whereIn('kode_user', $kodeUsers)
            ->get(['kode_user', 'nama_depan', 'nama_balakang', 'avatar', 'status'])
            ->keyBy('kode_user');
    }

    /**
     * Bentuk satu baris klasemen yang siap dipakai halaman React.
     *
     * @param  Collection<string, Pengguna>  $penggunas
     * @return array<string, mixed>
     */
    private function formatPeringkat($item, int $peringkat, $penggunas): array
    {
        $pengguna = $penggunas->get((string) $item->kode_user);
        $nama = trim((string) ($pengguna->nama_depan ?? '').' '.(string) ($pengguna->nama_balakang ?? ''));

        return [
            'peringkat' => $peringkat,
            'kode_user' => (string) $item->kode_user,
            'nama' => $nama !== '' ? $nama : 'Pemain',
            'avatar' => $pengguna->avatar ?? null,
            'status' => $pengguna->status ?? null,
            'point' => (int) $item->total_point,
            'total_kemenangan' => (int) $item->total_kemenangan,
            'terakhir_main' => $item->terakhir_main,
        ];
    }
}
