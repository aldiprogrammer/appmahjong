<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Pengaturanscanpoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminPengaturanScanPointTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): static
    {
        return $this->withSession(['admin_id' => 1]);
    }

    public function test_tamu_tidak_bisa_membuka_pengaturan_scan_point(): void
    {
        $this->get('/admin/pengaturan-scan-points')->assertRedirect(route('admin.login'));
        $this->put('/admin/pengaturan-scan-points', [])->assertRedirect(route('admin.login'));
    }

    public function test_halaman_menampilkan_nilai_bawaan_bila_belum_diatur(): void
    {
        $this->admin()
            ->get('/admin/pengaturan-scan-points')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/PengaturanScanPoint/Index')
                ->where('pengaturan.wajib_kode_booking', true)
                ->where('pengaturan.toleransi_menit', 30)
            );
    }

    public function test_admin_bisa_mematikan_kewajiban_kode_booking_dan_mengubah_toleransi(): void
    {
        $this->admin()
            ->from(route('admin.pengaturan-scan-points.index'))
            ->put('/admin/pengaturan-scan-points', [
                'wajib_kode_booking' => false,
                'toleransi_menit' => 45,
            ])
            ->assertRedirect(route('admin.pengaturan-scan-points.index'))
            ->assertSessionHas('success', 'Pengaturan scan point berhasil disimpan.');

        $this->assertDatabaseHas('pengaturanscanpoints', [
            'wajib_kode_booking' => false,
            'toleransi_menit' => 45,
        ]);

        $this->assertFalse(Pengaturanscanpoint::wajibKodeBooking());
        $this->assertSame(45, Pengaturanscanpoint::toleransiMenit());
    }

    public function test_menyimpan_ulang_tidak_membuat_baris_ganda(): void
    {
        $this->admin()->put('/admin/pengaturan-scan-points', [
            'wajib_kode_booking' => true,
            'toleransi_menit' => 15,
        ])->assertSessionHasNoErrors();

        $this->admin()->put('/admin/pengaturan-scan-points', [
            'wajib_kode_booking' => true,
            'toleransi_menit' => 60,
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Pengaturanscanpoint::query()->count());
        $this->assertSame(60, Pengaturanscanpoint::toleransiMenit());
    }

    public function test_toleransi_harus_angka_bulat_dan_tidak_negatif(): void
    {
        $this->admin()
            ->put('/admin/pengaturan-scan-points', [
                'wajib_kode_booking' => true,
                'toleransi_menit' => -5,
            ])
            ->assertSessionHasErrors('toleransi_menit');

        $this->admin()
            ->put('/admin/pengaturan-scan-points', [
                'wajib_kode_booking' => true,
                'toleransi_menit' => 'lima',
            ])
            ->assertSessionHasErrors('toleransi_menit');

        $this->assertSame(0, Pengaturanscanpoint::query()->count());
    }

    public function test_menu_pengaturan_scan_point_tersedia_untuk_admin(): void
    {
        $this->assertArrayHasKey('pengaturan-scan-points', Admin::MENU_AKSES);
    }
}
