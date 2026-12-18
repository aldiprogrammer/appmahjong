<?php

namespace App\Services;

use App\Models\Pengguna;
use App\Models\TemanBermain;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TemanBermainService
{
    /**
     * Satu meja mahjong berisi empat orang, termasuk pemilik booking.
     */
    public const KAPASITAS_MEJA = 4;

    /**
     * Banyak teman yang boleh ditambahkan: kapasitas meja dikurangi pemilik.
     */
    public const BATAS_MAKSIMAL = self::KAPASITAS_MEJA - 1;

    public function __construct(
        private readonly BookingJadwalService $jadwalBooking,
    ) {}

    /**
     * @return Collection<int, TemanBermain>
     */
    public function daftar(Pengguna $pengguna): Collection
    {
        return TemanBermain::query()
            ->where('id_pengguna', (string) $pengguna->id)
            ->with('teman')
            ->oldest('id')
            ->get();
    }

    /**
     * Data siap dikirim sebagai prop Inertia.
     *
     * @return array<int, array{id: int, kode_user: string, nama: string, avatar: string|null}>
     */
    public function payload(?Pengguna $pengguna): array
    {
        if (! $pengguna) {
            return [];
        }

        return $this->daftar($pengguna)
            ->map(function (TemanBermain $teman): array {
                $penggunaTeman = $teman->teman;
                $nama = $penggunaTeman
                    ? trim(($penggunaTeman->nama_depan ?? '').' '.($penggunaTeman->nama_balakang ?? ''))
                    : '';

                return [
                    'id' => $teman->id,
                    'kode_user' => $teman->kode_user,
                    'nama' => $nama !== '' ? $nama : $teman->kode_user,
                    'avatar' => $penggunaTeman?->avatar,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Kode booking dari grup teman bermain yang bisa dipakai user tanpa
     * mengetik ulang. Kode yang masih aktif diprioritaskan; bila belum ada
     * yang aktif, kode terbaru tetap dikirim agar user tinggal menunggu jam
     * main tanpa mencari kodenya lagi.
     *
     * @return array{kode: string, valid: bool}|null
     */
    public function kodeBookingGrup(?Pengguna $pengguna): ?array
    {
        if (! $pengguna) {
            return null;
        }

        $idPengguna = (string) $pengguna->id;
        $daftarKode = TemanBermain::query()
            ->where(function ($query) use ($idPengguna): void {
                $query->where('id_pengguna', $idPengguna)
                    ->orWhere('id_teman', $idPengguna);
            })
            ->whereNotNull('kode_booking')
            ->where('kode_booking', '!=', '')
            ->orderByDesc('id')
            ->pluck('kode_booking')
            ->map(fn ($kode): string => trim((string) $kode))
            ->filter()
            ->unique()
            ->values();

        if ($daftarKode->isEmpty()) {
            return null;
        }

        foreach ($daftarKode as $kode) {
            if ($this->jadwalBooking->periksaKodeBooking($kode, 'scan point')['valid']) {
                return ['kode' => $kode, 'valid' => true];
            }
        }

        return ['kode' => $daftarKode->first(), 'valid' => false];
    }

    /**
     * Susunan meja yang dilihat semua anggota. Jika A menambahkan B, C, dan D
     * dengan satu kode booking, keempat perangkat menampilkan daftar yang sama.
     *
     * @return array<int, array{id: int|null, id_pengguna: string, kode_user: string, nama: string, avatar: string|null, points: int, kamu: bool, bisa_dihapus: bool}>
     */
    public function daftarMain(?Pengguna $pengguna): array
    {
        if (! $pengguna) {
            return [];
        }

        $idPengguna = (string) $pengguna->id;
        $relasi = TemanBermain::query()
            ->where(function ($query) use ($idPengguna): void {
                $query->where('id_pengguna', $idPengguna)
                    ->orWhere('id_teman', $idPengguna);
            })
            ->orderBy('id')
            ->get();

        $relasiGrup = $relasi->firstWhere('id_pengguna', $idPengguna) ?? $relasi->first();

        if (! $relasiGrup) {
            return [[
                'id' => null,
                'id_pengguna' => (string) $pengguna->id,
                'kode_user' => (string) $pengguna->kode_user,
                'nama' => $this->namaAnggota($pengguna),
                'avatar' => $pengguna->avatar,
                'points' => (int) ($pengguna->points ?? 0),
                'kamu' => true,
                'bisa_dihapus' => false,
            ]];
        }

        $kodeBookingGrup = trim((string) ($relasiGrup->kode_booking ?? ''));

        $anggotaRelasi = TemanBermain::query()
            ->where('id_pengguna', (string) $relasiGrup->id_pengguna)
            ->when(
                $kodeBookingGrup === '',
                fn ($query) => $query->where(fn ($sub) => $sub->whereNull('kode_booking')->orWhere('kode_booking', '')),
                fn ($query) => $query->where('kode_booking', $kodeBookingGrup),
            )
            ->with(['pengguna', 'teman'])
            ->orderBy('id')
            ->get();

        $daftarId = collect([(string) $relasiGrup->id_pengguna])
            ->merge($anggotaRelasi->pluck('id_teman')->map(fn ($id): string => (string) $id))
            ->unique()
            ->values();

        $modelAnggota = Pengguna::query()
            ->whereIn('id', $daftarId->all())
            ->get()
            ->keyBy(fn (Pengguna $item): string => (string) $item->id);

        $pemilikGrup = (string) $relasiGrup->id_pengguna;

        return $daftarId
            ->map(function (string $id) use ($modelAnggota, $idPengguna, $pemilikGrup, $anggotaRelasi): array {
                $model = $modelAnggota->get($id);
                $relasiTeman = $pemilikGrup === $idPengguna
                    ? $anggotaRelasi->firstWhere('id_teman', $id)
                    : null;

                return [
                    'id' => $relasiTeman ? (int) $relasiTeman->id : null,
                    'id_pengguna' => $id,
                    'kode_user' => (string) ($model?->kode_user ?? ''),
                    'nama' => $this->namaAnggota($model, $id),
                    'avatar' => $model?->avatar,
                    'points' => (int) ($model?->points ?? 0),
                    'kamu' => $id === $idPengguna,
                    'bisa_dihapus' => $relasiTeman !== null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * ID pengguna yang boleh dipilih sebagai pemenang atau pembuang ubin.
     *
     * @return array<int, string>
     */
    public function idAnggotaMeja(?Pengguna $pengguna): array
    {
        return collect($this->daftarMain($pengguna))
            ->pluck('id_pengguna')
            ->filter(fn ($id): bool => $id !== null && $id !== '')
            ->map(fn ($id): string => (string) $id)
            ->values()
            ->all();
    }

    /**
     * Tambah teman dari kode pengguna manual maupun hasil pindaian QR.
     * Kode QR berisi kode pengguna mentah, tetapi URL yang menyisipkan kode
     * juga diterima agar QR lama tetap bisa dipakai.
     *
     * @return array{ok: bool, message: string, teman: TemanBermain|null}
     */
    public function tambah(Pengguna $pengguna, string $kodeUser, string $kodeBooking): array
    {
        $kode = $this->normalisasiKode($kodeUser);

        if ($kode === '') {
            return $this->gagal('Kode pengguna wajib diisi.');
        }

        $calonTeman = Pengguna::query()->where('kode_user', $kode)->first();

        if (! $calonTeman) {
            return $this->gagal('Kode pengguna tidak ditemukan. Pastikan kode diambil dari menu Profil temanmu.');
        }

        if ((string) $calonTeman->id === (string) $pengguna->id) {
            return $this->gagal('Kamu tidak bisa menambahkan dirimu sendiri sebagai teman bermain.');
        }

        $kodeBooking = strtoupper(trim($kodeBooking));
        $kodeBooking = $kodeBooking !== '' ? $kodeBooking : null;

        return DB::transaction(function () use ($pengguna, $calonTeman, $kodeBooking): array {
            // Kunci baris pemilik agar dua permintaan bersamaan tidak bisa
            // melewati pemeriksaan kuota yang sama.
            Pengguna::query()->whereKey($pengguna->id)->lockForUpdate()->firstOrFail();

            $sudahAda = TemanBermain::query()
                ->where('id_pengguna', (string) $pengguna->id)
                ->where('id_teman', (string) $calonTeman->id)
                ->first();

            if ($sudahAda !== null) {
                // Teman yang sama boleh ditambahkan lagi untuk booking baru;
                // kode booking grupnya diperbarui agar dia tidak perlu
                // mengetik kode baru saat scan.
                if ((string) $sudahAda->kode_booking !== (string) $kodeBooking) {
                    $sudahAda->update([
                        'kode_booking' => $kodeBooking,
                        'kode_user' => $calonTeman->kode_user,
                    ]);

                    return [
                        'ok' => true,
                        'message' => 'Kode booking teman bermain diperbarui.',
                        'teman' => $sudahAda,
                    ];
                }

                return $this->gagal('Teman ini sudah ditambahkan.');
            }

            $jumlah = TemanBermain::query()
                ->where('id_pengguna', (string) $pengguna->id)
                ->count();

            if ($jumlah >= self::BATAS_MAKSIMAL) {
                return $this->gagal('Meja sudah penuh: kamu dan '.self::BATAS_MAKSIMAL.' teman ('.self::KAPASITAS_MEJA.' orang). Hapus salah satu teman dulu sebelum menambah yang baru.');
            }

            $teman = TemanBermain::query()->create([
                'id_pengguna' => (string) $pengguna->id,
                'id_teman' => (string) $calonTeman->id,
                'kode_user' => $calonTeman->kode_user,
                'kode_booking' => $kodeBooking,
            ]);

            return [
                'ok' => true,
                'message' => 'Teman bermain berhasil ditambahkan.',
                'teman' => $teman,
            ];
        });
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function hapus(Pengguna $pengguna, TemanBermain $teman): array
    {
        if ((string) $teman->id_pengguna !== (string) $pengguna->id) {
            return ['ok' => false, 'message' => 'Teman bermain tidak ditemukan.'];
        }

        $teman->delete();

        return ['ok' => true, 'message' => 'Teman bermain dihapus.'];
    }

    private function namaAnggota(?Pengguna $pengguna, ?string $id = null): string
    {
        if (! $pengguna) {
            return (string) $id;
        }

        $nama = trim(($pengguna->nama_depan ?? '').' '.($pengguna->nama_balakang ?? ''));

        return $nama !== '' ? $nama : (string) $pengguna->kode_user;
    }

    /**
     * @return array{ok: false, message: string, teman: null}
     */
    private function gagal(string $message): array
    {
        return ['ok' => false, 'message' => $message, 'teman' => null];
    }

    private function normalisasiKode(string $nilai): string
    {
        $nilai = trim($nilai);

        if ($nilai === '') {
            return '';
        }

        if (filter_var($nilai, FILTER_VALIDATE_URL)) {
            $parameter = [];
            $query = parse_url($nilai, PHP_URL_QUERY);

            if (is_string($query)) {
                parse_str($query, $parameter);
            }

            foreach (['kode_user', 'kode', 'user'] as $kunci) {
                if (isset($parameter[$kunci]) && is_string($parameter[$kunci])) {
                    return strtoupper(trim($parameter[$kunci]));
                }
            }
        }

        if (preg_match('/PG-[A-Z0-9]+/i', $nilai, $cocok) === 1) {
            return strtoupper($cocok[0]);
        }

        return strtoupper($nilai);
    }
}
