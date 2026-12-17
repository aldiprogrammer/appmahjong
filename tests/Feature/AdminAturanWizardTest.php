<?php

namespace Tests\Feature;

use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminAturanWizardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): static
    {
        return $this->withSession(['admin_id' => 1]);
    }

    public function test_tamu_tidak_bisa_membuka_atau_menyimpan_wizard(): void
    {
        $this->get('/admin/aturan-mahjongs/wizard')->assertRedirect(route('admin.login'));

        $this->post('/admin/aturan-mahjongs/wizard', [])
            ->assertRedirect(route('admin.login'));
    }

    public function test_wizard_menampilkan_katalog_faan_yang_dikelompokkan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $this->admin()
            ->get('/admin/aturan-mahjongs/wizard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AturanMahjong/Wizard')
                ->where('kodeAwal', 'AM002')
                ->where('sumberNama', 'HK Klasik Tanpa Pangkat')
                ->has('katalogFaan')
                ->where('katalogFaan.0.label', 'Set ubin')
                ->where('katalogFaan.0.items.0.nama', 'Semua chow')
            );
    }

    public function test_wizard_menyediakan_pola_faan_dari_semua_aturan_mahjong(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $kedua = Aturanmahjong::create([
            'kode' => 'AM002',
            'nama_aturan' => 'Pola kedua',
            'sistem_penilaian' => 'hk',
            'is_active' => false,
        ]);

        $sumber = Faanhand::query()->where('inggris', 'Self-Draw')->firstOrFail();

        Faanhand::create([
            'id_aturanmahjong' => (string) $kedua->id,
            'id_kategorifaan' => $sumber->id_kategorifaan,
            'kode' => $sumber->kode,
            'nama_faan' => $sumber->nama_faan,
            'inggris' => $sumber->inggris,
            'faan' => '5',
            'faan_asli' => $sumber->faan_asli,
            'is_active' => true,
        ]);

        $this->admin()
            ->get('/admin/aturan-mahjongs/wizard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AturanMahjong/Wizard')
                ->has('sumberAturan', 2)
                ->where('sumberAturan.0.kode', 'AM001')
                ->where('sumberAturan.1.kode', 'AM002')
                ->where('sumberAturan.1.katalog_faan.0.items.0.faan', 5)
            );
    }

    public function test_wizard_menyediakan_pilihan_pola_pembayaran(): void
    {
        $this->admin()
            ->get('/admin/aturan-mahjongs/wizard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AturanMahjong/Wizard')
                ->has('opsiBuangan', 5)
                ->where('opsiBuangan.0.value', 'pembuang_2_lainnya_1')
                ->has('opsiZimo', 3)
                ->where('opsiZimo.0.value', 'tiap_1')
            );
    }

    public function test_wizard_membuat_aturan_pembayaran_saat_diaktifkan(): void
    {
        $this->admin()
            ->post('/admin/aturan-mahjongs/wizard', [
                'nama_aturan' => 'Aturan dengan pembayaran',
                'sistem_penilaian' => 'hk',
                'minimal_faan' => 3,
                'batas_faan' => 13,
                'buat_pembayaran' => 1,
                'nama_pembayaran' => 'Pembayaran khusus',
                'pola_buangan' => 'pembuang_1_saja',
                'pola_zimo' => 'tiap_2',
            ])
            ->assertRedirect(route('admin.aturan-mahjongs.index'))
            ->assertSessionHasNoErrors();

        $aturan = Aturanmahjong::query()->firstOrFail();

        $this->assertDatabaseHas('aturanpembayarans', [
            'id_aturanmahjong' => (string) $aturan->id,
            'nama' => 'Pembayaran khusus',
            'pengali_nilai' => 1,
            'kali_pembuang' => 1,
            'kali_lainnya' => 0,
            'kali_tarik_sendiri' => 2,
            'is_active' => true,
        ]);
    }

    public function test_wizard_tidak_membuat_pembayaran_saat_tidak_dicentang(): void
    {
        $this->admin()
            ->post('/admin/aturan-mahjongs/wizard', [
                'nama_aturan' => 'Aturan tanpa pembayaran',
                'sistem_penilaian' => 'hk',
                'minimal_faan' => 3,
                'batas_faan' => 13,
            ])
            ->assertRedirect(route('admin.aturan-mahjongs.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('aturanpembayarans', 0);
    }

    public function test_admin_bisa_menyimpan_aturan_dari_wizard_sekaligus(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $sumber = Faanhand::query()->where('inggris', 'Self-Draw')->firstOrFail();

        $this->admin()
            ->post('/admin/aturan-mahjongs/wizard', [
                'nama_aturan' => 'Aturan wizard',
                'keterangan' => 'Deskripsi aturan dari wizard.',
                'sistem_penilaian' => 'hk',
                'is_active' => 1,
                'minimal_faan' => 3,
                'batas_faan' => 13,
                'hitung_kelipatan' => 1,
                'poin_dasar' => 8,
                'pangkat' => 2,
                'faan_dasar' => 1,
                'faan_pilihan' => [
                    ['id_faan_sumber' => $sumber->id, 'faan' => 2],
                ],
            ])
            ->assertRedirect(route('admin.aturan-mahjongs.index'))
            ->assertSessionHas('success', 'Aturan mahjong berhasil dibuat lewat wizard.');

        $aturan = Aturanmahjong::query()->where('kode', 'AM002')->firstOrFail();

        $this->assertSame('Aturan wizard', $aturan->nama_aturan);
        $this->assertSame('Deskripsi aturan dari wizard.', $aturan->keterangan);
        $this->assertTrue($aturan->is_active);
        // Bisa aktifkan lebih dari satu aturan; menambah aturan baru tidak menonaktifkan AM001.
        $this->assertTrue(Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail()->is_active);

        $this->assertDatabaseHas('aturandasarfaans', [
            'id_aturanmahjong' => (string) $aturan->id,
            'minimal_faan' => '3',
            'batas_faan' => '13',
            'hitung_kelipatan' => 1,
            'poin_dasar' => 8,
            'faan_dasar' => 1,
        ]);

        $this->assertDatabaseHas('faanhands', [
            'id_aturanmahjong' => (string) $aturan->id,
            'nama_faan' => 'Tarik Sendiri',
            'inggris' => 'Self-Draw',
            'faan' => '2',
        ]);

        $this->assertSame(1, Aturandasarfaan::query()->where('id_aturanmahjong', (string) $aturan->id)->count());
        $this->assertSame(1, Faanhand::query()->where('id_aturanmahjong', (string) $aturan->id)->count());
    }

    public function test_wizard_boleh_disimpan_tanpa_faan_pilihan(): void
    {
        $this->admin()
            ->post('/admin/aturan-mahjongs/wizard', [
                'nama_aturan' => 'Aturan kosong',
                'sistem_penilaian' => 'chicken',
                'minimal_faan' => 0,
                'batas_faan' => 0,
            ])
            ->assertRedirect(route('admin.aturan-mahjongs.index'))
            ->assertSessionHasNoErrors();

        $aturan = Aturanmahjong::query()->firstOrFail();

        $this->assertSame('AM001', $aturan->kode);
        $this->assertSame(0, Faanhand::query()->count());
    }

    public function test_wizard_menolak_batas_faan_lebih_kecil_dari_minimal(): void
    {
        $this->admin()
            ->post('/admin/aturan-mahjongs/wizard', [
                'nama_aturan' => 'Aturan salah',
                'sistem_penilaian' => 'hk',
                'minimal_faan' => 5,
                'batas_faan' => 3,
            ])
            ->assertSessionHasErrors(['batas_faan' => 'Batas faan tidak boleh lebih kecil dari minimal faan.']);

        $this->assertSame(0, Aturanmahjong::query()->count());
    }

    public function test_wizard_menyimpan_aturan_pb_orama_dengan_batas_point(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $sumber = Faanhand::query()->where('inggris', 'Self-Draw')->firstOrFail();

        $this->admin()
            ->post('/admin/aturan-mahjongs/wizard', [
                'nama_aturan' => 'PB ORAMA',
                'sistem_penilaian' => 'pb_orama',
                'is_active' => 1,
                'minimal_faan' => 0,
                'batas_faan' => 0,
                'minimal_point' => 10,
                'maksimal_point' => 40,
                'faan_pilihan' => [
                    ['id_faan_sumber' => $sumber->id, 'faan' => 6],
                ],
            ])
            ->assertRedirect(route('admin.aturan-mahjongs.index'))
            ->assertSessionHasNoErrors();

        $aturan = Aturanmahjong::query()->where('nama_aturan', 'PB ORAMA')->firstOrFail();
        $dasar = Aturandasarfaan::query()->where('id_aturanmahjong', (string) $aturan->id)->firstOrFail();

        $this->assertSame('pb_orama', $aturan->sistem_penilaian);
        $this->assertSame(10, $dasar->minimal_point);
        $this->assertSame(40, $dasar->maksimal_point);
    }

    public function test_wizard_menyimpan_aturan_pb_orama_tanpa_maksimal_point(): void
    {
        $this->admin()
            ->post('/admin/aturan-mahjongs/wizard', [
                'nama_aturan' => 'PB ORAMA tanpa maksimal',
                'sistem_penilaian' => 'pb_orama',
                'minimal_faan' => 0,
                'batas_faan' => 0,
                'minimal_point' => 5,
                'maksimal_point' => '',
            ])
            ->assertRedirect(route('admin.aturan-mahjongs.index'))
            ->assertSessionHasNoErrors();

        $aturan = Aturanmahjong::query()->where('nama_aturan', 'PB ORAMA tanpa maksimal')->firstOrFail();
        $dasar = Aturandasarfaan::query()->where('id_aturanmahjong', (string) $aturan->id)->firstOrFail();

        $this->assertNull($dasar->maksimal_point);
    }

    public function test_wizard_menyimpan_nilai_point_pakai_joker_untuk_pola_pb_orama(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $sumber = Faanhand::query()->where('inggris', 'Self-Draw')->firstOrFail();

        $this->admin()
            ->post('/admin/aturan-mahjongs/wizard', [
                'nama_aturan' => 'PB ORAMA Joker',
                'sistem_penilaian' => 'pb_orama',
                'is_active' => 1,
                'minimal_faan' => 0,
                'batas_faan' => 0,
                'minimal_point' => 10,
                'maksimal_point' => 40,
                'faan_pilihan' => [
                    ['id_faan_sumber' => $sumber->id, 'faan' => 6, 'point_pakai_joker' => 12],
                ],
            ])
            ->assertRedirect(route('admin.aturan-mahjongs.index'))
            ->assertSessionHasNoErrors();

        $aturan = Aturanmahjong::query()->where('nama_aturan', 'PB ORAMA Joker')->firstOrFail();
        $faan = Faanhand::query()->where('id_aturanmahjong', (string) $aturan->id)->firstOrFail();

        $this->assertSame(12, (int) $faan->point_pakai_joker);
    }

    public function test_wizard_menolak_maksimal_point_lebih_kecil_dari_minimal_point(): void
    {
        $this->admin()
            ->post('/admin/aturan-mahjongs/wizard', [
                'nama_aturan' => 'PB ORAMA salah',
                'sistem_penilaian' => 'pb_orama',
                'minimal_faan' => 0,
                'batas_faan' => 0,
                'minimal_point' => 20,
                'maksimal_point' => 5,
            ])
            ->assertSessionHasErrors(['maksimal_point' => 'Maksimal point tidak boleh lebih kecil dari minimal point.']);

        $this->assertSame(0, Aturanmahjong::query()->count());
    }
}
