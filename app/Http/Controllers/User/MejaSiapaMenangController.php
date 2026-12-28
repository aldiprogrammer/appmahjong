<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Aturanmahjong;
use App\Models\Booking;
use App\Models\MahjongScan;
use App\Models\Meja;
use App\Models\MejaPemain;
use App\Models\MejaSesi;
use App\Models\PengaturanAi;
use App\Models\Pengguna;
use App\Services\AturanFaanService;
use App\Services\GeminiMahjongDetector;
use App\Services\MahjongCombinationService;
use App\Services\MejaSesiService;
use App\Services\OpenAiMahjongDetector;
use App\Services\PembayaranPointService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MejaSiapaMenangController extends Controller
{
    /**
     * Arah kursi meja ke angin duduk: 0 Utara, 1 Barat, 2 Timur, 3 Selatan.
     *
     * @var array<int, string>
     */
    private const ANGIN_KURSI = [
        0 => 'z4',
        1 => 'z3',
        2 => 'z1',
        3 => 'z2',
    ];

    public function __construct(
        private readonly MahjongCombinationService $kombinasi,
        private readonly AturanFaanService $aturanFaan,
        private readonly GeminiMahjongDetector $gemini,
        private readonly OpenAiMahjongDetector $openAi,
        private readonly MejaSesiService $sesiMeja,
        private readonly PembayaranPointService $pembayaran,
    ) {}

    /**
     * Deteksi ubin dari foto tangan pemenang. Tidak menyimpan foto ke storage.
     */
    public function foto(Request $request, Meja $meja): JsonResponse
    {
        $request->validate([
            'foto' => ['required', 'file', 'image', 'max:10240'],
        ], [
            'foto.required' => 'Pilih foto ubin terlebih dahulu.',
            'foto.file' => 'Foto ubin tidak valid.',
            'foto.image' => 'File harus berupa gambar JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 10 MB.',
        ]);

        @set_time_limit(0);

        $berkas = $request->file('foto');
        $deteksi = $this->deteksiKartu((string) $berkas->getRealPath());

        return response()->json([
            'tiles' => array_values($deteksi['tiles']),
            'pesan' => $deteksi['pesan'],
        ]);
    }

    /**
     * Hitung faan tangan pemenang. Tanpa parameter "concealed", endpoint
     * memeriksa apakah pilihan Concealed/Exposed mengubah skor terlebih dulu.
     */
    public function hitung(Request $request, Meja $meja): JsonResponse
    {
        $validated = $this->validasiTangan($request);
        $validated['round_wind'] = $validated['round_wind'] ?? ($meja->round_wind ?: 'z1');

        $pemain = $this->pemainUntukKursi($meja, (int) $validated['kursi']);
        $aturan = $this->aturanTerkonfigurasi($meja);

        $this->kombinasi->gunakanAturan($aturan);

        $mode = $this->aturanFaan->modePenilaian($aturan);
        $tiles = $this->kombinasi->normalisasi($validated['tiles']);
        $adaBunga = collect($tiles)->contains(fn (string $tile): bool => $tile[0] === 'f');

        $concealedDikirim = $request->exists('concealed') && ($validated['concealed'] ?? null) !== null;

        if (! $concealedDikirim) {
            return $this->bandingkanBukaan($tiles, $mode, $this->opsiHitung($validated, $adaBunga));
        }

        return response()->json(
            $this->lengkapiPembayaran(
                $meja,
                $aturan,
                $validated,
                $this->analisaTangan($pemain, $aturan, $validated, (bool) $validated['concealed']),
            ),
        );
    }

    /**
     * Simpan hand selesai dari halaman meja ke sesi meja berjalan.
     */
    public function simpan(Request $request, Meja $meja): JsonResponse
    {
        $validated = $this->validasiTangan($request, true);
        $validated['round_wind'] = $validated['round_wind'] ?? ($meja->round_wind ?: 'z1');

        $pemain = $this->pemainUntukKursi($meja, (int) $validated['kursi']);
        $aturan = $this->aturanTerkonfigurasi($meja);

        $hasil = $this->lengkapiPembayaran(
            $meja,
            $aturan,
            $validated,
            $this->analisaTangan($pemain, $aturan, $validated, (bool) $validated['concealed']),
        );

        if (! $hasil['is_winning_hand']) {
            throw ValidationException::withMessages([
                'tiles' => (string) ($hasil['message'] ?: 'Susunan belum membentuk winning hand.'),
            ]);
        }

        $dataScan = $this->dataScanPersetujuan($request, $meja, $pemain, $aturan, $validated, $hasil);
        $hand = $this->sesiMeja->simpanHand(
            $meja,
            $pemain,
            $aturan,
            $hasil,
            (bool) $validated['concealed'],
            $dataScan,
        );
        $hand->load('mahjongScan');
        $sesi = MejaSesi::query()->with('hands')->findOrFail($hand->meja_sesi_id);
        $scan = $hand->mahjongScan;

        $pemenangTamu = $pemain->pengguna_id === null;

        return response()->json([
            'hand' => $this->sesiMeja->payloadHand($hand),
            'sesi' => $this->sesiMeja->payload($sesi),
            'persetujuan' => [
                'dibuat' => $scan !== null,
                'id_scan' => $scan?->id,
                'status' => $scan?->status,
                'pesan' => $scan === null
                    ? 'Hand tersimpan, tetapi point tidak dapat diajukan ke antrian persetujuan admin.'
                    : ($pemenangTamu
                        ? 'Kemenangan tamu masuk antrian persetujuan admin. Tamu tidak memiliki akun sehingga point tidak menambah saldo pemain.'
                        : 'Point masuk antrian persetujuan admin. Point belum ditambahkan sebelum disetujui.'),
            ],
            'message' => 'Hand berhasil disimpan ke riwayat meja.',
            'pembayaran' => $hasil['pembayaran'] ?? null,
            'pembayaran_total' => $hasil['pembayaran_total'] ?? null,
            'pembayaran_rincian' => $hasil['pembayaran_rincian'] ?? null,
            'sumber_kemenangan' => $hasil['sumber_kemenangan'] ?? 'tarik_sendiri',
            'id_pembuang' => $hasil['id_pembuang'] ?? null,
            'pembuang_tamu' => (bool) ($hasil['pembuang_tamu'] ?? false),
            'kursi_pembuang' => $hasil['kursi_pembuang'] ?? null,
            'kondisi_khusus' => $hasil['kondisi_khusus'] ?? null,
            'joker_kind' => $hasil['joker_kind'] ?? 'none',
        ]);
    }

    /**
     * Hitung pratinjau pembayaran point memakai aturan pembayaran aktif, sama
     * seperti halaman Point/Hasil. Nilai dasar tetap point hasil analisa.
     *
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>  $hasil
     * @return array<string, mixed>
     */
    private function lengkapiPembayaran(Meja $meja, Aturanmahjong $aturan, array $validated, array $hasil): array
    {
        $selfDraw = $this->kondisiKhusus($validated)['self_draw'];
        $pembuangTamu = ! $selfDraw && (bool) ($validated['pembuang_tamu'] ?? false);
        $idPembuang = $selfDraw || $pembuangTamu || ! isset($validated['id_pembuang'])
            ? null
            : (string) $validated['id_pembuang'];
        $kursiPembuang = null;

        if ($pembuangTamu && $this->aturanFaan->modePenilaian($aturan) !== MahjongCombinationService::MODE_PB_ORAMA) {
            throw ValidationException::withMessages([
                'id_pembuang' => 'Pemain tamu belum memiliki akun. Pilih member terdaftar sebagai pembuang.',
            ]);
        }

        if (! $selfDraw && ! $pembuangTamu) {
            if ($idPembuang === null || $idPembuang === '') {
                throw ValidationException::withMessages([
                    'id_pembuang' => 'Pilih pemain yang membuang ubin terlebih dahulu.',
                ]);
            }

            $pembuang = MejaPemain::query()
                ->where('meja_id', $meja->id)
                ->where('pengguna_id', $idPembuang)
                ->first();

            if (! $pembuang) {
                throw ValidationException::withMessages([
                    'id_pembuang' => 'Pemain yang membuang harus member terdaftar di meja ini.',
                ]);
            }

            $pemenang = MejaPemain::query()
                ->where('meja_id', $meja->id)
                ->where('kursi', (int) $validated['kursi'])
                ->first();

            if ($pemenang !== null && $pemenang->pengguna_id !== null
                && (string) $pemenang->pengguna_id === $idPembuang) {
                throw ValidationException::withMessages([
                    'id_pembuang' => 'Pemain yang membuang tidak boleh sama dengan pemenang.',
                ]);
            }

            $kursiPembuang = (int) $pembuang->kursi;
        } elseif ($pembuangTamu) {
            $kursiPembuang = isset($validated['kursi_pembuang'])
                ? (int) $validated['kursi_pembuang']
                : $this->kursiPembuangTamu($meja, (int) $validated['kursi']);

            if ($kursiPembuang === null) {
                throw ValidationException::withMessages([
                    'kursi_pembuang' => 'Pilih pemain yang membuang ubin terlebih dahulu.',
                ]);
            }

            if ($kursiPembuang === (int) $validated['kursi']) {
                throw ValidationException::withMessages([
                    'kursi_pembuang' => 'Pemain yang membuang tidak boleh sama dengan pemenang.',
                ]);
            }

            $pemainPembuang = MejaPemain::query()
                ->where('meja_id', $meja->id)
                ->where('kursi', $kursiPembuang)
                ->first();

            if (! $pemainPembuang) {
                throw ValidationException::withMessages([
                    'kursi_pembuang' => 'Pemain yang membuang tidak ditemukan di meja ini.',
                ]);
            }
        }

        $anggota = MejaPemain::query()
            ->where('meja_id', $meja->id)
            ->whereNotNull('pengguna_id')
            ->pluck('pengguna_id')
            ->map(fn (mixed $id): string => (string) $id)
            ->unique()
            ->values()
            ->all();

        $scan = new MahjongScan([
            'points' => (int) ($hasil['points'] ?? 0),
            'is_winning_hand' => (bool) ($hasil['is_winning_hand'] ?? false),
            'sumber_kemenangan' => $selfDraw ? 'tarik_sendiri' : 'makan_buangan',
            'id_pembuang' => $idPembuang,
        ]);

        $pratinjau = $this->pembayaran->pratinjau($scan, $aturan, $anggota);

        $hasil['pembayaran'] = $pratinjau;
        $hasil['pembayaran_total'] = $pratinjau['total'] ?? null;
        $hasil['pembayaran_jenis'] = $pratinjau['jenis'] ?? null;
        $hasil['pembayaran_rincian'] = $pratinjau;
        $hasil['sumber_kemenangan'] = $selfDraw ? 'tarik_sendiri' : 'makan_buangan';
        $hasil['id_pembuang'] = $idPembuang;
        $hasil['pembuang_tamu'] = $pembuangTamu;
        $hasil['kursi_pembuang'] = $selfDraw ? null : $kursiPembuang;

        return $hasil;
    }

    /**
     * Kursi pembuang tamu bila tidak dikirim eksplisit: satu-satunya tamu
     * selain pemenang di meja.
     */
    private function kursiPembuangTamu(Meja $meja, int $kursiPemenang): ?int
    {
        $kandidat = MejaPemain::query()
            ->where('meja_id', $meja->id)
            ->whereNull('pengguna_id')
            ->where('kursi', '!=', $kursiPemenang)
            ->pluck('kursi');

        return $kandidat->count() === 1 ? (int) $kandidat->first() : null;
    }

    /**
     * Selesaikan sesi main: akhiri sesi aktif (riwayat hand tetap tersimpan di
     * database tetapi tidak lagi ditampilkan) dan kosongkan susunan meja.
     */
    public function kosongkanSesi(Request $request, Meja $meja): JsonResponse|RedirectResponse
    {
        DB::transaction(function () use ($meja): void {
            $this->sesiMeja->kosongkan($meja);
            MejaPemain::query()->where('meja_id', $meja->id)->delete();
            $meja->update(['dealer_kursi' => null, 'round_wind' => 'z1']);
        });

        $pesan = 'Sesi main selesai. Riwayat hand disembunyikan dan susunan meja dikosongkan.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $pesan,
                'sesi' => null,
            ]);
        }

        return back()->with('success', $pesan);
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiTangan(Request $request, bool $wajibConcealed = false): array
    {
        $kodeKartu = array_merge(
            array_column($this->kombinasi->daftarKartu(), 'code'),
            ['j'],
        );

        $validated = $request->validate([
            'kursi' => ['required', 'integer', 'between:0,3'],
            'round_wind' => ['nullable', 'string', Rule::in(['z1', 'z2', 'z3', 'z4'])],
            'tiles' => ['required', 'array', 'min:1'],
            'tiles.*' => ['string', Rule::in($kodeKartu)],
            'concealed' => $wajibConcealed ? ['required', 'boolean'] : ['nullable', 'boolean'],
            'self_draw' => ['nullable', 'boolean'],
            'id_pembuang' => ['nullable', 'integer', Rule::exists('penggunas', 'id')],
            'pembuang_tamu' => ['nullable', 'boolean'],
            'kursi_pembuang' => ['nullable', 'integer', 'between:0,3'],
            'winning_tile' => ['nullable', 'string', Rule::in($kodeKartu)],
            'three_concealed_pungs' => ['nullable', 'boolean'],
            'single_wait' => ['nullable', 'boolean'],
            'fully_exposed' => ['nullable', 'boolean'],
            'last_tile' => ['nullable', 'boolean'],
            'robbing_kong' => ['nullable', 'boolean'],
            'kong_replacement' => ['nullable', 'boolean'],
            'double_kong' => ['nullable', 'boolean'],
            'bonus_replacement' => ['nullable', 'boolean'],
            'heavenly' => ['nullable', 'boolean'],
            'earthly' => ['nullable', 'boolean'],
            'blessing' => ['nullable', 'boolean'],
            'joker_kind' => ['nullable', 'string', Rule::in($this->pilihanJokerKind())],
        ], [
            'kursi.required' => 'Pilih pemain yang menang terlebih dahulu.',
            'kursi.between' => 'Posisi kursi pemenang tidak valid.',
            'round_wind.in' => 'Angin putaran meja tidak dikenal.',
            'tiles.required' => 'Susun ubin tangan pemenang terlebih dahulu.',
            'tiles.min' => 'Susun ubin tangan pemenang terlebih dahulu.',
            'tiles.*.in' => 'Ada ubin yang tidak dikenali.',
            'concealed.required' => 'Tentukan status bukaan tangan terlebih dahulu.',
            'concealed.boolean' => 'Status bukaan tangan tidak valid.',
            'joker_kind.in' => 'Jenis joker tidak dikenal.',
        ]);

        if ((bool) ($validated['three_concealed_pungs'] ?? false)) {
            $jumlahPong = $this->kombinasi->jumlahPongTersusun($validated['tiles']);

            if ($jumlahPong < 3) {
                throw ValidationException::withMessages([
                    'three_concealed_pungs' => "Kondisi 3 Pong Tertutup membutuhkan minimal 3 pong pada susunan ubin. Saat ini baru {$jumlahPong} pong.",
                ]);
            }
        }

        return $validated;
    }

    private function pemainUntukKursi(Meja $meja, int $kursi): MejaPemain
    {
        $pemain = MejaPemain::query()
            ->where('meja_id', $meja->id)
            ->where('kursi', $kursi)
            ->first();

        if (! $pemain) {
            throw ValidationException::withMessages([
                'kursi' => 'Pemain di kursi tersebut tidak ditemukan di meja ini.',
            ]);
        }

        return $pemain;
    }

    private function aturanTerkonfigurasi(Meja $meja): Aturanmahjong
    {
        $aturan = $this->aturanUntukMeja($meja);

        if (! $aturan || ! $this->aturanFaan->terkonfigurasi($aturan)) {
            throw ValidationException::withMessages([
                'aturan' => 'Aturan main belum dikonfigurasi. Aktifkan satu aturan mahjong dan lengkapi aturan dasar faan serta faan hand di admin.',
            ]);
        }

        return $aturan;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function opsiHitung(array $validated, bool $adaBunga): array
    {
        return [
            'seat_wind' => self::ANGIN_KURSI[(int) $validated['kursi']],
            'round_wind' => $validated['round_wind'] ?? 'z1',
            'no_flowers' => ! $adaBunga,
            'winning_tile' => $validated['winning_tile'] ?? null,
            'joker_kind' => $this->jokerKind($validated),
            ...$this->kondisiKhusus($validated),
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function jokerKind(array $validated): string
    {
        $jk = $validated['joker_kind'] ?? null;

        return is_string($jk) && trim($jk) !== '' ? trim($jk) : 'none';
    }

    /** @return array<int, string> */
    private function pilihanJokerKind(): array
    {
        $tiles = ['none', 'fl-set', 'se-set'];

        foreach (['w', 't', 'b'] as $suit) {
            for ($nomor = 1; $nomor <= 9; $nomor++) {
                $tiles[] = $suit.$nomor;
            }
        }

        for ($nomor = 1; $nomor <= 7; $nomor++) {
            $tiles[] = 'z'.$nomor;
        }

        for ($nomor = 1; $nomor <= 8; $nomor++) {
            $tiles[] = 'f'.$nomor;
        }

        return $tiles;
    }

    /**
     * Normalisasi kondisi menang (kejadian spesial) agar sama dengan
     * MahjongCombinationService::normalisasiOpsiHk: kong dobel meniadakan
     * ganti kong, kejadian putaran pertama saling eksklusif, dan cara menang
     * mengikuti kondisi yang dipilih.
     *
     * @param  array<string, mixed>  $validated
     * @return array{self_draw: bool, three_concealed_pungs: bool, single_wait: bool, fully_exposed: bool, last_tile: bool, robbing_kong: bool, kong_replacement: bool, double_kong: bool, bonus_replacement: bool, heavenly: bool, earthly: bool, blessing: bool}
     */
    private function kondisiKhusus(array $validated): array
    {
        $doubleKong = (bool) ($validated['double_kong'] ?? false);
        $bonusReplacement = (bool) ($validated['bonus_replacement'] ?? false);
        $kongReplacement = (bool) ($validated['kong_replacement'] ?? false);
        $heavenly = (bool) ($validated['heavenly'] ?? false);
        $earthly = (bool) ($validated['earthly'] ?? false);
        $blessing = (bool) ($validated['blessing'] ?? false);

        if ($doubleKong) {
            $kongReplacement = false;
        }

        if ($heavenly || $earthly || $blessing) {
            $kongReplacement = false;
            $doubleKong = false;
            $bonusReplacement = false;
            $earthly = $earthly && ! $blessing;
            $heavenly = $heavenly && ! $earthly && ! $blessing;
        }

        $selfDraw = (bool) ($validated['self_draw'] ?? true)
            || $kongReplacement
            || $doubleKong
            || $bonusReplacement
            || $heavenly
            || $earthly;

        if ($blessing) {
            $selfDraw = false;
        }

        return [
            'self_draw' => $selfDraw,
            'three_concealed_pungs' => (bool) ($validated['three_concealed_pungs'] ?? false),
            'single_wait' => (bool) ($validated['single_wait'] ?? false),
            'fully_exposed' => (bool) ($validated['fully_exposed'] ?? false),
            'last_tile' => (bool) ($validated['last_tile'] ?? false),
            'robbing_kong' => (bool) ($validated['robbing_kong'] ?? false),
            'kong_replacement' => $kongReplacement,
            'double_kong' => $doubleKong,
            'bonus_replacement' => $bonusReplacement,
            'heavenly' => $heavenly,
            'earthly' => $earthly,
            'blessing' => $blessing,
        ];
    }

    /**
     * Susun data scan persetujuan poin dari hand meja yang baru disimpan.
     * Pemenang tamu (tanpa akun) tetap masuk antrian dengan penanda tamu.
     *
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>  $hasil
     * @return array<string, mixed>
     */
    private function dataScanPersetujuan(
        Request $request,
        Meja $meja,
        MejaPemain $pemain,
        Aturanmahjong $aturan,
        array $validated,
        array $hasil,
    ): array {
        $pemenang = $pemain->pengguna_id !== null
            ? Pengguna::query()->find((string) $pemain->pengguna_id)
            : null;
        $pemenangTamu = $pemain->pengguna_id === null || $pemenang === null;

        $idSesi = $request->session()->get('pengguna_id');
        $pemilik = ($idSesi !== null ? Pengguna::query()->find((string) $idSesi) : null) ?? $pemenang;
        $kondisi = $this->kondisiKhusus($validated);
        $selfDraw = $kondisi['self_draw'];
        $idPembuang = $selfDraw || ! isset($validated['id_pembuang'])
            ? null
            : (string) $validated['id_pembuang'];
        $tiles = array_values(array_map(strval(...), (array) ($hasil['tiles'] ?? $validated['tiles'])));
        $adaBunga = collect($tiles)->contains(fn (string $tile): bool => str_starts_with($tile, 'f'));
        $namaPemenang = trim((string) $pemain->nama);
        $jokerKind = $this->jokerKind($validated);

        return [
            'id_pengguna' => $pemilik !== null ? (string) $pemilik->id : '',
            'id_pemenang' => $pemenangTamu ? null : (string) $pemenang->id,
            'tipe_pemenang' => $pemenangTamu ? MejaPemain::TIPE_TAMU : MejaPemain::TIPE_MEMBER,
            'nama_pemenang' => $namaPemenang !== '' ? $namaPemenang : ($pemenangTamu ? 'Tamu' : null),
            'sumber_kemenangan' => $selfDraw ? 'tarik_sendiri' : 'makan_buangan',
            'id_pembuang' => $idPembuang,
            'kode_booking' => $this->kodeBookingAktif($meja),
            'id_aturanmahjong' => $aturan->id,
            'aturan_main' => (string) ($aturan->nama_aturan ?: $aturan->kode),
            'tiles' => $tiles,
            'combinations' => $hasil['combinations'] ?? [],
            'unmatched' => $hasil['unmatched'] ?? [],
            'message' => (string) ($hasil['message'] ?? ''),
            'is_winning_hand' => true,
            'points' => (int) ($hasil['points'] ?? 0),
            'scoring_mode' => (string) ($hasil['scoring_mode'] ?? $hasil['mode'] ?? $this->aturanFaan->modePenilaian($aturan)),
            'faan' => (int) ($hasil['faan'] ?? 0),
            'faan_details' => $hasil['faan_details'] ?? [],
            'seat_wind' => self::ANGIN_KURSI[(int) $validated['kursi']],
            'round_wind' => $validated['round_wind'] ?? 'z1',
            'is_self_draw' => $selfDraw,
            'is_concealed' => (bool) $validated['concealed'],
            'is_three_concealed_pungs' => $kondisi['three_concealed_pungs'],
            'is_single_wait' => $kondisi['single_wait'],
            'is_fully_exposed' => $kondisi['fully_exposed'],
            'is_using_joker' => $jokerKind !== 'none',
            'winning_tile' => $validated['winning_tile'] ?? null,
            'is_no_flowers' => ! $adaBunga,
            'is_last_tile' => $kondisi['last_tile'],
            'is_robbing_kong' => $kondisi['robbing_kong'],
            'is_kong_replacement' => $kondisi['kong_replacement'],
            'is_double_kong' => $kondisi['double_kong'],
            'is_bonus_replacement' => $kondisi['bonus_replacement'],
            'is_heavenly' => $kondisi['heavenly'],
            'is_earthly' => $kondisi['earthly'],
            'is_blessing' => $kondisi['blessing'],
            'joker_count' => 0,
            'joker_kind' => $jokerKind,
            'status' => MahjongScan::STATUS_MENUNGGU,
            'dihitung_at' => now(),
        ];
    }

    /**
     * Kode booking yang sedang berjalan di meja ini pada jam sekarang, bila ada.
     */
    private function kodeBookingAktif(Meja $meja): ?string
    {
        $sekarang = Carbon::now();
        $hariIni = $sekarang->toDateString();
        $jamSekarang = $sekarang->format('H:i');

        $booking = Booking::query()
            ->whereIn('id_meja', array_values(array_unique([(string) $meja->kode_meja, (string) $meja->id])))
            ->where('status_hapus', '!=', '1')
            ->where('status_booking', '!=', '400')
            ->where('tgl_main', $hariIni)
            ->orderBy('jam_mulai')
            ->get(['kode_booking', 'jam_mulai', 'jam_selesai'])
            ->first(function (Booking $item) use ($jamSekarang): bool {
                $jamMulai = substr((string) $item->jam_mulai, 0, 5);
                $jamSelesai = substr((string) $item->jam_selesai, 0, 5);

                return trim((string) $item->kode_booking) !== ''
                    && $jamMulai <= $jamSekarang
                    && $jamSekarang < $jamSelesai;
            });

        return $booking ? trim((string) $booking->kode_booking) : null;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function analisaTangan(MejaPemain $pemain, Aturanmahjong $aturan, array $validated, bool $concealed): array
    {
        $this->kombinasi->gunakanAturan($aturan);

        $mode = $this->aturanFaan->modePenilaian($aturan);
        $tiles = $this->kombinasi->normalisasi($validated['tiles']);
        $adaBunga = collect($tiles)->contains(fn (string $tile): bool => $tile[0] === 'f');

        $hasil = $this->kombinasi->analisa($tiles, $mode, [
            ...$this->opsiHitung($validated, $adaBunga),
            'concealed' => $concealed,
        ]);

        return [
            'nama_pemenang' => $pemain->nama,
            'kursi' => (int) $pemain->kursi,
            'nama_aturan' => (string) ($aturan->nama_aturan ?: $aturan->kode),
            'mode' => $mode,
            'concealed' => $concealed,
            'tiles' => $hasil['tiles'] ?? $tiles,
            'is_winning_hand' => (bool) ($hasil['is_winning_hand'] ?? false),
            'faan' => (int) ($hasil['faan'] ?? 0),
            'points' => (int) ($hasil['points'] ?? 0),
            'poin_orama' => $hasil['poin_orama'] ?? null,
            'konversi' => $hasil['konversi'] ?? null,
            'scoring_mode' => (string) ($hasil['scoring_mode'] ?? $mode),
            'faan_details' => $hasil['faan_details'] ?? [],
            'combinations' => $hasil['combinations'] ?? [],
            'unmatched' => $hasil['unmatched'] ?? [],
            'message' => (string) ($hasil['message'] ?? ''),
            'nilai_maksimal' => $hasil['nilai_maksimal'] ?? null,
            'maksimal_tercapai' => (bool) ($hasil['maksimal_tercapai'] ?? false),
            'kondisi_khusus' => $this->kondisiKhusus($validated),
            'joker_kind' => $this->jokerKind($validated),
        ];
    }

    /**
     * @param  array<int, string>  $tiles
     * @param  array<string, mixed>  $opsi
     */
    private function bandingkanBukaan(array $tiles, string $mode, array $opsi): JsonResponse
    {
        $tertutupDasar = $this->kombinasi->analisa($tiles, $mode, [...$opsi, 'concealed' => true]);
        $terbukaDasar = $this->kombinasi->analisa($tiles, $mode, [...$opsi, 'concealed' => false]);

        if (! $tertutupDasar['is_winning_hand'] && ! $terbukaDasar['is_winning_hand']) {
            return response()->json([
                'perlu_ditanya' => false,
                'paksa_tertutup' => false,
                'alasan' => 'belum_valid',
                'bantuan' => (string) ($tertutupDasar['message'] ?? 'Susunan belum membentuk winning hand.'),
            ]);
        }

        if ($this->kombinasi->selaluTertutup($tiles)) {
            return response()->json([
                'perlu_ditanya' => false,
                'paksa_tertutup' => true,
                'alasan' => 'selalu_tertutup',
                'bantuan' => 'Tujuh Pasang / Thirteen Orphans selalu semua di tangan.',
            ]);
        }

        $perluDitanya = false;

        foreach ($this->kandidatUbinMenang($tiles) as $ubin) {
            $opsiDenganUbin = [...$opsi, 'winning_tile' => $ubin];
            $tertutup = $this->kombinasi->analisa($tiles, $mode, [...$opsiDenganUbin, 'concealed' => true]);
            $terbuka = $this->kombinasi->analisa($tiles, $mode, [...$opsiDenganUbin, 'concealed' => false]);

            if ($this->tandaTanganSkor($tertutup) !== $this->tandaTanganSkor($terbuka)) {
                $perluDitanya = true;

                break;
            }
        }

        return response()->json([
            'perlu_ditanya' => $perluDitanya,
            'paksa_tertutup' => false,
            'alasan' => $perluDitanya ? 'berbeda' : 'sama',
            'bantuan' => $perluDitanya
                ? 'Foto dan susunan tidak bisa membedakan, dan jawabannya mengubah skor.'
                : 'Skornya sama. Kalau Concealed, langsung lanjut saja.',
        ]);
    }

    /**
     * Aturan meja yang dipilih pengguna, atau aturan aktif default bila belum
     * dipilih/tidak lagi aktif.
     */
    private function aturanUntukMeja(Meja $meja): ?Aturanmahjong
    {
        $nilai = trim((string) ($meja->aturan_main_terpilih ?? ''));

        if ($nilai !== '') {
            $aturan = Aturanmahjong::query()
                ->with([
                    'aturanDasarFaans',
                    'faanHands.kategoriFaan',
                ])
                ->where('is_active', true)
                ->where(function ($query) use ($nilai): void {
                    $query->where('nama_aturan', $nilai)
                        ->orWhere('kode', $nilai);
                })
                ->first();

            if ($aturan) {
                return $aturan;
            }
        }

        return $this->aturanFaan->aturanAktif();
    }

    /**
     * @param  array<int, string>  $tiles
     * @return array<int, string|null>
     */
    private function kandidatUbinMenang(array $tiles): array
    {
        $kandidat = [null];

        foreach ($tiles as $tile) {
            if (! is_string($tile) || $tile === '' || $tile[0] === 'f' || in_array($tile, $kandidat, true)) {
                continue;
            }

            $kandidat[] = $tile;
        }

        return $kandidat;
    }

    /**
     * @param  array<string, mixed>  $analisa
     */
    private function tandaTanganSkor(array $analisa): string
    {
        if (! $analisa['is_winning_hand']) {
            return 'x';
        }

        $rincian = array_map(
            fn (array $detail): string => ($detail['label'] ?? '').':'.($detail['faan'] ?? 0),
            $analisa['faan_details'] ?? [],
        );

        return implode('|', [
            $analisa['faan'] ?? 0,
            $analisa['points'] ?? 0,
            implode(',', $rincian),
        ]);
    }

    private function detektor(): GeminiMahjongDetector|OpenAiMahjongDetector
    {
        $aktif = PengaturanAi::detektorAktif();

        if ($aktif === PengaturanAi::DETEKTOR_GEMINI) {
            return $this->gemini;
        }

        if ($aktif === PengaturanAi::DETEKTOR_OPENAI) {
            return $this->openAi;
        }

        return $this->gemini->tersedia() ? $this->gemini : $this->openAi;
    }

    /**
     * @return array{tiles: array<int, string>, pesan: string|null}
     */
    private function deteksiKartu(string $absolutePath): array
    {
        $utama = $this->detektor();
        $tiles = $utama->deteksi($absolutePath);

        if ($tiles !== [] || ! $utama->gagal) {
            return ['tiles' => $tiles, 'pesan' => $utama->pesan];
        }

        $cadangan = $utama instanceof GeminiMahjongDetector ? $this->openAi : $this->gemini;

        if (! $cadangan->tersedia()) {
            return ['tiles' => [], 'pesan' => $utama->pesan];
        }

        $tilesCadangan = $cadangan->deteksi($absolutePath);

        return [
            'tiles' => $tilesCadangan,
            'pesan' => $cadangan->pesan ?? $utama->pesan,
        ];
    }
}
