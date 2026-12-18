<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Models\VerifikasiRegistrasi;
use App\Models\Verifikasiwhatsapp;
use App\Rules\NomorWhatsappBelumTerdaftar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    /**
     * Alur daftar memakai reverse OTP: masukkan nomor WhatsApp, kirim kode
     * unik dari WhatsApp tersebut ke WhatsApp admin, lalu lengkapi akun.
     */
    public function showRegister(Request $request): Response|RedirectResponse
    {
        if ($this->currentPengguna($request)) {
            return redirect()->route('home');
        }

        $verifikasi = $this->verifikasiAktif($request);

        return Inertia::render('User/Auth/Register', [
            'verifikasi' => $verifikasi ? $this->payloadVerifikasi($verifikasi) : null,
        ]);
    }

    /**
     * Langkah 1: simpan nomor WhatsApp dan buat kode unik yang harus
     * dikirim pengguna ke WhatsApp admin.
     */
    public function mulaiVerifikasiRegister(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nowa' => ['required', 'string', 'max:20', 'regex:/^(\+?62|0|8)[0-9]{8,13}$/', new NomorWhatsappBelumTerdaftar],
        ], [
            'nowa.regex' => 'Format nomor WhatsApp tidak valid. Contoh: 08xxxxxxxxxx.',
        ]);

        if (Verifikasiwhatsapp::nomorAdmin() === null) {
            throw ValidationException::withMessages([
                'nowa' => 'Nomor WhatsApp admin belum diatur. Silakan hubungi admin.',
            ]);
        }

        $verifikasi = VerifikasiRegistrasi::create([
            'nowa' => $validated['nowa'],
            'kode' => VerifikasiRegistrasi::buatKodeUnik(),
            'status' => VerifikasiRegistrasi::STATUS_PENDING,
            'expires_at' => now()->addMinutes(VerifikasiRegistrasi::MASA_BERLAKU_MENIT),
        ]);

        $request->session()->put('verifikasi_registrasi_id', $verifikasi->id);

        return redirect()->route('register');
    }

    /**
     * Dipakai halaman register untuk mengecek apakah pesan WhatsApp dari
     * pengguna sudah diterima webhook Fonnte.
     */
    public function statusVerifikasiRegister(Request $request): JsonResponse
    {
        $verifikasi = $this->verifikasiAktif($request);

        if (! $verifikasi) {
            return response()->json(['status' => 'tidak_ada']);
        }

        return response()->json([
            'status' => $verifikasi->status,
            'kedaluwarsa' => $verifikasi->sudahKedaluwarsa(),
        ]);
    }

    /**
     * Batalkan kode yang sedang tampil supaya pengguna bisa mengganti nomor.
     */
    public function batalkanVerifikasiRegister(Request $request): RedirectResponse
    {
        $request->session()->forget('verifikasi_registrasi_id');

        return redirect()->route('register');
    }

    /**
     * Langkah 3: buat akun setelah nomor WhatsApp terverifikasi lewat pesan
     * yang dikirim pengguna ke WhatsApp admin.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_depan' => ['required', 'string', 'max:50'],
            'nama_balakang' => ['nullable', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255', Rule::unique('penggunas', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        $verifikasi = $this->verifikasiAktif($request);

        if (
            ! $verifikasi
            || $verifikasi->status !== VerifikasiRegistrasi::STATUS_TERVERIFIKASI
            || $verifikasi->sudahKedaluwarsa()
        ) {
            throw ValidationException::withMessages([
                'nowa' => 'Verifikasi WhatsApp belum selesai atau sudah kedaluwarsa. Ulangi dari langkah nomor WhatsApp.',
            ]);
        }

        $nowa = (string) ($verifikasi->nowa_pengirim ?: $verifikasi->nowa);

        Validator::make(
            ['nowa' => $nowa],
            ['nowa' => [new NomorWhatsappBelumTerdaftar]],
        )->validate();

        $pengguna = DB::transaction(function () use ($validated, $verifikasi, $nowa): Pengguna {
            $pengguna = Pengguna::create([
                'kode_user' => Pengguna::buatKodeUserUnik(),
                'nama_depan' => $validated['nama_depan'],
                'nama_balakang' => $validated['nama_balakang'] ?? '',
                'email' => $validated['email'],
                'nowa' => Pengguna::normalisasiNomor($nowa),
                'password' => Hash::make($validated['password']),
                'status' => 'aktif',
            ]);

            $verifikasi->update(['status' => VerifikasiRegistrasi::STATUS_TERPAKAI]);

            return $pengguna;
        });

        $request->session()->forget('verifikasi_registrasi_id');
        $request->session()->regenerate();
        $request->session()->put('pengguna_id', $pengguna->id);

        return redirect()
            ->route('home')
            ->with('success', "Akun berhasil dibuat. Selamat datang, {$pengguna->nama_depan}.");
    }

    public function showLogin(Request $request): Response|RedirectResponse
    {
        if ($this->currentPengguna($request)) {
            return redirect()->route('home');
        }

        return Inertia::render('User/Auth/Login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $pengguna = Pengguna::query()
            ->where('nowa', $validated['login'])
            ->orWhere('email', $validated['login'])
            ->latest()
            ->first();

        if (! $pengguna || ! $pengguna->password || ! Hash::check($validated['password'], $pengguna->password)) {
            throw ValidationException::withMessages([
                'login' => 'Nomor WhatsApp/email atau password salah.',
            ]);
        }

        if ($pengguna->status !== 'aktif') {
            throw ValidationException::withMessages([
                'login' => 'Akun ini sedang nonaktif. Silakan hubungi admin.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put('pengguna_id', $pengguna->id);

        return redirect()
            ->intended(route('home'))
            ->with('success', "Selamat datang kembali, {$pengguna->nama_depan}.");
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('pengguna_id');
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Kamu berhasil keluar dari sesi.');
    }

    private function currentPengguna(Request $request): ?Pengguna
    {
        $id = $request->session()->get('pengguna_id');

        return $id ? Pengguna::query()->find($id) : null;
    }

    private function verifikasiAktif(Request $request): ?VerifikasiRegistrasi
    {
        $id = $request->session()->get('verifikasi_registrasi_id');

        if (! $id) {
            return null;
        }

        $verifikasi = VerifikasiRegistrasi::query()->find($id);

        if (! $verifikasi || $verifikasi->status === VerifikasiRegistrasi::STATUS_TERPAKAI) {
            $request->session()->forget('verifikasi_registrasi_id');

            return null;
        }

        return $verifikasi;
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadVerifikasi(VerifikasiRegistrasi $verifikasi): array
    {
        $nomorAdmin = Verifikasiwhatsapp::nomorAdmin();
        $pesan = "Halo Admin, saya ingin mendaftar. Kode verifikasi saya: {$verifikasi->kode}";

        return [
            'nowa' => $verifikasi->nowa,
            'nowa_pengirim' => $verifikasi->nowa_pengirim,
            'kode' => $verifikasi->kode,
            'status' => $verifikasi->status,
            'kedaluwarsa' => $verifikasi->sudahKedaluwarsa(),
            'wa_admin' => $nomorAdmin,
            'pesan' => $pesan,
            'wa_link' => $nomorAdmin
                ? 'https://wa.me/'.$nomorAdmin.'?text='.rawurlencode($pesan)
                : null,
        ];
    }
}
