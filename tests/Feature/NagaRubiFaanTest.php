<?php

namespace Tests\Feature;

use App\Services\MahjongCombinationService;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NagaRubiFaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_naga_rubi_terdeteksi_sebagai_ruby_dragon_bukan_ubin(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'z5', 'z5', 'z5',
            'w1', 'w1', 'w1',
            'w5', 'w5', 'w5',
            'w7', 'w7', 'w7',
            'w2', 'w2',
        ], MahjongCombinationService::MODE_HK);

        $nama = array_column($hasil['faan_details'], 'nama_faan');

        $this->assertTrue($hasil['is_winning_hand']);
        // Naga Rubi = kode kanonik 'ruby dragon'; 'naga rubi' bukan kode ubin.
        $this->assertContains('Naga Rubi', $nama);
        $this->assertNull(app(MahjongCombinationService::class)->normalisasiKode('naga rubi'));
        $this->assertSame('z5', app(MahjongCombinationService::class)->normalisasiKode('naga merah'));
    }

    public function test_naga_rubi_menerima_pong_karakter_angka_berapa_pun(): void
    {
        $this->seed(FaanRuleSeeder::class);

        // Pong Wan 2/3/4 bukan angka ganjil 1/5/7/9, tetap harus terbaca Naga Rubi.
        $hasil = app(MahjongCombinationService::class)->analisa([
            'z5', 'z5', 'z5',
            'w2', 'w2', 'w2',
            'w3', 'w3', 'w3',
            'w4', 'w4', 'w4',
            'w6', 'w6',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertContains('Naga Rubi', array_column($hasil['faan_details'], 'nama_faan'));
    }

    public function test_naga_rubi_menerima_kong_naga_merah_dan_pong_karakter_angka_berapa_pun(): void
    {
        $this->seed(FaanRuleSeeder::class);

        // Kong Naga Merah (4 ubin) + pong Wan 2/5/8 + pasangan Wan.
        $hasil = app(MahjongCombinationService::class)->analisa([
            'z5', 'z5', 'z5', 'z5',
            'w2', 'w2', 'w2',
            'w5', 'w5', 'w5',
            'w8', 'w8', 'w8',
            'w9', 'w9',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertContains('Naga Rubi', array_column($hasil['faan_details'], 'nama_faan'));
    }

    public function test_naga_rubi_butuh_z5_pung_dan_pasangan_wan_tanpa_chow(): void
    {
        $this->seed(FaanRuleSeeder::class);

        // Chow dihadirkan -> Naga Rubi tidak boleh match.
        $denganChow = app(MahjongCombinationService::class)->analisa([
            'z5', 'z5', 'z5',
            'w1', 'w2', 'w3',
            'w5', 'w5', 'w5',
            'w7', 'w7', 'w7',
            'w9', 'w9',
        ], MahjongCombinationService::MODE_HK);

        // Pasangan bukan Wan -> Naga Rubi tidak boleh match.
        $pasanganBukanWan = app(MahjongCombinationService::class)->analisa([
            'z5', 'z5', 'z5',
            'w1', 'w1', 'w1',
            'w5', 'w5', 'w5',
            'w7', 'w7', 'w7',
            't2', 't2',
        ], MahjongCombinationService::MODE_HK);

        $this->assertNotContains('Naga Rubi', array_column($denganChow['faan_details'], 'nama_faan'));
        $this->assertNotContains('Naga Rubi', array_column($pasanganBukanWan['faan_details'], 'nama_faan'));
    }
}
