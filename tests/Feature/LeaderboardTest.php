<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Aturanmahjong;
use App\Models\Pengguna;
use App\Models\Rank;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $kodeUser, string $namaDepan, string $namaBelakang = 'Pemain'): Pengguna
    {
        return Pengguna::create([
            'kode_user' => $kodeUser,
            'nama_depan' => $namaDepan,
            'nama_balakang' => $namaBelakang,
            'email' => strtolower($kodeUser).'@example.test',
            'nowa' => '6281234567890',
            'password' => 'password123',
            'status' => 'aktif',
        ]);
    }

    private function catatRank(string $kodeUser, int $point, string $aturanMain): void
    {
        Rank::create([
            'kode_user' => $kodeUser,
            'point' => (string) $point,
            'aturan_main' => $aturanMain,
        ]);
    }

    private function buatAturanMahjong(string $namaAturan, bool $aktif = true, ?string $keterangan = null): Aturanmahjong
    {
        return Aturanmahjong::create([
            'kode' => strtoupper(str_replace(' ', '_', $namaAturan)),
            'nama_aturan' => $namaAturan,
            'keterangan' => $keterangan,
            'is_active' => $aktif,
        ]);
    }

    public function test_halaman_leaderboard_dapat_diakses_tanpa_login(): void
    {
        $this->get('/leaderboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Leaderboard/Index')
                ->has('podium')
                ->has('klasemen.data')
            );
    }

    public function test_halaman_leaderboard_menampilkan_klasemen_dan_ringkasan(): void
    {
        $this->buatAturanMahjong('HK', true, 'Aturan Hong Kong klasik.');
        $this->buatAturanMahjong('MCR');
        $this->buatAturanMahjong('Riichi', false);
        $this->buatPengguna('PG-AAA', 'Budi');
        $this->buatPengguna('PG-BBB', 'Siti');
        $this->catatRank('PG-AAA', 30, 'HK');
        $this->catatRank('PG-AAA', 10, 'MCR');
        $this->catatRank('PG-BBB', 15, 'HK');

        $this->get('/leaderboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Leaderboard/Index')
                ->has('podium', 2)
                ->where('podium.0.kode_user', 'PG-AAA')
                ->where('podium.0.point', 40)
                ->where('podium.0.total_kemenangan', 2)
                ->where('klasemen.data.0.nama', 'Budi Pemain')
                ->where('klasemen.data.0.peringkat', 1)
                ->where('klasemen.data.1.kode_user', 'PG-BBB')
                ->where('ringkasan.total_pemain', 2)
                ->where('ringkasan.total_point', 55)
                ->where('ringkasan.total_kemenangan', 3)
                ->where('ringkasan.point_tertinggi', 40)
                ->where('ringkasan.pemain_teratas', 'Budi Pemain')
                ->where('daftarAturanMain', ['HK', 'MCR'])
                ->where('keteranganAturanMain.HK', 'Aturan Hong Kong klasik.')
                ->where('keteranganAturanMain.MCR', '')
            );
    }

    public function test_filter_aturan_main_membatasi_klasemen_dan_podium(): void
    {
        $this->buatAturanMahjong('HK');
        $this->buatAturanMahjong('MCR');
        $this->buatPengguna('PG-AAA', 'Budi');
        $this->buatPengguna('PG-BBB', 'Siti');
        $this->catatRank('PG-AAA', 30, 'HK');
        $this->catatRank('PG-AAA', 10, 'MCR');
        $this->catatRank('PG-BBB', 15, 'HK');

        $this->get('/leaderboard?aturan_main=HK')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.aturan_main', 'HK')
                ->has('podium', 2)
                ->where('podium.0.kode_user', 'PG-AAA')
                ->where('podium.0.point', 30)
                ->where('ringkasan.total_point', 45)
                ->where('klasemen.total', 2)
            );
    }

    public function test_pencarian_memfilter_klasemen_tanpa_mengubah_podium(): void
    {
        $this->buatPengguna('PG-AAA', 'Budi');
        $this->buatPengguna('PG-BBB', 'Siti');
        $this->catatRank('PG-AAA', 30, 'HK');
        $this->catatRank('PG-BBB', 15, 'HK');

        $this->get('/leaderboard?search=Siti')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.search', 'Siti')
                ->has('podium', 2)
                ->where('podium.0.kode_user', 'PG-AAA')
                ->where('klasemen.total', 1)
                ->where('klasemen.data.0.kode_user', 'PG-BBB')
                ->where('klasemen.data.0.peringkat', 1)
            );
    }

    public function test_menu_leaderboard_tetap_tersedia_di_panel_admin(): void
    {
        $admin = Admin::create([
            'username' => 'admin_leaderboard',
            'role' => 'super_admin',
            'password' => 'password123',
        ]);

        $this->withSession(['admin_id' => $admin->id])
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('adminMenus.leaderboard', 'Leaderboard')
            );
    }

    public function test_halaman_leaderboard_lama_di_panel_admin_tidak_tersedia(): void
    {
        $this->get('/admin/leaderboard')->assertNotFound();
    }
}
