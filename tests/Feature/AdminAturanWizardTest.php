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

    public function test_admin_bisa_menyimpan_aturan_dari_wizard_sekaligus(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $sumber = Faanhand::query()->where('inggris', 'Self-Draw')->firstOrFail();

        $this->admin()
            ->post('/admin/aturan-mahjongs/wizard', [
                'nama_aturan' => 'Aturan wizard',
                'sistem_penilaian' => 'hk',
                'is_active' => 1,
                'minimal_faan' => 3,
                'batas_faan' => 13,
                'hitung_kelipatan' => 1,
                'faan_pilihan' => [
                    ['id_faan_sumber' => $sumber->id, 'faan' => 2],
                ],
            ])
            ->assertRedirect(route('admin.aturan-mahjongs.index'))
            ->assertSessionHas('success', 'Aturan mahjong berhasil dibuat lewat wizard.');

        $aturan = Aturanmahjong::query()->where('kode', 'AM002')->firstOrFail();

        $this->assertSame('Aturan wizard', $aturan->nama_aturan);
        $this->assertTrue($aturan->is_active);
        $this->assertFalse(Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail()->is_active);

        $this->assertDatabaseHas('aturandasarfaans', [
            'id_aturanmahjong' => (string) $aturan->id,
            'minimal_faan' => '3',
            'batas_faan' => '13',
            'hitung_kelipatan' => 1,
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

    public function test_wizard_menolak_faan_sumber_yang_tidak_ditemukan(): void
    {
        $this->admin()
            ->post('/admin/aturan-mahjongs/wizard', [
                'nama_aturan' => 'Aturan salah',
                'sistem_penilaian' => 'hk',
                'minimal_faan' => 3,
                'batas_faan' => 13,
                'faan_pilihan' => [
                    ['id_faan_sumber' => 999999, 'faan' => 1],
                ],
            ])
            ->assertSessionHasErrors('faan_pilihan.0.id_faan_sumber');

        $this->assertSame(0, Aturanmahjong::query()->count());
    }
}
