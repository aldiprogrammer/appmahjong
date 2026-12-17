<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengaturanAi;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Throwable;

class PengaturanAiController extends Controller
{
    private const MAKSIMAL_KEY_PER_PENYEDIA = 50;

    /**
     * Pengaturan API key dan detektor AI untuk scan kartu mahjong.
     * Hanya dapat diakses Super Admin melalui middleware menu admin.
     */
    public function index(): InertiaResponse
    {
        $pengaturan = PengaturanAi::pengaturan();

        return Inertia::render('Admin/PengaturanAi/Index', [
            'pengaturan' => [
                'detektor_aktif' => $pengaturan?->detektor_aktif ?: PengaturanAi::DETEKTOR_AUTO,
            ],
            'gemini' => $this->ringkasanKey(
                $pengaturan?->gemini_api_keys,
                config('services.gemini.key'),
            ),
            'openai' => $this->ringkasanKey(
                $pengaturan?->openai_api_keys,
                config('services.openai.key'),
            ),
            'pilihanDetektor' => [
                [
                    'value' => PengaturanAi::DETEKTOR_AUTO,
                    'label' => 'Auto',
                    'deskripsi' => 'Pakai Gemini bila API key tersedia, lalu fallback ke OpenAI.',
                ],
                [
                    'value' => PengaturanAi::DETEKTOR_GEMINI,
                    'label' => 'Gemini',
                    'deskripsi' => 'Gemini jadi pilihan utama. Bila semua key gagal, otomatis coba OpenAI.',
                ],
                [
                    'value' => PengaturanAi::DETEKTOR_OPENAI,
                    'label' => 'OpenAI',
                    'deskripsi' => 'OpenAI jadi pilihan utama. Bila semua key gagal, otomatis coba Gemini.',
                ],
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tambah_gemini_api_keys' => ['nullable', 'string', 'max:30000'],
            'tambah_openai_api_keys' => ['nullable', 'string', 'max:30000'],
            'hapus_gemini_api_keys' => ['sometimes', 'array'],
            'hapus_gemini_api_keys.*' => ['integer', 'min:0'],
            'hapus_openai_api_keys' => ['sometimes', 'array'],
            'hapus_openai_api_keys.*' => ['integer', 'min:0'],
            'detektor_aktif' => [
                'required',
                Rule::in([
                    PengaturanAi::DETEKTOR_AUTO,
                    PengaturanAi::DETEKTOR_GEMINI,
                    PengaturanAi::DETEKTOR_OPENAI,
                ]),
            ],
        ], [
            'tambah_gemini_api_keys.string' => 'Daftar API key Gemini tidak valid.',
            'tambah_gemini_api_keys.max' => 'Daftar API key Gemini terlalu panjang.',
            'tambah_openai_api_keys.string' => 'Daftar API key OpenAI tidak valid.',
            'tambah_openai_api_keys.max' => 'Daftar API key OpenAI terlalu panjang.',
            'hapus_gemini_api_keys.array' => 'Pilihan hapus API key Gemini tidak valid.',
            'hapus_gemini_api_keys.*.integer' => 'Pilihan hapus API key Gemini tidak valid.',
            'hapus_openai_api_keys.array' => 'Pilihan hapus API key OpenAI tidak valid.',
            'hapus_openai_api_keys.*.integer' => 'Pilihan hapus API key OpenAI tidak valid.',
            'detektor_aktif.required' => 'Pilih detektor aktif terlebih dahulu.',
            'detektor_aktif.in' => 'Detektor aktif tidak dikenal.',
        ]);

        $pengaturan = PengaturanAi::pengaturan() ?? new PengaturanAi;

        $pengaturan->gemini_api_keys = $this->daftarKeyBaru(
            $pengaturan->gemini_api_keys,
            $validated['hapus_gemini_api_keys'] ?? [],
            $validated['tambah_gemini_api_keys'] ?? null,
            'tambah_gemini_api_keys',
        );

        $pengaturan->openai_api_keys = $this->daftarKeyBaru(
            $pengaturan->openai_api_keys,
            $validated['hapus_openai_api_keys'] ?? [],
            $validated['tambah_openai_api_keys'] ?? null,
            'tambah_openai_api_keys',
        );

        $pengaturan->detektor_aktif = $validated['detektor_aktif'];
        $pengaturan->save();

        return redirect()
            ->route('admin.pengaturan-ai.index')
            ->with('success', 'Pengaturan AI berhasil disimpan.');
    }

    public function ujiKoneksi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'provider' => ['required', Rule::in(['gemini', 'openai'])],
        ], [
            'provider.required' => 'Pilih layanan AI yang ingin diuji.',
            'provider.in' => 'Layanan AI tidak dikenal.',
        ]);

        $provider = $validated['provider'];
        $label = $provider === 'gemini' ? 'Gemini' : 'OpenAI';
        $keys = $provider === 'gemini'
            ? PengaturanAi::geminiKeys()
            : PengaturanAi::openaiKeys();

        if ($keys === []) {
            return back()->with('error', "API key {$label} belum diisi di Pengaturan AI maupun .env.");
        }

        $berhasil = 0;
        $kegagalan = [];

        foreach ($keys as $indeks => $key) {
            try {
                $response = $provider === 'gemini'
                    ? $this->ujiGemini($key)
                    : $this->ujiOpenAi($key);

                if ($response->successful()) {
                    $berhasil++;

                    continue;
                }

                Log::warning("Uji koneksi {$label} gagal.", [
                    'key_ke' => $indeks + 1,
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 500),
                ]);

                if (count($keys) === 1) {
                    return back()->with('error', $this->pesanKegagalan($label, $response));
                }

                $kegagalan[] = '#'.($indeks + 1).' '.$this->alasanSingkat($response);
            } catch (Throwable $exception) {
                Log::warning("Uji koneksi {$label} key #".($indeks + 1).' error: '.$exception->getMessage());

                if (count($keys) === 1) {
                    return back()->with('error', "Tidak dapat terhubung ke layanan {$label}. Periksa koneksi server lalu coba lagi.");
                }

                $kegagalan[] = '#'.($indeks + 1).' tidak dapat dihubungi';
            }
        }

        if ($kegagalan === []) {
            $pesan = count($keys) === 1
                ? "Koneksi {$label} berhasil. API key valid."
                : "Koneksi {$label} berhasil. Semua ".count($keys).' API key valid.';

            return back()->with('success', $pesan);
        }

        return back()->with(
            'error',
            "{$berhasil} dari ".count($keys)." API key {$label} valid. Gagal: ".implode('; ', $kegagalan).'.',
        );
    }

    /**
     * @param  array<int, mixed>|null  $lama
     * @param  array<int, mixed>  $hapus
     * @return array<int, string>|null
     */
    private function daftarKeyBaru(?array $lama, array $hapus, ?string $tambah, string $field): ?array
    {
        $indeksHapus = array_map('intval', $hapus);
        $daftarLama = PengaturanAi::normalisasiDaftarKey($lama);

        $tersisa = array_values(array_filter(
            $daftarLama,
            fn (string $key, int $indeks): bool => ! in_array($indeks, $indeksHapus, true),
            ARRAY_FILTER_USE_BOTH,
        ));

        $baru = $this->pecahKeyBaru($tambah, $field);
        $gabungan = PengaturanAi::normalisasiDaftarKey(array_merge($tersisa, $baru));

        if (count($gabungan) > self::MAKSIMAL_KEY_PER_PENYEDIA) {
            throw ValidationException::withMessages([
                $field => 'Maksimal '.self::MAKSIMAL_KEY_PER_PENYEDIA.' API key untuk satu penyedia.',
            ]);
        }

        return $gabungan === [] ? null : $gabungan;
    }

    /**
     * Pecah input textarea menjadi daftar API key (satu key per baris).
     *
     * @return array<int, string>
     */
    private function pecahKeyBaru(?string $teks, string $field): array
    {
        if (blank($teks)) {
            return [];
        }

        $baris = preg_split('/\R/u', $teks) ?: [];
        $hasil = [];

        foreach ($baris as $item) {
            $key = trim((string) $item);

            if ($key === '') {
                continue;
            }

            if (strlen($key) > 500) {
                throw ValidationException::withMessages([
                    $field => 'Setiap API key maksimal 500 karakter.',
                ]);
            }

            $hasil[] = $key;
        }

        return array_values(array_unique($hasil));
    }

    private function ujiGemini(string $key): Response
    {
        return Http::baseUrl(rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/'))
            ->withHeaders(['x-goog-api-key' => $key])
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(15)
            ->get('/models');
    }

    private function ujiOpenAi(string $key): Response
    {
        return Http::baseUrl(rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/'))
            ->withToken($key)
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(15)
            ->get('/models');
    }

    private function pesanKegagalan(string $label, Response $response): string
    {
        if (in_array($response->status(), [401, 403], true)) {
            return "API key {$label} ditolak oleh layanan. Periksa kembali key yang tersimpan.";
        }

        if ($response->status() === 429) {
            return "Layanan {$label} menolak uji koneksi karena kuota atau batas permintaan tercapai (HTTP 429).";
        }

        return "Koneksi ke layanan {$label} gagal (HTTP {$response->status()}).";
    }

    private function alasanSingkat(Response $response): string
    {
        $status = $response->status();

        if (in_array($status, [401, 403], true)) {
            return "ditolak (HTTP {$status})";
        }

        if ($status === 429) {
            return 'kuota/batas permintaan tercapai (HTTP 429)';
        }

        return "HTTP {$status}";
    }

    /**
     * @param  array<int, mixed>|null  $database
     * @return array{daftar: array<int, array{masked: string|null}>, jumlah_tersimpan: int, env_terisi: bool, env_masked: string|null, aktif: bool, jumlah_aktif: int, sumber: string|null}
     */
    private function ringkasanKey(?array $database, mixed $env): array
    {
        $daftar = PengaturanAi::normalisasiDaftarKey($database);
        $envKey = filled($env) ? trim((string) $env) : null;
        $aktif = $daftar !== [] ? $daftar : ($envKey !== null ? [$envKey] : []);

        return [
            'daftar' => array_map(
                fn (string $key): array => ['masked' => $this->samarkan($key)],
                $daftar,
            ),
            'jumlah_tersimpan' => count($daftar),
            'env_terisi' => $envKey !== null,
            'env_masked' => $this->samarkan($envKey),
            'aktif' => $aktif !== [],
            'jumlah_aktif' => count($aktif),
            'sumber' => $daftar !== [] ? 'database' : ($envKey !== null ? 'env' : null),
        ];
    }

    private function samarkan(?string $nilai): ?string
    {
        if (blank($nilai)) {
            return null;
        }

        $nilai = (string) $nilai;
        $panjang = strlen($nilai);

        if ($panjang <= 8) {
            return str_repeat('•', $panjang);
        }

        return substr($nilai, 0, 4).'••••'.substr($nilai, -4);
    }
}
