<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturanscanpoint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PengaturanScanPointController extends Controller
{
    public function index(): Response
    {
        $pengaturan = Pengaturanscanpoint::pengaturan();
        $nilai = $pengaturan === null
            ? Pengaturanscanpoint::nilaiBawaan()
            : [
                'wajib_kode_booking' => (bool) $pengaturan->wajib_kode_booking,
                'toleransi_menit' => (int) $pengaturan->toleransi_menit,
            ];

        return Inertia::render('Admin/PengaturanScanPoint/Index', [
            'pengaturan' => $nilai,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'wajib_kode_booking' => ['required', 'boolean'],
            'toleransi_menit' => ['required', 'integer', 'min:0', 'max:1440'],
        ], [
            'wajib_kode_booking.required' => 'Pilih mode scan point terlebih dahulu.',
            'wajib_kode_booking.boolean' => 'Mode scan point tidak dikenal.',
            'toleransi_menit.required' => 'Batas toleransi wajib diisi.',
            'toleransi_menit.integer' => 'Batas toleransi harus berupa angka bulat.',
            'toleransi_menit.min' => 'Batas toleransi tidak boleh kurang dari 0 menit.',
            'toleransi_menit.max' => 'Batas toleransi maksimal 1440 menit (24 jam).',
        ]);

        $pengaturan = Pengaturanscanpoint::query()->first() ?? new Pengaturanscanpoint;

        $pengaturan->fill([
            'wajib_kode_booking' => (bool) $validated['wajib_kode_booking'],
            'toleransi_menit' => (int) $validated['toleransi_menit'],
        ])->save();

        return redirect()
            ->route('admin.pengaturan-scan-points.index')
            ->with('success', 'Pengaturan scan point berhasil disimpan.');
    }
}
