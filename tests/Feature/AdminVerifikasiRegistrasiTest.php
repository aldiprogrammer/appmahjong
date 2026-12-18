<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\VerifikasiRegistrasi;
use App\Models\Verifikasiwhatsapp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminVerifikasiRegistrasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_membuka_daftar_verifikasi_registrasi(): void
    {
        config()->set('app.url', 'https://mahjong.example.com');
        $admin = $this->buatAdmin();
        $verifikasi = $this->buatVerifikasi(['nowa' => '08123456789', 'kode' => 'K7M2QX']);

        $this->masukSebagai($admin)
            ->get('/admin/verifikasi-registrasis')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/VerifikasiRegistrasi/Index')
                ->where('filters.search', '')
                ->where('filters.status', '')
                ->where('webhook.url', 'https://mahjong.example.com/webhook/fonnte')
                ->where('webhook.publik', true)
                ->where('webhook.wa_admin', null)
                ->has('registrasis.data', 1)
                ->where('registrasis.data.0.id', $verifikasi->id)
                ->where('registrasis.data.0.nowa', '08123456789')
                ->where('registrasis.data.0.kode', 'K7M2QX')
                ->where('registrasis.data.0.status', VerifikasiRegistrasi::STATUS_PENDING)
                ->where('registrasis.data.0.kedaluwarsa', false));
        $this->assertArrayHasKey('verifikasi-registrasis', Admin::MENU_AKSES);
    }

    public function test_admin_bisa_mengaktifkan_webhook_fonnte_otomatis(): void
    {
        config()->set('app.url', 'https://mahjong.example.com');
        config()->set('services.fonnte.webhook_secret', 'rahasia-webhook');
        $this->aktifkanNomorAdmin();
        $admin = $this->buatAdmin();

        Http::fake([
            'https://api.fonnte.com/device' => Http::response([
                'status' => true,
                'device' => '628111111111',
                'name' => 'Admin Mahjong',
                'device_status' => 'connect',
            ]),
            'https://api.fonnte.com/update-device' => Http::response([
                'status' => true,
                'detail' => 'device updated!',
            ]),
        ]);

        $this->masukSebagai($admin)
            ->post('/admin/verifikasi-registrasis/webhook-otomatis')
            ->assertRedirect()
            ->assertSessionHas('success');

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.fonnte.com/update-device'
            && ($request->data()['webhook'] ?? null) === 'https://mahjong.example.com/webhook/fonnte?secret=rahasia-webhook'
            && ($request->data()['device'] ?? null) === '628111111111'
            && ($request->data()['name'] ?? null) === 'Admin Mahjong'
            && ($request->data()['autoread'] ?? null) === 'true');
    }

    public function test_aktivasi_webhook_ditolak_bila_app_url_masih_lokal(): void
    {
        config()->set('app.url', 'http://localhost:8000');
        $this->aktifkanNomorAdmin();
        $admin = $this->buatAdmin();
        Http::fake();

        $this->masukSebagai($admin)
            ->post('/admin/verifikasi-registrasis/webhook-otomatis')
            ->assertRedirect()
            ->assertSessionHas('error');

        Http::assertNothingSent();
    }

    public function test_aktivasi_webhook_menampilkan_error_bila_token_fonnte_tidak_valid(): void
    {
        config()->set('app.url', 'https://mahjong.example.com');
        $this->aktifkanNomorAdmin();
        $admin = $this->buatAdmin();

        Http::fake([
            'https://api.fonnte.com/device' => Http::response([
                'status' => false,
                'reason' => 'token invalid',
            ]),
        ]);

        $this->masukSebagai($admin)
            ->post('/admin/verifikasi-registrasis/webhook-otomatis')
            ->assertRedirect()
            ->assertSessionHas('error');

        Http::assertSentCount(1);
    }

    public function test_admin_bisa_mencari_dan_memfilter_status_verifikasi_registrasi(): void
    {
        $admin = $this->buatAdmin();
        $this->buatVerifikasi(['nowa' => '08123456789', 'kode' => 'AAAAAA']);
        $this->buatVerifikasi(['nowa' => '08888888888', 'kode' => 'BBBBBB', 'status' => VerifikasiRegistrasi::STATUS_TERVERIFIKASI]);
        $this->buatVerifikasi([
            'nowa' => '08777777777',
            'kode' => 'CCCCCC',
            'expires_at' => now()->subMinute(),
        ]);

        $this->masukSebagai($admin)
            ->get('/admin/verifikasi-registrasis?search=BBBBBB')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('registrasis.data', 1)
                ->where('registrasis.data.0.kode', 'BBBBBB'));

        $this->masukSebagai($admin)
            ->get('/admin/verifikasi-registrasis?status=kedaluwarsa')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('registrasis.data', 1)
                ->where('registrasis.data.0.kode', 'CCCCCC')
                ->where('registrasis.data.0.kedaluwarsa', true));
    }

    public function test_admin_tanpa_hak_akses_ditolak_dari_menu_verifikasi_registrasi(): void
    {
        $admin = $this->buatAdmin(['dashboard']);

        $this->masukSebagai($admin)
            ->get('/admin/verifikasi-registrasis')
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');
    }

    public function test_admin_dengan_hak_akses_bisa_membuka_menu_verifikasi_registrasi(): void
    {
        $admin = $this->buatAdmin(['dashboard', 'verifikasi-registrasis']);

        $this->masukSebagai($admin)
            ->get('/admin/verifikasi-registrasis')
            ->assertOk();
    }

    public function test_admin_menyetujui_kode_menandai_terverifikasi_dan_pengguna_bisa_mendaftar(): void
    {
        $admin = $this->buatAdmin();
        $this->aktifkanNomorAdmin();
        $verifikasi = $this->buatVerifikasi(['nowa' => '08123456789', 'kode' => 'K7M2QX']);

        $this->masukSebagai($admin)
            ->post("/admin/verifikasi-registrasis/{$verifikasi->id}/setujui")
            ->assertRedirect()
            ->assertSessionHas('success');

        $verifikasi->refresh();
        $this->assertSame(VerifikasiRegistrasi::STATUS_TERVERIFIKASI, $verifikasi->status);
        $this->assertSame('628123456789', $verifikasi->nowa_pengirim);
        $this->assertNotNull($verifikasi->verified_at);

        $this->withSession(['verifikasi_registrasi_id' => $verifikasi->id])
            ->post('/register', [
                'nama_depan' => 'Budi',
                'nama_balakang' => 'Santoso',
                'email' => 'budi@example.com',
                'password' => 'password-rahasia',
                'password_confirmation' => 'password-rahasia',
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHasNoErrors();

        $this->assertSame(VerifikasiRegistrasi::STATUS_TERPAKAI, $verifikasi->fresh()->status);
        $this->assertDatabaseHas('penggunas', [
            'email' => 'budi@example.com',
            'nowa' => '628123456789',
        ]);
        $this->assertNotNull(session('pengguna_id'));
    }

    public function test_admin_tidak_bisa_menyetujui_kode_yang_sudah_terverifikasi(): void
    {
        $admin = $this->buatAdmin();
        $verifikasi = $this->buatVerifikasi([
            'kode' => 'K7M2QX',
            'status' => VerifikasiRegistrasi::STATUS_TERVERIFIKASI,
            'nowa_pengirim' => '628123456789',
            'verified_at' => now(),
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->masukSebagai($admin)
            ->post("/admin/verifikasi-registrasis/{$verifikasi->id}/setujui")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(VerifikasiRegistrasi::STATUS_TERVERIFIKASI, $verifikasi->fresh()->status);
    }

    public function test_admin_tidak_bisa_menyetujui_kode_yang_kedaluwarsa(): void
    {
        $admin = $this->buatAdmin();
        $verifikasi = $this->buatVerifikasi([
            'kode' => 'K7M2QX',
            'expires_at' => now()->subMinute(),
        ]);

        $this->masukSebagai($admin)
            ->post("/admin/verifikasi-registrasis/{$verifikasi->id}/setujui")
            ->assertRedirect()
            ->assertSessionHas('error');

        $verifikasi->refresh();
        $this->assertSame(VerifikasiRegistrasi::STATUS_PENDING, $verifikasi->status);
        $this->assertNull($verifikasi->nowa_pengirim);
    }

    public function test_admin_bisa_menghapus_data_verifikasi_registrasi(): void
    {
        $admin = $this->buatAdmin();
        $verifikasi = $this->buatVerifikasi(['kode' => 'K7M2QX']);

        $this->masukSebagai($admin)
            ->delete("/admin/verifikasi-registrasis/{$verifikasi->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('verifikasi_registrasis', ['id' => $verifikasi->id]);
    }

    /**
     * @param  array<string, mixed>  $tambahan
     */
    private function buatVerifikasi(array $tambahan = []): VerifikasiRegistrasi
    {
        return VerifikasiRegistrasi::create(array_merge([
            'nowa' => '08123456789',
            'kode' => 'ABCDEF',
            'status' => VerifikasiRegistrasi::STATUS_PENDING,
            'expires_at' => now()->addMinutes(VerifikasiRegistrasi::MASA_BERLAKU_MENIT),
        ], $tambahan));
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
     * @param  array<int, string>|null  $hakAkses
     */
    private function buatAdmin(?array $hakAkses = null): Admin
    {
        return Admin::create([
            'username' => 'admin_'.uniqid(),
            'role' => 'super_admin',
            'hak_akses' => $hakAkses,
            'password' => 'password123',
        ]);
    }

    private function masukSebagai(Admin $admin): static
    {
        return $this->withSession(['admin_id' => $admin->id]);
    }
}
