<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\VerifikasiRegistrasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FonnteWebhookController extends Controller
{
    /**
     * Terima pesan WhatsApp masuk dari Fonnte. Bila pesan berisi kode unik
     * pendaftaran, nomor pengirim otomatis ditandai terverifikasi.
     */
    public function handle(Request $request): JsonResponse
    {
        $rahasia = (string) config('services.fonnte.webhook_secret');

        if ($rahasia !== '') {
            $dikirim = (string) $request->query('secret', $request->input('secret', ''));

            if (! hash_equals($rahasia, $dikirim)) {
                abort(403);
            }
        }

        $pengirim = trim((string) $request->input('sender', $request->input('from', '')));
        $pesan = trim((string) $request->input('message', $request->input('text', '')));

        if ($pengirim === '' || $pesan === '') {
            return response()->json([
                'status' => false,
                'message' => 'Payload webhook tidak lengkap.',
            ]);
        }

        $kode = $this->cariKode($pesan);

        if ($kode === null) {
            return response()->json([
                'status' => false,
                'message' => 'Kode verifikasi tidak ditemukan.',
            ]);
        }

        $verifikasi = VerifikasiRegistrasi::query()
            ->where('kode', $kode)
            ->where('status', VerifikasiRegistrasi::STATUS_PENDING)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $verifikasi) {
            return response()->json([
                'status' => false,
                'message' => 'Kode tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $verifikasi->tandaiTerverifikasi($pengirim);

        return response()->json([
            'status' => true,
            'message' => 'Verifikasi berhasil.',
        ]);
    }

    /**
     * Cari kode unik yang dikenal di dalam isi pesan WhatsApp.
     */
    private function cariKode(string $pesan): ?string
    {
        preg_match_all('/[A-Z0-9]{6}/', strtoupper($pesan), $cocok);

        foreach (array_unique($cocok[0] ?? []) as $kandidat) {
            if (VerifikasiRegistrasi::query()->where('kode', $kandidat)->exists()) {
                return $kandidat;
            }
        }

        return null;
    }
}
