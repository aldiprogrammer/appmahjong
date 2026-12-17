<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Aturanpembayaran;
use App\Models\Faanhand;
use App\Services\AturanFaanService;
use App\Services\MahjongCombinationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AturanMahjongController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $aturanMahjongs = Aturanmahjong::query()
            ->withCount('faanHands')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('kode', 'like', "%{$search}%")
                        ->orWhere('nama_aturan', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('is_active')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/AturanMahjong/Index', [
            'aturanMahjongs' => $aturanMahjongs,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function show(Aturanmahjong $aturanMahjong): Response
    {
        $aturanMahjong->load([
            'aturanDasarFaans' => fn ($query) => $query->orderBy('id'),
            'faanHands' => fn ($query) => $query->with('kategoriFaan:id,nama')->orderBy('id'),
            'aturanPembayarans' => fn ($query) => $query->orderByDesc('is_active')->orderByDesc('id'),
        ]);

        $dasar = $aturanMahjong->aturanDasarFaans->first();
        $pembayaran = $aturanMahjong->aturanPembayarans->first();

        $faanHands = $aturanMahjong->faanHands
            ->map(fn (Faanhand $faanHand): array => [
                'id' => $faanHand->id,
                'kode' => trim((string) $faanHand->kode) !== '' ? (string) $faanHand->kode : '-',
                'nama' => trim((string) $faanHand->nama_faan) !== '' ? (string) $faanHand->nama_faan : (string) $faanHand->inggris,
                'inggris' => (string) $faanHand->inggris,
                'label_hasil' => (string) ($faanHand->label_hasil ?? ''),
                'kategori' => trim((string) $faanHand->kategoriFaan?->nama) !== '' ? (string) $faanHand->kategoriFaan?->nama : 'Lainnya',
                'faan' => (int) $faanHand->faan,
                'faan_asli' => $faanHand->faan_asli !== null ? (int) $faanHand->faan_asli : null,
                'point_pakai_joker' => $faanHand->point_pakai_joker !== null ? (int) $faanHand->point_pakai_joker : null,
                'is_active' => (bool) $faanHand->is_active,
                'per_kejadian' => (bool) $faanHand->per_kejadian,
                'kelompok_eksklusif' => (string) ($faanHand->kelompok_eksklusif ?? ''),
                'pola_kartu' => (string) ($faanHand->pola_kartu ?? ''),
            ])
            ->values();

        $grupFaan = $faanHands
            ->groupBy('kategori')
            ->sortKeys()
            ->map(fn ($items, string $kategori): array => [
                'kategori' => $kategori,
                'jumlah' => $items->count(),
                'items' => $items->values()->all(),
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/AturanMahjong/Show', [
            'aturan' => [
                'id' => $aturanMahjong->id,
                'kode' => $aturanMahjong->kode,
                'nama_aturan' => $aturanMahjong->nama_aturan,
                'keterangan' => $aturanMahjong->keterangan,
                'sistem_penilaian' => $aturanMahjong->sistem_penilaian,
                'is_active' => (bool) $aturanMahjong->is_active,
            ],
            'dasar' => $dasar === null ? null : [
                'id' => $dasar->id,
                'minimal_faan' => (int) $dasar->minimal_faan,
                'batas_faan' => (int) $dasar->batas_faan,
                'hitung_kelipatan' => (bool) $dasar->hitung_kelipatan,
                'poin_dasar' => (int) $dasar->poin_dasar,
                'pangkat' => (float) $dasar->pangkat,
                'faan_dasar' => (int) $dasar->faan_dasar,
                'minimal_point' => (int) $dasar->minimal_point,
                'maksimal_point' => $dasar->maksimal_point !== null ? (int) $dasar->maksimal_point : null,
            ],
            'pembayaran' => $pembayaran === null ? null : [
                'id' => $pembayaran->id,
                'nama' => $pembayaran->nama,
                'kode' => $pembayaran->kode,
                'mode_pembayaran' => $pembayaran->mode_pembayaran,
                'pola_buangan' => $pembayaran->pola_buangan,
                'pola_zimo' => $pembayaran->pola_zimo,
                'kali_tarik_sendiri' => (int) $pembayaran->kali_tarik_sendiri,
                'tetap_tarik_sendiri' => (int) $pembayaran->tetap_tarik_sendiri,
                'kali_pembuang' => (int) $pembayaran->kali_pembuang,
                'tetap_pembuang' => (int) $pembayaran->tetap_pembuang,
                'kali_lainnya' => (int) $pembayaran->kali_lainnya,
                'tetap_lainnya' => (int) $pembayaran->tetap_lainnya,
                'orama_kali_zimo' => (int) $pembayaran->orama_kali_zimo,
                'orama_kali_makan_buangan' => (int) $pembayaran->orama_kali_makan_buangan,
                'orama_kali_lainnya' => (int) $pembayaran->orama_kali_lainnya,
                'is_active' => (bool) $pembayaran->is_active,
            ],
            'opsiBuangan' => $this->opsiPola(Aturanpembayaran::POLA_BUANGAN),
            'opsiZimo' => $this->opsiPola(Aturanpembayaran::POLA_ZIMO),
            'grupFaan' => $grupFaan,
            'menggunakanJoker' => $aturanMahjong->sistem_penilaian === MahjongCombinationService::MODE_PB_ORAMA
                || $faanHands->contains(fn (array $item): bool => $item['point_pakai_joker'] !== null),
            'ringkasan' => [
                'total_faan' => $faanHands->count(),
                'faan_aktif' => $faanHands->where('is_active', true)->count(),
                'jumlah_kategori' => count($grupFaan),
                'faan_tertinggi' => (int) ($faanHands->max('faan') ?? 0),
            ],
        ]);
    }

    public function kodeBaru(): JsonResponse
    {
        return response()->json([
            'kode' => $this->kodeMahjongBaru(),
        ]);
    }

    /**
     * Perbarui nilai faan dan point joker langsung dari halaman detail aturan.
     */
    public function updateFaan(Request $request, Aturanmahjong $aturanMahjong): RedirectResponse
    {
        $validated = $request->validate([
            'faan' => ['required', 'array'],
            'faan.*.id' => ['required', 'integer', Rule::exists('faanhands', 'id')],
            'faan.*.faan' => ['required', 'integer', 'min:0', 'max:999'],
            'faan.*.point_pakai_joker' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'faan.*.is_active' => ['nullable', 'boolean'],
        ], [
            'faan.required' => 'Daftar faan wajib diisi.',
            'faan.*.id.exists' => 'Faan hand yang dipilih tidak ditemukan.',
            'faan.*.faan.required' => 'Nilai faan wajib diisi.',
            'faan.*.faan.integer' => 'Nilai faan harus berupa angka bulat.',
            'faan.*.faan.min' => 'Nilai faan tidak boleh kurang dari 0.',
            'faan.*.faan.max' => 'Nilai faan maksimal 999.',
            'faan.*.point_pakai_joker.integer' => 'Point pakai joker harus berupa angka bulat.',
            'faan.*.point_pakai_joker.min' => 'Point pakai joker tidak boleh kurang dari 0.',
        ]);

        $faanHands = Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturanMahjong->id)
            ->whereIn('id', collect($validated['faan'])->pluck('id')->map(fn ($id): int => (int) $id)->all())
            ->get()
            ->keyBy('id');

        DB::transaction(function () use ($validated, $faanHands): void {
            foreach ($validated['faan'] as $item) {
                $faanHand = $faanHands->get((int) $item['id']);

                if ($faanHand === null) {
                    continue;
                }

                $joker = $item['point_pakai_joker'] ?? null;

                $faanHand->update([
                    'faan' => (string) max(0, (int) $item['faan']),
                    'point_pakai_joker' => $joker === null || $joker === '' ? null : max(0, (int) $joker),
                    'is_active' => (bool) ($item['is_active'] ?? false),
                ]);
            }
        });

        return redirect()
            ->back()
            ->with('success', 'Nilai faan berhasil diperbarui.');
    }

    /**
     * Wizard pembuatan aturan: identitas, cara hitung, pilihan faan, ringkasan.
     * Daftar faan dimulai kosong; katalog hanya dipakai sebagai pilihan.
     */
    public function wizard(): Response
    {
        $sumber = Aturanmahjong::query()
            ->where('is_active', true)
            ->first()
            ?? Aturanmahjong::query()->orderBy('id')->first();

        $katalogFaan = $sumber === null ? [] : $this->katalogFaan($sumber);
        $sumberAturan = Aturanmahjong::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Aturanmahjong $aturan): array => [
                'id' => $aturan->id,
                'kode' => $aturan->kode,
                'nama_aturan' => $aturan->nama_aturan,
                'katalog_faan' => $this->katalogFaan($aturan),
            ])
            ->filter(fn (array $aturan): bool => $aturan['katalog_faan'] !== [])
            ->values()
            ->all();

        return Inertia::render('Admin/AturanMahjong/Wizard', [
            'kodeAwal' => $this->kodeMahjongBaru(),
            'sumberNama' => $sumber?->nama_aturan,
            'katalogFaan' => $katalogFaan,
            'sumberAturan' => $sumberAturan,
            'opsiBuangan' => $this->opsiPola(Aturanpembayaran::POLA_BUANGAN),
            'opsiZimo' => $this->opsiPola(Aturanpembayaran::POLA_ZIMO),
        ]);
    }

    /**
     * Opsi pola pembayaran untuk langkah terakhir wizard.
     *
     * @param  array<string, array{label: string, deskripsi: string, nilai: array<string, int>}>  $pola
     * @return array<int, array{value: string, label: string, deskripsi: string, nilai: array<string, int>}>
     */
    private function opsiPola(array $pola): array
    {
        return collect($pola)
            ->map(fn (array $item, string $kunci): array => [
                'value' => $kunci,
                'label' => $item['label'],
                'deskripsi' => $item['deskripsi'],
                'nilai' => $item['nilai'],
            ])
            ->values()
            ->all();
    }

    /**
     * Katalog faan per aturan mahjong, dipakai sebagai pola yang bisa disalin
     * ke aturan baru tanpa memasukkan faan hand satu per satu.
     *
     * @return array<int, array{label: string, items: array<int, array{id: int, nama: string, inggris: string, faan: int, point_pakai_joker: int|null}>}>
     */
    private function katalogFaan(Aturanmahjong $aturan): array
    {
        return Faanhand::query()
            ->with('kategoriFaan:id,nama')
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->orderBy('id')
            ->get()
            ->groupBy(fn (Faanhand $faan): string => $this->labelKategori((string) $faan->kategoriFaan?->nama))
            ->map(fn ($items, string $label): array => [
                'label' => $label,
                'items' => $items->map(fn (Faanhand $faan): array => [
                    'id' => (int) $faan->id,
                    'nama' => $faan->nama_faan,
                    'inggris' => $faan->inggris,
                    'faan' => (int) $faan->faan,
                    'point_pakai_joker' => $faan->point_pakai_joker,
                ])->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Simpan seluruh hasil wizard dalam satu transaksi.
     */
    public function simpanWizard(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->wizardValidasi(), $this->wizardPesanValidasi());

        $chicken = $validated['sistem_penilaian'] === MahjongCombinationService::MODE_CHICKEN;

        $minimal = $chicken ? 0 : (int) $validated['minimal_faan'];
        $batas = $chicken ? 0 : (int) $validated['batas_faan'];
        $minimalPoint = max(0, (int) ($validated['minimal_point'] ?? 0));
        $maksimalPoint = $validated['maksimal_point'] ?? null;
        $maksimalPoint = $maksimalPoint === null || $maksimalPoint === ''
            ? null
            : max(0, (int) $maksimalPoint);

        if ($batas < $minimal) {
            throw ValidationException::withMessages([
                'batas_faan' => 'Batas faan tidak boleh lebih kecil dari minimal faan.',
            ]);
        }

        if ($maksimalPoint !== null && $maksimalPoint < $minimalPoint) {
            throw ValidationException::withMessages([
                'maksimal_point' => 'Maksimal point tidak boleh lebih kecil dari minimal point.',
            ]);
        }

        $aktif = $request->boolean('is_active');
        $keterangan = trim((string) ($validated['keterangan'] ?? ''));
        $hitungKelipatan = $chicken ? false : $request->boolean('hitung_kelipatan');
        $poinDasar = max(1, (int) ($validated['poin_dasar'] ?? 1));
        $pangkat = max(1.0, (float) ($validated['pangkat'] ?? 2));
        $faanDasar = $chicken ? 0 : max(0, (int) ($validated['faan_dasar'] ?? 0));
        $pilihan = collect($validated['faan_pilihan'] ?? [])
            ->unique('id_faan_sumber')
            ->values();
        $sumberFaan = Faanhand::query()
            ->whereIn('id', $pilihan->pluck('id_faan_sumber')->all())
            ->get()
            ->keyBy('id');
        $buatPembayaran = $request->boolean('buat_pembayaran');
        $polaBuangan = (string) ($validated['pola_buangan'] ?? 'pembuang_2_lainnya_1');
        $polaZimo = (string) ($validated['pola_zimo'] ?? 'tiap_1');
        $namaPembayaran = trim((string) ($validated['nama_pembayaran'] ?? ''));

        if ($namaPembayaran === '') {
            $namaPembayaran = $validated['nama_aturan'].' - Pembayaran';
        }

        $nilaiPembayaran = $chicken
            ? [
                'kali_tarik_sendiri' => 0,
                'tetap_tarik_sendiri' => max(0, (int) ($validated['tetap_tarik_sendiri'] ?? 6)),
                'kali_pembuang' => 0,
                'tetap_pembuang' => max(0, (int) ($validated['tetap_pembuang'] ?? 6)),
                'kali_lainnya' => 0,
                'tetap_lainnya' => max(0, (int) ($validated['tetap_lainnya'] ?? 4)),
                'mode_pembayaran' => ($validated['mode_pembayaran'] ?? 'transfer') === 'additive' ? 'additive' : 'transfer',
            ]
            : [
                ...Aturanpembayaran::POLA_BUANGAN[$polaBuangan]['nilai'],
                ...Aturanpembayaran::POLA_ZIMO[$polaZimo]['nilai'],
            ];

        DB::transaction(function () use ($validated, $keterangan, $minimal, $batas, $minimalPoint, $maksimalPoint, $aktif, $hitungKelipatan, $poinDasar, $pangkat, $faanDasar, $pilihan, $sumberFaan, $buatPembayaran, $namaPembayaran, $nilaiPembayaran): void {
            $aturan = Aturanmahjong::create([
                'kode' => $this->kodeMahjongBaru(),
                'nama_aturan' => $validated['nama_aturan'],
                'keterangan' => $keterangan !== '' ? $keterangan : null,
                'sistem_penilaian' => $validated['sistem_penilaian'],
                'is_active' => $aktif,
            ]);

            Aturandasarfaan::create([
                'id_aturanmahjong' => (string) $aturan->id,
                'minimal_faan' => $minimal,
                'batas_faan' => $batas,
                'hitung_kelipatan' => $hitungKelipatan,
                'poin_dasar' => $poinDasar,
                'pangkat' => $pangkat,
                'faan_dasar' => $faanDasar,
                'minimal_point' => $minimalPoint,
                'maksimal_point' => $maksimalPoint,
            ]);

            foreach ($pilihan as $item) {
                $sumber = $sumberFaan->get((int) $item['id_faan_sumber']);

                if ($sumber === null) {
                    continue;
                }

                Faanhand::create([
                    'id_aturanmahjong' => (string) $aturan->id,
                    'id_kategorifaan' => $sumber->id_kategorifaan,
                    'kode' => $sumber->kode ?? $this->kunciFaan((string) $sumber->inggris),
                    'nama_faan' => $sumber->nama_faan,
                    'inggris' => $sumber->inggris,
                    'label_hasil' => $sumber->label_hasil,
                    'pola_kartu' => $sumber->pola_kartu,
                    'syarat' => $sumber->syarat,
                    'is_active' => true,
                    'kelompok_eksklusif' => $sumber->kelompok_eksklusif,
                    'menggantikan' => $sumber->menggantikan,
                    'per_kejadian' => $sumber->per_kejadian,
                    'faan_asli' => $sumber->faan_asli,
                    'faan' => $validated['sistem_penilaian'] === MahjongCombinationService::MODE_CHICKEN
                        ? '0'
                        : (string) $item['faan'],
                    'point_pakai_joker' => $item['point_pakai_joker'] ?? $sumber->point_pakai_joker,
                ]);
            }

            if ($buatPembayaran) {
                Aturanpembayaran::query()
                    ->where('id_aturanmahjong', (string) $aturan->id)
                    ->update(['is_active' => false]);

                Aturanpembayaran::create([
                    'id_aturanmahjong' => (string) $aturan->id,
                    'nama' => $namaPembayaran,
                    'pengali_nilai' => 1,
                    'is_active' => true,
                    ...$nilaiPembayaran,
                ]);
            }
        });

        return redirect()
            ->route('admin.aturan-mahjongs.index')
            ->with('success', 'Aturan mahjong berhasil dibuat lewat wizard.');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi(), $this->pesanValidasi());

        $validated['kode'] = $this->kodeMahjongBaru();
        $validated['is_active'] = $request->boolean('is_active');
        $validated['keterangan'] = $this->normalisasiKeterangan($validated['keterangan'] ?? null);

        DB::transaction(function () use ($validated): void {
            Aturanmahjong::create($validated);
        });

        return redirect()
            ->route('admin.aturan-mahjongs.index')
            ->with('success', 'Aturan mahjong berhasil ditambahkan.');
    }

    public function update(Request $request, Aturanmahjong $aturanMahjong): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi(), $this->pesanValidasi());

        $validated['is_active'] = $request->boolean('is_active');
        $validated['keterangan'] = $this->normalisasiKeterangan($validated['keterangan'] ?? null);

        DB::transaction(function () use ($validated, $aturanMahjong): void {
            $aturanMahjong->update($validated);
        });

        return redirect()
            ->route('admin.aturan-mahjongs.index')
            ->with('success', 'Aturan mahjong berhasil diperbarui.');
    }

    public function destroy(Aturanmahjong $aturanMahjong): RedirectResponse
    {
        $aturanMahjong->delete();

        return redirect()
            ->route('admin.aturan-mahjongs.index')
            ->with('success', 'Aturan mahjong berhasil dihapus.');
    }

    /**
     * Keterangan kosong disimpan sebagai null agar kolom opsional tetap bersih.
     */
    private function normalisasiKeterangan(mixed $keterangan): ?string
    {
        $teks = trim((string) ($keterangan ?? ''));

        return $teks !== '' ? $teks : null;
    }

    /**
     * Kode aturan dibuat berurutan dan tetap unik.
     */
    private function kodeMahjongBaru(): string
    {
        $nomor = 1;

        do {
            $kode = sprintf('AM%03d', $nomor);
            $nomor++;
        } while (Aturanmahjong::query()->where('kode', $kode)->exists());

        return $kode;
    }

    /**
     * Kunci kanonik faan dari nama Inggris sumber, dipakai bila metadata
     * deklaratif belum tersedia pada baris sumber.
     */
    private function kunciFaan(string $inggris): string
    {
        return app(AturanFaanService::class)->kunci($inggris);
    }

    /**
     * Kelompok kategori disederhanakan supaya mudah dipilih di wizard.
     */
    private function labelKategori(string $nama): string
    {
        return match ($nama) {
            'Combo Tangan' => 'Set ubin',
            'Naga & Angin' => 'Ubin khusus',
            'Cara Menang' => 'Cara menang',
            'Bunga & Musim' => 'Bunga & musim',
            'Limit hand', 'Aturan Rumah' => 'Gabungan & limit',
            default => $nama !== '' ? $nama : 'Lainnya',
        };
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function wizardValidasi(): array
    {
        return [
            'nama_aturan' => ['required', 'string', 'max:200'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'sistem_penilaian' => ['required', 'string', 'in:chicken,hk,pb_orama,mcr'],
            'is_active' => ['nullable', 'boolean'],
            'minimal_faan' => ['required', 'integer', 'min:0'],
            'batas_faan' => ['required', 'integer', 'min:0'],
            'hitung_kelipatan' => ['nullable', 'boolean'],
            'poin_dasar' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'pangkat' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'faan_dasar' => ['nullable', 'integer', 'min:0'],
            'minimal_point' => ['nullable', 'integer', 'min:0'],
            'maksimal_point' => ['nullable', 'integer', 'min:0'],
            'faan_pilihan' => ['nullable', 'array'],
            'faan_pilihan.*.id_faan_sumber' => ['required', 'integer', Rule::exists('faanhands', 'id')],
            'faan_pilihan.*.faan' => ['required', 'integer', 'min:0', 'max:999'],
            'faan_pilihan.*.point_pakai_joker' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'buat_pembayaran' => ['nullable', 'boolean'],
            'nama_pembayaran' => ['nullable', 'string', 'max:100'],
            'pola_buangan' => ['nullable', 'string', Rule::in(array_keys(Aturanpembayaran::POLA_BUANGAN))],
            'pola_zimo' => ['nullable', 'string', Rule::in(array_keys(Aturanpembayaran::POLA_ZIMO))],
            'tetap_tarik_sendiri' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'tetap_pembuang' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'tetap_lainnya' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'mode_pembayaran' => ['nullable', 'string', 'in:transfer,additive'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function wizardPesanValidasi(): array
    {
        return [
            'nama_aturan.required' => 'Nama aturan wajib diisi.',
            'nama_aturan.string' => 'Nama aturan harus berupa teks.',
            'nama_aturan.max' => 'Nama aturan maksimal 200 karakter.',
            'keterangan.string' => 'Keterangan harus berupa teks.',
            'keterangan.max' => 'Keterangan maksimal 1000 karakter.',
            'sistem_penilaian.required' => 'Sistem penilaian wajib dipilih.',
            'sistem_penilaian.in' => 'Sistem penilaian tidak dikenal.',
            'minimal_faan.required' => 'Minimal faan wajib diisi.',
            'minimal_faan.integer' => 'Minimal faan harus berupa angka bulat.',
            'batas_faan.required' => 'Batas faan wajib diisi.',
            'batas_faan.integer' => 'Batas faan harus berupa angka bulat.',
            'poin_dasar.integer' => 'Poin dasar harus berupa angka bulat.',
            'poin_dasar.min' => 'Poin dasar minimal 1.',
            'pangkat.numeric' => 'Pangkat harus berupa angka.',
            'pangkat.min' => 'Pangkat minimal 1.',
            'faan_dasar.integer' => 'Faan dasar harus berupa angka bulat.',
            'faan_dasar.min' => 'Faan dasar tidak boleh kurang dari 0.',
            'minimal_point.integer' => 'Minimal point harus berupa angka bulat.',
            'minimal_point.min' => 'Minimal point tidak boleh kurang dari 0.',
            'maksimal_point.integer' => 'Maksimal point harus berupa angka bulat.',
            'maksimal_point.min' => 'Maksimal point tidak boleh kurang dari 0.',
            'faan_pilihan.array' => 'Daftar faan tidak valid.',
            'faan_pilihan.*.id_faan_sumber.required' => 'Faan yang dipilih tidak valid.',
            'faan_pilihan.*.id_faan_sumber.exists' => 'Faan yang dipilih tidak ditemukan.',
            'faan_pilihan.*.faan.required' => 'Nilai faan wajib diisi.',
            'faan_pilihan.*.faan.integer' => 'Nilai faan harus berupa angka bulat.',
            'faan_pilihan.*.point_pakai_joker.integer' => 'Point pakai joker harus berupa angka bulat.',
            'faan_pilihan.*.point_pakai_joker.min' => 'Point pakai joker tidak boleh kurang dari 0.',
            'faan_pilihan.*.point_pakai_joker.max' => 'Point pakai joker maksimal 9999.',
            'nama_pembayaran.max' => 'Nama aturan pembayaran maksimal 100 karakter.',
            'pola_buangan.in' => 'Pola pembayaran buangan tidak dikenal.',
            'pola_zimo.in' => 'Pola pembayaran zimo tidak dikenal.',
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function aturanValidasi(): array
    {
        return [
            'nama_aturan' => ['required', 'string', 'max:200'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'sistem_penilaian' => ['required', 'string', 'in:chicken,hk,pb_orama,mcr'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function pesanValidasi(): array
    {
        return [
            'nama_aturan.required' => 'Nama aturan wajib diisi.',
            'nama_aturan.string' => 'Nama aturan harus berupa teks.',
            'nama_aturan.max' => 'Nama aturan maksimal 200 karakter.',
            'keterangan.string' => 'Keterangan harus berupa teks.',
            'keterangan.max' => 'Keterangan maksimal 1000 karakter.',
            'sistem_penilaian.required' => 'Sistem penilaian wajib dipilih.',
            'sistem_penilaian.in' => 'Sistem penilaian tidak dikenal.',
            'is_active.boolean' => 'Penanda aturan aktif tidak valid.',
        ];
    }
}
