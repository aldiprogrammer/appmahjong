<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\VanueScope;
use App\Http\Controllers\Controller;
use App\Models\Qrcodevenue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrcodevenueController extends Controller
{
    use VanueScope;

    public function index(Request $request): Response
    {
        $admin = $this->adminAktif($request);
        $vanueTerbatas = $this->vanueTerbatas($admin);
        $vanueIdFilter = $this->vanueFilter($request);
        $vanueId = $vanueTerbatas ?? $vanueIdFilter;

        $qrcodevenues = Qrcodevenue::query()
            ->with('vanue:id,nama')
            ->when($vanueId !== null, fn ($query) => $query->where('id_venue', $vanueId))
            ->latest('id')
            ->get()
            ->map(fn (Qrcodevenue $item) => [
                'id' => $item->id,
                'id_venue' => $item->id_venue,
                'alamat_website' => $item->alamat_website,
                'vanue' => $item->vanue ? [
                    'id' => $item->vanue->id,
                    'nama' => $item->vanue->nama,
                ] : null,
                'qr_svg' => $this->buatQrSvgDataUri($item->alamat_website),
            ])
            ->values();

        return Inertia::render('Admin/Qrcodevenue/Index', [
            'qrcodevenues' => $qrcodevenues,
            'vanues' => $this->daftarVanueTersedia($request),
            'bolehPilihVanue' => $vanueTerbatas === null,
            'filters' => [
                'vanue_id' => $vanueIdFilter,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $this->adminAktif($request);
        $vanueTerbatas = $this->vanueTerbatas($admin);

        $validated = $request->validate([
            'id_venue' => [
                'required',
                'integer',
                Rule::exists('vanues', 'id'),
                Rule::unique('qrcodevenue', 'id_venue'),
            ],
            'alamat_website' => ['required', 'url', 'max:500'],
        ], [
            'id_venue.required' => 'Pilih venue terlebih dahulu.',
            'id_venue.exists' => 'Venue tidak valid.',
            'id_venue.unique' => 'QR code untuk venue ini sudah ada.',
            'alamat_website.required' => 'Alamat website wajib diisi.',
            'alamat_website.url' => 'Alamat website harus berupa URL yang valid (contoh: https://contoh.com).',
            'alamat_website.max' => 'Alamat website maksimal 500 karakter.',
        ]);

        $idVenue = (int) $validated['id_venue'];
        if ($vanueTerbatas !== null) {
            abort_unless($idVenue === $vanueTerbatas, 403);
        }

        Qrcodevenue::create([
            'id_venue' => $idVenue,
            'alamat_website' => $validated['alamat_website'],
        ]);

        return redirect()
            ->route('admin.qrcodevenues.index')
            ->with('success', 'QR code venue berhasil disimpan.');
    }

    public function update(Request $request, Qrcodevenue $qrcodevenue): RedirectResponse
    {
        $admin = $this->adminAktif($request);
        $vanueTerbatas = $this->vanueTerbatas($admin);

        if ($vanueTerbatas !== null) {
            abort_unless((int) $qrcodevenue->id_venue === $vanueTerbatas, 403);
        }

        $validated = $request->validate([
            'id_venue' => [
                'required',
                'integer',
                Rule::exists('vanues', 'id'),
                Rule::unique('qrcodevenue', 'id_venue')->ignore($qrcodevenue->id),
            ],
            'alamat_website' => ['required', 'url', 'max:500'],
        ], [
            'id_venue.required' => 'Pilih venue terlebih dahulu.',
            'id_venue.exists' => 'Venue tidak valid.',
            'id_venue.unique' => 'QR code untuk venue ini sudah ada.',
            'alamat_website.required' => 'Alamat website wajib diisi.',
            'alamat_website.url' => 'Alamat website harus berupa URL yang valid (contoh: https://contoh.com).',
            'alamat_website.max' => 'Alamat website maksimal 500 karakter.',
        ]);

        $idVenue = (int) $validated['id_venue'];
        if ($vanueTerbatas !== null) {
            abort_unless($idVenue === $vanueTerbatas, 403);
        }

        $qrcodevenue->update([
            'id_venue' => $idVenue,
            'alamat_website' => $validated['alamat_website'],
        ]);

        return redirect()
            ->route('admin.qrcodevenues.index')
            ->with('success', 'QR code venue berhasil diperbarui.');
    }

    public function destroy(Request $request, Qrcodevenue $qrcodevenue): RedirectResponse
    {
        $admin = $this->adminAktif($request);
        $vanueTerbatas = $this->vanueTerbatas($admin);

        if ($vanueTerbatas !== null) {
            abort_unless((int) $qrcodevenue->id_venue === $vanueTerbatas, 403);
        }

        $qrcodevenue->delete();

        return redirect()
            ->route('admin.qrcodevenues.index')
            ->with('success', 'QR code venue berhasil dihapus.');
    }

    public function download(Request $request, Qrcodevenue $qrcodevenue): HttpResponse
    {
        $admin = $this->adminAktif($request);
        $vanueTerbatas = $this->vanueTerbatas($admin);

        if ($vanueTerbatas !== null) {
            abort_unless((int) $qrcodevenue->id_venue === $vanueTerbatas, 403);
        }

        $qrcodevenue->loadMissing('vanue:id,nama');
        $svg = $this->buatQrSvg($qrcodevenue->alamat_website);
        $namaVenue = preg_replace('/[^A-Za-z0-9\-_]+/', '-', strtolower((string) ($qrcodevenue->vanue?->nama ?? 'venue')));
        $namaFile = 'qrcode-'.trim($namaVenue, '-').'.svg';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.$namaFile.'"',
        ]);
    }

    private function buatQrSvg(string $text): string
    {
        return (string) QrCode::format('svg')->size(400)->margin(1)->generate($text);
    }

    private function buatQrSvgDataUri(string $text): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->buatQrSvg($text));
    }
}
