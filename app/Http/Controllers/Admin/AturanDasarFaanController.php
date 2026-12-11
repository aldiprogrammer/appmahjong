<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Services\PbOrmaScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AturanDasarFaanController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $aturanDasarFaans = Aturandasarfaan::query()
            ->with('aturanMahjong:id,kode,nama_aturan,sistem_penilaian')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('minimal_faan', 'like', "%{$search}%")
                        ->orWhere('batas_faan', 'like', "%{$search}%")
                        ->orWhereHas('aturanMahjong', function ($query) use ($search) {
                            $query->where('kode', 'like', "%{$search}%")
                                ->orWhere('nama_aturan', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/AturanDasarFaan/Index', [
            'aturanDasarFaans' => $aturanDasarFaans,
            'aturanMahjongs' => Aturanmahjong::query()
                ->orderBy('nama_aturan')
                ->get(['id', 'kode', 'nama_aturan', 'sistem_penilaian']),
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->dataAturan($request);
        $validated = [...$validated, ...$this->dataPoin($request)];

        Aturandasarfaan::create($validated);

        return redirect()
            ->route('admin.aturan-dasar-faans.index')
            ->with('success', 'Aturan dasar faan berhasil ditambahkan.');
    }

    public function update(Request $request, Aturandasarfaan $aturanDasarFaan): RedirectResponse
    {
        $validated = $this->dataAturan($request, $aturanDasarFaan);
        $validated = [...$validated, ...$this->dataPoin($request)];

        $aturanDasarFaan->update($validated);

        return redirect()
            ->route('admin.aturan-dasar-faans.index')
            ->with('success', 'Aturan dasar faan berhasil diperbarui.');
    }

    public function destroy(Aturandasarfaan $aturanDasarFaan): RedirectResponse
    {
        $aturanDasarFaan->delete();

        return redirect()
            ->route('admin.aturan-dasar-faans.index')
            ->with('success', 'Aturan dasar faan berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataAturan(Request $request, ?Aturandasarfaan $existing = null): array
    {
        $aturanId = $request->input('id_aturanmahjong');
        $adalahOrma = $aturanId !== null
            && Aturanmahjong::query()->whereKey($aturanId)->value('sistem_penilaian') === PbOrmaScoringService::MODE;

        $rules = $this->aturanValidasi();

        if ($adalahOrma) {
            // Faan hanya untuk HK Klasik. ORAMA memakai minimal/maksimal poin;
            // kolom Faan lama tetap diisi default agar skema tetap kompatibel.
            $rules['minimal_faan'] = ['nullable', 'integer', 'min:0'];
            $rules['batas_faan'] = ['nullable', 'integer', 'min:0'];
        }

        $rules['minimal_point'] = $adalahOrma
            ? ['required', 'integer', 'min:0']
            : ['nullable', 'integer', 'min:0'];
        $rules['maksimal_point'] = ['nullable', 'integer', 'min:0'];

        $validated = $request->validate($rules, $this->pesanValidasi());

        if (! $adalahOrma) {
            // Batas poin hanya milik ORAMA; aturan HK tidak memakai minimal/maksimal poin.
            $validated['minimal_point'] = 0;
            $validated['maksimal_point'] = null;

            return $validated;
        }

        $minimalPoint = max(0, (int) ($validated['minimal_point'] ?? $existing?->minimal_point ?? 5));
        $maksimalRaw = $validated['maksimal_point'] ?? null;
        $maksimalPoint = $maksimalRaw === null || $maksimalRaw === '' || (int) $maksimalRaw === 0
            ? null
            : max(0, (int) $maksimalRaw);

        if ($maksimalPoint !== null && $maksimalPoint < $minimalPoint) {
            throw ValidationException::withMessages([
                'maksimal_point' => 'Maksimal poin tidak boleh kurang dari minimal poin.',
            ]);
        }

        $minimalFaan = max(0, (int) ($validated['minimal_faan'] ?? $existing?->minimal_faan ?? 5));
        $batasFaan = max(0, (int) ($validated['batas_faan'] ?? $existing?->batas_faan ?? $minimalFaan));
        $validated['minimal_faan'] = $minimalFaan;
        $validated['batas_faan'] = max($minimalFaan, $batasFaan);
        $validated['minimal_point'] = $minimalPoint;
        $validated['maksimal_point'] = $maksimalPoint;

        return $validated;
    }

    /**
     * Nilai sistem point dinormalisasi supaya perhitungan pangkat tetap aman.
     *
     * @return array{hitung_kelipatan: bool, poin_dasar: int, pangkat: float, faan_dasar: int}
     */
    private function dataPoin(Request $request): array
    {
        return [
            'hitung_kelipatan' => $request->boolean('hitung_kelipatan'),
            'poin_dasar' => max(1, (int) $request->input('poin_dasar', 1)),
            'pangkat' => max(1.0, (float) $request->input('pangkat', 2)),
            'faan_dasar' => max(0, (int) $request->input('faan_dasar', 0)),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function aturanValidasi(): array
    {
        return [
            'id_aturanmahjong' => ['required', 'integer', Rule::exists('aturanmahjongs', 'id')],
            'minimal_faan' => ['required', 'integer', 'min:0'],
            'batas_faan' => ['required', 'integer', 'min:0'],
            'hitung_kelipatan' => ['nullable', 'boolean'],
            'poin_dasar' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'pangkat' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'faan_dasar' => ['nullable', 'integer', 'min:0'],
        ];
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
            'minimal_faan.required' => 'Minimal faan wajib diisi.',
            'minimal_faan.integer' => 'Minimal faan harus berupa angka bulat.',
            'minimal_faan.min' => 'Minimal faan tidak boleh kurang dari 0.',
            'batas_faan.required' => 'Batas faan wajib diisi.',
            'batas_faan.integer' => 'Batas faan harus berupa angka bulat.',
            'batas_faan.min' => 'Batas faan tidak boleh kurang dari 0.',
            'minimal_point.required' => 'Minimal poin ORAMA wajib diisi.',
            'minimal_point.integer' => 'Minimal poin ORAMA harus berupa angka bulat.',
            'minimal_point.min' => 'Minimal poin ORAMA tidak boleh kurang dari 0.',
            'maksimal_point.integer' => 'Maksimal poin ORAMA harus berupa angka bulat.',
            'maksimal_point.min' => 'Maksimal poin ORAMA tidak boleh kurang dari 0.',
            'hitung_kelipatan.boolean' => 'Penanda hitung kelipatan tidak valid.',
            'poin_dasar.integer' => 'Poin dasar harus berupa angka bulat.',
            'poin_dasar.min' => 'Poin dasar minimal 1.',
            'pangkat.numeric' => 'Pangkat harus berupa angka.',
            'pangkat.min' => 'Pangkat minimal 1.',
            'faan_dasar.integer' => 'Faan dasar harus berupa angka bulat.',
            'faan_dasar.min' => 'Faan dasar tidak boleh kurang dari 0.',
        ];
    }
}
