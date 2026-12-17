<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Aturanpembayaran;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminAturanMahjongTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): static
    {
        return $this->withSession(['admin_id' => 1]);
    }

    private function buatAturan(array $data = []): Aturanmahjong
    {
        return Aturanmahjong::create([
            'kode' => 'AM001',
            'nama_aturan' => 'Susunan khusus',
            'sistem_penilaian' => 'hk',
            ...$data,
        ]);
    }

    private function buatFaanHand(Aturanmahjong $aturan, array $data = []): Faanhand
    {
        $kategori = Kategorifaan::query()->firstOrCreate(['nama' => 'Hand Khusus']);

        return Faanhand::create([
            'id_aturanmahjong' => (string) $aturan->id,
            'id_kategorifaan' => (string) $kategori->id,
            'nama_faan' => 'Pung',
            'inggris' => 'Three of a Kind',
            'faan_asli' => '3',
            'faan' => '3',
            ...$data,
        ]);
    }

    public function test_tamu_diarahkan_ke_halaman_login_admin(): void
    {
        $this->get('/admin/aturan-mahjongs')->assertRedirect(route('admin.login'));
    }

    public function test_admin_dengan_hak_akses_terbatas_tidak_bisa_membuka_menu(): void
    {
        $admin = Admin::create([
            'username' => 'admin_terbatas',
            'role' => 'admin',
            'hak_akses' => ['dashboard'],
            'password' => 'password123',
        ]);

        $this->withSession(['admin_id' => $admin->id])
            ->get('/admin/aturan-mahjongs')
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error', 'Anda tidak memiliki hak akses untuk membuka menu "Aturan Mahjong".');
    }

    public function test_admin_bisa_melihat_daftar_aturan(): void
    {
        $aturan = $this->buatAturan();
        $this->buatFaanHand($aturan);

        $this->admin()
            ->get('/admin/aturan-mahjongs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AturanMahjong/Index')
                ->has('aturanMahjongs.data', 1)
                ->where('aturanMahjongs.data.0.kode', 'AM001')
                ->where('aturanMahjongs.data.0.nama_aturan', 'Susunan khusus')
                ->where('aturanMahjongs.data.0.sistem_penilaian', 'hk')
                ->where('aturanMahjongs.data.0.faan_hands_count', 1)
            );
    }

    public function test_admin_bisa_membuka_detail_aturan_dengan_faan_hand_sesuai_aturannya(): void
    {
        $aturan = $this->buatAturan();
        $aturanLain = $this->buatAturan([
            'kode' => 'AM002',
            'nama_aturan' => 'Aturan lain',
        ]);

        $this->buatFaanHand($aturan, [
            'nama_faan' => 'Pung',
            'inggris' => 'Three of a Kind',
            'faan' => '3',
        ]);
        $this->buatFaanHand($aturan, [
            'nama_faan' => 'Chow',
            'inggris' => 'Sequence',
            'faan' => '0',
        ]);
        $this->buatFaanHand($aturanLain, [
            'nama_faan' => 'Faan Aturan Lain',
            'inggris' => 'Other Rule Faan',
            'faan' => '9',
        ]);

        $this->admin()
            ->get("/admin/aturan-mahjongs/{$aturan->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AturanMahjong/Show')
                ->where('aturan.id', $aturan->id)
                ->where('aturan.kode', 'AM001')
                ->where('aturan.nama_aturan', 'Susunan khusus')
                ->has('grupFaan', 1)
                ->where('grupFaan.0.kategori', 'Hand Khusus')
                ->where('grupFaan.0.jumlah', 2)
                ->where('grupFaan.0.items.0.nama', 'Pung')
                ->where('grupFaan.0.items.1.nama', 'Chow')
                ->where('ringkasan.total_faan', 2)
                ->where('ringkasan.faan_aktif', 2)
                ->where('ringkasan.jumlah_kategori', 1)
                ->where('ringkasan.faan_tertinggi', 3)
            );
    }

    public function test_detail_aturan_yang_tidak_ada_menghasilkan_404(): void
    {
        $this->admin()
            ->get('/admin/aturan-mahjongs/999')
            ->assertNotFound();
    }

    public function test_admin_bisa_menambahkan_aturan_dengan_kode_otomatis(): void
    {
        $this->admin()
            ->post('/admin/aturan-mahjongs', [
                'nama_aturan' => 'Aturan baru',
                'sistem_penilaian' => 'hk',
            ])
            ->assertRedirect(route('admin.aturan-mahjongs.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('aturanmahjongs', [
            'kode' => 'AM001',
            'nama_aturan' => 'Aturan baru',
            'sistem_penilaian' => 'hk',
        ]);
    }

    public function test_keterangan_aturan_disimpan_dinormalisasi_dan_tampil_di_detail(): void
    {
        $this->admin()
            ->post('/admin/aturan-mahjongs', [
                'nama_aturan' => 'Aturan dengan keterangan',
                'keterangan' => '  Poin dihitung dari total faan.  ',
                'sistem_penilaian' => 'hk',
            ])
            ->assertSessionHasNoErrors();

        $aturan = Aturanmahjong::query()->firstOrFail();

        $this->assertSame('Poin dihitung dari total faan.', $aturan->keterangan);

        $this->admin()
            ->put("/admin/aturan-mahjongs/{$aturan->id}", [
                'nama_aturan' => $aturan->nama_aturan,
                'keterangan' => '   ',
                'sistem_penilaian' => 'hk',
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull($aturan->refresh()->keterangan);

        $aturan->update(['keterangan' => 'Keterangan baru']);

        $this->admin()
            ->get("/admin/aturan-mahjongs/{$aturan->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('aturan.keterangan', 'Keterangan baru')
            );
    }

    public function test_tamu_tidak_bisa_mengambil_kode_baru(): void
    {
        $this->get('/admin/aturan-mahjongs/kode-baru')->assertRedirect(route('admin.login'));
    }

    public function test_kode_baru_dibuat_berurutan_dan_tidak_duplikat(): void
    {
        $this->admin()
            ->get('/admin/aturan-mahjongs/kode-baru')
            ->assertOk()
            ->assertJson(['kode' => 'AM001']);

        $this->buatAturan();

        $this->admin()
            ->get('/admin/aturan-mahjongs/kode-baru')
            ->assertOk()
            ->assertJson(['kode' => 'AM002']);

        $this->admin()
            ->post('/admin/aturan-mahjongs', [
                'kode' => 'AM001',
                'nama_aturan' => 'Aturan kedua',
                'sistem_penilaian' => 'chicken',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('aturanmahjongs', [
            'kode' => 'AM002',
            'nama_aturan' => 'Aturan kedua',
            'sistem_penilaian' => 'chicken',
        ]);
    }

    public function test_nama_aturan_wajib_diisi(): void
    {
        $this->admin()
            ->post('/admin/aturan-mahjongs', [
                'nama_aturan' => '',
                'sistem_penilaian' => 'hk',
            ])
            ->assertSessionHasErrors(['nama_aturan' => 'Nama aturan wajib diisi.']);

        $this->assertSame(0, Aturanmahjong::query()->count());
    }

    public function test_sistem_penilaian_wajib_dipilih(): void
    {
        $this->admin()
            ->post('/admin/aturan-mahjongs', [
                'nama_aturan' => 'Aturan baru',
            ])
            ->assertSessionHasErrors(['sistem_penilaian' => 'Sistem penilaian wajib dipilih.']);

        $this->assertSame(0, Aturanmahjong::query()->count());
    }

    public function test_sistem_penilaian_hanya_menerima_chicken_atau_hk(): void
    {
        $this->admin()
            ->post('/admin/aturan-mahjongs', [
                'nama_aturan' => 'Aturan baru',
                'sistem_penilaian' => 'campuran',
            ])
            ->assertSessionHasErrors(['sistem_penilaian' => 'Sistem penilaian tidak dikenal.']);

        $this->assertSame(0, Aturanmahjong::query()->count());
    }

    public function test_update_tidak_mengubah_kode_otomatis(): void
    {
        $aturan = $this->buatAturan();

        $this->admin()
            ->put("/admin/aturan-mahjongs/{$aturan->id}", [
                'kode' => 'AM999',
                'nama_aturan' => 'Susunan khusus diperbarui',
                'sistem_penilaian' => 'chicken',
            ])
            ->assertRedirect(route('admin.aturan-mahjongs.index'))
            ->assertSessionHasNoErrors();

        $aturan->refresh();

        $this->assertSame('AM001', $aturan->kode);
        $this->assertSame('Susunan khusus diperbarui', $aturan->nama_aturan);
        $this->assertSame('chicken', $aturan->sistem_penilaian);
    }

    public function test_admin_bisa_menghapus_aturan(): void
    {
        $aturan = $this->buatAturan();

        $this->admin()
            ->delete("/admin/aturan-mahjongs/{$aturan->id}")
            ->assertRedirect(route('admin.aturan-mahjongs.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('aturanmahjongs', ['id' => $aturan->id]);
    }

    public function test_pencarian_aturan_berdasarkan_kode_dan_nama(): void
    {
        $this->buatAturan();
        $this->buatAturan([
            'kode' => 'AM009',
            'nama_aturan' => 'Aturan turnamen',
        ]);

        $this->admin()
            ->get('/admin/aturan-mahjongs?search=AM009')
            ->assertInertia(fn (Assert $page) => $page
                ->has('aturanMahjongs.data', 1)
                ->where('aturanMahjongs.data.0.nama_aturan', 'Aturan turnamen')
            );

        $this->admin()
            ->get('/admin/aturan-mahjongs?search=turnamen')
            ->assertInertia(fn (Assert $page) => $page
                ->has('aturanMahjongs.data', 1)
                ->where('aturanMahjongs.data.0.kode', 'AM009')
            );
    }

    public function test_lebih_dari_satu_aturan_yang_bisa_aktif(): void
    {
        $pertama = $this->buatAturan(['is_active' => true]);
        $kedua = $this->buatAturan([
            'kode' => 'AM002',
            'nama_aturan' => 'Aturan turnamen',
        ]);

        $this->admin()
            ->put("/admin/aturan-mahjongs/{$kedua->id}", [
                'nama_aturan' => 'Aturan turnamen aktif',
                'sistem_penilaian' => 'hk',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.aturan-mahjongs.index'))
            ->assertSessionHasNoErrors();

        // Lebih dari satu aturan dapat aktif secara bersamaan.
        $this->assertTrue($pertama->refresh()->is_active);
        $this->assertTrue($kedua->refresh()->is_active);
    }

    public function test_admin_bisa_menonaktifkan_aturan_aktif(): void
    {
        $aturan = $this->buatAturan(['is_active' => true]);

        $this->admin()
            ->put("/admin/aturan-mahjongs/{$aturan->id}", [
                'nama_aturan' => 'Susunan khusus',
                'sistem_penilaian' => 'hk',
            ])
            ->assertRedirect(route('admin.aturan-mahjongs.index'))
            ->assertSessionHasNoErrors();

        $this->assertFalse($aturan->refresh()->is_active);
    }

    public function test_aturan_aktif_muncul_lebih_awal_di_daftar(): void
    {
        $nonaktif = $this->buatAturan();
        $aktif = $this->buatAturan([
            'kode' => 'AM002',
            'nama_aturan' => 'Aturan aktif',
            'is_active' => true,
        ]);

        $this->admin()
            ->get('/admin/aturan-mahjongs')
            ->assertInertia(fn (Assert $page) => $page
                ->has('aturanMahjongs.data', 2)
                ->where('aturanMahjongs.data.0.id', $aktif->id)
                ->where('aturanMahjongs.data.1.id', $nonaktif->id)
            );
    }

    public function test_tamu_tidak_bisa_mengubah_nilai_faan(): void
    {
        $aturan = $this->buatAturan();
        $faan = $this->buatFaanHand($aturan);

        $this->put("/admin/aturan-mahjongs/{$aturan->id}/faan", [
            'faan' => [['id' => $faan->id, 'faan' => 5]],
        ])->assertRedirect(route('admin.login'));

        $this->assertSame('3', $faan->refresh()->faan);
    }

    public function test_admin_bisa_mengubah_nilai_faan_dan_joker_dari_detail_aturan(): void
    {
        $aturan = $this->buatAturan();
        $pung = $this->buatFaanHand($aturan, ['faan' => '3']);
        $chow = $this->buatFaanHand($aturan, [
            'nama_faan' => 'Chow',
            'inggris' => 'Sequence',
            'faan' => '0',
        ]);

        $this->admin()
            ->from("/admin/aturan-mahjongs/{$aturan->id}")
            ->put("/admin/aturan-mahjongs/{$aturan->id}/faan", [
                'faan' => [
                    ['id' => $pung->id, 'faan' => 7, 'point_pakai_joker' => 2, 'is_active' => true],
                    ['id' => $chow->id, 'faan' => 0, 'point_pakai_joker' => null, 'is_active' => false],
                ],
            ])
            ->assertRedirect("/admin/aturan-mahjongs/{$aturan->id}")
            ->assertSessionHas('success', 'Nilai faan berhasil diperbarui.');

        $this->assertSame('7', $pung->refresh()->faan);
        $this->assertSame(2, (int) $pung->point_pakai_joker);
        $this->assertTrue($pung->is_active);
        $this->assertSame('0', $chow->refresh()->faan);
        $this->assertNull($chow->point_pakai_joker);
        $this->assertFalse($chow->is_active);
    }

    public function test_nilai_faan_aturan_lain_tidak_ikut_berubah(): void
    {
        $aturan = $this->buatAturan();
        $aturanLain = $this->buatAturan(['kode' => 'AM002', 'nama_aturan' => 'Aturan lain']);
        $faanSendiri = $this->buatFaanHand($aturan, ['faan' => '3']);
        $faanLain = $this->buatFaanHand($aturanLain, ['faan' => '9']);

        $this->admin()
            ->put("/admin/aturan-mahjongs/{$aturan->id}/faan", [
                'faan' => [
                    ['id' => $faanSendiri->id, 'faan' => 4],
                    ['id' => $faanLain->id, 'faan' => 99],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('4', $faanSendiri->refresh()->faan);
        $this->assertSame('9', $faanLain->refresh()->faan);
    }

    public function test_nilai_faan_harus_angka_bulat_dan_tidak_negatif(): void
    {
        $aturan = $this->buatAturan();
        $faan = $this->buatFaanHand($aturan);

        $this->admin()
            ->put("/admin/aturan-mahjongs/{$aturan->id}/faan", [
                'faan' => [['id' => $faan->id, 'faan' => -2]],
            ])
            ->assertSessionHasErrors(['faan.0.faan']);

        $this->assertSame('3', $faan->refresh()->faan);
    }

    public function test_detail_aturan_menyembunyikan_joker_bila_tidak_memakai_joker(): void
    {
        $aturan = $this->buatAturan();
        $this->buatFaanHand($aturan, ['point_pakai_joker' => null]);

        $this->admin()
            ->get("/admin/aturan-mahjongs/{$aturan->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AturanMahjong/Show')
                ->where('menggunakanJoker', false)
            );
    }

    public function test_detail_aturan_menampilkan_joker_bila_ada_faan_memakai_joker(): void
    {
        $aturan = $this->buatAturan();
        $this->buatFaanHand($aturan, ['point_pakai_joker' => 4]);

        $this->admin()
            ->get("/admin/aturan-mahjongs/{$aturan->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('menggunakanJoker', true)
                ->where('grupFaan.0.items.0.point_pakai_joker', 4)
            );
    }

    public function test_aturan_orama_selalu_menampilkan_joker(): void
    {
        $aturan = $this->buatAturan(['sistem_penilaian' => 'pb_orama']);
        $this->buatFaanHand($aturan, ['point_pakai_joker' => null]);

        $this->admin()
            ->get("/admin/aturan-mahjongs/{$aturan->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('menggunakanJoker', true));
    }

    public function test_detail_aturan_mengirim_data_dasar_dan_pembayaran_untuk_diatur(): void
    {
        $aturan = $this->buatAturan();
        $faan = $this->buatFaanHand($aturan);

        $dasar = Aturandasarfaan::create([
            'id_aturanmahjong' => (string) $aturan->id,
            'minimal_faan' => 1,
            'batas_faan' => 5,
            'hitung_kelipatan' => true,
            'poin_dasar' => 8,
            'pangkat' => 2,
            'faan_dasar' => 1,
            'minimal_point' => 5,
            'maksimal_point' => 108,
        ]);

        $pembayaran = Aturanpembayaran::create([
            'id_aturanmahjong' => (string) $aturan->id,
            'nama' => 'HK klasik',
            'is_active' => true,
        ]);

        $this->admin()
            ->get("/admin/aturan-mahjongs/{$aturan->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AturanMahjong/Show')
                ->where('dasar.id', $dasar->id)
                ->where('dasar.minimal_faan', 1)
                ->where('dasar.batas_faan', 5)
                ->where('pembayaran.id', $pembayaran->id)
                ->where('pembayaran.nama', 'HK klasik')
                ->has('opsiBuangan')
                ->has('opsiZimo')
                ->where('grupFaan.0.items.0.point_pakai_joker', null)
                ->where('grupFaan.0.items.0.id', $faan->id)
            );
    }
}
