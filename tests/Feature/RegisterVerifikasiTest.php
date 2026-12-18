<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\VerifikasiRegistrasi;
use App\Models\Verifikasiwhatsapp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterVerifikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_register_tampil_tanpa_data_verifikasi(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/Auth/Register')
                ->where('verifikasi', null));
    }

    public function test_mulai_verifikasi_membuat_kode_unik_dan_mengarahkan_ke_whatsapp_admin(): void
    {
        $this->aktifkanNomorAdmin('08111111111');

        $response = $this->post('/register/verifikasi', ['nowa' => '08123456789']);

        $response->assertRedirect(route('register'));

        $verifikasi = VerifikasiRegistrasi::query()->firstOrFail();
        $this->assertSame('08123456789', $verifikasi->nowa);
        $this->assertSame(VerifikasiRegistrasi::STATUS_PENDING, $verifikasi->status);
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{6}$/', $verifikasi->kode);
        $this->assertSame($verifikasi->id, session('verifikasi_registrasi_id'));

        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/Auth/Register')
                ->where('verifikasi.kode', $verifikasi->kode)
                ->where('verifikasi.nowa', '08123456789')
                ->where('verifikasi.wa_admin', '628111111111')
                ->where('verifikasi.status', VerifikasiRegistrasi::STATUS_PENDING)
                ->where('verifikasi.wa_link', fn (string $link): bool => str_starts_with($link, 'https://wa.me/628111111111?text=')
                    && str_contains($link, $verifikasi->kode)));
    }

    public function test_mulai_verifikasi_menolak_nomor_yang_sudah_terdaftar(): void
    {
        $this->aktifkanNomorAdmin();
        $this->buatPengguna(['nowa' => '08123456789']);

        $this->post('/register/verifikasi', ['nowa' => '+628123456789'])
            ->assertSessionHasErrors([
                'nowa' => 'Nomor WhatsApp sudah terdaftar. Silakan masuk atau gunakan nomor lain.',
            ]);

        $this->assertDatabaseCount('verifikasi_registrasis', 0);
    }

    public function test_mulai_verifikasi_menolak_format_nomor_invalid(): void
    {
        $this->aktifkanNomorAdmin();

        $this->post('/register/verifikasi', ['nowa' => 'abc'])
            ->assertSessionHasErrors([
                'nowa' => 'Format nomor WhatsApp tidak valid. Contoh: 08xxxxxxxxxx.',
            ]);

        $this->assertDatabaseCount('verifikasi_registrasis', 0);
    }

    public function test_mulai_verifikasi_memerlukan_nomor_admin(): void
    {
        $this->post('/register/verifikasi', ['nowa' => '08123456789'])
            ->assertSessionHasErrors([
                'nowa' => 'Nomor WhatsApp admin belum diatur. Silakan hubungi admin.',
            ]);

        $this->assertDatabaseCount('verifikasi_registrasis', 0);
    }

    public function test_status_verifikasi_masih_pending_sebelum_pesan_masuk(): void
    {
        $this->aktifkanNomorAdmin();
        $this->post('/register/verifikasi', ['nowa' => '08123456789']);

        $this->getJson('/register/verifikasi/status')
            ->assertOk()
            ->assertExactJson([
                'status' => VerifikasiRegistrasi::STATUS_PENDING,
                'kedaluwarsa' => false,
            ]);
    }

    public function test_webhook_fonnte_menandai_kode_terverifikasi_dengan_nomor_pengirim(): void
    {
        $this->aktifkanNomorAdmin();
        $this->post('/register/verifikasi', ['nowa' => '08123456789']);
        $verifikasi = VerifikasiRegistrasi::query()->firstOrFail();

        $this->postJson('/webhook/fonnte', [
            'sender' => '628123456789',
            'message' => "Halo Admin, saya ingin mendaftar. Kode verifikasi saya: {$verifikasi->kode}",
        ])->assertOk()->assertJson(['status' => true]);

        $verifikasi->refresh();
        $this->assertSame(VerifikasiRegistrasi::STATUS_TERVERIFIKASI, $verifikasi->status);
        $this->assertSame('628123456789', $verifikasi->nowa_pengirim);
        $this->assertNotNull($verifikasi->verified_at);

        $this->getJson('/register/verifikasi/status')
            ->assertOk()
            ->assertJson(['status' => VerifikasiRegistrasi::STATUS_TERVERIFIKASI]);
    }

    public function test_webhook_fonnte_mengabaikan_kode_tidak_dikenal(): void
    {
        $this->aktifkanNomorAdmin();
        $this->post('/register/verifikasi', ['nowa' => '08123456789']);
        $verifikasi = VerifikasiRegistrasi::query()->firstOrFail();

        $this->postJson('/webhook/fonnte', [
            'sender' => '628123456789',
            'message' => 'Halo Admin, kode saya ZZZZZZ',
        ])->assertOk()->assertJson(['status' => false]);

        $this->assertSame(VerifikasiRegistrasi::STATUS_PENDING, $verifikasi->fresh()->status);
    }

    public function test_webhook_fonnte_menolak_kode_kedaluwarsa(): void
    {
        $this->aktifkanNomorAdmin();
        $this->post('/register/verifikasi', ['nowa' => '08123456789']);
        $verifikasi = VerifikasiRegistrasi::query()->firstOrFail();
        $this->travel(11)->minutes();

        $this->postJson('/webhook/fonnte', [
            'sender' => '628123456789',
            'message' => "Kode: {$verifikasi->kode}",
        ])->assertOk()->assertJson(['status' => false]);

        $this->assertSame(VerifikasiRegistrasi::STATUS_PENDING, $verifikasi->fresh()->status);
    }

    public function test_webhook_fonnte_memeriksa_rahasia_bila_diatur(): void
    {
        config()->set('services.fonnte.webhook_secret', 'rahasia-webhook');
        $this->aktifkanNomorAdmin();
        $this->post('/register/verifikasi', ['nowa' => '08123456789']);
        $verifikasi = VerifikasiRegistrasi::query()->firstOrFail();

        $this->postJson('/webhook/fonnte', [
            'sender' => '628123456789',
            'message' => $verifikasi->kode,
        ])->assertForbidden();

        $this->postJson('/webhook/fonnte?secret=rahasia-webhook', [
            'sender' => '628123456789',
            'message' => $verifikasi->kode,
        ])->assertOk()->assertJson(['status' => true]);
    }

    public function test_register_berhasil_setelah_nomor_terverifikasi(): void
    {
        $this->aktifkanNomorAdmin();
        $this->post('/register/verifikasi', ['nowa' => '08123456789']);
        $verifikasi = VerifikasiRegistrasi::query()->firstOrFail();

        $this->postJson('/webhook/fonnte', [
            'sender' => '628123456789',
            'message' => $verifikasi->kode,
        ])->assertOk();

        $response = $this->post('/register', $this->payloadAkun());

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('penggunas', [
            'nama_depan' => 'Budi',
            'nama_balakang' => '',
            'email' => '628123456789@wa.local',
            'nowa' => '628123456789',
        ]);
        $pengguna = Pengguna::query()->where('email', '628123456789@wa.local')->firstOrFail();
        $this->assertTrue(Hash::check('482916', $pengguna->password));
        $this->assertSame($pengguna->id, session('pengguna_id'));
        $this->assertSame(VerifikasiRegistrasi::STATUS_TERPAKAI, $verifikasi->fresh()->status);
        $this->assertNull(session('verifikasi_registrasi_id'));
    }

    public function test_login_dengan_nomor_whatsapp_dan_pin(): void
    {
        $this->aktifkanNomorAdmin();
        $this->post('/register/verifikasi', ['nowa' => '08123456789']);
        $verifikasi = VerifikasiRegistrasi::query()->firstOrFail();
        $this->postJson('/webhook/fonnte', [
            'sender' => '628123456789',
            'message' => $verifikasi->kode,
        ])->assertOk();
        $this->post('/register', $this->payloadAkun())->assertRedirect(route('home'));
        $pengguna = Pengguna::query()->firstOrFail();

        $this->post('/profil/keluar')->assertRedirect(route('login'));

        $this->post('/login', [
            'login' => '08123456789',
            'password' => '482916',
        ])->assertRedirect(route('home'))->assertSessionHasNoErrors();

        $this->assertSame($pengguna->id, session('pengguna_id'));
    }

    public function test_register_menolak_sebelum_verifikasi_selesai(): void
    {
        $this->aktifkanNomorAdmin();
        $this->post('/register/verifikasi', ['nowa' => '08123456789']);

        $this->post('/register', $this->payloadAkun())
            ->assertSessionHasErrors('nowa');

        $this->assertDatabaseMissing('penggunas', ['email' => 'budi@example.com']);
        $this->assertNull(session('pengguna_id'));
    }

    public function test_register_menolak_tanpa_memulai_verifikasi(): void
    {
        $this->post('/register', $this->payloadAkun())
            ->assertSessionHasErrors('nowa');

        $this->assertDatabaseMissing('penggunas', ['email' => 'budi@example.com']);
    }

    public function test_register_menolak_verifikasi_yang_kedaluwarsa(): void
    {
        $this->aktifkanNomorAdmin();
        $this->post('/register/verifikasi', ['nowa' => '08123456789']);
        $verifikasi = VerifikasiRegistrasi::query()->firstOrFail();
        $this->postJson('/webhook/fonnte', [
            'sender' => '628123456789',
            'message' => $verifikasi->kode,
        ])->assertOk();
        $this->travel(31)->minutes();

        $this->post('/register', $this->payloadAkun())
            ->assertSessionHasErrors('nowa');

        $this->assertDatabaseMissing('penggunas', ['email' => 'budi@example.com']);
    }

    public function test_register_menolak_pin_yang_mudah_ditebak(): void
    {
        $this->aktifkanNomorAdmin();
        $this->post('/register/verifikasi', ['nowa' => '08123456789']);
        $verifikasi = VerifikasiRegistrasi::query()->firstOrFail();
        $this->postJson('/webhook/fonnte', [
            'sender' => '628123456789',
            'message' => $verifikasi->kode,
        ])->assertOk();

        foreach (['111111', '123456', '121212'] as $pin) {
            $this->post('/register', $this->payloadAkun([
                'pin' => $pin,
                'pin_confirmation' => $pin,
            ]))->assertSessionHasErrors('pin');
        }

        $this->assertDatabaseMissing('penggunas', ['nowa' => '628123456789']);
        $this->assertSame(VerifikasiRegistrasi::STATUS_TERVERIFIKASI, $verifikasi->fresh()->status);
    }

    public function test_register_menolak_ulangi_pin_tidak_cocok(): void
    {
        $this->aktifkanNomorAdmin();
        $this->post('/register/verifikasi', ['nowa' => '08123456789']);
        $verifikasi = VerifikasiRegistrasi::query()->firstOrFail();
        $this->postJson('/webhook/fonnte', [
            'sender' => '628123456789',
            'message' => $verifikasi->kode,
        ])->assertOk();

        $this->post('/register', $this->payloadAkun([
            'pin_confirmation' => '111112',
        ]))->assertSessionHasErrors('pin');

        $this->assertDatabaseMissing('penggunas', ['nowa' => '628123456789']);
    }

    public function test_batal_verifikasi_menghapus_sesi_kode(): void
    {
        $this->aktifkanNomorAdmin();
        $this->post('/register/verifikasi', ['nowa' => '08123456789']);

        $this->post('/register/verifikasi/batal')
            ->assertRedirect(route('register'));

        $this->assertNull(session('verifikasi_registrasi_id'));
        $this->get('/register')
            ->assertInertia(fn ($page) => $page->where('verifikasi', null));
    }

    private function aktifkanNomorAdmin(string $nowa = '08111111111'): void
    {
        Verifikasiwhatsapp::create([
            'nowa' => $nowa,
            'token' => 'token-aktif',
            'status' => Verifikasiwhatsapp::STATUS_AKTIF,
            'otp_aktif' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $tambahan
     */
    private function buatPengguna(array $tambahan = []): Pengguna
    {
        return Pengguna::create(array_merge([
            'kode_user' => 'PG-LAMA01',
            'nama_depan' => 'Budi',
            'nama_balakang' => 'Santoso',
            'email' => 'lama@example.com',
            'nowa' => '08111111111',
            'password' => bcrypt('password'),
            'status' => 'aktif',
        ], $tambahan));
    }

    /**
     * @return array<string, mixed>
     */
    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payloadAkun(array $override = []): array
    {
        return array_merge([
            'nama_panggilan' => 'Budi',
            'pin' => '482916',
            'pin_confirmation' => '482916',
        ], $override);
    }
}
