<?php

namespace Tests\Feature;

use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use App\Services\MahjongCombinationService;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThirteenOrphansFaanTest extends TestCase
{
    use RefreshDatabase;

    private const TILES = ['w1', 'w9', 't1', 't9', 'b1', 'b9', 'z1', 'z2', 'z3', 'z4', 'z5', 'z6', 'z7', 'z1'];

    public function test_tiga_belas_yatim_menampilkan_all_types_tanpa_menggantikan(): void
    {
        $this->siapkanAturanOrphans([]);

        $hasil = app(MahjongCombinationService::class)->analisa(
            self::TILES,
            MahjongCombinationService::MODE_HK,
        );

        $label = array_column($hasil['faan_details'], 'label');
        $nama = array_column($hasil['faan_details'], 'nama_faan');

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertContains('Tiga belas yatim', $nama);
        $this->assertContains('All Types', $label);
    }

    public function test_tiga_belas_yatim_menggantikan_all_types(): void
    {
        $this->siapkanAturanOrphans(['all types']);

        $hasil = app(MahjongCombinationService::class)->analisa(
            self::TILES,
            MahjongCombinationService::MODE_HK,
        );

        $label = array_column($hasil['faan_details'], 'label');
        $nama = array_column($hasil['faan_details'], 'nama_faan');

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertContains('Tiga belas yatim', $nama);
        $this->assertNotContains('All Types', $label);
    }

    /**
     * @param  array<int, string>  $menggantikan
     */
    private function siapkanAturanOrphans(array $menggantikan): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $kategoriCombo = Kategorifaan::query()->where('nama', 'Combo Tangan')->firstOrFail();
        $kategoriRumah = Kategorifaan::query()->where('nama', 'Aturan Rumah')->firstOrFail();

        // Rule produksi 'all types' adalah rule custom, bukan definisi bawaan.
        Faanhand::query()->firstOrCreate(
            [
                'id_aturanmahjong' => (string) $aturan->id,
                'kode' => 'all types',
            ],
            [
                'id_kategorifaan' => (string) $kategoriRumah->id,
                'nama_faan' => 'Lima Jenis Lengkap',
                'inggris' => 'All Types',
                'label_hasil' => 'All Types',
                'faan_asli' => '1',
                'faan' => '1',
                'syarat' => [['grup' => 'ubin', 'kunci' => 'lima_jenis', 'opsi' => []]],
                'is_active' => true,
            ],
        );

        Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('kode', 'thirteen orphans')
            ->update([
                'id_kategorifaan' => (string) $kategoriCombo->id,
                'menggantikan' => $menggantikan,
            ]);
    }
}
