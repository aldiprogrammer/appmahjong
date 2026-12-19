<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Aturanmahjong;
use App\Models\Meja;
use App\Models\MejaPemain;
use App\Models\PengaturanAi;
use App\Services\AturanFaanService;
use App\Services\GeminiMahjongDetector;
use App\Services\MahjongCombinationService;
use App\Services\OpenAiMahjongDetector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
        $kodeKartu = array_merge(
            array_column($this->kombinasi->daftarKartu(), 'code'),
            ['j'],
        );

        $validated = $request->validate([
            'kursi' => ['required', 'integer', 'between:0,3'],
            'tiles' => ['required', 'array', 'min:1'],
            'tiles.*' => ['string', Rule::in($kodeKartu)],
            'concealed' => ['nullable', 'boolean'],
            'self_draw' => ['nullable', 'boolean'],
            'winning_tile' => ['nullable', 'string', Rule::in($kodeKartu)],
        ], [
            'kursi.required' => 'Pilih pemain yang menang terlebih dahulu.',
            'kursi.between' => 'Posisi kursi pemenang tidak valid.',
            'tiles.required' => 'Susun ubin tangan pemenang terlebih dahulu.',
            'tiles.min' => 'Susun ubin tangan pemenang terlebih dahulu.',
            'tiles.*.in' => 'Ada ubin yang tidak dikenali.',
        ]);

        $pemain = MejaPemain::query()
            ->where('meja_id', $meja->id)
            ->where('kursi', (int) $validated['kursi'])
            ->first();

        if (! $pemain) {
            throw ValidationException::withMessages([
                'kursi' => 'Pemain di kursi tersebut tidak ditemukan di meja ini.',
            ]);
        }

        $aturan = $this->aturanUntukMeja($meja);

        if (! $aturan || ! $this->aturanFaan->terkonfigurasi($aturan)) {
            return response()->json([
                'message' => 'Aturan main belum dikonfigurasi. Aktifkan satu aturan mahjong dan lengkapi aturan dasar faan serta faan hand di admin.',
            ], 422);
        }

        $this->kombinasi->gunakanAturan($aturan);

        $mode = $this->aturanFaan->modePenilaian($aturan);
        $tiles = $this->kombinasi->normalisasi($validated['tiles']);
        $adaBunga = collect($tiles)->contains(fn (string $tile): bool => $tile[0] === 'f');

        $opsi = [
            'seat_wind' => self::ANGIN_KURSI[(int) $validated['kursi']],
            'round_wind' => 'z1',
            'self_draw' => $request->boolean('self_draw'),
            'no_flowers' => ! $adaBunga,
            'winning_tile' => $validated['winning_tile'] ?? null,
        ];

        $concealedDikirim = $request->exists('concealed') && $validated['concealed'] !== null;

        if (! $concealedDikirim) {
            return $this->bandingkanBukaan($tiles, $mode, $opsi);
        }

        $hasil = $this->kombinasi->analisa($tiles, $mode, [
            ...$opsi,
            'concealed' => (bool) $validated['concealed'],
        ]);

        return response()->json([
            'nama_pemenang' => $pemain->nama,
            'kursi' => (int) $pemain->kursi,
            'nama_aturan' => (string) ($aturan->nama_aturan ?: $aturan->kode),
            'mode' => $mode,
            'concealed' => (bool) $validated['concealed'],
            'tiles' => $hasil['tiles'] ?? $tiles,
            'is_winning_hand' => (bool) ($hasil['is_winning_hand'] ?? false),
            'faan' => (int) ($hasil['faan'] ?? 0),
            'points' => (int) ($hasil['points'] ?? 0),
            'scoring_mode' => (string) ($hasil['scoring_mode'] ?? $mode),
            'faan_details' => $hasil['faan_details'] ?? [],
            'combinations' => $hasil['combinations'] ?? [],
            'unmatched' => $hasil['unmatched'] ?? [],
            'message' => (string) ($hasil['message'] ?? ''),
        ]);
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
