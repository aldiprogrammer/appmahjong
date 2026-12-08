<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminFaanHandTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): static
    {
        return $this->withSession(['admin_id' => 1]);
    }

    private function buatAturanMahjong(array $data = []): Aturanmahjong
    {
        return Aturanmahjong::create([
            'kode' => 'AM001',
            'nama_aturan' => 'HK Klasik Tanpa Pangkat',
            ...$data,
        ]);
    }

    private function buatKategoriFaan(string $nama = 'Hand Khusus'): Kategorifaan
    {
        return Kategorifaan::create(['nama' => $nama]);
    }

    private function buatFaanHand(Aturanmahjong $aturanMahjong, array $data = []): Faanhand
    {
        return Faanhand::create([
            'id_aturanmahjong' => (string) $aturanMahjong->id,
            'id_kategorifaan' => (string) $this->buatKategoriFaan()->id,
            'nama_faan' => '清一色',
            'inggris' => 'Full Flush',
            'faan_asli' => '24',
            'faan' => '8',
            ...$data,
        ]);
    }

    public function test_tamu_diarahkan_ke_halaman_login_admin(): void
    {
        $this->get('/admin/faan-hands')->assertRedirect(route('admin.login'));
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
            ->get('/admin/faan-hands')
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error', 'Anda tidak memiliki hak akses untuk membuka menu "Faan Hand".');
    }

    public function test_admin_bisa_melihat_daftar_dari_tabel(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $this->buatFaanHand($aturanMahjong, [
            'nama_faan' => 'Pung',
            'inggris' => 'Three of a Kind',
            'faan_asli' => '16',
            'faan' => '4',
        ]);

        $this->admin()
            ->get('/admin/faan-hands')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/FaanHand/Index')
                ->has('faanHands.data', 1)
                ->where('faanHands.data.0.nama_faan', 'Pung')
                ->where('faanHands.data.0.inggris', 'Three of a Kind')
                ->where('faanHands.data.0.faan_asli', '16')
                ->where('faanHands.data.0.faan', '4')
                ->where('faanHands.data.0.aturan_mahjong.kode', 'AM001')
                ->where('faanHands.data.0.kategori_faan.nama', 'Hand Khusus')
                ->has('aturanMahjongs', 1)
                ->has('kategoriFaans', 1)
                ->has('presetFaan')
                ->where('presetFaan', fn ($items): bool => collect($items)->contains('kode', 'robbing the kong'))
            );
    }

    public function test_admin_bisa_menambahkan_faan_hand(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $kategoriFaan = $this->buatKategoriFaan();

        $this->admin()
            ->post('/admin/faan-hands', [
                'id_aturanmahjong' => $aturanMahjong->id,
                'id_kategorifaan' => $kategoriFaan->id,
                'nama_faan' => '清一色',
                'inggris' => 'Full Flush',
                'faan_asli' => 24,
                'faan' => 8,
            ])
            ->assertRedirect(route('admin.faan-hands.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('faanhands', [
            'id_aturanmahjong' => (string) $aturanMahjong->id,
            'id_kategorifaan' => (string) $kategoriFaan->id,
            'nama_faan' => '清一色',
            'inggris' => 'Full Flush',
            'pola_kartu' => null,
            'faan_asli' => '24',
            'faan' => '8',
        ]);
    }

    public function test_admin_bisa_menyimpan_point_pakai_joker_faan_hand(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $kategoriFaan = $this->buatKategoriFaan();

        $this->admin()
            ->post('/admin/faan-hands', [
                'id_aturanmahjong' => $aturanMahjong->id,
                'id_kategorifaan' => $kategoriFaan->id,
                'nama_faan' => 'Pure Sequence',
                'inggris' => 'Full Flush',
                'faan_asli' => 3,
                'faan' => 3,
                'point_pakai_joker' => 5,
            ])
            ->assertRedirect(route('admin.faan-hands.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('faanhands', [
            'id_aturanmahjong' => (string) $aturanMahjong->id,
            'nama_faan' => 'Pure Sequence',
            'inggris' => 'Full Flush',
            'faan' => '3',
            'point_pakai_joker' => 5,
        ]);
    }

    public function test_field_wajib_diisi(): void
    {
        $this->admin()
            ->post('/admin/faan-hands', [])
            ->assertSessionHasErrors([
                'id_aturanmahjong' => 'Aturan mahjong wajib dipilih.',
                'id_kategorifaan' => 'Kategori faan wajib dipilih.',
                'nama_faan' => 'Nama faan wajib diisi.',
                'inggris' => 'Nama Inggris wajib diisi.',
                'faan_asli' => 'Faan asli wajib diisi.',
                'faan' => 'Faan wajib diisi.',
            ]);

        $this->assertSame(0, Faanhand::query()->count());
    }

    public function test_aturan_mahjong_yang_tidak_ada_ditolak(): void
    {
        $kategoriFaan = $this->buatKategoriFaan();

        $this->admin()
            ->post('/admin/faan-hands', [
                'id_aturanmahjong' => 999,
                'id_kategorifaan' => $kategoriFaan->id,
                'nama_faan' => '清一色',
                'inggris' => 'Full Flush',
                'faan_asli' => 24,
                'faan' => 8,
            ])
            ->assertSessionHasErrors([
                'id_aturanmahjong' => 'Aturan mahjong yang dipilih tidak ditemukan.',
            ]);

        $this->assertSame(0, Faanhand::query()->count());
    }

    public function test_kategori_faan_yang_tidak_ada_ditolak(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();

        $this->admin()
            ->post('/admin/faan-hands', [
                'id_aturanmahjong' => $aturanMahjong->id,
                'id_kategorifaan' => 999,
                'nama_faan' => '清一色',
                'inggris' => 'Full Flush',
                'faan_asli' => 24,
                'faan' => 8,
            ])
            ->assertSessionHasErrors([
                'id_kategorifaan' => 'Kategori faan yang dipilih tidak ditemukan.',
            ]);

        $this->assertSame(0, Faanhand::query()->count());
    }

    public function test_faan_asli_tidak_boleh_negatif(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $kategoriFaan = $this->buatKategoriFaan();

        $this->admin()
            ->post('/admin/faan-hands', [
                'id_aturanmahjong' => $aturanMahjong->id,
                'id_kategorifaan' => $kategoriFaan->id,
                'nama_faan' => '清一色',
                'inggris' => 'Full Flush',
                'faan_asli' => -1,
                'faan' => 8,
            ])
            ->assertSessionHasErrors([
                'faan_asli' => 'Faan asli tidak boleh kurang dari 0.',
            ]);

        $this->assertSame(0, Faanhand::query()->count());
    }

    public function test_faan_harus_berupa_angka_bulat(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $kategoriFaan = $this->buatKategoriFaan();

        $this->admin()
            ->post('/admin/faan-hands', [
                'id_aturanmahjong' => $aturanMahjong->id,
                'id_kategorifaan' => $kategoriFaan->id,
                'nama_faan' => '清一色',
                'inggris' => 'Full Flush',
                'faan_asli' => 24,
                'faan' => 'abc',
            ])
            ->assertSessionHasErrors([
                'faan' => 'Faan harus berupa angka bulat.',
            ]);

        $this->assertSame(0, Faanhand::query()->count());
    }

    public function test_admin_bisa_memperbarui_faan_hand(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $kategoriFaan = $this->buatKategoriFaan('Chow Khusus');
        $faanHand = $this->buatFaanHand($aturanMahjong);

        $this->admin()
            ->put("/admin/faan-hands/{$faanHand->id}", [
                'id_aturanmahjong' => $aturanMahjong->id,
                'id_kategorifaan' => $kategoriFaan->id,
                'nama_faan' => '门清',
                'inggris' => 'Concealed Hand',
                'faan_asli' => 18,
                'faan' => 6,
            ])
            ->assertRedirect(route('admin.faan-hands.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('faanhands', [
            'id' => $faanHand->id,
            'id_kategorifaan' => (string) $kategoriFaan->id,
            'nama_faan' => '门清',
            'inggris' => 'Concealed Hand',
            'faan_asli' => '18',
            'faan' => '6',
        ]);
    }

    public function test_admin_bisa_menghapus_faan_hand(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $faanHand = $this->buatFaanHand($aturanMahjong);

        $this->admin()
            ->delete("/admin/faan-hands/{$faanHand->id}")
            ->assertRedirect(route('admin.faan-hands.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('faanhands', ['id' => $faanHand->id]);
    }

    public function test_admin_bisa_menghapus_beberapa_faan_hand_sekaligus(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $pertama = $this->buatFaanHand($aturanMahjong);
        $kedua = $this->buatFaanHand($aturanMahjong, [
            'nama_faan' => 'Pung',
            'inggris' => 'Three of a Kind',
        ]);
        $tetap = $this->buatFaanHand($aturanMahjong, [
            'nama_faan' => 'Chow',
            'inggris' => 'Sequence',
        ]);

        $this->admin()
            ->delete('/admin/faan-hands/bulk', [
                'ids' => [$pertama->id, $kedua->id],
            ])
            ->assertRedirect(route('admin.faan-hands.index'))
            ->assertSessionHas('success', '2 faan hand berhasil dihapus.');

        $this->assertDatabaseMissing('faanhands', ['id' => $pertama->id]);
        $this->assertDatabaseMissing('faanhands', ['id' => $kedua->id]);
        $this->assertDatabaseHas('faanhands', ['id' => $tetap->id]);
    }

    public function test_hapus_sekaligus_menolak_pilihan_kosong(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $faanHand = $this->buatFaanHand($aturanMahjong);

        $this->admin()
            ->delete('/admin/faan-hands/bulk', ['ids' => []])
            ->assertSessionHasErrors('ids');

        $this->assertDatabaseHas('faanhands', ['id' => $faanHand->id]);
    }

    public function test_hapus_sekaligus_menolak_id_yang_tidak_ada(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $faanHand = $this->buatFaanHand($aturanMahjong);

        $this->admin()
            ->delete('/admin/faan-hands/bulk', ['ids' => [$faanHand->id, 999999]])
            ->assertSessionHasErrors('ids.1');

        $this->assertDatabaseHas('faanhands', ['id' => $faanHand->id]);
    }

    public function test_pencarian_berdasarkan_nama_kategori_dan_aturan(): void
    {
        $pertama = $this->buatAturanMahjong();
        $kedua = $this->buatAturanMahjong([
            'kode' => 'AM002',
            'nama_aturan' => 'Turnamen Regional',
        ]);
        $kategoriPertama = $this->buatKategoriFaan('Hand Khusus');
        $kategoriKedua = $this->buatKategoriFaan('Suit Spesial');

        $this->buatFaanHand($pertama, ['id_kategorifaan' => (string) $kategoriPertama->id]);
        $this->buatFaanHand($kedua, [
            'id_kategorifaan' => (string) $kategoriKedua->id,
            'nama_faan' => '大三元',
            'inggris' => 'Big Three Dragons',
            'faan' => '16',
        ]);

        $this->admin()
            ->get('/admin/faan-hands?search=AM002')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('faanHands.data', 1)
                ->where('faanHands.data.0.aturan_mahjong.kode', 'AM002')
            );

        $this->admin()
            ->get('/admin/faan-hands?search=Dragons')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('faanHands.data', 1)
                ->where('faanHands.data.0.inggris', 'Big Three Dragons')
            );

        $this->admin()
            ->get('/admin/faan-hands?search=Suit Spesial')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('faanHands.data', 1)
                ->where('faanHands.data.0.kategori_faan.nama', 'Suit Spesial')
            );
    }

    public function test_admin_bisa_memfilter_faan_hand_per_aturan_mahjong(): void
    {
        $pertama = $this->buatAturanMahjong();
        $kedua = $this->buatAturanMahjong([
            'kode' => 'AM002',
            'nama_aturan' => 'Turnamen Regional',
        ]);

        $this->buatFaanHand($pertama, ['nama_faan' => 'Faan Pertama']);
        $this->buatFaanHand($kedua, ['nama_faan' => 'Faan Kedua']);

        $this->admin()
            ->get('/admin/faan-hands?aturan='.$kedua->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/FaanHand/Index')
                ->has('faanHands.data', 1)
                ->where('faanHands.data.0.nama_faan', 'Faan Kedua')
                ->where('faanHands.data.0.aturan_mahjong.kode', 'AM002')
                ->where('filters.aturan', (string) $kedua->id)
            );

        $this->admin()
            ->get('/admin/faan-hands')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('aturanMahjongs', 2)
                ->where('aturanMahjongs', fn ($items): bool => collect($items)->sum('faan_hands_count') === 2)
            );
    }

    public function test_admin_bisa_membuat_kombinasi_kartu_dengan_nama_dan_faan_sendiri(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $kategoriFaan = $this->buatKategoriFaan('Kombinasi Custom');

        $this->admin()
            ->post('/admin/faan-hands', [
                'id_aturanmahjong' => $aturanMahjong->id,
                'id_kategorifaan' => $kategoriFaan->id,
                'nama_faan' => 'Naga Timur Plus Chow',
                'inggris' => 'Custom Combo',
                'pola_kartu' => 'pung:z1, chow:w7, pair:t2, chow:w1, chow:w4',
                'faan_asli' => 9,
                'faan' => 6,
            ])
            ->assertRedirect(route('admin.faan-hands.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('faanhands', [
            'nama_faan' => 'Naga Timur Plus Chow',
            'pola_kartu' => 'chow:w1,chow:w4,chow:w7,pair:t2,pung:z1',
            'faan' => '6',
        ]);

        $this->admin()
            ->get('/admin/faan-hands')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('faanHands.data.0.pola_kartu', 'chow:w1,chow:w4,chow:w7,pair:t2,pung:z1')
            );
    }

    public function test_pola_kartu_yang_tidak_valid_ditolak(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $kategoriFaan = $this->buatKategoriFaan();

        $this->admin()
            ->post('/admin/faan-hands', [
                'id_aturanmahjong' => $aturanMahjong->id,
                'id_kategorifaan' => $kategoriFaan->id,
                'nama_faan' => 'Pola Salah',
                'inggris' => 'Invalid Combo',
                'pola_kartu' => 'pung:z9, pair:t2',
                'faan_asli' => 9,
                'faan' => 6,
            ])
            ->assertSessionHasErrors([
                'pola_kartu' => 'Format pola kartu tidak valid. Gunakan chow/pung/kong/pair, misalnya pung:z1, chow:w3, pair:t2.',
            ]);

        $this->assertSame(0, Faanhand::query()->count());
    }

    public function test_admin_bisa_memperbarui_pola_kartu(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $kategoriFaan = $this->buatKategoriFaan();
        $faanHand = $this->buatFaanHand($aturanMahjong);

        $this->admin()
            ->put("/admin/faan-hands/{$faanHand->id}", [
                'id_aturanmahjong' => $aturanMahjong->id,
                'id_kategorifaan' => $kategoriFaan->id,
                'nama_faan' => 'Kong Naga Hijau',
                'inggris' => 'Green Kong Combo',
                'pola_kartu' => 'pair:z5, kong:z6',
                'faan_asli' => 16,
                'faan' => 7,
            ])
            ->assertRedirect(route('admin.faan-hands.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('faanhands', [
            'id' => $faanHand->id,
            'nama_faan' => 'Kong Naga Hijau',
            'pola_kartu' => 'kong:z6,pair:z5',
            'faan' => '7',
        ]);
    }

    public function test_pencarian_juga_mencari_pola_kartu(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $this->buatFaanHand($aturanMahjong, [
            'nama_faan' => 'Pola Naga Merah',
            'inggris' => 'Red Combo',
            'pola_kartu' => 'pung:z5,pair:t1',
        ]);
        $this->buatFaanHand($aturanMahjong, [
            'nama_faan' => 'Pola Naga Hijau',
            'inggris' => 'Green Combo',
            'pola_kartu' => 'pung:z6,pair:t2',
        ]);

        $this->admin()
            ->get('/admin/faan-hands?search=z5')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('faanHands.data', 1)
                ->where('faanHands.data.0.pola_kartu', 'pung:z5,pair:t1')
            );
    }

    public function test_halaman_admin_menyediakan_picker_syarat_dan_daftar_ubin(): void
    {
        $this->buatAturanMahjong();

        $this->admin()
            ->get('/admin/faan-hands')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('presetSyarat', 5)
                ->where('presetSyarat.0.kunci', 'ubin')
                ->where('presetSyarat.0.daftar.0.kunci', 'satu_jenis')
                ->where('presetSyarat.0.daftar.0.opsi.0.kunci', 'suit')
                ->where('presetSyarat.0.daftar.0.opsi.0.default', 'any')
                ->where('presetSyarat.1.daftar.0.kunci', 'pung_dari')
                ->where('presetSyarat.1.daftar.0.opsi.0.kunci', 'of')
                ->where('presetSyarat.1.daftar.0.opsi.0.tipe', 'tile')
                ->where('presetSyarat.4.kunci', 'gabungan')
                ->has('daftarKartu', 43)
                ->where('daftarKartu.0.code', 'w1')
            );
    }

    public function test_admin_bisa_menyimpan_syarat_combo(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $kategoriFaan = $this->buatKategoriFaan('Kombinasi Custom');

        $this->admin()
            ->post('/admin/faan-hands', [
                'id_aturanmahjong' => $aturanMahjong->id,
                'id_kategorifaan' => $kategoriFaan->id,
                'nama_faan' => 'Satu Suit Tertutup',
                'inggris' => 'Concealed Flush',
                'syarat' => [
                    ['grup' => 'ubin', 'kunci' => 'satu_jenis', 'opsi' => ['suit' => 'b']],
                    ['grup' => 'menang', 'kunci' => 'tertutup', 'opsi' => []],
                ],
                'faan_asli' => 24,
                'faan' => 8,
            ])
            ->assertRedirect(route('admin.faan-hands.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('faanhands', [
            'nama_faan' => 'Satu Suit Tertutup',
            'syarat' => json_encode([
                ['grup' => 'ubin', 'kunci' => 'satu_jenis', 'opsi' => ['suit' => 'b']],
                ['grup' => 'menang', 'kunci' => 'tertutup', 'opsi' => []],
            ]),
            'faan' => '8',
        ]);
    }

    public function test_syarat_combo_yang_tidak_dikenal_ditolak(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $kategoriFaan = $this->buatKategoriFaan();

        $this->admin()
            ->post('/admin/faan-hands', [
                'id_aturanmahjong' => $aturanMahjong->id,
                'id_kategorifaan' => $kategoriFaan->id,
                'nama_faan' => 'Syarat Salah',
                'inggris' => 'Invalid Condition',
                'syarat' => [
                    ['grup' => 'ubin', 'kunci' => 'syarat_rahasia', 'opsi' => []],
                ],
                'faan_asli' => 24,
                'faan' => 8,
            ])
            ->assertSessionHasErrors([
                'syarat' => 'Syarat combo tidak lengkap atau tidak dikenal.',
            ]);

        $this->assertSame(0, Faanhand::query()->count());
    }

    public function test_admin_bisa_memperbarui_syarat_combo(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $kategoriFaan = $this->buatKategoriFaan();
        $faanHand = $this->buatFaanHand($aturanMahjong);

        $this->admin()
            ->put("/admin/faan-hands/{$faanHand->id}", [
                'id_aturanmahjong' => $aturanMahjong->id,
                'id_kategorifaan' => $kategoriFaan->id,
                'nama_faan' => 'Bunga Sendiri',
                'inggris' => 'Own Flower',
                'syarat' => [
                    ['grup' => 'bunga', 'kunci' => 'bunga_sendiri', 'opsi' => ['of' => 'own-flower', 'op' => 'eq', 'n' => 1]],
                ],
                'faan_asli' => 4,
                'faan' => 1,
            ])
            ->assertRedirect(route('admin.faan-hands.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('faanhands', [
            'id' => $faanHand->id,
            'syarat' => json_encode([
                ['grup' => 'bunga', 'kunci' => 'bunga_sendiri', 'opsi' => ['of' => 'own-flower', 'op' => 'eq', 'n' => 1]],
            ]),
        ]);
    }

    public function test_endpoint_coba_kombinasi_menilai_syarat_dan_konfigurasi_ubin(): void
    {
        $tiles = ['w1', 'w1', 'w1', 'w2', 'w2', 'w2', 'w3', 'w3', 'w3', 'w4', 'w4', 'w4', 'w5', 'w5'];
        $syarat = [
            ['grup' => 'ubin', 'kunci' => 'satu_jenis', 'opsi' => []],
            ['grup' => 'menang', 'kunci' => 'tertutup', 'opsi' => []],
        ];

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => $tiles,
                'opsi' => ['concealed' => true, 'seat_wind' => 'z1'],
            ])
            ->assertOk()
            ->assertJson([
                'cocok' => true,
                'winning_hand' => true,
            ]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => $tiles,
                'opsi' => ['concealed' => false, 'seat_wind' => 'z1'],
            ])
            ->assertOk()
            ->assertJson([
                'cocok' => false,
                'winning_hand' => true,
            ]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'ubin', 'kunci' => 'satu_jenis', 'opsi' => ['suit' => 'b']],
                ],
                'tiles' => $tiles,
            ])
            ->assertOk()
            ->assertJson([
                'cocok' => false,
                'winning_hand' => true,
            ]);
    }

    public function test_endpoint_coba_kombinasi_menolak_ubin_yang_tidak_dikenal(): void
    {
        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'pola_kartu' => 'pair:z1',
                'tiles' => ['z99', 'z1', 'z1'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tiles.0');
    }

    public function test_endpoint_coba_kombinasi_menilai_kelompok_dan_ubin_tertentu(): void
    {
        $tiles = ['z5', 'z5', 'z5', 'w1', 'w2', 'w3', 't1', 't2', 't3', 'b1', 'b2', 'b3', 'w5', 'w5'];

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'set', 'kunci' => 'pung_dari', 'opsi' => ['of' => 'dragon', 'op' => 'min', 'n' => 1]],
                ],
                'tiles' => $tiles,
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'set', 'kunci' => 'pung_dari', 'opsi' => ['of' => 'wind', 'op' => 'min', 'n' => 1]],
                ],
                'tiles' => $tiles,
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'set', 'kunci' => 'pung_dari', 'opsi' => ['of' => 'z5', 'op' => 'eq', 'n' => 1]],
                ],
                'tiles' => $tiles,
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);
    }

    public function test_endpoint_coba_kombinasi_menilai_lima_jenis(): void
    {
        $syarat = [
            ['grup' => 'ubin', 'kunci' => 'lima_jenis', 'opsi' => []],
        ];

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['w1', 'w2', 'w3', 't4', 't5', 't6', 'b7', 'b8', 'b9', 'z1', 'z1', 'z1', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['w1', 'w1', 't2', 't2', 'b3', 'b3', 'w4', 'w4', 't5', 't5', 'z1', 'z1', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['w1', 'w1', 't2', 't2', 'b3', 'b3', 'w4', 'w4', 't5', 't5', 'b6', 'b6', 'z1', 'z1'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['w1', 'w2', 'w3', 't4', 't5', 't6', 'w7', 'w8', 'w9', 'z1', 'z1', 'z1', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['w1', 'w2', 'w3', 't4', 't5', 't6', 't7', 't8', 't9', 'z1', 'z1', 'z1', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);
    }

    public function test_endpoint_coba_kombinasi_menilai_angka_chi_dan_straight(): void
    {
        $tiles = ['w1', 'w2', 'w3', 'w4', 'w5', 'w6', 't4', 't5', 't6', 'b7', 'b8', 'b9', 'z5', 'z5'];

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'set', 'kunci' => 'chi_tertentu', 'opsi' => ['start' => 1, 'suit' => 'w']],
                ],
                'tiles' => $tiles,
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'set', 'kunci' => 'chi_tertentu', 'opsi' => ['start' => 2, 'suit' => 'w']],
                ],
                'tiles' => $tiles,
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'set', 'kunci' => 'straight', 'opsi' => ['suit' => 'mixed']],
                ],
                'tiles' => $tiles,
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'set', 'kunci' => 'straight', 'opsi' => ['suit' => 'same']],
                ],
                'tiles' => $tiles,
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);
    }

    public function test_endpoint_coba_kombinasi_menilai_chi_angka_sama_tiga_jenis(): void
    {
        $syarat = [
            ['grup' => 'set', 'kunci' => 'chi_tertentu', 'opsi' => ['start' => 'same', 'suit' => 'each']],
        ];

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['w1', 'w2', 'w3', 't1', 't2', 't3', 'b1', 'b2', 'b3', 'w7', 'w8', 'w9', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['w4', 'w5', 'w6', 't4', 't5', 't6', 'b4', 'b5', 'b6', 't1', 't2', 't3', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['w1', 'w2', 'w3', 't1', 't2', 't3', 'b7', 'b8', 'b9', 'w7', 'w8', 'w9', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['w1', 'w2', 'w3', 't2', 't3', 't4', 'b3', 'b4', 'b5', 'w7', 'w8', 'w9', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'set', 'kunci' => 'chi_tertentu', 'opsi' => ['start' => 'same', 'suit' => 'w']],
                ],
                'tiles' => ['w1', 'w2', 'w3', 't1', 't2', 't3', 'b7', 'b8', 'b9', 'w7', 'w8', 'w9', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);
    }

    public function test_endpoint_coba_kombinasi_menilai_chi_kembar(): void
    {
        $syarat = [
            ['grup' => 'set', 'kunci' => 'chi_kembar', 'opsi' => ['op' => 'min', 'n' => 1]],
        ];

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['b5', 'b6', 'b7', 'b5', 'b6', 'b7', 'w1', 'w2', 'w3', 't1', 't2', 't3', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['b5', 'b6', 'b7', 'b6', 'b7', 'b8', 'w1', 'w2', 'w3', 't1', 't2', 't3', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['b5', 'b6', 'b7', 't5', 't6', 't7', 'w1', 'w2', 'w3', 't1', 't2', 't3', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['b5', 'b6', 'b7', 'b1', 'b2', 'b3', 'w1', 'w2', 'w3', 't1', 't2', 't3', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'set', 'kunci' => 'chi_kembar', 'opsi' => ['op' => 'eq', 'n' => 2]],
                ],
                'tiles' => ['b5', 'b6', 'b7', 'b5', 'b6', 'b7', 'b5', 'b6', 'b7', 'b5', 'b6', 'b7', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);
    }

    public function test_endpoint_coba_kombinasi_menilai_chi_ujung(): void
    {
        $syarat = [
            ['grup' => 'set', 'kunci' => 'chi_ujung', 'opsi' => ['op' => 'min', 'n' => 1]],
        ];

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['b1', 'b2', 'b3', 'b7', 'b8', 'b9', 'w1', 'w2', 'w3', 't1', 't2', 't3', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['b1', 'b2', 'b3', 'w7', 'w8', 'w9', 't1', 't2', 't3', 't4', 't5', 't6', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['b1', 'b2', 'b3', 'b4', 'b5', 'b6', 'w1', 'w2', 'w3', 't1', 't2', 't3', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'set', 'kunci' => 'chi_ujung', 'opsi' => ['op' => 'eq', 'n' => 2]],
                ],
                'tiles' => ['b1', 'b2', 'b3', 'b7', 'b8', 'b9', 'w1', 'w2', 'w3', 'w7', 'w8', 'w9', 'z5', 'z5'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);
    }

    public function test_endpoint_coba_kombinasi_menilai_bentuk_tujuh_pasang(): void
    {
        $tiles = ['w1', 'w1', 'w2', 'w2', 'w3', 'w3', 'w4', 'w4', 't1', 't1', 't2', 't2', 't3', 't3'];

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'set', 'kunci' => 'bentuk', 'opsi' => ['shape' => 'seven-pairs']],
                ],
                'tiles' => $tiles,
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'set', 'kunci' => 'bentuk', 'opsi' => ['shape' => 'standard']],
                ],
                'tiles' => $tiles,
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);
    }

    public function test_admin_bisa_menyimpan_syarat_bentuk_semua_hijau(): void
    {
        $aturanMahjong = $this->buatAturanMahjong();
        $kategoriFaan = $this->buatKategoriFaan('Aturan Rumah');

        $this->admin()
            ->post('/admin/faan-hands', [
                'id_aturanmahjong' => $aturanMahjong->id,
                'id_kategorifaan' => $kategoriFaan->id,
                'nama_faan' => 'Semua Hijau Custom',
                'inggris' => 'Custom All Green',
                'syarat' => [
                    ['grup' => 'set', 'kunci' => 'bentuk', 'opsi' => ['shape' => 'all-green']],
                ],
                'faan_asli' => 10,
                'faan' => 10,
            ])
            ->assertRedirect(route('admin.faan-hands.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('faanhands', [
            'nama_faan' => 'Semua Hijau Custom',
            'syarat' => json_encode([
                ['grup' => 'set', 'kunci' => 'bentuk', 'opsi' => ['shape' => 'all-green']],
            ]),
        ]);
    }

    public function test_endpoint_coba_kombinasi_menilai_bentuk_semua_hijau(): void
    {
        $syarat = [
            ['grup' => 'set', 'kunci' => 'bentuk', 'opsi' => ['shape' => 'all-green']],
        ];

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['b2', 'b2', 'b2', 'b3', 'b4', 'b5', 'b6', 'b6', 'b6', 'b8', 'b8', 'b8', 'z6', 'z6'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => ['b2', 'b3', 'b4', 'b2', 'b3', 'b4', 'b6', 'b6', 'b6', 'z6', 'z6', 'z6', 'b8', 'b8'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);
    }

    public function test_endpoint_coba_kombinasi_menilai_jumlah_dan_jenis_bunga(): void
    {
        $tiles = [
            'w1', 'w1', 'w1', 'w2', 'w2', 'w2', 'w3', 'w3', 'w3',
            'w4', 'w4', 'w4', 'w5', 'w5', 'f5', 'f2',
        ];

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'bunga', 'kunci' => 'bunga_sendiri', 'opsi' => ['of' => 'own-flower', 'op' => 'eq', 'n' => 1]],
                ],
                'tiles' => $tiles,
                'opsi' => ['seat_wind' => 'z1'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'bunga', 'kunci' => 'bunga_sendiri', 'opsi' => ['of' => 'own-season', 'op' => 'min', 'n' => 1]],
                ],
                'tiles' => $tiles,
                'opsi' => ['seat_wind' => 'z1'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => [
                    ['grup' => 'ubin', 'kunci' => 'jumlah_jenis', 'opsi' => ['op' => 'eq', 'n' => 1]],
                ],
                'tiles' => $tiles,
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);
    }

    public function test_endpoint_coba_kombinasi_menilai_tunggu_satu(): void
    {
        $tiles = ['w1', 'w2', 'w3', 'w4', 'w5', 'w6', 't1', 't2', 't3', 't7', 't8', 't9', 'w9', 'w9'];
        $syarat = [['grup' => 'menang', 'kunci' => 'tunggu_satu', 'opsi' => []]];

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => $tiles,
                'opsi' => ['winning_tile' => 'w9'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => true, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => $tiles,
                'opsi' => ['winning_tile' => 'w1'],
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);

        $this->admin()
            ->postJson('/admin/faan-hands/coba-kombinasi', [
                'syarat' => $syarat,
                'tiles' => $tiles,
            ])
            ->assertOk()
            ->assertJson(['cocok' => false, 'winning_hand' => true]);
    }
}
