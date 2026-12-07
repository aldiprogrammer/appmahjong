<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\PanggilanStaff;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PanggilanStaffController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vanue_id' => ['required', 'integer', 'exists:vanues,id'],
            'jenis_panggilan' => ['required', 'string', Rule::in(PanggilanStaff::JENIS_VALID)],
            'nomor_meja' => ['required', 'string', 'max:20'],
        ], [
            'vanue_id.required' => 'Pilih venue terlebih dahulu.',
            'vanue_id.exists' => 'Venue tidak valid.',
            'jenis_panggilan.required' => 'Pilih jenis panggilan staff.',
            'jenis_panggilan.in' => 'Jenis panggilan tidak valid.',
            'nomor_meja.required' => 'Nomor meja wajib diisi.',
            'nomor_meja.max' => 'Nomor meja maksimal 20 karakter.',
        ]);

        $pengguna = $this->currentPengguna($request);

        $panggilan = PanggilanStaff::create([
            'kode_user' => $pengguna?->kode_user,
            'vanue_id' => (int) $validated['vanue_id'],
            'jenis_panggilan' => $validated['jenis_panggilan'],
            'nomor_meja' => trim($validated['nomor_meja']),
            'jam_panggilan' => now(),
            'status' => PanggilanStaff::STATUS_BARU,
        ]);

        $request->session()->put('panggilan_staff_terakhir_id', $panggilan->id);

        return back()->with('success_panggilan', 'Panggilan staff berhasil dikirim.');
    }

    public function batal(Request $request, PanggilanStaff $panggilanStaff): RedirectResponse
    {
        $pengguna = $this->currentPengguna($request);
        $sessionId = $request->session()->get('panggilan_staff_terakhir_id');

        $milikPengguna = $pengguna?->kode_user && $panggilanStaff->kode_user === $pengguna->kode_user;
        $milikSesi = $sessionId && (int) $sessionId === (int) $panggilanStaff->id;

        abort_unless($milikPengguna || $milikSesi, 403);

        if ($panggilanStaff->status === PanggilanStaff::STATUS_BARU) {
            $panggilanStaff->update(['status' => PanggilanStaff::STATUS_DIBATALKAN]);
        }

        return back()->with('success_panggilan', 'Panggilan staff dibatalkan.');
    }

    private function currentPengguna(Request $request): ?Pengguna
    {
        $id = $request->session()->get('pengguna_id');

        return $id ? Pengguna::query()->find($id) : null;
    }
}
