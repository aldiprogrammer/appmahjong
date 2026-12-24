<?php

namespace Tests\Feature;

use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use App\Services\MahjongCombinationService;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NineGatesFaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_sembilan_gerbang_ekstra_5_menghitung_pong_1_9_dan_pasangan_258(): void
    {
        $this->seed(FaanRuleSeeder::class);

        // Samakan konfigurasi dengan data produksi: Nine Gates bukan limit hand.
        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $kategori = Kategorifaan::query()->where('nama', 'Combo Tangan')->firstOrFail();
        Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('kode', 'nine gates')
            ->update([
                'id_kategorifaan' => (string) $kategori->id,
                'faan' => '15',
            ]);

        // 111 + 2345678 + 999 + 5: sembilan gerbang dengan dekomposisi standar
        // 111, 234, 678, 999 + pasangan 5.
        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w1',
            'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8',
            'w9', 'w9', 'w9',
            'w5',
        ], MahjongCombinationService::MODE_HK, ['concealed' => true]);

        $nama = array_column($hasil['faan_details'], 'nama_faan');

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertContains('Sembilan gerbang', $nama);
        $this->assertContains('Pong 1 & 9', $nama);
        $this->assertContains('Pasangan 2/5/8', $nama);
        $this->assertSame(13, $hasil['faan']);
    }

    public function test_sembilan_gerbang_tidak_dihitung_jika_tangan_terbuka(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $tiles = [
            'w1', 'w1', 'w1',
            'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8',
            'w9', 'w9', 'w9',
            'w5',
        ];

        $tertutup = app(MahjongCombinationService::class)->analisa(
            $tiles,
            MahjongCombinationService::MODE_HK,
            ['concealed' => true],
        );
        $terbuka = app(MahjongCombinationService::class)->analisa(
            $tiles,
            MahjongCombinationService::MODE_HK,
            ['concealed' => false],
        );

        $this->assertTrue($tertutup['is_winning_hand']);
        $this->assertTrue($terbuka['is_winning_hand']);
        $this->assertContains('Sembilan gerbang', array_column($tertutup['faan_details'], 'nama_faan'));
        $this->assertNotContains('Sembilan gerbang', array_column($terbuka['faan_details'], 'nama_faan'));
    }

    public function test_sembilan_gerbang_tetap_bisa_diatur_lewat_syarat_admin(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $baris = Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('kode', 'nine gates')
            ->firstOrFail();

        // Admin dapat menghapus syarat Tangan tertutup bila ingin mengizinkan
        // Sembilan gerbang untuk tangan terbuka.
        $baris->update([
            'syarat' => [
                ['grup' => 'set', 'kunci' => 'bentuk', 'opsi' => ['shape' => 'nine-gates']],
            ],
        ]);

        $terbuka = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w1',
            'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8',
            'w9', 'w9', 'w9',
            'w5',
        ], MahjongCombinationService::MODE_HK, ['concealed' => false]);

        $this->assertTrue($terbuka['is_winning_hand']);
        $this->assertContains('Sembilan gerbang', array_column($terbuka['faan_details'], 'nama_faan'));
    }
}
