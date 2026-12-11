<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Services\AturanFaanService;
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

    public function kodeBaru(): JsonResponse
    {
        return response()->json([
            'kode' => $this->kodeMahjongBaru(),
        ]);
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

        $faanHands = $sumber === null
            ? collect()
            : Faanhand::query()
                ->with('kategoriFaan:id,nama')
                ->where('id_aturanmahjong', (string) $sumber->id)
                ->orderBy('id')
                ->get();

        $katalogFaan = $faanHands
            ->groupBy(fn (Faanhand $faan): string => $this->labelKategori((string) $faan->kategoriFaan?->nama))
            ->map(fn ($items, string $label): array => [
                'label' => $label,
                'items' => $items->map(fn (Faanhand $faan): array => [
                    'id' => $faan->id,
                    'nama' => $faan->nama_faan,
                    'inggris' => $faan->inggris,
                    'faan' => (int) $faan->faan,
                ])->all(),
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/AturanMahjong/Wizard', [
            'kodeAwal' => $this->kodeMahjongBaru(),
            'sumberNama' => $sumber?->nama_aturan,
            'katalogFaan' => $katalogFaan,
        ]);
    }

    /**
     * Simpan seluruh hasil wizard dalam satu transaksi.
     */
    public function simpanWizard(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->wizardValidasi(), $this->wizardPesanValidasi());

        $minimal = (int) $validated['minimal_faan'];
        $batas = (int) $validated['batas_faan'];

        if ($batas < $minimal) {
            throw ValidationException::withMessages([
                'batas_faan' => 'Batas faan tidak boleh lebih kecil dari minimal faan.',
            ]);
        }

        $aktif = $request->boolean('is_active');
        $hitungKelipatan = $request->boolean('hitung_kelipatan');
        $pilihan = collect($validated['faan_pilihan'] ?? [])
            ->unique('id_faan_sumber')
            ->values();
        $sumberFaan = Faanhand::query()
            ->whereIn('id', $pilihan->pluck('id_faan_sumber')->all())
            ->get()
            ->keyBy('id');

        DB::transaction(function () use ($validated, $minimal, $batas, $aktif, $hitungKelipatan, $pilihan, $sumberFaan): void {
            if ($aktif) {
                Aturanmahjong::query()->where('is_active', true)->update(['is_active' => false]);
            }

            $aturan = Aturanmahjong::create([
                'kode' => $this->kodeMahjongBaru(),
                'nama_aturan' => $validated['nama_aturan'],
                'sistem_penilaian' => $validated['sistem_penilaian'],
                'is_active' => $aktif,
            ]);

            Aturandasarfaan::create([
                'id_aturanmahjong' => (string) $aturan->id,
                'minimal_faan' => $minimal,
                'batas_faan' => $batas,
                'hitung_kelipatan' => $hitungKelipatan,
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
                    'faan' => (string) $item['faan'],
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

        DB::transaction(function () use ($validated): void {
            if ($validated['is_active']) {
                Aturanmahjong::query()->where('is_active', true)->update(['is_active' => false]);
            }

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

        DB::transaction(function () use ($validated, $aturanMahjong): void {
            if ($validated['is_active']) {
                Aturanmahjong::query()
                    ->where('is_active', true)
                    ->where('id', '!=', $aturanMahjong->id)
                    ->update(['is_active' => false]);
            }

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
            'sistem_penilaian' => ['required', 'string', 'in:chicken,hk,pb_orama'],
            'is_active' => ['nullable', 'boolean'],
            'minimal_faan' => ['required', 'integer', 'min:0'],
            'batas_faan' => ['required', 'integer', 'min:0'],
            'hitung_kelipatan' => ['nullable', 'boolean'],
            'faan_pilihan' => ['nullable', 'array'],
            'faan_pilihan.*.id_faan_sumber' => ['required', 'integer', Rule::exists('faanhands', 'id')],
            'faan_pilihan.*.faan' => ['required', 'integer', 'min:0', 'max:999'],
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
            'sistem_penilaian.required' => 'Sistem penilaian wajib dipilih.',
            'sistem_penilaian.in' => 'Sistem penilaian tidak dikenal.',
            'minimal_faan.required' => 'Minimal faan wajib diisi.',
            'minimal_faan.integer' => 'Minimal faan harus berupa angka bulat.',
            'batas_faan.required' => 'Batas faan wajib diisi.',
            'batas_faan.integer' => 'Batas faan harus berupa angka bulat.',
            'faan_pilihan.array' => 'Daftar faan tidak valid.',
            'faan_pilihan.*.id_faan_sumber.required' => 'Faan yang dipilih tidak valid.',
            'faan_pilihan.*.id_faan_sumber.exists' => 'Faan yang dipilih tidak ditemukan.',
            'faan_pilihan.*.faan.required' => 'Nilai faan wajib diisi.',
            'faan_pilihan.*.faan.integer' => 'Nilai faan harus berupa angka bulat.',
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function aturanValidasi(): array
    {
        return [
            'nama_aturan' => ['required', 'string', 'max:200'],
            'sistem_penilaian' => ['required', 'string', 'in:chicken,hk,pb_orama'],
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
            'sistem_penilaian.required' => 'Sistem penilaian wajib dipilih.',
            'sistem_penilaian.in' => 'Sistem penilaian tidak dikenal.',
            'is_active.boolean' => 'Penanda aturan aktif tidak valid.',
        ];
    }
}
