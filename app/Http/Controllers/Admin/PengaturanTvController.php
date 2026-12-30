<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengaturanTv;
use App\Models\TvSlide;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PengaturanTvController extends Controller
{
    /**
     * Pengaturan dan isi slide layar TV. Hanya admin dengan menu "tv".
     */
    public function index(): InertiaResponse
    {
        return Inertia::render('Admin/PengaturanTv/Index', [
            'pengaturan' => $this->payload(PengaturanTv::pengaturan()),
            'slides' => $this->slides(),
            'aturanAktif' => PengaturanTv::aturanAktif(),
            'tvUrl' => route('tv'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'papan_peringkat' => ['boolean'],
            'papan_meja' => ['boolean'],
            'slide_aktif' => ['boolean'],
            'periode' => ['required', Rule::in(array_keys(PengaturanTv::namaPeriode()))],
            'aturan_tampil' => [
                'nullable',
                'array',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $tidakDikenal = array_diff($value ?? [], PengaturanTv::aturanAktif());

                    if ($tidakDikenal !== []) {
                        $fail('Pilihan aturan mahjong harus dari aturan yang sedang aktif.');
                    }
                },
            ],
            'aturan_tampil.*' => ['string'],
            'rotasi_otomatis' => ['boolean'],
            'detik_rotasi' => ['required', Rule::in([8, 12, 20, 30])],
            'zoom' => ['required', Rule::in([100, 115, 130, 150])],
            'jumlah_pemain' => ['required', Rule::in([5, 10, 15, 20])],
            'rayain_hand_besar' => ['boolean'],
        ]);

        if (array_key_exists('aturan_tampil', $validated)) {
            $dipilih = array_values(array_unique($validated['aturan_tampil'] ?? []));
            $validated['aturan_tampil'] = $dipilih !== [] ? $dipilih : null;
        }

        PengaturanTv::simpan($validated);

        return redirect()
            ->route('admin.tv.index')
            ->with('success', 'Pengaturan layar TV berhasil disimpan.');
    }

    public function storeSlide(Request $request): RedirectResponse
    {
        if (TvSlide::query()->count() >= TvSlide::MAKSIMAL) {
            return back()->withErrors([
                'gambar' => 'Maksimal 20 slide. Hapus yang sudah tidak dipakai dulu.',
            ]);
        }

        $validated = $request->validate([
            'judul' => ['nullable', 'string', 'max:120'],
            'gambar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'gambar.required' => 'Pilih gambar slide dulu.',
            'gambar.image' => 'File harus gambar JPG, PNG atau WebP.',
            'gambar.mimes' => 'File harus gambar JPG, PNG atau WebP.',
            'gambar.max' => 'Gambar terlalu besar. Maksimal 5 MB.',
        ]);

        $path = $request->file('gambar')->store('tv-slides', 'public');

        TvSlide::query()->create([
            'judul' => $validated['judul'] ?? null,
            'gambar' => $path,
            'urutan' => ((int) TvSlide::query()->max('urutan')) + 1,
        ]);

        return redirect()
            ->route('admin.tv.index')
            ->with('success', 'Slide promo berhasil ditambahkan.');
    }

    /**
     * Simpan urutan slide baru (berdasarkan daftar id dari halaman admin).
     */
    public function urutanSlide(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:tv_slides,id'],
        ]);

        foreach ($validated['ids'] as $indeks => $id) {
            TvSlide::query()->whereKey($id)->update(['urutan' => $indeks + 1]);
        }

        return redirect()
            ->route('admin.tv.index')
            ->with('success', 'Urutan slide berhasil disimpan.');
    }

    public function destroySlide(TvSlide $slide): RedirectResponse
    {
        Storage::disk('public')->delete($slide->gambar);
        $slide->delete();

        return redirect()
            ->route('admin.tv.index')
            ->with('success', 'Slide promo berhasil dihapus.');
    }

    /**
     * Bentuk pengaturan siap kirim ke halaman React.
     *
     * @return array<string, mixed>
     */
    private function payload(PengaturanTv $pengaturan): array
    {
        return [
            'papan_peringkat' => $pengaturan->papan_peringkat,
            'papan_meja' => $pengaturan->papan_meja,
            'slide_aktif' => $pengaturan->slide_aktif,
            'periode' => $pengaturan->periode,
            'aturan_tampil' => array_values($pengaturan->aturan_tampil ?? []),
            'rotasi_otomatis' => $pengaturan->rotasi_otomatis,
            'detik_rotasi' => $pengaturan->detik_rotasi,
            'zoom' => $pengaturan->zoom,
            'jumlah_pemain' => $pengaturan->jumlah_pemain,
            'rayain_hand_besar' => $pengaturan->rayain_hand_besar,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function slides(): array
    {
        return TvSlide::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(fn (TvSlide $slide): array => [
                'id' => $slide->id,
                'judul' => $slide->judul,
                'gambar_url' => $slide->gambar_url,
                'urutan' => $slide->urutan,
                'aktif' => $slide->aktif,
            ])
            ->all();
    }
}
