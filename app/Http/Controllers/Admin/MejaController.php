<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\VanueScope;
use App\Http\Controllers\Controller;
use App\Models\Aturanmahjong;
use App\Models\Booking;
use App\Models\Meja;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MejaController extends Controller
{
    use VanueScope;

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $vanueIdFilter = $this->vanueFilter($request);
        $vanueTerbatas = $this->vanueTerbatas($this->adminAktif($request));

        $mejas = Meja::query()
            ->with('vanue')
            ->when($vanueTerbatas !== null, fn ($query) => $query->where('vanue_id', $vanueTerbatas))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('kode_meja', 'like', "%{$search}%")
                        ->orWhere('nama_meja', 'like', "%{$search}%");
                });
            })
            ->when($vanueIdFilter !== null, fn ($query) => $query->where('vanue_id', $vanueIdFilter))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $sekarang = Carbon::now();
        $hariIni = $sekarang->toDateString();
        $jamSekarang = $sekarang->format('H:i');

        $kodeMejas = $mejas->getCollection()
            ->pluck('kode_meja')
            ->filter()
            ->values()
            ->all();
        $idMejas = $mejas->getCollection()
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->values()
            ->all();
        $kunciMeja = array_values(array_unique(array_merge($kodeMejas, $idMejas)));

        $bookings = Booking::query()
            ->with('pengguna:id,nama_depan,nama_balakang,kode_user')
            ->whereIn('id_meja', $kunciMeja)
            ->where('status_hapus', '!=', '1')
            ->where('status_booking', '!=', '400')
            ->where('tgl_main', '>=', $hariIni)
            ->orderBy('tgl_main')
            ->orderBy('jam_mulai')
            ->get();

        $bookingsByMeja = $bookings->groupBy(fn (Booking $booking) => (string) $booking->id_meja);

        $mejas->getCollection()->transform(function (Meja $meja) use ($bookingsByMeja, $hariIni, $jamSekarang) {
            $items = collect($bookingsByMeja->get((string) $meja->kode_meja, collect()))
                ->merge($bookingsByMeja->get((string) $meja->id, collect()))
                ->unique('id')
                ->sortBy([
                    ['tgl_main', 'asc'],
                    ['jam_mulai', 'asc'],
                ])
                ->values();

            $mapped = $items->map(function (Booking $booking) use ($hariIni, $jamSekarang) {
                $jamMulai = substr((string) $booking->jam_mulai, 0, 5);
                $jamSelesai = substr((string) $booking->jam_selesai, 0, 5);
                $isToday = (string) $booking->tgl_main === $hariIni;
                $sedangBerjalan = $isToday && $jamMulai <= $jamSekarang && $jamSekarang < $jamSelesai;
                $sudahLewat = ((string) $booking->tgl_main < $hariIni) || ($isToday && $jamSelesai <= $jamSekarang);

                $nama = $booking->pengguna
                    ? trim(($booking->pengguna->nama_depan ?? '').' '.($booking->pengguna->nama_balakang ?? ''))
                    : null;

                return [
                    'id' => $booking->id,
                    'kode_booking' => $booking->kode_booking,
                    'nama_pemesan' => $nama !== '' ? $nama : ($booking->nama_pengguna ?: 'Pelanggan'),
                    'kode_user' => $booking->pengguna?->kode_user,
                    'tgl_main' => $booking->tgl_main,
                    'jam_mulai' => $jamMulai,
                    'jam_selesai' => $jamSelesai,
                    'status_booking' => (string) $booking->status_booking,
                    'status_pembayaran' => $booking->status_pembayaran,
                    'sedang_berjalan' => $sedangBerjalan,
                    'sudah_lewat' => $sudahLewat,
                ];
            });

            $berjalan = $mapped->where('sedang_berjalan', true)->values();
            $akanDatang = $mapped
                ->filter(fn (array $item) => ! $item['sedang_berjalan'] && ! $item['sudah_lewat'])
                ->take(8)
                ->values();

            $meja->setAttribute('booking_berjalan', $berjalan);
            $meja->setAttribute('booking_akan_datang', $akanDatang);
            $meja->setAttribute('jumlah_booking_akan_datang', $mapped->filter(fn (array $item) => ! $item['sedang_berjalan'] && ! $item['sudah_lewat'])->count());

            return $meja;
        });

        return Inertia::render('Admin/Meja/Index', [
            'mejas' => $mejas,
            'vanues' => $this->daftarVanueTersedia($request),
            'aturanMahjongs' => Aturanmahjong::query()
                ->orderByDesc('is_active')
                ->orderBy('nama_aturan')
                ->get(['id', 'kode', 'nama_aturan', 'sistem_penilaian', 'is_active']),
            'filters' => [
                'search' => $search,
                'vanue_id' => $vanueIdFilter,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi(), $this->pesanValidasi());
        $validated = $this->normalisasiAturanMain($validated);

        $this->batasiAksesVanue($request, (int) $validated['vanue_id']);

        $validated['kode_meja'] = $this->buatKodeMeja();

        Meja::create($validated);

        return redirect()
            ->route('admin.mejas.index')
            ->with('success', 'Data meja berhasil ditambahkan.');
    }

    public function update(Request $request, Meja $meja): RedirectResponse
    {
        $this->batasiAksesVanue($request, $meja->vanue_id !== null ? (int) $meja->vanue_id : null);

        $validated = $request->validate($this->aturanValidasi($meja), $this->pesanValidasi());
        $validated = $this->normalisasiAturanMain($validated);

        $this->batasiAksesVanue($request, (int) $validated['vanue_id']);

        $meja->update($validated);

        return redirect()
            ->route('admin.mejas.index')
            ->with('success', 'Data meja berhasil diperbarui.');
    }

    public function destroy(Request $request, Meja $meja): RedirectResponse
    {
        $this->batasiAksesVanue($request, $meja->vanue_id !== null ? (int) $meja->vanue_id : null);

        $meja->delete();

        return redirect()
            ->route('admin.mejas.index')
            ->with('success', 'Data meja berhasil dihapus.');
    }

    public function qrCodeImage(Request $request, Meja $meja): \Illuminate\Http\Response
    {
        $this->batasiAksesVanue($request, $meja->vanue_id !== null ? (int) $meja->vanue_id : null);

        return response($this->renderQrPng($meja->kode_meja), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function downloadQrCode(Request $request, Meja $meja): \Symfony\Component\HttpFoundation\Response
    {
        $this->batasiAksesVanue($request, $meja->vanue_id !== null ? (int) $meja->vanue_id : null);

        $pdf = Pdf::loadView('pdf.qr-meja', [
            'meja' => $meja,
            'qr' => $this->renderQrDataUri($meja->kode_meja),
        ])->setPaper([0, 0, 320, 420], 'portrait');

        return $pdf->download("qr-meja-{$meja->kode_meja}.pdf");
    }

    public function downloadAllQrCodes(Request $request): \Symfony\Component\HttpFoundation\Response|RedirectResponse
    {
        $vanueTerbatas = $this->vanueTerbatas($this->adminAktif($request));

        $mejas = Meja::query()
            ->with('vanue')
            ->when($vanueTerbatas !== null, fn ($query) => $query->where('vanue_id', $vanueTerbatas))
            ->orderBy('nama_meja')
            ->get();

        if ($mejas->isEmpty()) {
            return redirect()
                ->route('admin.mejas.index')
                ->with('error', 'Belum ada data meja untuk dibuatkan QR code.');
        }

        $items = $mejas->map(fn (Meja $meja): array => [
            'kode_meja' => $meja->kode_meja,
            'nama_meja' => $meja->nama_meja,
            'vanue' => $meja->vanue?->nama,
            'qr' => $this->renderQrDataUri($meja->kode_meja),
        ]);

        $pdf = Pdf::loadView('pdf.qr-meja-semua', [
            'items' => $items,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('qr-code-semua-meja.pdf');
    }

    /**
     * Kode meja unik dibuat otomatis, format MJ-X9X9X9 (huruf dan angka berselang).
     */
    private function buatKodeMeja(): string
    {
        $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $angka = '0123456789';

        do {
            $acak = '';
            $posisiHuruf = 0;
            $posisiAngka = 0;

            for ($i = 0; $i < 6; $i++) {
                $acak .= $i % 2 === 0 ? $huruf[$posisiHuruf++ % 24] : $angka[$posisiAngka++ % 10];
            }

            // Acak urutan karakter agar kombinasi tiap meja bervariasi.
            $acak = str_shuffle($acak);
            $kode = 'MJ-'.$acak;
        } while (Meja::query()->where('kode_meja', $kode)->exists());

        return $kode;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function aturanValidasi(?Meja $meja = null): array
    {
        return [
            'kode_meja' => [
                // Kode dibuat otomatis saat tambah meja baru; saat edit boleh diisi manual.
                $meja === null ? 'nullable' : 'required',
                'string',
                'max:50',
                Rule::unique(Meja::class, 'kode_meja')->ignore($meja?->id),
            ],
            'nama_meja' => ['required', 'string', 'max:50'],
            'vanue_id' => ['required', 'integer', Rule::exists('vanues', 'id')],
            'aturan_main_mode' => ['required', 'string', Rule::in(['ikut_venue', 'tetap', 'bebas'])],
            'aturan_main' => ['nullable', 'string', 'max:255'],
            'aturan_main_options_text' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function pesanValidasi(): array
    {
        return [
            'kode_meja.required' => 'Kode meja wajib diisi.',
            'kode_meja.max' => 'Kode meja maksimal 50 karakter.',
            'kode_meja.unique' => 'Kode meja sudah digunakan, gunakan kode lain.',
            'nama_meja.required' => 'Nama meja wajib diisi.',
            'nama_meja.max' => 'Nama meja maksimal 50 karakter.',
            'vanue_id.required' => 'Venue wajib dipilih untuk setiap meja.',
            'vanue_id.integer' => 'Venue yang dipilih tidak valid.',
            'vanue_id.exists' => 'Venue yang dipilih tidak ditemukan.',
            'aturan_main_mode.required' => 'Mode aturan main wajib dipilih.',
            'aturan_main_mode.in' => 'Mode aturan main tidak valid.',
            'aturan_main.max' => 'Aturan main maksimal 255 karakter.',
            'aturan_main_options_text.max' => 'Daftar aturan main terlalu panjang.',
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function normalisasiAturanMain(array $validated): array
    {
        $mode = (string) ($validated['aturan_main_mode'] ?? 'ikut_venue');
        $kanonik = $this->petaAturanMahjong();
        $opsi = collect(preg_split('/\r\n|\r|\n/', (string) ($validated['aturan_main_options_text'] ?? '')))
            ->map(fn ($item) => trim((string) $item))
            ->filter()
            ->map(fn (string $item): string => $kanonik[Str::lower($item)] ?? $item)
            ->unique()
            ->values()
            ->all();

        $aturanTetap = trim((string) ($validated['aturan_main'] ?? ''));

        $validated['aturan_main'] = $mode === 'tetap' && $aturanTetap !== ''
            ? ($kanonik[Str::lower($aturanTetap)] ?? $aturanTetap)
            : null;
        $validated['aturan_main_options'] = $mode === 'bebas' ? $opsi : null;
        unset($validated['aturan_main_options_text']);

        if ($mode === 'tetap' && $validated['aturan_main'] === null) {
            throw ValidationException::withMessages([
                'aturan_main' => 'Isi aturan main untuk mode aturan tetap.',
            ]);
        }

        if ($mode === 'bebas' && $opsi === []) {
            throw ValidationException::withMessages([
                'aturan_main_options_text' => 'Isi minimal satu pilihan aturan main (satu baris satu aturan).',
            ]);
        }

        return $validated;
    }

    /**
     * Peta kode/nama aturan mahjong ke nama tampilan kanonik, supaya meja
     * menyimpan nama aturan yang konsisten walaupun form mengirim kode.
     *
     * @return array<string, string>
     */
    private function petaAturanMahjong(): array
    {
        return Aturanmahjong::query()
            ->get(['kode', 'nama_aturan'])
            ->flatMap(function (Aturanmahjong $aturan): array {
                $nama = trim((string) $aturan->nama_aturan);

                if ($nama === '') {
                    return [];
                }

                return array_filter([
                    Str::lower(trim((string) $aturan->kode)) => $nama,
                    Str::lower($nama) => $nama,
                ], fn (string $namaAturan, string $kunci): bool => $kunci !== '', ARRAY_FILTER_USE_BOTH);
            })
            ->all();
    }

    /**
     * @return non-empty-string
     */
    private function renderQrDataUri(string $kodeMeja): string
    {
        return (new QRCode($this->qrOptions()))->render($kodeMeja);
    }

    private function renderQrPng(string $kodeMeja): string
    {
        return (new QRCode($this->qrOptions(['outputBase64' => false])))->render($kodeMeja);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function qrOptions(array $overrides = []): QROptions
    {
        return new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'scale' => 8,
            'quietzoneSize' => 2,
            ...$overrides,
        ]);
    }
}
