<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\VanueScope;
use App\Http\Controllers\Controller;
use App\Models\PanggilanStaff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PanggilanStaffController extends Controller
{
    use VanueScope;

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $admin = $this->adminAktif($request);
        $vanueTerbatas = $this->vanueTerbatas($admin);
        $vanueIdFilter = $this->vanueFilter($request);
        $vanueId = $vanueTerbatas ?? $vanueIdFilter;

        $panggilanStaffs = PanggilanStaff::query()
            ->with('vanue:id,nama')
            ->when($vanueId !== null, fn ($query) => $query->where('vanue_id', $vanueId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('kode_user', 'like', "%{$search}%")
                        ->orWhere('jenis_panggilan', 'like', "%{$search}%")
                        ->orWhere('nomor_meja', 'like', "%{$search}%")
                        ->orWhereHas('vanue', fn ($query) => $query->where('nama', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest('jam_panggilan')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/PanggilanStaff/Index', [
            'panggilanStaffs' => $panggilanStaffs,
            'vanues' => $this->daftarVanueTersedia($request),
            'bolehPilihVanue' => $vanueTerbatas === null,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'vanue_id' => $vanueIdFilter,
            ],
        ]);
    }

    public function destroy(Request $request, PanggilanStaff $panggilanStaff): RedirectResponse
    {
        $admin = $this->adminAktif($request);
        $vanueTerbatas = $this->vanueTerbatas($admin);

        if ($vanueTerbatas !== null) {
            abort_unless((int) $panggilanStaff->vanue_id === $vanueTerbatas, 403);
        }

        $panggilanStaff->delete();

        return redirect()
            ->route('admin.panggilan-staffs.index')
            ->with('success', 'Data panggilan staff berhasil dihapus.');
    }
}
