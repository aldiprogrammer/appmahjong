<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VerifikasiRegistrasi;
use App\Models\Verifikasiwhatsapp;
use App\Services\FonnteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VerifikasiRegistrasiController extends Controller
{
    /**
     * Daftar kode verifikasi pendaftaran (reverse OTP). Admin mencocokkan
     * pesan WhatsApp yang masuk lalu menekan Setujui agar nomor terverifikasi.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $registrasis = VerifikasiRegistrasi::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nowa', 'like', "%{$search}%")
                        ->orWhere('nowa_pengirim', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', function ($query) use ($status) {
                if ($status === 'kedaluwarsa') {
                    $query->where('status', VerifikasiRegistrasi::STATUS_PENDING)
                        ->where('expires_at', '<=', now());
                } elseif (in_array($status, VerifikasiRegistrasi::statusTersedia(), true)) {
                    $query->where('status', $status);
                }
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (VerifikasiRegistrasi $item): array => [
                'id' => $item->id,
                'nowa' => $item->nowa,
                'nowa_pengirim' => $item->nowa_pengirim,
                'kode' => $item->kode,
                'status' => $item->status,
                'kedaluwarsa' => $item->status === VerifikasiRegistrasi::STATUS_PENDING && $item->sudahKedaluwarsa(),
                'verified_at' => $item->verified_at?->toIso8601String(),
                'expires_at' => $item->expires_at?->toIso8601String(),
                'created_at' => $item->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Admin/VerifikasiRegistrasi/Index', [
            'registrasis' => $registrasis,
            'statuses' => VerifikasiRegistrasi::statusTersedia(),
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'webhook' => [
                'url' => $this->urlWebhook(),
                'publik' => $this->urlWebhookPublik(),
                'wa_admin' => Verifikasiwhatsapp::nomorAdmin(),
            ],
        ]);
    }

    /**
     * Daftarkan URL webhook incoming ke device Fonnte aktif supaya pesan
     * pengguna berisi kode langsung terverifikasi tanpa persetujuan manual.
     */
    public function aktifkanWebhook(FonnteService $fonnte): RedirectResponse
    {
        if (! $this->urlWebhookPublik()) {
            return back()->with(
                'error',
                'APP_URL masih berupa alamat lokal. Atur APP_URL ke domain publik (https) agar Fonnte bisa mengirim pesan masuk ke aplikasi.',
            );
        }

        $hasil = $fonnte->aktifkanWebhookOtomatis($this->urlWebhook());

        return back()->with($hasil['berhasil'] ? 'success' : 'error', $hasil['pesan']);
    }

    /**
     * URL webhook yang harus dipanggil Fonnte saat ada pesan WhatsApp masuk.
     */
    private function urlWebhook(): string
    {
        $url = rtrim((string) config('app.url'), '/').'/webhook/fonnte';
        $rahasia = (string) config('services.fonnte.webhook_secret');

        if ($rahasia !== '') {
            $url .= '?'.http_build_query(['secret' => $rahasia]);
        }

        return $url;
    }

    /**
     * Fonnte di server luar tidak bisa menjangkau alamat lokal/privat.
     */
    private function urlWebhookPublik(): bool
    {
        $host = strtolower((string) parse_url($this->urlWebhook(), PHP_URL_HOST));

        if ($host === '' || in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
            return false;
        }

        if (str_ends_with($host, '.local') || str_ends_with($host, '.test') || str_ends_with($host, '.localhost')) {
            return false;
        }

        return ! preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[0-1])\.|169\.254\.)/', $host);
    }

    /**
     * Setujui kode setelah admin memastikan pesan dengan kode tersebut benar
     * masuk ke WhatsApp admin dari nomor pengguna.
     */
    public function setujui(VerifikasiRegistrasi $verifikasiRegistrasi): RedirectResponse
    {
        if ($verifikasiRegistrasi->status !== VerifikasiRegistrasi::STATUS_PENDING) {
            return back()->with('error', 'Kode ini sudah tidak menunggu verifikasi.');
        }

        if ($verifikasiRegistrasi->sudahKedaluwarsa()) {
            return back()->with('error', 'Kode sudah kedaluwarsa. Minta pengguna mengirim kode baru.');
        }

        $verifikasiRegistrasi->tandaiTerverifikasi($verifikasiRegistrasi->nowa);

        return back()->with(
            'success',
            "Nomor {$verifikasiRegistrasi->nowa} berhasil diverifikasi. Pengguna bisa lanjut membuat akun.",
        );
    }

    public function destroy(VerifikasiRegistrasi $verifikasiRegistrasi): RedirectResponse
    {
        $verifikasiRegistrasi->delete();

        return back()->with('success', 'Data verifikasi registrasi berhasil dihapus.');
    }
}
