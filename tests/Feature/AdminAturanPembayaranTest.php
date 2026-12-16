<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Aturanmahjong;
use App\Models\Aturanpembayaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAturanPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): static
    {
        return $this->withSession(['admin_id' => 1]);
    }

    private function buatAturanMahjong(array $data = []): Aturanmahjong
    {
        return Aturanmahjong::create([
            'kode' => 'AM-BAYAR-01',
            'nama_aturan' => 'HK Klasik',
            'is_active' => true,
            ...$data,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function dataPembayaran(Aturanmahjong $aturanMahjong, array $data = []): array
    {
        return [
            'id_aturanmahjong' => $aturanMahjong->id,
            'nama' => 'Pembuang bayar dua kali',
            'kode' => 'hk-pembuang-2x',
            'kali_tarik_sendiri' => 1,
            'tetap_tarik_sendiri' => 0,
            'kali_pembuang' => 2,
            'tetap_pembuang' => 0,
            'kali_lainnya' => 1,
            'tetap_lainnya' => 0,
            ...$data,
        ];
    }

    private function buatAturanPembayaran(Aturanmahjong $aturanMahjong, array $data = []): Aturanpembayaran
    {
        return Aturanpembayaran::query()->create($this->dataPembayaran($aturanMahjong, $data));
    }

    public function test_tamu_diarahkan_ke_halaman_login_admin(): void
    {
        $this->get('/admin/aturan-pembayarans')->assertRedirect(route('admin.login'));
    }

    public function test_admin_dengan_hak_akses_terbatas_tidak_bisa_membuka_menu(): void
    {
        $admin = Admin::create([
            'username' => 'admin_terbatas_bayar',
            'role' => 'admin',
            'hak_akses' => ['dashboard'],
            'password' => 'password123',
        ]);

        $this->withSession(['admin_id' => $admin->id])
            ->get('/admin/aturan-pembayarans')
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error', 'Anda tidak memiliki hak akses untuk membuka menu "Aturan Pembayaran Poin".');
    }

    public function test_admin_bisa_melihat_daftar_aturan_pembayaran(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $this->buatAturanPembayaran($aturanMahjong, ['is_active' => true]);

        $this->admin()
            ->get('/admin/aturan-pembayarans')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AturanPembayaran/Index')
                ->has('aturanPembayarans.data', 1)
                ->where('aturanPembayarans.data.0.nama', 'Pembuang bayar dua kali')
                ->where('aturanPembayarans.data.0.is_active', true)
                ->where('aturanPembayarans.data.0.aturan_mahjong.kode', 'AM-BAYAR-01')
                ->has('aturanMahjongs', 1)
            );
    }

    public function test_pencarian_aturan_pembayaran_berdasarkan_nama_dan_aturan_mahjong(): void
    {
        $pertama = $this->buatAturanMahjong();
        $kedua = $this->buatAturanMahjong([
            'kode' => 'AM-BAYAR-02',
            'nama_aturan' => 'MCR Turnamen',
        ]);

        $this->buatAturanPembayaran($pertama);
        $this->buatAturanPembayaran($kedua, ['nama' => 'MCR delapan poin tetap']);

        $this->admin()
            ->get('/admin/aturan-pembayarans?search=MCR')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('aturanPembayarans.data', 1)
                ->where('aturanPembayarans.data.0.nama', 'MCR delapan poin tetap')
            );
    }

    public function test_admin_bisa_menambahkan_aturan_pembayaran(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();

        $this->admin()
            ->from(route('admin.aturan-pembayarans.index'))
            ->post('/admin/aturan-pembayarans', $this->dataPembayaran($aturanMahjong))
            ->assertRedirect(route('admin.aturan-pembayarans.index'))
            ->assertSessionHas('success', 'Aturan pembayaran poin berhasil ditambahkan.');

        $this->assertDatabaseHas('aturanpembayarans', [
            'id_aturanmahjong' => (string) $aturanMahjong->id,
            'nama' => 'Pembuang bayar dua kali',
            'kali_pembuang' => 2,
            'is_active' => false,
        ]);
    }

    public function test_menambahkan_aturan_aktif_menonaktifkan_aturan_lain_pada_aturan_mahjong_sama(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $lama = $this->buatAturanPembayaran($aturanMahjong, ['is_active' => true]);

        $this->admin()
            ->from(route('admin.aturan-pembayarans.index'))
            ->post('/admin/aturan-pembayarans', $this->dataPembayaran($aturanMahjong, [
                'nama' => 'Aturan baru',
                'is_active' => true,
            ]))
            ->assertRedirect(route('admin.aturan-pembayarans.index'))
            ->assertSessionHasNoErrors();

        $this->assertFalse($lama->refresh()->is_active);
        $this->assertTrue(Aturanpembayaran::query()->where('nama', 'Aturan baru')->firstOrFail()->is_active);
    }

    public function test_field_wajib_aturan_pembayaran_diisi(): void
    {
        $this->admin()
            ->from(route('admin.aturan-pembayarans.index'))
            ->post('/admin/aturan-pembayarans', [])
            ->assertSessionHasErrors([
                'id_aturanmahjong' => 'Aturan mahjong wajib dipilih.',
                'nama' => 'Nama aturan wajib diisi.',
                'kali_tarik_sendiri' => 'Pengali menang sendiri wajib diisi.',
                'tetap_tarik_sendiri' => 'Nilai tetap menang sendiri wajib diisi.',
                'kali_pembuang' => 'Pengali pembuang wajib diisi.',
                'tetap_pembuang' => 'Nilai tetap pembuang wajib diisi.',
                'kali_lainnya' => 'Pengali pemain lain wajib diisi.',
                'tetap_lainnya' => 'Nilai tetap pemain lain wajib diisi.',
            ]);

        $this->assertSame(0, Aturanpembayaran::query()->count());
    }

    public function test_aturan_mahjong_yang_tidak_ada_ditolak(): void
    {
        $this->admin()
            ->from(route('admin.aturan-pembayarans.index'))
            ->post('/admin/aturan-pembayarans', $this->dataPembayaran($this->buatAturanMahjong(), [
                'id_aturanmahjong' => 9999,
            ]))
            ->assertSessionHasErrors([
                'id_aturanmahjong' => 'Aturan mahjong yang dipilih tidak ditemukan.',
            ]);

        $this->assertSame(0, Aturanpembayaran::query()->count());
    }

    public function test_pengali_nilai_diabaikan_dan_selalu_disimpan_satu(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();

        $this->admin()
            ->from(route('admin.aturan-pembayarans.index'))
            ->post('/admin/aturan-pembayarans', $this->dataPembayaran($aturanMahjong, [
                'pengali_nilai' => 99,
            ]))
            ->assertRedirect(route('admin.aturan-pembayarans.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('aturanpembayarans', [
            'id_aturanmahjong' => (string) $aturanMahjong->id,
            'pengali_nilai' => 1,
        ]);
    }

    public function test_admin_bisa_memperbarui_aturan_pembayaran(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $aturan = $this->buatAturanPembayaran($aturanMahjong);

        $this->admin()
            ->from(route('admin.aturan-pembayarans.index'))
            ->put("/admin/aturan-pembayarans/{$aturan->id}", $this->dataPembayaran($aturanMahjong, [
                'nama' => 'MCR: delapan poin untuk lainnya',
                'tetap_lainnya' => 8,
            ]))
            ->assertRedirect(route('admin.aturan-pembayarans.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('aturanpembayarans', [
            'id' => $aturan->id,
            'nama' => 'MCR: delapan poin untuk lainnya',
            'tetap_lainnya' => 8,
        ]);
    }

    public function test_toggle_status_mengaktifkan_satu_aturan_dan_mematikan_lainnya(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $aktif = $this->buatAturanPembayaran($aturanMahjong, ['is_active' => true]);
        $nonaktif = $this->buatAturanPembayaran($aturanMahjong, ['nama' => 'Aturan cadangan']);

        $this->admin()
            ->patch(route('admin.aturan-pembayarans.status', $nonaktif), ['is_active' => true])
            ->assertRedirect(route('admin.aturan-pembayarans.index'))
            ->assertSessionHas('success', 'Aturan pembayaran berhasil diaktifkan.');

        $this->assertFalse($aktif->refresh()->is_active);
        $this->assertTrue($nonaktif->refresh()->is_active);

        $this->admin()
            ->patch(route('admin.aturan-pembayarans.status', $nonaktif), ['is_active' => false])
            ->assertRedirect(route('admin.aturan-pembayarans.index'))
            ->assertSessionHas('success', 'Aturan pembayaran berhasil dinonaktifkan.');

        $this->assertFalse($nonaktif->refresh()->is_active);
    }

    public function test_toggle_status_menolak_nilai_invalid(): void
    {
        $aturan = $this->buatAturanPembayaran($this->buatAturanMahjong());

        $this->admin()
            ->patch(route('admin.aturan-pembayarans.status', $aturan), ['is_active' => 'aktif'])
            ->assertSessionHasErrors(['is_active' => 'Status aturan tidak valid.']);

        $this->assertFalse($aturan->refresh()->is_active);
    }

    public function test_admin_bisa_menghapus_aturan_pembayaran(): void
    {
        $aturan = $this->buatAturanPembayaran($this->buatAturanMahjong());

        $this->admin()
            ->delete("/admin/aturan-pembayarans/{$aturan->id}")
            ->assertRedirect(route('admin.aturan-pembayarans.index'))
            ->assertSessionHas('success', 'Aturan pembayaran poin berhasil dihapus.');

        $this->assertDatabaseMissing('aturanpembayarans', ['id' => $aturan->id]);
    }

    public function test_halaman_menampilkan_pilihan_pola_buangan_dan_zimo(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $this->buatAturanPembayaran($aturanMahjong, ['is_active' => true]);

        $this->admin()
            ->get('/admin/aturan-pembayarans')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AturanPembayaran/Index')
                ->has('opsiBuangan', 6)
                ->where('opsiBuangan.0.value', 'pembuang_2_lainnya_1')
                ->where('opsiBuangan.0.label', 'Yang buang 2×, lainnya 1×')
                ->where('opsiBuangan.3.label', 'Yang buang tanggung semua')
                ->where('opsiBuangan.4.value', 'pembuang_6_lainnya_4')
                ->has('opsiZimo', 4)
                ->where('opsiZimo.0.label', 'Tiap pemain 1×')
                ->where('opsiZimo.1.label', 'Tiap pemain 2×')
                ->where('opsiZimo.2.value', 'tiap_6')
                ->where('aturanPembayarans.data.0.pola_buangan', 'pembuang_2_lainnya_1')
                ->where('aturanPembayarans.data.0.pola_zimo', 'tiap_1')
            );
    }

    /**
     * @return array<string, array{string, string, int, int, int}>
     */
    public static function presetPembayaran(): array
    {
        return [
            'buang 2× dan lain 1×; zimo 1×' => ['pembuang_2_lainnya_1', 'tiap_1', 2, 1, 1],
            'hanya buang 2×; zimo 1×' => ['pembuang_2_saja', 'tiap_1', 2, 0, 1],
            'hanya buang 1×; zimo 2×' => ['pembuang_1_saja', 'tiap_2', 1, 0, 2],
            'buang tanggung semua; zimo 2×' => ['pembuang_tanggung_semua', 'tiap_2', 4, 0, 2],
        ];
    }

    #[DataProvider('presetPembayaran')]
    public function test_preset_pola_menulis_nilai_yang_benar(
        string $polaBuangan,
        string $polaZimo,
        int $kaliPembuang,
        int $kaliLainnya,
        int $kaliTarikSendiri,
    ): void {
        $aturanMahjong = $this->buatAturanMahjong();

        $this->admin()
            ->from(route('admin.aturan-pembayarans.index'))
            ->post('/admin/aturan-pembayarans', $this->dataPembayaran($aturanMahjong, [
                'nama' => 'Aturan dari pilihan pola',
                'pola_buangan' => $polaBuangan,
                'pola_zimo' => $polaZimo,
                'kali_pembuang' => 99,
                'kali_lainnya' => 99,
                'kali_tarik_sendiri' => 99,
            ]))
            ->assertRedirect(route('admin.aturan-pembayarans.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('aturanpembayarans', [
            'nama' => 'Aturan dari pilihan pola',
            'kali_pembuang' => $kaliPembuang,
            'tetap_pembuang' => 0,
            'kali_lainnya' => $kaliLainnya,
            'tetap_lainnya' => 0,
            'kali_tarik_sendiri' => $kaliTarikSendiri,
            'tetap_tarik_sendiri' => 0,
        ]);
    }

    public function test_pola_buangan_yang_tidak_dikenal_ditolak(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();

        $this->admin()
            ->from(route('admin.aturan-pembayarans.index'))
            ->post('/admin/aturan-pembayarans', $this->dataPembayaran($aturanMahjong, [
                'pola_buangan' => 'pola_tidak_ada',
            ]))
            ->assertSessionHasErrors(['pola_buangan' => 'Pola buangan tidak dikenal.']);

        $this->assertSame(0, Aturanpembayaran::query()->count());
    }

    public function test_pola_manual_mempertahankan_angka_yang_dikirim(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $aturan = $this->buatAturanPembayaran($aturanMahjong);

        $this->admin()
            ->from(route('admin.aturan-pembayarans.index'))
            ->put("/admin/aturan-pembayarans/{$aturan->id}", $this->dataPembayaran($aturanMahjong, [
                'nama' => 'Aturan lama dipertahankan',
                'pola_buangan' => 'manual',
                'pola_zimo' => 'manual',
                'tetap_lainnya' => 8,
                'tetap_tarik_sendiri' => 5,
            ]))
            ->assertRedirect(route('admin.aturan-pembayarans.index'))
            ->assertSessionHasNoErrors();

        $aturan->refresh();

        $this->assertSame(8, $aturan->tetap_lainnya);
        $this->assertSame(5, $aturan->tetap_tarik_sendiri);
        $this->assertSame('manual', $aturan->pola_buangan);
        $this->assertSame('manual', $aturan->pola_zimo);
    }
}
