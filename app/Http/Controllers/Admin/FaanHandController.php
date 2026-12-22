<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use App\Services\AturanFaanService;
use App\Services\FaanRuleDefinition;
use App\Services\MahjongCombinationService;
use App\Services\PbOrmaScoringService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FaanHandController extends Controller
{
    public function index(Request $request, MahjongCombinationService $kombinasi, AturanFaanService $aturanFaan): Response
    {
        $search = trim((string) $request->query('search', ''));
        $aturanId = trim((string) $request->query('aturan', ''));
        $kartu = $kombinasi->daftarKartu();

        if ($aturanFaan->modePenilaian() === MahjongCombinationService::MODE_PB_ORMA) {
            $kartu[] = ['code' => 'j', 'label' => 'Joker (J / 百搭)'];
        }

        $faanHands = Faanhand::query()
            ->with('aturanMahjong:id,kode,nama_aturan,sistem_penilaian')
            ->with('kategoriFaan:id,nama')
            ->when($aturanId !== '', function ($query) use ($aturanId) {
                $query->where('id_aturanmahjong', $aturanId);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nama_faan', 'like', "%{$search}%")
                        ->orWhere('inggris', 'like', "%{$search}%")
                        ->orWhere('pola_kartu', 'like', "%{$search}%")
                        ->orWhere('syarat', 'like', "%{$search}%")
                        ->orWhere('faan_asli', 'like', "%{$search}%")
                        ->orWhere('faan', 'like', "%{$search}%")
                        ->orWhereHas('aturanMahjong', function ($query) use ($search) {
                            $query->where('kode', 'like', "%{$search}%")
                                ->orWhere('nama_aturan', 'like', "%{$search}%");
                        })
                        ->orWhereHas('kategoriFaan', function ($query) use ($search) {
                            $query->where('nama', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/FaanHand/Index', [
            'faanHands' => $faanHands,
            'aturanMahjongs' => Aturanmahjong::query()
                ->withCount('faanHands')
                ->orderBy('nama_aturan')
                ->get(['id', 'kode', 'nama_aturan', 'sistem_penilaian']),
            'kategoriFaans' => Kategorifaan::query()
                ->orderBy('nama')
                ->get(['id', 'nama']),
            'daftarKartu' => $kartu,
            'presetSyarat' => AturanFaanService::daftarSyaratKombinasi(),
            'presetFaan' => $this->presetFaan(),
            'menggantikanPilihan' => $this->menggantikanPilihan(),
            'filters' => [
                'search' => $search,
                'aturan' => $aturanId,
            ],
        ]);
    }

    /**
     * Daftar faan bawaan untuk mengisi form otomatis, supaya admin tidak perlu
     * mengetik kode internal saat menambah kondisi tangan.
     *
     * @return array<int, array{kode: string, nama: string, inggris: string, kategori: string, faan: string, label_hasil: string, syarat: array<int, array<string, mixed>>}>
     */
    private function presetFaan(): array
    {
        return collect(FaanRuleDefinition::semua())
            ->map(fn (array $definisi, string $kode): array => [
                'kode' => $kode,
                'nama' => (string) ($definisi['nama'] ?? $kode),
                'inggris' => (string) ($definisi['inggris'] ?? $definisi['nama'] ?? $kode),
                'kategori' => (string) ($definisi['kategori'] ?? ''),
                'faan' => (string) ($definisi['faan'] ?? '1'),
                'label_hasil' => (string) ($definisi['label_hasil'] ?? ''),
                'syarat' => is_array($definisi['syarat'] ?? null) ? $definisi['syarat'] : [],
            ])
            ->sortBy('nama')
            ->values()
            ->all();
    }

    /**
     * Daftar aturan dari tabel faanhands sesuai id aturan mahjong,
     * yang bisa dipilih di field `menggantikan`.
     *
     * @return array<int, array{id_aturanmahjong: string, kode: string, nama: string}>
     */
    private function menggantikanPilihan(): array
    {
        $aturanFaan = app(AturanFaanService::class);

        return Faanhand::query()
            ->orderBy('id_aturanmahjong')
            ->orderBy('nama_faan')
            ->get(['id_aturanmahjong', 'kode', 'inggris', 'nama_faan'])
            ->map(fn (Faanhand $faanHand): array => [
                'id_aturanmahjong' => (string) $faanHand->id_aturanmahjong,
                'kode' => $aturanFaan->kunciBaris($faanHand),
                'nama' => trim((string) $faanHand->nama_faan) !== '' ? (string) $faanHand->nama_faan : (string) $faanHand->inggris,
            ])
            ->filter(fn (array $item): bool => $item['kode'] !== '' && $item['id_aturanmahjong'] !== '')
            ->values()
            ->all();
    }

    public function cobaKombinasi(
        Request $request,
        MahjongCombinationService $kombinasi,
        AturanFaanService $aturanFaan,
        PbOrmaScoringService $pbOrma,
    ): JsonResponse {
        $mode = $aturanFaan->modePenilaian();
        $adalahOrma = $mode === MahjongCombinationService::MODE_PB_ORMA;

        $validated = $request->validate([
            'pola_kartu' => $this->aturanPolaValidasi(),
            'syarat' => $this->aturanSyaratValidasi(),
            'tiles' => ['required', 'array', 'min:1', 'max:18'],
            'tiles.*' => [
                'string',
                function (string $attribute, mixed $value, Closure $fail) use ($adalahOrma): void {
                    $kode = strtolower(trim((string) $value));

                    if ($adalahOrma && in_array($kode, ['j', 'jk', 'joker'], true)) {
                        return;
                    }

                    if (MahjongCombinationService::validasiKodeUbin((string) $value) === null) {
                        $fail('Ada kode ubin yang tidak dikenal.');
                    }
                },
            ],
            'opsi' => ['nullable', 'array'],
            'opsi.seat_wind' => ['nullable', Rule::in(['z1', 'z2', 'z3', 'z4'])],
            'opsi.round_wind' => ['nullable', Rule::in(['z1', 'z2', 'z3', 'z4'])],
            'opsi.winning_tile' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ((string) $value !== '' && MahjongCombinationService::validasiKodeUbin((string) $value) === null) {
                        $fail('Kode ubin kemenangan tidak dikenal.');
                    }
                },
            ],
            'opsi.self_draw' => ['nullable', 'boolean'],
            'opsi.concealed' => ['nullable', 'boolean'],
            'opsi.three_concealed_pungs' => ['nullable', 'boolean'],
            'opsi.single_wait' => ['nullable', 'boolean'],
            'opsi.fully_exposed' => ['nullable', 'boolean'],
            'opsi.no_flowers' => ['nullable', 'boolean'],
            'opsi.last_tile' => ['nullable', 'boolean'],
            'opsi.robbing_kong' => ['nullable', 'boolean'],
            'opsi.kong_replacement' => ['nullable', 'boolean'],
            'opsi.double_kong' => ['nullable', 'boolean'],
            'opsi.bonus_replacement' => ['nullable', 'boolean'],
            'opsi.heavenly' => ['nullable', 'boolean'],
            'opsi.earthly' => ['nullable', 'boolean'],
            'opsi.blessing' => ['nullable', 'boolean'],
            'opsi.joker_count' => ['nullable', 'integer', 'min:0', 'max:8'],
        ], [
            'tiles.required' => 'Pilih ubin untuk dicoba dulu.',
            'tiles.array' => 'Daftar ubin tidak valid.',
            'tiles.min' => 'Pilih minimal satu ubin.',
            'tiles.max' => 'Maksimal 18 ubin.',
        ]);

        if ($adalahOrma) {
            $hasil = $pbOrma->analisa($validated['tiles'], $validated['opsi'] ?? []);
            $hasil['cocok'] = (bool) $hasil['is_winning_hand'];
            $hasil['winning_hand'] = (bool) $hasil['is_winning_hand'];

            return response()->json($hasil);
        }

        $tiles = array_map(
            fn (mixed $tile): string => (string) MahjongCombinationService::validasiKodeUbin((string) $tile),
            $validated['tiles'],
        );
        $pola = $this->polaKartu($validated['pola_kartu'] ?? null) ?? '';
        $syarat = $this->syarat($validated['syarat'] ?? []);

        return response()->json(
            $kombinasi->ujiKombinasi($tiles, $pola, $syarat, $validated['opsi'] ?? []),
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi(), $this->pesanValidasi());
        $validated['pola_kartu'] = $this->polaKartu($validated['pola_kartu'] ?? null);
        $validated['syarat'] = $this->syarat($validated['syarat'] ?? []);

        $this->pastikanAturanTidakInert($validated);

        $this->isiAturanDeklaratif($validated);

        Faanhand::create($validated);

        return redirect()
            ->route('admin.faan-hands.index')
            ->with('success', 'Faan hand berhasil ditambahkan.');
    }

    public function update(Request $request, Faanhand $faanHand): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi(), $this->pesanValidasi());
        $validated['pola_kartu'] = $this->polaKartu($validated['pola_kartu'] ?? null);
        $validated['syarat'] = $this->syarat($validated['syarat'] ?? []);

        $this->pastikanAturanTidakInert($validated);
        $this->isiAturanDeklaratif($validated);

        $faanHand->update($validated);

        return redirect()
            ->route('admin.faan-hands.index')
            ->with('success', 'Faan hand berhasil diperbarui.');
    }

    public function destroy(Faanhand $faanHand): RedirectResponse
    {
        $faanHand->delete();

        return redirect()
            ->route('admin.faan-hands.index')
            ->with('success', 'Faan hand berhasil dihapus.');
    }

    public function destroyBulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', Rule::exists('faanhands', 'id')],
        ], [
            'ids.required' => 'Pilih minimal satu faan hand untuk dihapus.',
            'ids.array' => 'Daftar faan hand tidak valid.',
            'ids.min' => 'Pilih minimal satu faan hand untuk dihapus.',
            'ids.*.exists' => 'Sebagian faan hand yang dipilih tidak ditemukan.',
        ]);

        $jumlah = Faanhand::query()
            ->whereIn('id', $validated['ids'])
            ->delete();

        return redirect()
            ->route('admin.faan-hands.index')
            ->with('success', $jumlah.' faan hand berhasil dihapus.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function aturanValidasi(): array
    {
        return [
            'id_aturanmahjong' => ['required', 'integer', Rule::exists('aturanmahjongs', 'id')],
            'id_kategorifaan' => ['required', 'integer', Rule::exists('kategorifaans', 'id')],
            'nama_faan' => ['required', 'string', 'max:50'],
            'inggris' => ['required', 'string', 'max:50'],
            'kode' => ['nullable', 'string', 'max:50'],
            'label_hasil' => ['nullable', 'string', 'max:100'],
            'pola_kartu' => $this->aturanPolaValidasi(),
            'syarat' => $this->aturanSyaratValidasi(),
            'is_active' => ['nullable', 'boolean'],
            'kelompok_eksklusif' => ['nullable', 'string', 'max:50'],
            'menggantikan' => ['nullable', 'array'],
            'menggantikan.*' => ['nullable', 'string', 'max:50'],
            'per_kejadian' => ['nullable', 'boolean'],
            'faan_asli' => ['required', 'integer', 'min:0'],
            'faan' => ['required', 'integer', 'min:0'],
            'point_pakai_joker' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private function aturanPolaValidasi(): array
    {
        return [
            'nullable',
            'string',
            'max:100',
            function (string $attribute, mixed $value, Closure $fail): void {
                $pola = trim((string) $value);

                if ($pola !== '' && AturanFaanService::normalisasiPolaKartu($pola) === null) {
                    $fail('Format pola kartu tidak valid. Gunakan chow/pung/kong/pair, misalnya pung:z1, chow:w3, pair:t2.');
                }
            },
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private function aturanSyaratValidasi(): array
    {
        return [
            'nullable',
            'array',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_array($value)) {
                    return;
                }

                if (AturanFaanService::normalisasiSyaratKombinasi($value) === null) {
                    $fail('Syarat combo tidak lengkap atau tidak dikenal.');
                }
            },
        ];
    }

    private function polaKartu(?string $pola): ?string
    {
        if ($pola === null || trim($pola) === '') {
            return null;
        }

        return AturanFaanService::normalisasiPolaKartu($pola);
    }

    /**
     * Aturan yang tidak dikenal wajib punya pola atau syarat, supaya admin
     * tidak bisa membuat aturan yang sama sekali tidak pernah dihitung.
     *
     * @param  array<string, mixed>  $data
     */
    private function pastikanAturanTidakInert(array $data): void
    {
        if (FaanRuleDefinition::untuk((string) ($data['inggris'] ?? '')) !== null) {
            return;
        }

        if ($this->polaKartu($data['pola_kartu'] ?? null) !== null) {
            return;
        }

        if (count($data['syarat'] ?? []) > 0) {
            return;
        }

        throw ValidationException::withMessages([
            'inggris' => 'Aturan harus punya pola kartu atau syarat. Aturan dengan nama yang tidak dikenal tidak boleh dibuat tanpa syarat.',
        ]);
    }

    /**
     * Isi field deklaratif dari definisi bawaan saat admin tidak mengirimkannya,
     * misalnya kode kanonik, label hasil, atau metadata pola khusus.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function isiAturanDeklaratif(array $data): array
    {
        $definisi = FaanRuleDefinition::untuk((string) ($data['inggris'] ?? ''));
        $aturanFaan = app(AturanFaanService::class);

        $data['kode'] = trim((string) ($data['kode'] ?? '')) !== ''
            ? (string) $data['kode']
            : $aturanFaan->kunci((string) ($data['inggris'] ?? ''));

        if (($data['syarat'] ?? []) === []) {
            $data['syarat'] = is_array($definisi['syarat'] ?? null) ? $definisi['syarat'] : [];
        }

        if ((string) ($data['label_hasil'] ?? '') === '') {
            $data['label_hasil'] = (string) ($definisi['label_hasil'] ?? $data['nama_faan']);
        }

        if (trim((string) ($data['kelompok_eksklusif'] ?? '')) === '') {
            $data['kelompok_eksklusif'] = (string) ($definisi['kelompok_eksklusif'] ?? '');
        }

        if (! is_array($data['menggantikan'] ?? null)) {
            $data['menggantikan'] = is_array($definisi['menggantikan'] ?? null) ? $definisi['menggantikan'] : [];
        }

        if (($data['per_kejadian'] ?? null) === null) {
            $data['per_kejadian'] = (bool) ($definisi['per_kejadian'] ?? false);
        }

        return $data;
    }

    /**
     * @param  array<int, mixed>  $syarat
     * @return array<int, array<string, mixed>>
     */
    private function syarat(array $syarat): array
    {
        if ($syarat === []) {
            return [];
        }

        return AturanFaanService::normalisasiSyaratKombinasi($syarat) ?? [];
    }

    /**
     * @return array<string, string>
     */
    private function pesanValidasi(): array
    {
        return [
            'id_aturanmahjong.required' => 'Aturan mahjong wajib dipilih.',
            'id_aturanmahjong.integer' => 'Aturan mahjong tidak valid.',
            'id_aturanmahjong.exists' => 'Aturan mahjong yang dipilih tidak ditemukan.',
            'id_kategorifaan.required' => 'Kategori faan wajib dipilih.',
            'id_kategorifaan.integer' => 'Kategori faan tidak valid.',
            'id_kategorifaan.exists' => 'Kategori faan yang dipilih tidak ditemukan.',
            'nama_faan.required' => 'Nama faan wajib diisi.',
            'nama_faan.string' => 'Nama faan harus berupa teks.',
            'nama_faan.max' => 'Nama faan maksimal 50 karakter.',
            'inggris.required' => 'Nama Inggris wajib diisi.',
            'inggris.string' => 'Nama Inggris harus berupa teks.',
            'inggris.max' => 'Nama Inggris maksimal 50 karakter.',
            'pola_kartu.max' => 'Pola kartu maksimal 100 karakter.',
            'faan_asli.required' => 'Faan asli wajib diisi.',
            'faan_asli.integer' => 'Faan asli harus berupa angka bulat.',
            'faan_asli.min' => 'Faan asli tidak boleh kurang dari 0.',
            'faan.required' => 'Faan wajib diisi.',
            'faan.integer' => 'Faan harus berupa angka bulat.',
            'faan.min' => 'Faan tidak boleh kurang dari 0.',
            'point_pakai_joker.integer' => 'Point pakai joker harus berupa angka bulat.',
            'point_pakai_joker.min' => 'Point pakai joker tidak boleh kurang dari 0.',
            'point_pakai_joker.max' => 'Point pakai joker maksimal 9999.',
        ];
    }
}
