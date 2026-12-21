<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Aturanmahjong;
use App\Models\Booking;
use App\Models\MahjongScan;
use App\Models\Meja;
use App\Models\PengaturanAi;
use App\Models\Pengaturanscanpoint;
use App\Models\Pengguna;
use App\Models\Rank;
use App\Services\AturanFaanService;
use App\Services\BookingJadwalService;
use App\Services\GeminiMahjongDetector;
use App\Services\MahjongCombinationService;
use App\Services\MahjongScanImageService;
use App\Services\OpenAiMahjongDetector;
use App\Services\PbOrmaScoringService;
use App\Services\PembayaranPointService;
use App\Services\TemanBermainService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PointController extends Controller
{
    private const SUMBER_TARIK_SENDIRI = 'tarik_sendiri';

    private const SUMBER_MAKAN_BUANGAN = 'makan_buangan';

    /**
     * @var array<string, array{key: string, label: string, hint: string}>
     */
    private const KONDISI_TANGAN = [
        AturanFaanService::KUNCI_SELF_DRAW => ['key' => 'selfDraw', 'label' => 'Menang sendiri', 'hint' => 'Self Draw'],
        AturanFaanService::KUNCI_CONCEALED_HAND => ['key' => 'concealed', 'label' => 'Kartu tertutup', 'hint' => 'Concealed Hand'],
        AturanFaanService::KUNCI_THREE_CONCEALED_PUNGS => ['key' => 'threeConcealedPungs', 'label' => 'Tiga pong tertutup', 'hint' => 'Three Concealed Pungs'],
        AturanFaanService::KUNCI_NO_FLOWERS => ['key' => 'noFlowers', 'label' => 'Tanpa bunga', 'hint' => 'No Flowers'],
        AturanFaanService::KUNCI_LAST_TILE => ['key' => 'lastTile', 'label' => 'Kartu terakhir', 'hint' => 'Last Tile'],
        AturanFaanService::KUNCI_ROBBING_THE_KONG => ['key' => 'robbingKong', 'label' => 'Merebut kong', 'hint' => 'Robbing Kong'],
        AturanFaanService::KUNCI_WIN_ON_KONG_REPLACEMENT => ['key' => 'kongReplacement', 'label' => 'Kartu pengganti kong', 'hint' => 'Kong Replacement'],
        AturanFaanService::KUNCI_WIN_ON_DOUBLE_KONG => ['key' => 'doubleKong', 'label' => 'Kong dobel', 'hint' => 'Double Kong — tidak digabung ganti kong'],
        AturanFaanService::KUNCI_WIN_ON_BONUS_REPLACEMENT => ['key' => 'bonusReplacement', 'label' => 'Kartu pengganti bunga', 'hint' => 'Bonus Replacement'],
        AturanFaanService::KUNCI_HEAVENLY_HAND => ['key' => 'heavenly', 'label' => 'Menang dari tangan awal', 'hint' => 'Heavenly Hand · dealer Timur'],
        AturanFaanService::KUNCI_EARTHLY_HAND => ['key' => 'earthly', 'label' => 'Menang giliran pertama', 'hint' => 'Earthly Hand · tarik sendiri · bukan dealer'],
        AturanFaanService::KUNCI_BLESSING_OF_MAN => ['key' => 'blessing', 'label' => 'Menang buangan putaran pertama', 'hint' => 'Blessing Of Man · buangan non-dealer · tanpa Chi/Pong/Kong'],
    ];

    public function __construct(
        private readonly MahjongScanImageService $gambarScan,
        private readonly MahjongCombinationService $kombinasi,
        private readonly AturanFaanService $aturanFaan,
        private readonly BookingJadwalService $jadwalBooking,
        private readonly GeminiMahjongDetector $gemini,
        private readonly OpenAiMahjongDetector $openAi,
        private readonly TemanBermainService $temanBermain,
        private readonly PembayaranPointService $pembayaran,
        private readonly PbOrmaScoringService $pbOrma,
    ) {}

    public function index(Request $request): Response
    {
        $pengguna = $this->currentPengguna($request);
        $pendingScan = $pengguna ? $this->pendingScan($pengguna) : null;
        $menungguScan = $pengguna ? $this->menungguScan($pengguna) : null;

        $riwayat = $pengguna
            ? MahjongScan::query()
                ->where('status', 'confirmed')
                ->where(function (Builder $query) use ($pengguna): void {
                    $query->where('id_pemenang', (string) $pengguna->id)
                        ->orWhere(function (Builder $queryLama) use ($pengguna): void {
                            $queryLama->whereNull('id_pemenang')
                                ->where('id_pengguna', (string) $pengguna->id);
                        });
                })
                ->latest('confirmed_at')
                ->limit(30)
                ->get()
                ->map(fn (MahjongScan $scan): array => $this->payloadRiwayat($scan))
            : collect();

        return Inertia::render('User/Point', array_merge([
            'pengguna' => $pengguna,
            'points' => (int) ($pengguna?->points ?? 0),
            'pendingScan' => $pendingScan ? $this->payloadScan($pendingScan) : null,
            'menungguScan' => $menungguScan ? $this->payloadScan($menungguScan) : null,
            'riwayat' => $riwayat,
            'temanBermain' => $this->temanBermain->payload($pengguna),
            'daftarMain' => $this->temanBermain->daftarMain($pengguna),
            'kodeBookingGrup' => $this->temanBermain->kodeBookingGrup($pengguna),
            'batasTeman' => TemanBermainService::BATAS_MAKSIMAL,
            'kapasitasMeja' => TemanBermainService::KAPASITAS_MEJA,
            'pengaturanScanPoint' => [
                'wajib_kode_booking' => Pengaturanscanpoint::wajibKodeBooking(),
                'toleransi_menit' => Pengaturanscanpoint::toleransiMenit(),
            ],
        ], $this->propsPenilaian($pendingScan, $pengguna)));
    }

    /**
     * Halaman khusus untuk memeriksa, mengoreksi, dan mengonfirmasi hasil faan.
     */
    public function hasil(Request $request): Response|RedirectResponse
    {
        $pengguna = $this->currentPengguna($request);

        if (! $pengguna) {
            return redirect()->guest(route('login'));
        }

        $pendingScan = $this->pendingScan($pengguna);

        if (! $pendingScan) {
            return redirect()->route('point')->with('error', 'Belum ada susunan mahjong yang menunggu diperiksa.');
        }

        return Inertia::render('User/HasilPoint', array_merge([
            'scan' => $this->payloadScan($pendingScan),
            'kartu' => $this->daftarKartuUntukMode(),
            'pemenang' => $this->infoPemenang($pendingScan, $pengguna),
            'daftarMain' => $this->daftarMainDenganArahDuduk($pendingScan, $pengguna, $this->temanBermain->daftarMain($pengguna)),
            'kapasitasMeja' => TemanBermainService::KAPASITAS_MEJA,
        ], $this->propsPenilaian($pendingScan, $pengguna)));
    }

    public function scan(Request $request): RedirectResponse
    {
        $pengguna = $this->currentPengguna($request);

        if (! $pengguna) {
            return redirect()->guest(route('login'));
        }

        $validated = $this->validasiScan($request, $pengguna, true);

        $kodeBooking = trim((string) ($validated['kode_booking'] ?? ''));
        $pemeriksaanKode = $this->periksaKodeBookingScan($kodeBooking);

        if (! $pemeriksaanKode['valid']) {
            return back()
                ->withErrors(['kode_booking' => $pemeriksaanKode['message']])
                ->withInput();
        }

        $bookingScan = $kodeBooking !== '' ? $this->jadwalBooking->bookingAktif($kodeBooking) : null;
        $scanSebelumnya = $this->pendingScan($pengguna);
        $aturanScan = $this->aturanScanUntukScanBaru($scanSebelumnya, $bookingScan, $kodeBooking);

        if (! $this->aturanFaan->terkonfigurasi($aturanScan)) {
            return back()
                ->withInput($request->except('image'))
                ->with('error', $this->pesanAturanPoint());
        }

        $metadata = $this->metadataKemenangan($validated, $pengguna);
        $opsi = $this->opsiHk($request, $metadata);

        $this->kombinasi->gunakanAturan($aturanScan);

        try {
            $urlGambar = $this->gambarScan->simpan($request->file('image'));
        } catch (Throwable) {
            return back()
                ->withInput($request->except('image'))
                ->with('error', 'Gagal mengunggah foto scan ke Cloudinary. Silakan coba lagi.');
        }

        $this->discardScanPending($pengguna);

        // Deteksi AI memakai file temporer hasil upload, bukan storage Laravel.
        // Deteksi bisa memakan waktu; jangan biarkan PHP memutus request lebih dulu.
        @set_time_limit(0);

        $deteksi = $this->deteksiKartu((string) $request->file('image')->getRealPath());
        $tiles = $deteksi['tiles'];
        $analisa = $this->kombinasi->analisa($tiles, $this->aturanFaan->modePenilaian($aturanScan), $opsi);

        MahjongScan::create(array_merge([
            'id_pengguna' => (string) $pengguna->id,
            'kode_booking' => $kodeBooking,
            'id_aturanmahjong' => $this->idAturanScanBaru($scanSebelumnya, $aturanScan, $bookingScan),
            'aturan_main' => $this->aturanMainScanBaru($scanSebelumnya, $bookingScan, $kodeBooking),
            'image_path' => $urlGambar,
            'tiles' => $analisa['tiles'],
            'combinations' => $analisa['combinations'],
            'unmatched' => $analisa['unmatched'],
            'message' => $analisa['message'],
            'is_winning_hand' => $analisa['is_winning_hand'],
            'points' => $analisa['points'],
            'scoring_mode' => $analisa['scoring_mode'],
            'faan' => $analisa['faan'],
            'faan_details' => $analisa['faan_details'],
            'status' => 'pending',
            'dihitung_at' => now(),
        ], $this->kolomOpsi($opsi), $metadata));

        $pesan = $tiles === []
            ? ($deteksi['pesan'] ?? 'Foto berhasil diambil. Deteksi otomatis belum tersedia, silakan tambahkan kartu secara manual.')
            : 'Foto berhasil dipindai. Periksa hasil deteksi sebelum konfirmasi.';

        return redirect()->route('point.hasil')->with('success', $pesan);
    }

    /**
     * Buat scan kosong untuk susunan ubin manual. Foto tidak diwajibkan, dan
     * perhitungan faan tetap memakai aturan aktif setelah kartu disusun.
     */
    public function scanManual(Request $request): RedirectResponse
    {
        $pengguna = $this->currentPengguna($request);

        if (! $pengguna) {
            return redirect()->guest(route('login'));
        }

        $validated = $this->validasiScan($request, $pengguna, false);

        $kodeBooking = trim((string) ($validated['kode_booking'] ?? ''));
        $pemeriksaanKode = $this->periksaKodeBookingScan($kodeBooking);

        if (! $pemeriksaanKode['valid']) {
            return back()
                ->withErrors(['kode_booking' => $pemeriksaanKode['message']])
                ->withInput();
        }

        $bookingScan = $kodeBooking !== '' ? $this->jadwalBooking->bookingAktif($kodeBooking) : null;
        $scanSebelumnya = $this->pendingScan($pengguna);
        $aturanScan = $this->aturanScanUntukScanBaru($scanSebelumnya, $bookingScan, $kodeBooking);

        if (! $this->aturanFaan->terkonfigurasi($aturanScan)) {
            return back()
                ->withInput()
                ->with('error', $this->pesanAturanPoint());
        }

        $metadata = $this->metadataKemenangan($validated, $pengguna);
        $opsi = $this->opsiHk($request, $metadata);
        $mode = $this->aturanFaan->modePenilaian($aturanScan);

        $this->kombinasi->gunakanAturan($aturanScan);

        $this->discardScanPending($pengguna);

        MahjongScan::create(array_merge([
            'id_pengguna' => (string) $pengguna->id,
            'kode_booking' => $kodeBooking,
            'id_aturanmahjong' => $this->idAturanScanBaru($scanSebelumnya, $aturanScan, $bookingScan),
            'aturan_main' => $this->aturanMainScanBaru($scanSebelumnya, $bookingScan, $kodeBooking),
            'image_path' => null,
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => 'Susunan manual dibuat. Tambahkan kartu lalu hitung point.',
            'is_winning_hand' => false,
            'points' => 0,
            'scoring_mode' => $mode,
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
            'dihitung_at' => null,
        ], $this->kolomOpsi($opsi), $metadata));

        return redirect()->route('point.hasil')->with(
            'success',
            'Susunan manual dibuat. Susun kartu, pilih Concealed/Exposed bila perlu, lalu lihat hasilnya.',
        );
    }

    /**
     * Periksa kode booking sebelum kamera dibuka. Dipakai halaman point lewat fetch.
     */
    public function cekBooking(Request $request): JsonResponse
    {
        $pengguna = $this->currentPengguna($request);

        if (! $pengguna) {
            return response()->json([
                'valid' => false,
                'message' => 'Sesi login berakhir. Silakan masuk kembali.',
            ], 401);
        }

        $wajibKode = Pengaturanscanpoint::wajibKodeBooking();
        $kodeBooking = trim((string) $request->input('kode_booking', ''));

        if (! $wajibKode && $kodeBooking === '') {
            return response()->json([
                'valid' => true,
                'message' => 'Scan point dapat dilakukan tanpa kode booking.',
            ]);
        }

        $validated = $request->validate([
            'kode_booking' => ['required', 'string', 'max:50'],
        ], [
            'kode_booking.required' => 'Kode booking wajib diisi sebelum scan point.',
        ]);

        $hasil = $this->jadwalBooking->periksaKodeBooking($validated['kode_booking']);

        return response()->json($hasil, $hasil['valid'] ? 200 : 422);
    }

    /**
     * Kode booking hanya diwajibkan bila diaktifkan admin. Saat mode langsung
     * scan, kode kosong dilewati dan kode yang tetap dikirim tetap diperiksa.
     *
     * @return array{valid: bool, message: string}
     */
    private function periksaKodeBookingScan(string $kodeBooking): array
    {
        if ($kodeBooking === '') {
            if (Pengaturanscanpoint::wajibKodeBooking()) {
                return [
                    'valid' => false,
                    'message' => 'Kode booking wajib diisi sebelum scan point.',
                ];
            }

            return [
                'valid' => true,
                'message' => 'Scan point dapat dilakukan tanpa kode booking.',
            ];
        }

        return $this->jadwalBooking->periksaKodeBooking($kodeBooking);
    }

    public function perbaruiKartu(Request $request, MahjongScan $scan): RedirectResponse
    {
        $pengguna = $this->currentPengguna($request);

        $this->pastikanMilik($pengguna, $scan);

        if ($scan->status !== 'pending') {
            return back()->with('error', 'Scan ini sudah diproses dan tidak dapat diubah.');
        }

        $aturan = $this->aturanPoint($scan) ?? $this->aturanFaan->aturanAktif();
        $this->kombinasi->gunakanAturan($aturan);
        $this->aturanFaan->gunakanJoker($this->memakaiJokerAturan($scan, $aturan));

        if (! $this->aturanFaan->terkonfigurasi($aturan)) {
            return back()->with('error', $this->pesanAturanPoint());
        }

        $validated = $this->validasiPermintaanKartu($request);

        $mode = $this->aturanFaan->modePenilaian($aturan);
        $opsi = $this->opsiPermintaanKartu($validated, $scan);

        $analisa = $this->kombinasi->analisa($validated['tiles'] ?? [], $mode, $opsi);

        $dataScan = [
            'tiles' => $analisa['tiles'],
            'combinations' => $analisa['combinations'],
            'unmatched' => $analisa['unmatched'],
            'message' => $analisa['message'],
            'is_winning_hand' => $analisa['is_winning_hand'],
            'points' => $analisa['points'],
            'scoring_mode' => $analisa['scoring_mode'],
            'faan' => $analisa['faan'],
            'faan_details' => $analisa['faan_details'],
            'seat_wind' => $opsi['seat_wind'],
            'round_wind' => $opsi['round_wind'],
            'is_self_draw' => $opsi['self_draw'],
            'is_concealed' => $opsi['concealed'],
            'is_three_concealed_pungs' => $opsi['three_concealed_pungs'],
            'winning_tile' => $opsi['winning_tile'],
            'is_no_flowers' => $opsi['no_flowers'],
            'is_last_tile' => $opsi['last_tile'],
            'is_robbing_kong' => $opsi['robbing_kong'],
            'is_kong_replacement' => $opsi['kong_replacement'],
            'is_double_kong' => $opsi['double_kong'],
            'is_bonus_replacement' => $opsi['bonus_replacement'],
            'is_heavenly' => $opsi['heavenly'],
            'is_earthly' => $opsi['earthly'],
            'is_blessing' => $opsi['blessing'],
            'joker_count' => $opsi['joker_count'] ?? 0,
            'joker_kind' => $opsi['joker_kind'] ?? 'none',
            'is_using_joker' => (bool) ($opsi['pakai_joker'] ?? false),
            'dihitung_at' => now(),
        ];

        if ($this->kejadianSelfDraw($opsi)) {
            $dataScan['sumber_kemenangan'] = self::SUMBER_TARIK_SENDIRI;
            $dataScan['id_pembuang'] = null;
        }

        $scan->update($dataScan);

        if (! $analisa['is_winning_hand']) {
            return back()->with('success', 'Kartu diperbarui. '.$analisa['message']);
        }

        return back()->with('success', match ($analisa['scoring_mode']) {
            MahjongCombinationService::MODE_HK => 'Winning hand HK terdeteksi: '.$analisa['faan'].' faan. Konfirmasi untuk mengklaim point.',
            MahjongCombinationService::MODE_MCR => 'Winning hand MCR terdeteksi: '.$analisa['faan'].' fan. Konfirmasi untuk mengklaim point.',
            MahjongCombinationService::MODE_PB_ORAMA => 'Winning hand PB ORAMA terdeteksi: '.$analisa['points'].' point. Konfirmasi untuk mengklaim point.',
            default => 'Winning hand terdeteksi. Konfirmasi untuk mengklaim point.',
        });
    }

    /**
     * Bandingkan skor Concealed dan Exposed sebelum menanyakan pilihan bukaan
     * ke pemain. Mengikuti perilaku Tilerank: pertanyaan hanya muncul bila
     * jawabannya benar-benar mengubah skor, dan tidak muncul untuk tangan yang
     * selalu tertutup seperti Seven Pairs / Thirteen Orphans.
     */
    public function bandingkanBukaan(Request $request, MahjongScan $scan): JsonResponse
    {
        $pengguna = $this->currentPengguna($request);

        $this->pastikanMilik($pengguna, $scan);

        if ($scan->status !== 'pending') {
            return response()->json([
                'message' => 'Scan ini sudah diproses dan tidak dapat diubah.',
            ], 422);
        }

        $aturan = $this->aturanPoint($scan) ?? $this->aturanFaan->aturanAktif();
        $this->kombinasi->gunakanAturan($aturan);

        if (! $this->aturanFaan->terkonfigurasi($aturan)) {
            return response()->json(['message' => $this->pesanAturanPoint()], 422);
        }

        $validated = $this->validasiPermintaanKartu($request);
        $tiles = $validated['tiles'] ?? $scan->tiles ?? [];
        $mode = $this->aturanFaan->modePenilaian($aturan);
        $opsi = $this->opsiPermintaanKartu($validated, $scan);
        $tertutupDasar = $this->kombinasi->analisa($tiles, $mode, [...$opsi, 'concealed' => true]);
        $terbukaDasar = $this->kombinasi->analisa($tiles, $mode, [...$opsi, 'concealed' => false]);

        if (! $tertutupDasar['is_winning_hand'] && ! $terbukaDasar['is_winning_hand']) {
            return response()->json([
                'perlu_ditanya' => false,
                'paksa_tertutup' => false,
                'tanya_ubin' => false,
                'alasan' => 'belum_valid',
                'bantuan' => 'Lengkapi tangan menang dulu untuk melihat skor.',
            ]);
        }

        if ($this->kombinasi->selaluTertutup($tiles)) {
            return response()->json([
                'perlu_ditanya' => false,
                'paksa_tertutup' => true,
                'tanya_ubin' => $mode === MahjongCombinationService::MODE_MCR,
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
            'tanya_ubin' => $mode === MahjongCombinationService::MODE_MCR,
            'alasan' => $perluDitanya ? 'foto' : 'sama',
            'bantuan' => $perluDitanya
                ? 'Foto tidak bisa membedakan, dan jawabannya mengubah skor.'
                : 'Skornya sama. Kalau Concealed, langsung lanjut saja.',
        ]);
    }

    public function antre(Request $request, MahjongScan $scan): RedirectResponse
    {
        $pengguna = $this->currentPengguna($request);

        $this->pastikanMilik($pengguna, $scan);

        $anggotaMeja = $this->idAnggotaMejaScan($scan, $pengguna);
        $idPemenang = (string) ($scan->id_pemenang ?? $pengguna->id);

        if (! in_array($idPemenang, $anggotaMeja, true)) {
            return back()->with('error', 'Pemenang tidak lagi terdaftar di meja ini. Point belum ditambahkan.');
        }

        $pemenang = Pengguna::query()->whereKey($idPemenang)->first();

        if (! $pemenang) {
            return back()->with('error', 'Data pemenang tidak ditemukan. Point belum ditambahkan.');
        }

        if ($scan->status === 'pending') {
            $fresh = MahjongScan::query()->whereKey($scan->id)->lockForUpdate()->first();

            if (! $fresh || ! in_array($fresh->status, [MahjongScan::STATUS_PENDING, MahjongScan::STATUS_MENUNGGU], true)) {
                return back()->with('error', 'Scan ini sudah diproses sebelumnya.');
            }

            if (! $fresh->is_winning_hand) {
                return back()->with('error', 'Susunan belum membentuk winning hand, point tidak dapat diklaim.');
            }

            $fresh->update(['status' => MahjongScan::STATUS_MENUNGGU]);

            return redirect()->route('point')->with(
                'success',
                'Point siap ditinjau admin. Tidak ada perubahan poin sebelum disetujui.',
            );
        }

        return redirect()->route('point')->with(
            'success',
            'Point sudah menunggu persetujuan admin.',
        );
    }

    public function setujui(MahjongScan $scan): RedirectResponse
    {
        if ($scan->status !== MahjongScan::STATUS_MENUNGGU) {
            return back()->with('error', 'Scan ini tidak sedang menunggu persetujuan.');
        }

        if ($scan->pemenangTamu()) {
            return $this->setujuiTamu($scan);
        }

        $pengguna = Pengguna::query()->find((string) ($scan->id_pengguna ?? ''));

        if (! $pengguna) {
            return back()->with('error', 'Data pemilik scan tidak ditemukan. Point belum ditambahkan.');
        }

        $anggotaMeja = $this->idAnggotaMejaScan($scan, $pengguna);
        $idPemenang = (string) ($scan->id_pemenang ?? $pengguna->id);

        if (! in_array($idPemenang, $anggotaMeja, true)) {
            return back()->with('error', 'Pemenang tidak lagi terdaftar di meja ini. Point belum ditambahkan.');
        }

        $pemenang = Pengguna::query()->whereKey($idPemenang)->first();

        if (! $pemenang) {
            return back()->with('error', 'Data pemenang tidak ditemukan. Point belum ditambahkan.');
        }

        $aturanKonfirmasi = $this->aturanPoint($scan) ?? $this->aturanFaan->aturanAktif();
        $this->kombinasi->gunakanAturan($aturanKonfirmasi);

        if ($this->aturanFaan->modePenilaian($aturanKonfirmasi) === MahjongCombinationService::MODE_PB_ORMA) {
            return $this->konfirmasiPbOrma($pemenang, $scan, $anggotaMeja, $idPemenang, $aturanKonfirmasi);
        }

        $hasilPembayaran = $this->pembayaran->hitung($scan, $anggotaMeja, $idPemenang, $aturanKonfirmasi);

        if ($hasilPembayaran !== null && ! $hasilPembayaran['ok']) {
            return back()->with('error', $hasilPembayaran['message']);
        }

        $ditolak = DB::transaction(function () use ($scan, $pemenang, $hasilPembayaran): ?string {
            $fresh = MahjongScan::query()->whereKey($scan->id)->lockForUpdate()->first();

            if (! $fresh || $fresh->status !== MahjongScan::STATUS_MENUNGGU) {
                return 'Scan ini sudah diproses sebelumnya.';
            }

            if (! $fresh->is_winning_hand) {
                return 'Susunan belum membentuk winning hand, point tidak dapat diklaim.';
            }

            $distribusi = [];

            $catatDistribusi = function (string $kodeUser, int $jumlah) use (&$distribusi): void {
                if ($jumlah === 0) {
                    return;
                }

                $distribusi[$kodeUser] = ($distribusi[$kodeUser] ?? 0) + $jumlah;
            };

            $transfer = $hasilPembayaran['transfers'] ?? [];
            $idTerlibat = collect(array_keys($transfer))
                ->push((string) $pemenang->id)
                ->unique()
                ->values()
                ->all();
            $pemain = Pengguna::query()
                ->whereIn('id', $idTerlibat)
                ->lockForUpdate()
                ->get()
                ->keyBy(fn (Pengguna $item): string => (string) $item->id);

            if (! $pemain->has((string) $pemenang->id)) {
                return 'Data pemenang tidak ditemukan. Point belum ditambahkan.';
            }

            foreach ($transfer as $id => $jumlah) {
                if (! $pemain->has((string) $id)) {
                    return 'Salah satu pemain di meja tidak ditemukan. Point belum dibagikan.';
                }
            }

            $aturanMainRank = filled($fresh->aturan_main)
                ? trim((string) $fresh->aturan_main)
                : $this->aturanMainUntukRank($pemenang->kode_user, (string) ($fresh->kode_booking ?? ''));

            if ($hasilPembayaran === null) {
                $pemain->get((string) $pemenang->id)->increment('points', (int) $fresh->points);
                $catatDistribusi((string) $pemenang->kode_user, (int) $fresh->points);
                Rank::create([
                    'kode_user' => $pemenang->kode_user,
                    'point' => (string) $fresh->points,
                    'aturan_main' => $aturanMainRank,
                ]);
            } else {
                foreach ($transfer as $id => $jumlah) {
                    $penerimaTransfer = $pemain->get((string) $id);

                    $penerimaTransfer->decrement('points', $jumlah);
                    $catatDistribusi((string) $penerimaTransfer->kode_user, -$jumlah);
                    Rank::create([
                        'kode_user' => $penerimaTransfer->kode_user,
                        'point' => (string) (-$jumlah),
                        'aturan_main' => $aturanMainRank,
                    ]);
                }

                if ($hasilPembayaran['total'] > 0) {
                    $pemain->get((string) $pemenang->id)->increment('points', $hasilPembayaran['total']);
                    $catatDistribusi((string) $pemenang->kode_user, (int) $hasilPembayaran['total']);
                    Rank::create([
                        'kode_user' => $pemenang->kode_user,
                        'point' => (string) $hasilPembayaran['total'],
                        'aturan_main' => $aturanMainRank,
                    ]);
                }
            }

            $fresh->update([
                'status' => 'confirmed',
                'confirmed_at' => now(),
                'distribusi_point' => [
                    'aturan_main' => $aturanMainRank,
                    'poin' => $distribusi,
                ],
            ]);

            return null;
        });

        if ($ditolak !== null) {
            return back()->with('error', $ditolak);
        }

        if ($hasilPembayaran === null) {
            $tujuan = (string) $pemenang->id === (string) $pengguna->id
                ? ''
                : ' ke '.$this->namaPengguna($pemenang);

            return back()->with(
                'success',
                'Point berhasil ditambahkan'.$tujuan.': +'.$scan->points.' point.',
            );
        }

        return back()->with(
            'success',
            'Point berhasil dibagikan: '.$this->ringkasanTransfer($pemenang, $hasilPembayaran['transfers'], $hasilPembayaran['total']).'.',
        );
    }

    /**
     * Setujui scan dengan pemenang tamu. Tamu tidak memiliki akun sehingga
     * point hanya dicatat pada permintaan tanpa mengubah saldo pemain.
     */
    private function setujuiTamu(MahjongScan $scan): RedirectResponse
    {
        $ditolak = DB::transaction(function () use ($scan): ?string {
            $fresh = MahjongScan::query()->whereKey($scan->id)->lockForUpdate()->first();

            if (! $fresh || $fresh->status !== MahjongScan::STATUS_MENUNGGU) {
                return 'Scan ini sudah diproses sebelumnya.';
            }

            if (! $fresh->is_winning_hand) {
                return 'Susunan belum membentuk winning hand, point tidak dapat diklaim.';
            }

            $fresh->update([
                'status' => MahjongScan::STATUS_CONFIRMED,
                'confirmed_at' => now(),
                'distribusi_point' => [
                    'aturan_main' => filled($fresh->aturan_main) ? trim((string) $fresh->aturan_main) : null,
                    'poin' => [],
                ],
            ]);

            return null;
        });

        if ($ditolak !== null) {
            return back()->with('error', $ditolak);
        }

        $namaTamu = trim((string) ($scan->nama_pemenang ?: 'Tamu'));

        return back()->with(
            'success',
            'Kemenangan tamu '.$namaTamu.' ('.$scan->points.' point) disetujui. Tamu tidak memiliki akun sehingga saldo pemain tidak berubah.',
        );
    }

    /**
     * Konversi printed ORAMA. Tidak ada pengurangan; semua pemain yang
     * mendapat contribution mendapat penambahan masing-masing.
     *
     * @param  array<int, string>  $anggotaMeja
     */
    private function konfirmasiPbOrma(Pengguna $pemenang, MahjongScan $scan, array $anggotaMeja, string $idPemenang): RedirectResponse
    {
        $anggota = array_values(array_unique(array_map(strval(...), $anggotaMeja)));
        $idPemenang = (string) $idPemenang;

        $ditolak = DB::transaction(function () use ($anggota, $pemenang, $scan, $idPemenang): ?string {
            $fresh = MahjongScan::query()->whereKey($scan->id)->lockForUpdate()->first();

            if (! $fresh || $fresh->status !== MahjongScan::STATUS_MENUNGGU) {
                return 'Scan ini sudah diproses sebelumnya.';
            }

            if (! $fresh->is_winning_hand) {
                return 'Susunan belum membentuk winning hand ORAMA; point tidak dapat diklaim.';
            }

            $poinTotal = (int) $fresh->faan;
            $idPembuang = (string) ($fresh->id_pembuang ?? '');
            $makanBuangan = ($fresh->sumber_kemenangan ?? '') === 'makan_buangan';
            $pengaliMatchOrma = $this->pbOrma->pengaliMatchOrma();
            $matchPoints = $poinTotal * $pengaliMatchOrma[$makanBuangan ? 'makan_buangan' : 'zimo'];

            if ($makanBuangan && ($idPembuang === '' || ! in_array($idPembuang, $anggota, true))) {
                return 'Pemain yang membuang tidak lagi terdaftar di meja ini. Point belum dibagikan.';
            }

            if ($makanBuangan && $idPembuang === $idPemenang) {
                return 'Pemain yang membuang tidak boleh sama dengan pemenang. Point belum dibagikan.';
            }

            $idTerlibat = $anggota;
            if (! in_array($idPemenang, $idTerlibat, true)) {
                $idTerlibat[] = $idPemenang;
            }

            /** @var Collection<string, Pengguna> $pemain */
            $pemain = Pengguna::query()->whereIn('id', $idTerlibat)->get()->keyBy(fn (Pengguna $item): string => (string) $item->id);

            if (! $pemain->has($idPemenang)) {
                return 'Data pemenang tidak ditemukan. Point belum ditambahkan.';
            }

            $distribusi = [];

            $tambahPoin = function (string $id, int $jumlah) use ($pemain, &$distribusi): void {
                if ($jumlah <= 0 || ! $pemain->has($id)) {
                    return;
                }

                $penerima = $pemain->get($id);
                $penerima->increment('points', $jumlah);
                $distribusi[(string) $penerima->kode_user] = ($distribusi[(string) $penerima->kode_user] ?? 0) + $jumlah;
                Rank::create(['kode_user' => $penerima->kode_user, 'point' => (string) $jumlah]);
            };

            if ($makanBuangan) {
                // HU ORAMA: pemenang +x, pembuang 0, dua pemain lain +x.
                $tambahPoin($idPemenang, $matchPoints);

                $lainnya = array_values(array_filter(
                    $anggota,
                    fn (string $id): bool => $id !== $idPemenang && $id !== $idPembuang,
                ));

                foreach ($lainnya as $id) {
                    $tambahPoin($id, $poinTotal * $pengaliMatchOrma['lainnya']);
                }
            } else {
                // ZI-MO ORAMA: pemenang +x; lawan tidak dikurangi/ditambah.
                $tambahPoin($idPemenang, $matchPoints);
            }

            $fresh->update([
                'status' => 'confirmed',
                'confirmed_at' => now(),
                'distribusi_point' => [
                    'aturan_main' => null,
                    'poin' => $distribusi,
                ],
            ]);

            // Referensi `$pemenang` sengaja tetap dipakai untuk konteks nama.
            unset($pemenang);

            return null;
        });

        if ($ditolak !== null) {
            return back()->with('error', $ditolak);
        }

        $namaTujuan = $idPemenang === (string) $pemenang->id ? '' : ' ke '.$this->namaPengguna($pemenang);
        $totalSkor = (int) ($scan->points ?: $scan->faan);

        return back()->with('success', 'Poin ORAMA berhasil dihitung'.$namaTujuan.'. Conversion scan +'.$totalSkor.'.');
    }

    public function pilihAturan(Request $request, MahjongScan $scan): RedirectResponse
    {
        $pengguna = $this->currentPengguna($request);

        $this->pastikanMilik($pengguna, $scan);

        if ($scan->status !== 'pending') {
            return back()->with('error', 'Scan ini sudah diproses dan tidak dapat diubah.');
        }

        if ($this->aturanTerkunci($scan)) {
            return back()->withErrors([
                'aturan_id' => 'Aturan main sudah ditetapkan untuk meja ini dan tidak dapat diubah.',
            ]);
        }

        $validated = $request->validate([
            'aturan_id' => ['required', 'integer', 'exists:aturanmahjongs,id'],
        ], [
            'aturan_id.required' => 'Pilih aturan point untuk sesi ini.',
        ]);

        $aturan = Aturanmahjong::query()->findOrFail($validated['aturan_id']);

        if (! $aturan->is_active) {
            return back()->withErrors(['aturan_id' => 'Aturan yang dipilih tidak aktif.']);
        }

        $scan->update(['id_aturanmahjong' => $aturan->id]);

        $this->kombinasi->gunakanAturan($aturan);

        return back()->with('success', 'Aturan point dipilih: '.$aturan->nama_aturan.'.');
    }

    public function pilihAturanMain(Request $request, MahjongScan $scan): RedirectResponse
    {
        $pengguna = $this->currentPengguna($request);

        $this->pastikanMilik($pengguna, $scan);

        if ($scan->status !== 'pending') {
            return back()->with('error', 'Scan ini sudah diproses dan tidak dapat diubah.');
        }

        $info = $this->aturanMainPoint($scan);

        if ($this->aturanTerkunci($scan)) {
            return back()->withErrors(['aturan_main' => 'Aturan main sudah ditetapkan untuk meja ini dan tidak dapat diubah.']);
        }

        if (! $info['can_change']) {
            return back()->withErrors(['aturan_main' => 'Aturan main tidak bisa dipilih untuk meja ini.']);
        }

        $aturanMain = trim((string) $request->input('aturan_main', ''));

        if ($aturanMain === '') {
            return back()->withErrors(['aturan_main' => 'Pilih aturan main untuk meja ini.']);
        }

        if (mb_strlen($aturanMain) > 255) {
            return back()->withErrors(['aturan_main' => 'Aturan main maksimal 255 karakter.']);
        }

        /** @var array<int, string> $opsi */
        $opsi = array_values(array_filter(array_map(fn (mixed $item): string => trim((string) $item), (array) ($info['options'] ?? []))));

        if ($opsi !== [] && ! in_array($aturanMain, $opsi, true)) {
            return back()->withErrors(['aturan_main' => 'Pilih aturan main yang tersedia untuk meja ini.']);
        }

        $scan->update(['aturan_main' => $aturanMain]);

        return back()->with('success', 'Aturan main dipilih: '.$aturanMain.'.');
    }

    public function batalkan(Request $request, MahjongScan $scan): RedirectResponse
    {
        $pengguna = $this->currentPengguna($request);

        $this->pastikanMilik($pengguna, $scan);

        if ($scan->status === 'pending') {
            $scan->update(['status' => 'discarded']);
        }

        return redirect()->route('point')->with('success', 'Scan dibatalkan. Point tidak ditambahkan.');
    }

    private function pendingScan(Pengguna $pengguna): ?MahjongScan
    {
        return MahjongScan::query()
            ->where('id_pengguna', (string) $pengguna->id)
            ->where('status', 'pending')
            ->latest()
            ->first();
    }

    /**
     * Scan yang sudah diklaim user dan sedang menunggu persetujuan admin.
     */
    private function menungguScan(Pengguna $pengguna): ?MahjongScan
    {
        return MahjongScan::query()
            ->where('id_pengguna', (string) $pengguna->id)
            ->where('status', MahjongScan::STATUS_MENUNGGU)
            ->latest()
            ->first();
    }

    /**
     * @return array{chickenScoring: string, hkMinFaan: int, hkMaxFaan: int, hkKelipatan: bool, hkPoinDasar: int, hkPangkat: float, hkFaanDasar: int, pbMinPoint: int, pbMaxPoint: int|null, faanValues: array<string, int>, faanJoker: int, is_using_joker: bool, kondisiTangan: array<int, array{key: string, label: string, hint: string, faan: int}>, aturanPoint: array{tersedia: bool, nama: string|null, mode: string, id: int|null}, pembayaranPoint: array{nama: string, nilai: string, tarikSendiri: string, pembuang: string, lainnya: string}|null, pembayaranPratinjau: array{jenis: string, label: string, per_lawan?: int, jumlah_lawan?: int, pembuang?: int, lainnya?: int, jumlah_lainnya?: int, total: int}|null, daftarAturan: array<int, array{id: int, kode: string, nama: string, sistem_penilaian: string, minimal_faan: int, batas_faan: int, hitung_kelipatan: bool, poin_dasar: int, pangkat: float, faan_dasar: int, contoh_3_faan: int, minimal_point: int, maksimal_point: int|null}>, aturanId: int|null, aturanMain: array{mode: string, fixed: string|null, options: array<int, string>, current: string|null, can_change: bool}}
     */
    private function propsPenilaian(?MahjongScan $scan = null, ?Pengguna $pengguna = null): array
    {
        $aturan = $this->aturanPoint($scan);
        $mode = $this->aturanFaan->modePenilaian($aturan);
        $kunciJoker = $mode === MahjongCombinationService::MODE_PB_ORMA ? 'j2-joker' : AturanFaanService::KUNCI_EACH_JOKER;
        $this->aturanFaan->gunakanJoker($this->memakaiJokerAturan($scan, $aturan));
        $faan = $this->faanValues($aturan);

        return [
            'chickenScoring' => $this->ringkasanChicken($faan),
            'hkMinFaan' => $this->aturanFaan->minimalFaan($aturan),
            'hkMaxFaan' => $this->aturanFaan->batasFaan($aturan),
            'hkKelipatan' => $this->aturanFaan->hitungKelipatan($aturan),
            'hkPoinDasar' => $this->aturanFaan->poinDasar($aturan),
            'hkPangkat' => $this->aturanFaan->pangkat($aturan),
            'hkFaanDasar' => $this->aturanFaan->faanDasar($aturan),
            'pbMinPoint' => $this->aturanFaan->minimalPoint($aturan),
            'pbMaxPoint' => $this->aturanFaan->maksimalPoint($aturan),
            'faanValues' => $faan,
            'faanJoker' => $this->aturanFaan->punyaFaan($kunciJoker, $aturan)
                ? $this->aturanFaan->faan($kunciJoker, $aturan)
                : 0,
            'is_using_joker' => $this->memakaiJokerAturan($scan, $aturan),
            'kondisiTangan' => $this->kondisiTangan($aturan),
            'aturanPoint' => [
                'tersedia' => $this->aturanFaan->terkonfigurasi($aturan),
                'nama' => $this->aturanFaan->namaAturan($aturan),
                'mode' => $mode,
                'id' => $aturan?->id,
            ],
            'pembayaranPoint' => $this->pembayaran->ringkasan($aturan),
            'pembayaranPratinjau' => $scan !== null
                ? $this->pembayaran->pratinjau(
                    $scan,
                    $aturan,
                    $this->idAnggotaMejaScan($scan, $pengguna),
                )
                : null,
            'daftarAturan' => $this->aturanFaan->daftarAturanAktif(),
            'aturanId' => $aturan?->id,
            'aturanMain' => $this->aturanMainPoint($scan),
            'aturanTerkunci' => $this->aturanTerkunci($scan),
        ];
    }

    /** @return array<int, array{code: string, label: string}> */
    private function daftarKartuUntukMode(): array
    {
        $kartu = $this->kombinasi->daftarKartu();

        if ($this->aturanFaan->modePenilaian() === MahjongCombinationService::MODE_PB_ORMA) {
            $kartu[] = ['code' => 'j', 'label' => 'Joker (J / 百搭)'];
        }

        return $kartu;
    }

    /**
     * Aturan point yang dipakai untuk sesi scan: aturan dari booking (yang
     * menyimpan aturan main), atau aturan aktif default.
     */
    private function aturanPoint(?MahjongScan $scan = null): ?Aturanmahjong
    {
        if ($scan !== null) {
            // Aturan main yang sudah ditetapkan meja/booking selalu menang
            // atas pilihan aturan point lama yang mungkin masih tersimpan.
            if ($this->aturanTerkunci($scan)) {
                $aturan = $this->aturanMahjong((string) ($scan->aturan_main ?? ''));

                if ($aturan !== null) {
                    return $aturan;
                }
            }

            if (! empty($scan->id_aturanmahjong)) {
                $aturan = Aturanmahjong::query()->find($scan->id_aturanmahjong);

                if ($aturan !== null) {
                    return $aturan;
                }
            }

            $aturan = $this->aturanMahjong((string) ($scan->aturan_main ?? ''));

            if ($aturan !== null) {
                return $aturan;
            }
        }

        return $this->aturanFaan->aturanAktif();
    }

    /**
     * Apakah tangan memakai joker untuk aturan point yang dipakai. Hanya
     * PB ORAMA yang punya nilai point alternatif saat memakai joker; mode
     * lain selalu memakai nilai tanpa joker.
     */
    private function memakaiJokerAturan(?MahjongScan $scan, ?Aturanmahjong $aturan): bool
    {
        if ($this->aturanFaan->modePenilaian($aturan) !== MahjongCombinationService::MODE_PB_ORAMA) {
            return false;
        }

        if ($scan === null) {
            return false;
        }

        return (bool) ($scan->is_using_joker ?? false);
    }

    /**
     * Informasi Aturan Main untuk pending scan ini: mode, aturan yang ditetapkan,
     * pilihan tersedia, nilai saat ini, dan apakah user boleh memilih sendiri.
     *
     * @return array{mode: string, fixed: string|null, options: array<int, string>, current: string|null, can_change: bool}
     */
    private function aturanMainPoint(?MahjongScan $scan = null): array
    {
        $kosong = [
            'mode' => 'tetap',
            'fixed' => null,
            'options' => [],
            'current' => $scan?->aturan_main !== null ? trim((string) $scan->aturan_main) : null,
            'can_change' => false,
        ];

        if ($scan === null || ! filled($scan->kode_booking)) {
            return $kosong;
        }

        $booking = $this->jadwalBooking->bookingAwal((string) $scan->kode_booking);

        if ($booking === null) {
            return $kosong;
        }

        $meja = Meja::query()
            ->with('vanue:id,aturan_main_mode,aturan_main_default,aturan_main_options')
            ->find($booking->id_meja);

        if ($meja === null) {
            return $kosong;
        }

        $efektif = $meja->aturanMainEfektif();
        $mode = (string) ($efektif['mode'] ?? 'tetap');
        $sudahDitetapkan = filled($scan->aturan_main);

        return [
            'mode' => $mode,
            'fixed' => isset($efektif['fixed']) ? (string) $efektif['fixed'] : null,
            'options' => array_values(array_map(
                fn (mixed $item): string => trim((string) $item),
                (array) ($efektif['options'] ?? []),
            )),
            'current' => filled($scan->aturan_main) ? trim((string) $scan->aturan_main) : null,
            // Begitu aturan main terisi (dari booking/meja atau pilihan user),
            // aturan itu dikunci dan dipakai sampai scan dikonfirmasi.
            'can_change' => $mode === 'bebas' && ! $sudahDitetapkan,
        ];
    }

    /**
     * Aturan main sudah melekat pada scan ini (dari booking atau aturan meja),
     * sehingga pemilih aturan point umum tidak boleh menimpanya.
     */
    private function aturanTerkunci(?MahjongScan $scan): bool
    {
        return $scan !== null && filled($scan->aturan_main);
    }

    /**
     * Terjemahkan kode/nama aturan mahjong ke objek aturan mahjong.
     */
    private function aturanMahjong(?string $kodeAturan): ?Aturanmahjong
    {
        $kode = trim((string) $kodeAturan);

        if ($kode === '') {
            return null;
        }

        return Aturanmahjong::query()
            ->where('kode', $kode)
            ->orWhere('nama_aturan', $kode)
            ->first();
    }

    /**
     * @return array{id: int|null, nama: string, kode_user: string|null, kamu: bool}
     */
    /**
     * Tambahkan arah duduk per pemain dari scan yang ada di booking ini.
     * Kamu memakai posisi pada scan saat ini; pemain lain memakai scan
     * mereka pada booking/kode yang sama bila tersedia.
     *
     * @param  array<int, array<string, mixed>>  $daftarMain
     * @return array<int, array<string, mixed>>
     */
    private function daftarMainDenganArahDuduk(MahjongScan $scan, Pengguna $pengguna, array $daftarMain): array
    {
        $arahDuduk = [];
        $idKamu = (string) $pengguna->id;
        $arahValid = ['z1', 'z2', 'z3', 'z4'];
        $ids = collect($daftarMain)
            ->pluck('id_pengguna')
            ->filter(fn ($id): bool => $id !== null && $id !== '')
            ->map(fn ($id): string => (string) $id)
            ->unique()
            ->values()
            ->all();

        $kodeBooking = trim((string) ($scan->kode_booking ?? ''));

        if ($kodeBooking !== '' && $ids !== []) {
            foreach (MahjongScan::query()
                ->where('kode_booking', $kodeBooking)
                ->whereIn('id_pengguna', $ids)
                ->whereNotNull('seat_wind')
                ->orderBy('id')
                ->get(['id_pengguna', 'seat_wind']) as $scanAnggota) {
                $id = (string) $scanAnggota->id_pengguna;
                $posisi = (string) $scanAnggota->seat_wind;

                if (in_array($posisi, $arahValid, true)) {
                    $arahDuduk[$id] = $posisi;
                }
            }
        }

        $posisiKamu = (string) ($scan->seat_wind ?? '');
        if (in_array($posisiKamu, $arahValid, true)) {
            $arahDuduk[$idKamu] = $posisiKamu;
        }

        return array_map(
            fn (array $anggota): array => [
                ...$anggota,
                'arah_duduk' => $arahDuduk[(string) ($anggota['id_pengguna'] ?? '')] ?? null,
            ],
            $daftarMain,
        );
    }

    private function infoPemenang(MahjongScan $scan, Pengguna $pengguna): array
    {
        $idPemenang = (string) ($scan->id_pemenang ?? $pengguna->id);
        $pemenang = Pengguna::query()->whereKey($idPemenang)->first();

        if (! $pemenang) {
            return [
                'id' => null,
                'nama' => 'Pemenang belum dipilih',
                'kode_user' => null,
                'kamu' => false,
            ];
        }

        return [
            'id' => (int) $pemenang->id,
            'nama' => $this->namaPengguna($pemenang),
            'kode_user' => (string) $pemenang->kode_user,
            'kamu' => (string) $pemenang->id === (string) $pengguna->id,
        ];
    }

    /**
     * Pilih aturan point yang sudah dipilih pada scan pending, lalu default booking/venue.
     */
    private function aturanScanUntukScanBaru(
        ?MahjongScan $scanSebelumnya,
        ?Booking $bookingScan,
        string $kodeBooking = '',
    ): ?Aturanmahjong {
        $aturanBooking = $this->aturanMahjong($this->aturanUtamaBooking($bookingScan));

        if ($aturanBooking !== null) {
            return $aturanBooking;
        }

        if ($scanSebelumnya === null || ! $this->bookingSama($scanSebelumnya, $kodeBooking)) {
            return null;
        }

        if (! empty($scanSebelumnya->id_aturanmahjong)) {
            $aturan = Aturanmahjong::query()->find($scanSebelumnya->id_aturanmahjong);

            if ($aturan !== null) {
                return $aturan;
            }
        }

        $aturanMain = trim((string) ($scanSebelumnya->aturan_main ?? ''));

        if ($aturanMain !== '') {
            return $this->aturanMahjong($aturanMain);
        }

        return null;
    }

    /**
     * Pertahankan aturan main yang sudah dipilih pada scan pending saat scan
     * ulang, tetapi hanya bila kode booking-nya masih sama.
     */
    private function aturanMainScanBaru(
        ?MahjongScan $scanSebelumnya,
        ?Booking $bookingScan,
        string $kodeBooking = '',
    ): ?string {
        $aturanBooking = $this->aturanUtamaBooking($bookingScan);

        if ($aturanBooking !== null) {
            return $aturanBooking;
        }

        if ($scanSebelumnya === null || ! $this->bookingSama($scanSebelumnya, $kodeBooking)) {
            return null;
        }

        $aturanMain = trim((string) ($scanSebelumnya->aturan_main ?? ''));

        return $aturanMain !== '' ? $aturanMain : null;
    }

    private function bookingSama(MahjongScan $scan, string $kodeBooking): bool
    {
        return trim((string) ($scan->kode_booking ?? '')) === trim($kodeBooking);
    }

    /**
     * Bila booking/meja sudah punya aturan, simpan id aturan yang benar-benar
     * dipakai agar tidak tertimpa pilihan aturan point dari scan sebelumnya.
     */
    private function idAturanScanBaru(
        ?MahjongScan $scanSebelumnya,
        ?Aturanmahjong $aturanScan,
        ?Booking $bookingScan,
    ): ?int {
        if ($this->aturanUtamaBooking($bookingScan) !== null) {
            return $aturanScan?->id;
        }

        return $scanSebelumnya?->id_aturanmahjong;
    }

    /**
     * Aturan main yang melekat pada booking aktif, dipakai agar poin dan rank
     * mencerminkan aturan main yang sebenarnya dipakai pemain saat bermain.
     */
    private function aturanUtamaBooking(?Booking $booking): ?string
    {
        if (! $booking) {
            return null;
        }

        $meja = Meja::query()
            ->with('vanue:id,aturan_main_mode,aturan_main_default,aturan_main_options')
            ->find($booking->id_meja);
        $efektif = $meja?->aturanMainEfektif();

        // Aturan meja mode tetap selalu menang, termasuk bila admin baru
        // mengubahnya setelah booking dibuat. Mode bebas memakai pilihan user
        // yang tersimpan pada booking.
        if (($efektif['mode'] ?? null) === 'tetap' && filled($efektif['fixed'] ?? null)) {
            return trim((string) $efektif['fixed']);
        }

        if (filled($booking->aturan_main)) {
            return trim((string) $booking->aturan_main);
        }

        return $efektif['fixed'] ?? null;
    }

    private function aturanMainUntukRank(?string $kodeUser, ?string $kodeBooking = null): ?string
    {
        if (! $kodeUser) {
            return null;
        }

        // Sebelum memakai riwayat pemain, coba tentukan aturan main dari sesi
        // scan yang menang. Ini lebih akurat daripada mengambil booking terakhir
        // pemain secara global.
        $booking = filled($kodeBooking)
            ? $this->jadwalBooking->bookingAktif((string) $kodeBooking)
            : null;

        if ($booking === null) {
            $booking = Booking::query()
                ->where('id_pengguna', function ($query) use ($kodeUser) {
                    $query->select('id')->from('penggunas')->where('kode_user', $kodeUser)->limit(1);
                })
                ->where('status_hapus', '!=', '1')
                ->whereNotNull('aturan_main')
                ->where('aturan_main', '!=', '')
                ->orderByDesc('tgl_main')
                ->orderByDesc('id')
                ->first(['aturan_main']);
        }

        if ($booking?->aturan_main) {
            return trim((string) $booking->aturan_main);
        }

        if (! $booking) {
            return null;
        }

        $meja = Meja::query()
            ->with('vanue:id,aturan_main_mode,aturan_main_default,aturan_main_options')
            ->find($booking->id_meja);

        return $meja?->aturanMainEfektif()['fixed'] ?? null;
    }

    private function namaPengguna(Pengguna $pengguna): string
    {
        $nama = trim(($pengguna->nama_depan ?? '').' '.($pengguna->nama_balakang ?? ''));

        return $nama !== '' ? $nama : (string) $pengguna->kode_user;
    }

    /**
     * @param  array<string, int>  $transfer
     */
    private function ringkasanTransfer(Pengguna $pemenang, array $transfer, int $total): string
    {
        $pemain = Pengguna::query()
            ->whereIn('id', array_keys($transfer))
            ->get()
            ->keyBy(fn (Pengguna $item): string => (string) $item->id);

        $bagian = collect([$this->namaPengguna($pemenang).' +'.$total]);

        foreach ($transfer as $id => $jumlah) {
            $penerima = $pemain->get((string) $id);
            $nama = $penerima ? $this->namaPengguna($penerima) : (string) $id;
            $bagian->push($nama.' -'.$jumlah);
        }

        return $bagian->implode(', ');
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiScan(Request $request, Pengguna $pengguna, bool $denganGambar): array
    {
        $anggotaMeja = $this->temanBermain->idAnggotaMeja($pengguna);
        $aturan = [
            'kode_booking' => Pengaturanscanpoint::wajibKodeBooking()
                ? ['required', 'string', 'max:50']
                : ['nullable', 'string', 'max:50'],
            'seat_wind' => ['required', 'string', 'in:z1,z2,z3,z4'],
            'round_wind' => ['nullable', 'string', 'in:z1,z2,z3,z4'],
            'self_draw' => ['nullable', 'boolean'],
            'concealed' => ['nullable', 'boolean'],
            'three_concealed_pungs' => ['nullable', 'boolean'],
            'winning_tile' => $this->aturanWinningTile(),
            'no_flowers' => ['nullable', 'boolean'],
            'last_tile' => ['nullable', 'boolean'],
            'robbing_kong' => ['nullable', 'boolean'],
            'kong_replacement' => ['nullable', 'boolean'],
            'double_kong' => ['nullable', 'boolean'],
            'bonus_replacement' => ['nullable', 'boolean'],
            'heavenly' => ['nullable', 'boolean'],
            'earthly' => ['nullable', 'boolean'],
            'blessing' => ['nullable', 'boolean'],
            'joker_kind' => ['nullable', 'string', Rule::in($this->pilihanJokerKind())],
            'pemenang_id' => [
                'nullable',
                'string',
                'required_with:sumber_kemenangan',
                Rule::in($anggotaMeja),
            ],
            'sumber_kemenangan' => [
                'nullable',
                'string',
                'required_with:pemenang_id',
                Rule::in([self::SUMBER_TARIK_SENDIRI, self::SUMBER_MAKAN_BUANGAN]),
            ],
            'id_pembuang' => [
                'nullable',
                'string',
                'exclude_unless:sumber_kemenangan,'.self::SUMBER_MAKAN_BUANGAN,
                'required_if:sumber_kemenangan,'.self::SUMBER_MAKAN_BUANGAN,
                Rule::in($anggotaMeja),
            ],
        ];

        if ($denganGambar) {
            $aturan['image'] = ['required', 'image', 'mimes:jpg,jpeg,png,webp'];
        }

        $validated = $request->validate($aturan, [
            'kode_booking.required' => 'Kode booking wajib diisi sebelum scan point.',
            'image.required' => 'Foto susunan mahjong wajib diambil.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Foto harus berformat JPG, JPEG, PNG, atau WEBP.',
            'seat_wind.required' => 'Pilih posisi duduk dulu sebelum scan susunan mahjong.',
            'seat_wind.in' => 'Posisi duduk tidak dikenal.',
            'round_wind.in' => 'Angin meja tidak dikenal.',
            'pemenang_id.required_with' => 'Pilih siapa yang menang dulu.',
            'pemenang_id.in' => 'Pemenang harus salah satu pemain di meja ini.',
            'sumber_kemenangan.required_with' => 'Pilih sumber kemenangan dulu.',
            'sumber_kemenangan.in' => 'Sumber kemenangan tidak dikenal.',
            'id_pembuang.required_if' => 'Pilih pemain yang membuang ubin.',
            'id_pembuang.in' => 'Pemain yang membuang harus salah satu pemain di meja ini.',
        ]);

        if (
            ($validated['sumber_kemenangan'] ?? null) === self::SUMBER_MAKAN_BUANGAN
            && (string) ($validated['pemenang_id'] ?? '') === (string) ($validated['id_pembuang'] ?? '')
        ) {
            throw ValidationException::withMessages([
                'id_pembuang' => 'Pemain yang membuang tidak boleh sama dengan pemenang.',
            ]);
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{id_pemenang: string, sumber_kemenangan: string, id_pembuang: string|null}
     */
    private function metadataKemenangan(array $validated, Pengguna $pengguna): array
    {
        $kejadian = $this->normalisasiKejadianKhusus($validated);
        $sumber = $validated['sumber_kemenangan']
            ?? ((bool) ($kejadian['self_draw'] ?? false)
                ? self::SUMBER_TARIK_SENDIRI
                : self::SUMBER_MAKAN_BUANGAN);

        return [
            'id_pemenang' => (string) ($validated['pemenang_id'] ?? $pengguna->id),
            'sumber_kemenangan' => $sumber,
            'id_pembuang' => $sumber === self::SUMBER_MAKAN_BUANGAN && isset($validated['id_pembuang'])
                ? (string) $validated['id_pembuang']
                : null,
        ];
    }

    /**
     * Kejadian ganti kartu selalu memakai ubin dari dinding, jadi sumber
     * kemenangannya mengikuti tarik sendiri walaupun scanner awalnya menebak
     * buangan.
     *
     * @param  array<string, mixed>  $opsi
     */
    private function kejadianSelfDraw(array $opsi): bool
    {
        return (bool) ($opsi['kong_replacement'] ?? false)
            || (bool) ($opsi['double_kong'] ?? false)
            || (bool) ($opsi['bonus_replacement'] ?? false)
            || (bool) ($opsi['heavenly'] ?? false)
            || (bool) ($opsi['earthly'] ?? false);
    }

    /**
     * Samakan kejadian khusus sebelum disimpan atau dihitung ulang, supaya
     * aturan Tilerank tetap berlaku walaupun payload tidak dinormalisasi UI.
     *
     * @param  array<string, mixed>  $opsi
     * @return array<string, mixed>
     */
    private function normalisasiKejadianKhusus(array $opsi): array
    {
        if ($opsi['double_kong'] ?? false) {
            $opsi['kong_replacement'] = false;
        }

        if (($opsi['heavenly'] ?? false) || ($opsi['earthly'] ?? false) || ($opsi['blessing'] ?? false)) {
            $opsi['kong_replacement'] = false;
            $opsi['double_kong'] = false;
            $opsi['bonus_replacement'] = false;
            $opsi['earthly'] = ($opsi['earthly'] ?? false) && ! ($opsi['blessing'] ?? false);
            $opsi['heavenly'] = ($opsi['heavenly'] ?? false)
                && ! ($opsi['earthly'] ?? false)
                && ! ($opsi['blessing'] ?? false);
        }

        if ($this->kejadianSelfDraw($opsi)) {
            $opsi['self_draw'] = true;
        }

        if ($opsi['earthly'] ?? false) {
            $opsi['self_draw'] = true;
        }

        if ($opsi['blessing'] ?? false) {
            $opsi['self_draw'] = false;
        }

        if ($opsi['heavenly'] ?? false) {
            $opsi['seat_wind'] = 'z1';
        } elseif (
            (($opsi['earthly'] ?? false) || ($opsi['blessing'] ?? false))
            && (! ($opsi['seat_wind'] ?? null) || ($opsi['seat_wind'] ?? null) === 'z1')
        ) {
            $opsi['seat_wind'] = 'z2';
        }

        return $opsi;
    }

    /**
     * @param  array<string, mixed>  $opsi
     * @return array<string, mixed>
     */
    private function kolomOpsi(array $opsi): array
    {
        return [
            'seat_wind' => $opsi['seat_wind'],
            'round_wind' => $opsi['round_wind'],
            'is_self_draw' => $opsi['self_draw'],
            'is_concealed' => $opsi['concealed'],
            'is_three_concealed_pungs' => $opsi['three_concealed_pungs'],
            'winning_tile' => $opsi['winning_tile'],
            'is_no_flowers' => $opsi['no_flowers'],
            'is_last_tile' => $opsi['last_tile'],
            'is_robbing_kong' => $opsi['robbing_kong'],
            'is_kong_replacement' => $opsi['kong_replacement'],
            'is_double_kong' => $opsi['double_kong'],
            'is_bonus_replacement' => $opsi['bonus_replacement'],
            'is_heavenly' => $opsi['heavenly'],
            'is_earthly' => $opsi['earthly'],
            'is_blessing' => $opsi['blessing'],
            'joker_count' => $opsi['joker_count'] ?? 0,
            'joker_kind' => $opsi['joker_kind'] ?? 'none',
            'pakai_joker' => (bool) ($opsi['pakai_joker'] ?? false),
        ];
    }

    private function discardScanPending(Pengguna $pengguna): void
    {
        MahjongScan::query()
            ->where('id_pengguna', (string) $pengguna->id)
            ->where('status', 'pending')
            ->update(['status' => 'discarded']);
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
     * Ubin kemenangan hanya boleh memakai kode kartu yang dikenal aplikasi.
     *
     * @return array<int, mixed>
     */
    private function aturanWinningTile(): array
    {
        return ['nullable', 'string', Rule::in(array_column($this->kombinasi->daftarKartu(), 'code'))];
    }

    private function winningTile(mixed $nilai): ?string
    {
        if (! is_string($nilai) || $nilai === '') {
            return null;
        }

        return $this->kombinasi->normalisasiKode($nilai);
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiPermintaanKartu(Request $request): array
    {
        return $request->validate([
            'tiles' => ['array'],
            'tiles.*' => ['string'],
            'seat_wind' => ['required', 'string', 'in:z1,z2,z3,z4'],
            'round_wind' => ['nullable', 'string', 'in:z1,z2,z3,z4'],
            'self_draw' => ['nullable', 'boolean'],
            'concealed' => ['nullable', 'boolean'],
            'three_concealed_pungs' => ['nullable', 'boolean'],
            'winning_tile' => $this->aturanWinningTile(),
            'no_flowers' => ['nullable', 'boolean'],
            'last_tile' => ['nullable', 'boolean'],
            'robbing_kong' => ['nullable', 'boolean'],
            'kong_replacement' => ['nullable', 'boolean'],
            'double_kong' => ['nullable', 'boolean'],
            'bonus_replacement' => ['nullable', 'boolean'],
            'heavenly' => ['nullable', 'boolean'],
            'earthly' => ['nullable', 'boolean'],
            'blessing' => ['nullable', 'boolean'],
            'joker_count' => ['nullable', 'integer', 'min:0', 'max:8'],
            'joker_kind' => ['nullable', 'string', Rule::in($this->pilihanJokerKind())],
            'pakai_joker' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{seat_wind: string|null, round_wind: string|null, self_draw: bool, concealed: bool, three_concealed_pungs: bool, winning_tile: string|null, no_flowers: bool, last_tile: bool, robbing_kong: bool, kong_replacement: bool, double_kong: bool, bonus_replacement: bool, heavenly: bool, earthly: bool, blessing: bool, joker_count: int, joker_kind: string, pakai_joker: bool}
     */
    private function opsiPermintaanKartu(array $validated, MahjongScan $scan): array
    {
        $opsi = [
            'seat_wind' => $validated['seat_wind'] ?? $scan->seat_wind,
            'round_wind' => $validated['round_wind'] ?? $scan->round_wind,
            'self_draw' => array_key_exists('self_draw', $validated)
                ? (bool) $validated['self_draw']
                : (bool) $scan->is_self_draw,
            'concealed' => array_key_exists('concealed', $validated)
                ? (bool) $validated['concealed']
                : (bool) $scan->is_concealed,
            'three_concealed_pungs' => array_key_exists('three_concealed_pungs', $validated)
                ? (bool) $validated['three_concealed_pungs']
                : (bool) $scan->is_three_concealed_pungs,
            'winning_tile' => array_key_exists('winning_tile', $validated)
                ? $this->winningTile($validated['winning_tile'])
                : $scan->winning_tile,
            'no_flowers' => array_key_exists('no_flowers', $validated)
                ? (bool) $validated['no_flowers']
                : (bool) $scan->is_no_flowers,
            'last_tile' => array_key_exists('last_tile', $validated)
                ? (bool) $validated['last_tile']
                : (bool) $scan->is_last_tile,
            'robbing_kong' => array_key_exists('robbing_kong', $validated)
                ? (bool) $validated['robbing_kong']
                : (bool) $scan->is_robbing_kong,
            'kong_replacement' => array_key_exists('kong_replacement', $validated)
                ? (bool) $validated['kong_replacement']
                : (bool) $scan->is_kong_replacement,
            'double_kong' => array_key_exists('double_kong', $validated)
                ? (bool) $validated['double_kong']
                : (bool) $scan->is_double_kong,
            'bonus_replacement' => array_key_exists('bonus_replacement', $validated)
                ? (bool) $validated['bonus_replacement']
                : (bool) $scan->is_bonus_replacement,
            'heavenly' => array_key_exists('heavenly', $validated)
                ? (bool) $validated['heavenly']
                : (bool) $scan->is_heavenly,
            'earthly' => array_key_exists('earthly', $validated)
                ? (bool) $validated['earthly']
                : (bool) $scan->is_earthly,
            'blessing' => array_key_exists('blessing', $validated)
                ? (bool) $validated['blessing']
                : (bool) $scan->is_blessing,
            'joker_count' => array_key_exists('joker_count', $validated)
                ? max(0, min(8, (int) $validated['joker_count']))
                : (int) $scan->joker_count,
            'joker_kind' => array_key_exists('joker_kind', $validated)
                ? (($validated['joker_kind'] ?? '') !== '' ? (string) $validated['joker_kind'] : 'none')
                : ((string) ($scan->joker_kind ?? 'none') !== '' ? (string) $scan->joker_kind : 'none'),
            'pakai_joker' => array_key_exists('pakai_joker', $validated)
                ? (bool) $validated['pakai_joker']
                : (bool) ($scan->is_using_joker ?? false),
        ];

        return $this->normalisasiKejadianKhusus($opsi);
    }

    /**
     * Ubin kemenangan yang mungkin dipilih: tebakan awal (null) dan setiap
     * ubin normal yang sedang ada di tangan.
     *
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
     * Tanda tangan skor mirip Tilerank: faan, status limit, dan rincian faan.
     * Rincian dipakai sebagai pengganti payment delta karena aplikasi ini
     * belum menyimpan rincian pembayaran per repaired hand.
     *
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

    /**
     * @param  array{id_pemenang: string, sumber_kemenangan: string, id_pembuang: string|null}  $metadata
     * @return array{seat_wind: string|null, round_wind: string|null, self_draw: bool, concealed: bool, three_concealed_pungs: bool, winning_tile: string|null, no_flowers: bool, last_tile: bool, robbing_kong: bool, kong_replacement: bool, double_kong: bool, bonus_replacement: bool, heavenly: bool, earthly: bool, blessing: bool, joker_count: int}
     */
    private function opsiHk(Request $request, array $metadata): array
    {
        $opsi = [
            'seat_wind' => $request->input('seat_wind') ?: null,
            'round_wind' => $request->input('round_wind') ?: null,
            'self_draw' => $metadata['sumber_kemenangan'] === self::SUMBER_TARIK_SENDIRI,
            'concealed' => $request->boolean('concealed'),
            'three_concealed_pungs' => $request->boolean('three_concealed_pungs'),
            'winning_tile' => $this->winningTile($request->input('winning_tile')),
            'no_flowers' => $request->boolean('no_flowers'),
            'last_tile' => $request->boolean('last_tile'),
            'robbing_kong' => $request->boolean('robbing_kong'),
            'kong_replacement' => $request->boolean('kong_replacement'),
            'double_kong' => $request->boolean('double_kong'),
            'bonus_replacement' => $request->boolean('bonus_replacement'),
            'heavenly' => $request->boolean('heavenly'),
            'earthly' => $request->boolean('earthly'),
            'blessing' => $request->boolean('blessing'),
            'joker_count' => max(0, min(8, (int) $request->input('joker_count', 0))),
            'joker_kind' => (string) ($request->input('joker_kind') ?: 'none'),
        ];

        return $this->normalisasiKejadianKhusus($opsi);
    }

    /**
     * Pilih layanan deteksi sesuai pengaturan admin. Mode Auto memakai Gemini
     * bila API key tersedia, lalu fallback ke OpenAI Vision.
     */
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
     * Deteksi kartu dengan penyedia utama, lalu otomatis pindah ke penyedia
     * lain bila penyedia utama gagal karena kuota, jaringan, atau balasan
     * tidak valid. Foto yang sama dipakai ulang agar pengguna tidak perlu
     * mengunggah ulang.
     *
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

    /**
     * @return array<string, int>
     */
    private function faanValues(?Aturanmahjong $aturan = null): array
    {
        $faan = $this->aturanFaan->faanValues($aturan);

        return [
            'chow' => $faan[AturanFaanService::KUNCI_CHOW] ?? 0,
            'pung' => $faan[AturanFaanService::KUNCI_PUNG] ?? 0,
            'kong' => $faan[AturanFaanService::KUNCI_KONG] ?? 0,
            'concealed' => $faan[AturanFaanService::KUNCI_CONCEALED_HAND] ?? 0,
            'selfDraw' => $faan[AturanFaanService::KUNCI_SELF_DRAW] ?? 0,
            'noFlowers' => $faan[AturanFaanService::KUNCI_NO_FLOWERS] ?? 0,
            'ownFlowers' => $faan[AturanFaanService::KUNCI_OWN_FLOWERS] ?? 0,
            'ownSeason' => $faan[AturanFaanService::KUNCI_OWN_SEASON] ?? 0,
            'lastTile' => $faan[AturanFaanService::KUNCI_LAST_TILE] ?? 0,
            'robbingKong' => $faan[AturanFaanService::KUNCI_ROBBING_THE_KONG] ?? 0,
            'kongReplacement' => $faan[AturanFaanService::KUNCI_WIN_ON_KONG_REPLACEMENT] ?? 0,
            'doubleKong' => $faan[AturanFaanService::KUNCI_WIN_ON_DOUBLE_KONG] ?? 0,
            'bonusReplacement' => $faan[AturanFaanService::KUNCI_WIN_ON_BONUS_REPLACEMENT] ?? 0,
            'heavenly' => $faan[AturanFaanService::KUNCI_HEAVENLY_HAND] ?? 0,
            'earthly' => $faan[AturanFaanService::KUNCI_EARTHLY_HAND] ?? 0,
            'blessing' => $faan[AturanFaanService::KUNCI_BLESSING_OF_MAN] ?? 0,
            'seatWindPung' => $faan[AturanFaanService::KUNCI_SEAT_WIND_PUNG] ?? 0,
            'prevailingWindPung' => $faan[AturanFaanService::KUNCI_PREVAILING_WIND_PUNG] ?? 0,
        ];
    }

    /**
     * Daftar kondisi tangan yang benar-benar dikonfigurasi pada aturan aktif.
     * Checkbox tanpa faan sengaja disembunyikan.
     *
     * @return array<int, array{key: string, label: string, hint: string, faan: int}>
     */
    private function kondisiTangan(?Aturanmahjong $aturan = null): array
    {
        $daftar = [];

        if ($this->aturanFaan->modePenilaian() === MahjongCombinationService::MODE_PB_ORMA) {
            // ORAMA tidak memakai faan keys HK; kondisi inti bisa diisi
            // walaupun kombinasi pendukungnya tidak aktif.
            return [
                ['key' => 'selfDraw', 'label' => 'Menang sendiri', 'hint' => 'ZI-MO · +1 + Pure Win; conversion 8x', 'faan' => 1],
                ['key' => 'concealed', 'label' => 'Kartu tertutup', 'hint' => 'Closed Hand; tidak ada set terbuka', 'faan' => 1],
            ];
        }

        foreach (self::KONDISI_TANGAN as $kunciFaan => $metadata) {
            if (! $this->aturanFaan->punyaFaan($kunciFaan, $aturan)) {
                continue;
            }

            $faan = $this->aturanFaan->faan($kunciFaan, $aturan);
            if ($faan <= 0) {
                continue;
            }

            $daftar[] = [
                ...$metadata,
                'label' => $this->aturanFaan->namaFaan($kunciFaan, $aturan) ?? $metadata['label'],
                'faan' => $faan,
            ];
        }

        return $daftar;
    }

    /**
     * @param  array<string, int>  $faan
     */
    private function ringkasanChicken(array $faan): string
    {
        return 'Chow '.$faan['chow'].' point · Pung '.$faan['pung'].' point · Kong '.$faan['kong']
            .' point · Own Flowers '.$faan['ownFlowers'].' point · Own Season '.$faan['ownSeason'].' point';
    }

    private function pesanAturanPoint(): string
    {
        return 'Aturan point belum dikonfigurasi. Aktifkan satu aturan mahjong dan lengkapi aturan dasar faan serta faan hand di admin.';
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadScan(MahjongScan $scan): array
    {
        return [
            'id' => $scan->id,
            'id_pemenang' => $scan->id_pemenang,
            'kode_booking' => $scan->kode_booking,
            'aturan_main' => $scan->aturan_main,
            'sumber_kemenangan' => $scan->sumber_kemenangan,
            'id_pembuang' => $scan->id_pembuang,
            'image_url' => MahjongScan::imageUrl($scan->image_path),
            'tiles' => $scan->tiles ?? [],
            'flowers' => array_values(array_filter(
                $scan->tiles ?? [],
                fn (string $tile): bool => str_starts_with($tile, 'f'),
            )),
            'combinations' => $scan->combinations ?? [],
            'unmatched' => $scan->unmatched ?? [],
            'message' => $scan->message,
            'is_winning_hand' => $scan->is_winning_hand,
            'points' => $scan->points,
            'scoring_mode' => $scan->scoring_mode ?? MahjongCombinationService::MODE_CHICKEN,
            'faan' => $scan->faan,
            'poin_orama' => ($scan->scoring_mode ?? '') === MahjongCombinationService::MODE_PB_ORMA ? (int) $scan->faan : null,
            'poin_total' => ($scan->scoring_mode ?? '') === MahjongCombinationService::MODE_PB_ORMA ? (int) $scan->faan : null,
            'konversi' => ($scan->scoring_mode ?? '') === MahjongCombinationService::MODE_PB_ORMA
                ? (($scan->sumber_kemenangan ?? '') === self::SUMBER_MAKAN_BUANGAN ? 'HU' : 'ZM')
                : null,
            'faan_details' => $scan->faan_details ?? [],
            'seat_wind' => $scan->seat_wind,
            'round_wind' => $scan->round_wind,
            'is_self_draw' => (bool) $scan->is_self_draw,
            'is_concealed' => (bool) $scan->is_concealed,
            'is_three_concealed_pungs' => (bool) $scan->is_three_concealed_pungs,
            'winning_tile' => $scan->winning_tile,
            'is_no_flowers' => (bool) $scan->is_no_flowers,
            'is_last_tile' => (bool) $scan->is_last_tile,
            'is_robbing_kong' => (bool) $scan->is_robbing_kong,
            'is_kong_replacement' => (bool) $scan->is_kong_replacement,
            'is_double_kong' => (bool) $scan->is_double_kong,
            'is_bonus_replacement' => (bool) $scan->is_bonus_replacement,
            'is_heavenly' => (bool) $scan->is_heavenly,
            'is_earthly' => (bool) $scan->is_earthly,
            'is_blessing' => (bool) $scan->is_blessing,
            'joker_count' => (int) $scan->joker_count,
            'joker_kind' => $scan->joker_kind ?? 'none',
            'is_using_joker' => (bool) ($scan->is_using_joker ?? false),
            'status' => $scan->status,
            'sudah_dihitung' => $scan->dihitung_at !== null || filled($scan->image_path),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadRiwayat(MahjongScan $scan): array
    {
        $pengguna = Pengguna::query()->whereKey((string) $scan->id_pengguna)->first();
        $anggotaMeja = $this->idAnggotaMejaScan($scan, $pengguna);

        $pratinjau = $this->pembayaran->pratinjau($scan, $this->aturanPoint($scan), $anggotaMeja);

        $aturan = $this->aturanPoint($scan);

        return [
            'id' => $scan->id,
            'image_url' => MahjongScan::imageUrl($scan->image_path),
            'tiles' => $scan->tiles ?? [],
            'combinations' => $scan->combinations ?? [],
            'points' => $scan->points,
            'pembayaran_total' => $pratinjau['total'] ?? null,
            'pembayaran_jenis' => $pratinjau['jenis'] ?? null,
            'pembayaran_rincian' => $pratinjau,
            'scoring_mode' => $scan->scoring_mode ?? MahjongCombinationService::MODE_CHICKEN,
            'faan' => $scan->faan,
            'faan_details' => $scan->faan_details ?? [],
            'id_aturanmahjong' => $scan->id_aturanmahjong,
            'aturan_id' => $aturan?->id,
            'aturan_kode' => $aturan?->kode,
            'aturan_nama' => $aturan?->nama_aturan ?? $scan->aturan_main,
            'aturan_main' => $scan->aturan_main,
            'sistem_penilaian' => $aturan?->sistem_penilaian ?? $scan->scoring_mode,
            'sumber_kemenangan' => $scan->sumber_kemenangan,
            'id_pembuang' => $scan->id_pembuang,
            'id_pemenang' => $scan->id_pemenang,
            'confirmed_at' => $scan->confirmed_at?->toIso8601String(),
        ];
    }

    private function pastikanMilik(?Pengguna $pengguna, MahjongScan $scan): void
    {
        if (! $pengguna || (string) $scan->id_pengguna !== (string) $pengguna->id) {
            abort(404);
        }
    }

    /**
     * Anggota meja yang dipakai untuk membagi point scan: peserta meja dari
     * halaman meja, atau grup teman bermain untuk scan halaman point.
     *
     * @return array<int, string>
     */
    private function idAnggotaMejaScan(MahjongScan $scan, ?Pengguna $pengguna): array
    {
        if ($scan->meja_id !== null) {
            return $scan->idAnggotaMeja();
        }

        return $pengguna !== null ? $this->temanBermain->idAnggotaMeja($pengguna) : [];
    }

    private function currentPengguna(Request $request): ?Pengguna
    {
        $id = $request->session()->get('pengguna_id');

        return $id ? Pengguna::query()->find($id) : null;
    }
}
