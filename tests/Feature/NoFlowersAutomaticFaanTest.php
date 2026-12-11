<?php

namespace Tests\Feature;

use App\Services\MahjongCombinationService;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoFlowersAutomaticFaanTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, string> */
    private function kartu(): array
    {
        return [
            'w1', 'w2', 'w3',
            'w4', 'w5', 'w6',
            'w7', 'w8', 'w9',
            't1', 't2', 't3',
            'b1', 'b1',
        ];
    }

    public function test_hk_klasik_tanpa_bunga_mendapat_tanpa_bunga_ketika_opsi_otomatis_dikirim(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa($this->kartu(), MahjongCombinationService::MODE_HK, [
            'seat_wind' => 'z1',
            'round_wind' => 'z1',
            'no_flowers' => true,
        ]);

        $this->assertSame([], $hasil['flowers']);
        $this->assertContains('Tanpa bunga', array_column($hasil['faan_details'], 'nama_faan'));
    }

    public function test_hk_klasik_dengan_bunga_tidak_mendapat_tanpa_bunga_otomatis(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $kartu = $this->kartu();
        $kartu[13] = 'f1';

        $hasil = app(MahjongCombinationService::class)->analisa($kartu, MahjongCombinationService::MODE_HK, [
            'seat_wind' => 'z1',
            'round_wind' => 'z1',
            'no_flowers' => false,
        ]);

        $this->assertSame(['f1'], $hasil['flowers']);
        $this->assertNotContains('Tanpa bunga', array_column($hasil['faan_details'], 'nama_faan'));
    }
}
