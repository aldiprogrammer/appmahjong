<?php

namespace Tests\Feature;

use App\Services\MahjongCombinationService;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NagaMutiaraFaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_naga_mutiara_menerima_pong_tong_angka_berapa_pun(): void
    {
        $this->seed(FaanRuleSeeder::class);

        // Pong Tong 2/3/4 bukan angka ganjil 1/5/7/9, tetap harus terbaca Naga Mutiara.
        $hasil = app(MahjongCombinationService::class)->analisa([
            'z7', 'z7', 'z7',
            't2', 't2', 't2',
            't3', 't3', 't3',
            't4', 't4', 't4',
            't6', 't6',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertContains('Naga Mutiara', array_column($hasil['faan_details'], 'nama_faan'));
    }

    public function test_naga_mutiara_menerima_kong_naga_putih_dan_pong_tong_angka_berapa_pun(): void
    {
        $this->seed(FaanRuleSeeder::class);

        // Kong Naga Putih (4 ubin) + pong Tong 2/5/8 + pasangan Tong.
        $hasil = app(MahjongCombinationService::class)->analisa([
            'z7', 'z7', 'z7', 'z7',
            't2', 't2', 't2',
            't5', 't5', 't5',
            't8', 't8', 't8',
            't9', 't9',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertContains('Naga Mutiara', array_column($hasil['faan_details'], 'nama_faan'));
    }

    public function test_naga_mutiara_butuh_z7_pung_dan_pasangan_tong_tanpa_chow(): void
    {
        $this->seed(FaanRuleSeeder::class);

        // Chow dihadirkan -> Naga Mutiara tidak boleh match.
        $denganChow = app(MahjongCombinationService::class)->analisa([
            'z7', 'z7', 'z7',
            't1', 't2', 't3',
            't5', 't5', 't5',
            't7', 't7', 't7',
            't9', 't9',
        ], MahjongCombinationService::MODE_HK);

        // Pasangan bukan Tong -> Naga Mutiara tidak boleh match.
        $pasanganBukanTong = app(MahjongCombinationService::class)->analisa([
            'z7', 'z7', 'z7',
            't1', 't1', 't1',
            't5', 't5', 't5',
            't7', 't7', 't7',
            'w2', 'w2',
        ], MahjongCombinationService::MODE_HK);

        $this->assertNotContains('Naga Mutiara', array_column($denganChow['faan_details'], 'nama_faan'));
        $this->assertNotContains('Naga Mutiara', array_column($pasanganBukanTong['faan_details'], 'nama_faan'));
    }
}
