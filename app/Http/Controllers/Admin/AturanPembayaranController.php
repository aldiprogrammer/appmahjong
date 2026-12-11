<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aturanmahjong;
use App\Models\Aturanpembayaran;
use App\Services\MahjongCombinationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AturanPembayaranController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $aturanPembayarans = Aturanpembayaran::query()
            ->with('aturanMahjong:id,kode,nama_aturan,sistem_penilaian')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('nama', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%")
                        ->orWhereHas('aturanMahjong', function ($query) use ($search): void {
                            $query->where('kode', 'like', "%{$search}%")
                                ->orWhere('nama_aturan', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('is_active')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/AturanPembayaran/Index', [
            'aturanPembayarans' => $aturanPembayarans,
            'aturanMahjongs' => Aturanmahjong::query()
                ->orderBy('nama_aturan')
                ->get(['id', 'kode', 'nama_aturan', 'sistem_penilaian']),
            'filters' => [
                'search' => $search,
            ],
            'opsiBuangan' => $this->opsiPola(Aturanpembayaran::POLA_BUANGAN),
            'opsiZimo' => $this->opsiPola(Aturanpembayaran::POLA_ZIMO),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->dataTervalidasi($request);

        DB::transaction(function () use ($validated): void {
            $aturan = Aturanpembayaran::query()->create($validated);

            if ($aturan->is_active) {
                $this->nonaktifkanLainnya($aturan);
            }
        });

        return redirect()
            ->route('admin.aturan-pembayarans.index')
            ->with('success', 'Aturan pembayaran poin berhasil ditambahkan.');
    }

    public function update(Request $request, Aturanpembayaran $aturanPembayaran): RedirectResponse
    {
        $validated = $this->dataTervalidasi($request);

        DB::transaction(function () use ($aturanPembayaran, $validated): void {
            $aturanPembayaran->update($validated);

            if ($aturanPembayaran->is_active) {
                $this->nonaktifkanLainnya($aturanPembayaran);
            }
        });

        return redirect()
            ->route('admin.aturan-pembayarans.index')
            ->with('success', 'Aturan pembayaran poin berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, Aturanpembayaran $aturanPembayaran): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ], [
            'is_active.required' => 'Status aturan wajib diisi.',
            'is_active.boolean' => 'Status aturan tidak valid.',
        ]);

        DB::transaction(function () use ($aturanPembayaran, $validated): void {
            if ($validated['is_active']) {
                $this->nonaktifkanLainnya($aturanPembayaran);
            }

            $aturanPembayaran->update(['is_active' => $validated['is_active']]);
        });

        return redirect()
            ->route('admin.aturan-pembayarans.index')
            ->with('success', $validated['is_active']
                ? 'Aturan pembayaran berhasil diaktifkan.'
                : 'Aturan pembayaran berhasil dinonaktifkan.');
    }

    public function destroy(Aturanpembayaran $aturanPembayaran): RedirectResponse
    {
        $aturanPembayaran->delete();

        return redirect()
            ->route('admin.aturan-pembayarans.index')
            ->with('success', 'Aturan pembayaran poin berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataTervalidasi(Request $request): array
    {
        $validated = $request->validate($this->aturanValidasi(), $this->pesanValidasi());
        $validated['is_active'] = $request->boolean('is_active');
        // Nilai dasar sudah tidak dipakai: pembayaran memakai point hasil scan langsung.
        $validated['pengali_nilai'] = 1;
        $validated['mode_pembayaran'] = $request->input('mode_pembayaran') === Aturanpembayaran::MODE_ADDITIVE
            ? Aturanpembayaran::MODE_ADDITIVE
            : Aturanpembayaran::MODE_TRANSFER;

        $aturanOrma = Aturanmahjong::query()
            ->whereKey($request->input('id_aturanmahjong'))
            ->where('sistem_penilaian', 'pb_orama')
            ->exists();

        if ($aturanOrma) {
            return $validated;
        }

        // Chicken Hand memakai pembayaran nilai tetap: point hasil scan tidak
        // dikalikan, jadi semua pengali dibuat 0. Nilai tetap diisi admin.
        if ($request->boolean('mode_chicken')) {
            $aturanChicken = Aturanmahjong::query()
                ->whereKey($request->input('id_aturanmahjong'))
                ->where('sistem_penilaian', MahjongCombinationService::MODE_CHICKEN)
                ->exists();

            if ($aturanChicken) {
                $validated['kali_tarik_sendiri'] = 0;
                $validated['kali_pembuang'] = 0;
                $validated['kali_lainnya'] = 0;

                return $validated;
            }
        }

        return $this->terapkanPola($validated, $request);
    }

    /**
     * Pilihan pola ditulis ke kolom angka yang dipakai service pembayaran.
     * Pola "manual" mempertahankan angka yang dikirim form, untuk aturan lama.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function terapkanPola(array $validated, Request $request): array
    {
        foreach ([
            'pola_buangan' => Aturanpembayaran::POLA_BUANGAN,
            'pola_zimo' => Aturanpembayaran::POLA_ZIMO,
        ] as $field => $pola) {
            $kunci = $request->input($field);

            if (! is_string($kunci) || $kunci === '' || $kunci === Aturanpembayaran::POLA_MANUAL) {
                continue;
            }

            foreach ($pola[$kunci]['nilai'] as $nama => $nilai) {
                $validated[$nama] = $nilai;
            }
        }

        return $validated;
    }

    /**
     * @param  array<string, array{label: string, deskripsi: string, nilai: array<string, int>}>  $pola
     * @return array<int, array{value: string, label: string, deskripsi: string, nilai: array<string, int>|null}>
     */
    private function opsiPola(array $pola): array
    {
        $opsi = collect($pola)
            ->map(fn (array $item, string $kunci): array => [
                'value' => $kunci,
                'label' => $item['label'],
                'deskripsi' => $item['deskripsi'],
                'nilai' => $item['nilai'],
            ])
            ->values()
            ->all();

        $opsi[] = [
            'value' => Aturanpembayaran::POLA_MANUAL,
            'label' => 'Pengaturan lama',
            'deskripsi' => 'Pakai angka yang sudah tersimpan. Pilih pola lain untuk menyederhanakan.',
            'nilai' => null,
        ];

        return $opsi;
    }

    private function nonaktifkanLainnya(Aturanpembayaran $aturan): void
    {
        Aturanpembayaran::query()
            ->where('id_aturanmahjong', $aturan->id_aturanmahjong)
            ->whereKeyNot($aturan->id)
            ->update(['is_active' => false]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function aturanValidasi(): array
    {
        return [
            'id_aturanmahjong' => ['required', 'integer', Rule::exists('aturanmahjongs', 'id')],
            'nama' => ['required', 'string', 'max:100'],
            'kode' => ['nullable', 'string', 'max:50'],
            'pola_buangan' => ['nullable', 'string', Rule::in([
                ...array_keys(Aturanpembayaran::POLA_BUANGAN),
                Aturanpembayaran::POLA_MANUAL,
            ])],
            'pola_zimo' => ['nullable', 'string', Rule::in([
                ...array_keys(Aturanpembayaran::POLA_ZIMO),
                Aturanpembayaran::POLA_MANUAL,
            ])],
            'mode_chicken' => ['nullable', 'boolean'],
            'mode_pembayaran' => ['nullable', 'string', 'in:transfer,additive'],
            'kali_tarik_sendiri' => ['required', 'integer', 'min:0', 'max:1000000'],
            'tetap_tarik_sendiri' => ['required', 'integer', 'min:0', 'max:1000000'],
            'kali_pembuang' => ['required', 'integer', 'min:0', 'max:1000000'],
            'tetap_pembuang' => ['required', 'integer', 'min:0', 'max:1000000'],
            'kali_lainnya' => ['required', 'integer', 'min:0', 'max:1000000'],
            'tetap_lainnya' => ['required', 'integer', 'min:0', 'max:1000000'],
            'orama_kali_zimo' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'orama_kali_makan_buangan' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'orama_kali_lainnya' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['nullable', 'boolean'],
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
            'nama.required' => 'Nama aturan wajib diisi.',
            'nama.max' => 'Nama aturan maksimal 100 karakter.',
            'kode.max' => 'Kode maksimal 50 karakter.',
            'pola_buangan.string' => 'Pola buangan tidak valid.',
            'pola_buangan.in' => 'Pola buangan tidak dikenal.',
            'pola_zimo.string' => 'Pola zimo tidak valid.',
            'pola_zimo.in' => 'Pola zimo tidak dikenal.',
            'kali_tarik_sendiri.required' => 'Pengali menang sendiri wajib diisi.',
            'kali_tarik_sendiri.integer' => 'Pengali menang sendiri harus berupa angka bulat.',
            'tetap_tarik_sendiri.required' => 'Nilai tetap menang sendiri wajib diisi.',
            'tetap_tarik_sendiri.integer' => 'Nilai tetap menang sendiri harus berupa angka bulat.',
            'kali_pembuang.required' => 'Pengali pembuang wajib diisi.',
            'kali_pembuang.integer' => 'Pengali pembuang harus berupa angka bulat.',
            'tetap_pembuang.required' => 'Nilai tetap pembuang wajib diisi.',
            'tetap_pembuang.integer' => 'Nilai tetap pembuang harus berupa angka bulat.',
            'kali_lainnya.required' => 'Pengali pemain lain wajib diisi.',
            'kali_lainnya.integer' => 'Pengali pemain lain harus berupa angka bulat.',
            'tetap_lainnya.required' => 'Nilai tetap pemain lain wajib diisi.',
            'tetap_lainnya.integer' => 'Nilai tetap pemain lain harus berupa angka bulat.',
            'orama_kali_zimo.integer' => 'Zimo x ORAMA harus berupa angka bulat.',
            'orama_kali_zimo.min' => 'Zimo x ORAMA tidak boleh kurang dari 0.',
            'orama_kali_makan_buangan.integer' => 'Makan Buangan (HU) x ORAMA harus berupa angka bulat.',
            'orama_kali_makan_buangan.min' => 'Makan Buangan (HU) x ORAMA tidak boleh kurang dari 0.',
            'orama_kali_lainnya.integer' => 'Lainnya x ORAMA harus berupa angka bulat.',
            'orama_kali_lainnya.min' => 'Lainnya x ORAMA tidak boleh kurang dari 0.',
            'is_active.boolean' => 'Status aturan tidak valid.',
        ];
    }
}
