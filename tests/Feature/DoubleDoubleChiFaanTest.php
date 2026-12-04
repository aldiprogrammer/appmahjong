<?php

namespace Tests\Feature;

use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use App\Services\MahjongCombinationService;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoubleDoubleChiFaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_dua_pasang_chi_kembar_terbaca_sebagai_double_double_chi(): void
    {
        $this->siapkanAturan();

        $hasil = app(MahjongCombinationService::class)->analisa([
            't1', 't2', 't3',
            't1', 't2', 't3',
            'w6', 'w7', 'w8',
            'w6', 'w7', 'w8',
            'z5', 'z5',
        ], MahjongCombinationService::MODE_HK);

        $label = array_column($hasil['faan_details'], 'label');

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertContains('Double Double Chi', $label);
        // Tangan ini juga berbentuk tujuh pasang, tetapi dekomposisi standar
        // (Double Double Chi) bernilai lebih tinggi sehingga dipakai.
        $this->assertNotContains('Seven Pairs', $label);
    }

    public function test_tujuh_pasang_biasa_tetap_memakai_seven_pairs(): void
    {
        $this->siapkanAturan();

        $hasil = app(MahjongCombinationService::class)->analisa([
            't1', 't1',
            't2', 't2',
            't4', 't4',
            't6', 't6',
            'w3', 'w3',
            'w7', 'w7',
            'z1', 'z1',
        ], MahjongCombinationService::MODE_HK);

        $nama = array_column($hasil['faan_details'], 'nama_faan');

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertContains('Tujuh pasang', $nama);
        $this->assertNotContains('Double Double Chi', array_column($hasil['faan_details'], 'label'));
    }

    private function siapkanAturan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $kategori = Kategorifaan::query()->firstOrCreate(['nama' => 'Combo Tangan']);

        Faanhand::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'id_kategorifaan' => (string) $kategori->id,
            'kode' => 'Double Double Chi',
            'nama_faan' => 'Dua Pasang Chi Kembar',
            'inggris' => 'Double Double Chow',
            'label_hasil' => 'Double Double Chi',
            'faan_asli' => '10',
            'faan' => '10',
            'syarat' => [
                ['grup' => 'set', 'kunci' => 'chi_kembar', 'opsi' => ['op' => 'eq', 'n' => 2]],
            ],
            'is_active' => true,
        ]);
    }
}
