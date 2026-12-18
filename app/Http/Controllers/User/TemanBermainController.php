<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Pengaturanscanpoint;
use App\Models\Pengguna;
use App\Models\TemanBermain;
use App\Services\BookingJadwalService;
use App\Services\TemanBermainService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TemanBermainController extends Controller
{
    public function __construct(
        private readonly TemanBermainService $temanBermain,
        private readonly BookingJadwalService $jadwalBooking,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        $pengguna = $this->currentPengguna($request);

        abort_if($pengguna === null, 401);

        $wajibKodeBooking = Pengaturanscanpoint::wajibKodeBooking();

        $validated = $request->validate([
            'kode_user' => ['required', 'string', 'max:100'],
            'kode_booking' => [$wajibKodeBooking ? 'required' : 'nullable', 'string', 'max:50'],
        ], [
            'kode_user.required' => 'Kode pengguna wajib diisi.',
            'kode_user.max' => 'Kode pengguna terlalu panjang.',
            'kode_booking.required' => 'Kode booking wajib diisi sebelum menambah teman.',
            'kode_booking.max' => 'Kode booking terlalu panjang.',
        ]);

        $kodeBooking = trim((string) ($validated['kode_booking'] ?? ''));

        if ($kodeBooking !== '') {
            $jadwal = $this->jadwalBooking->periksaKodeBooking(
                $kodeBooking,
                'penambahan teman',
            );

            if (! $jadwal['valid']) {
                return back()
                    ->withErrors(['kode_booking' => $jadwal['message']])
                    ->withInput();
            }
        }

        $hasil = $this->temanBermain->tambah(
            $pengguna,
            $validated['kode_user'],
            $kodeBooking,
        );

        if (! $hasil['ok']) {
            return back()
                ->withErrors(['kode_user' => $hasil['message']])
                ->withInput();
        }

        return back()->with('success', $hasil['message']);
    }

    public function destroy(Request $request, TemanBermain $teman): RedirectResponse
    {
        $pengguna = $this->currentPengguna($request);

        abort_if($pengguna === null, 401);

        $hasil = $this->temanBermain->hapus($pengguna, $teman);

        if (! $hasil['ok']) {
            abort(404);
        }

        return back()->with('success', $hasil['message']);
    }

    private function currentPengguna(Request $request): ?Pengguna
    {
        $id = $request->session()->get('pengguna_id');

        return $id ? Pengguna::query()->find($id) : null;
    }
}
