<?php

namespace Tests\Feature;

use App\Services\MahjongCombinationService;
use App\Services\PbOrmaScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class PbOrmaJokerKindTest extends TestCase
{
    use RefreshDatabase;

    /** @param  array<int, string>  $tiles @return array<int, string> */
    private function tandai(array $tiles, string $kind): array
    {
        $service = app(PbOrmaScoringService::class);
        $method = new ReflectionMethod($service, 'tandaiJokerUntukKind');
        $method->setAccessible(true);

        return $method->invoke($service, $tiles, $kind);
    }

    /** @param  array<int, string>  $tiles @return array<int, string> */
    private function alias(array $tiles): array
    {
        $service = app(PbOrmaScoringService::class);
        $method = new ReflectionMethod($service, 'aliasUbin');
        $method->setAccessible(true);

        return array_map(fn (string $tile): string => $method->invoke($service, $tile), $tiles);
    }

    public function test_pilih_satu_kartu_menjadikan_keempat_kartu_itu_joker_dan_printed_joker_tetap(): void
    {
        $hasil = $this->tandai(['w1', 'w1', 'w1', 'w1', 'w2', 'w2', 'w1x', 'j', 'f1'], 'w1');

        $this->assertSame(['j', 'j', 'j', 'j', 'w2', 'w2', 'w1x', 'j', 'f1'], $hasil);
    }

    public function test_bunga_merah_set_mengubah_empat_musim_dan_bunga_hitam_set_mengubah_empat_bunga(): void
    {
        $kartu = ['f1', 'f2', 'f3', 'f4', 'f5', 'f6', 'f7', 'f8', 'w1'];

        $merah = $this->tandai($kartu, 'se-set');
        $hitam = $this->tandai($kartu, 'fl-set');

        $this->assertSame(['j', 'j', 'j', 'j', 'f5', 'f6', 'f7', 'f8', 'w1'], $merah);
        $this->assertSame(['f1', 'f2', 'f3', 'f4', 'j', 'j', 'j', 'j', 'w1'], $hitam);
    }

    public function test_mapping_bunga_app_ke_orama_merah_dan_hitam_benar(): void
    {
        // App f1-f4 = musim/season; app f5-f8 = bunga/flower.
        $this->assertSame(['se1', 'se2', 'se3', 'se4'], $this->alias(['f1', 'f2', 'f3', 'f4']));
        $this->assertSame(['fl1', 'fl2', 'fl3', 'fl4'], $this->alias(['f5', 'f6', 'f7', 'f8']));
    }

    public function test_tanpa_joker_tidak_mengubah_kartu(): void
    {
        $kartu = ['w1', 'w1', 't1', 'f1', 'j'];

        $this->assertSame($kartu, $this->tandai($kartu, 'none'));
    }

    public function test_ubin_printed_huruf_j_dinormalisasi_sebagai_joker(): void
    {
        $kombinasi = app(MahjongCombinationService::class);

        $this->assertSame('j', $kombinasi->normalisasiKode('J'));
        $this->assertSame('j', $kombinasi->normalisasiKode('JOKER'));
        $this->assertSame('j', $kombinasi->normalisasiKode('JK'));
        $this->assertSame('j', $kombinasi->normalisasiKode('letter J'));
        $this->assertSame(['j'], $this->tandai(['J'], 'none'));
        $this->assertSame(['j'], $this->tandai(['JOKER'], 'none'));
    }

    public function test_alias_flower_set_dan_kartu_spesifik_diterima(): void
    {
        $this->assertSame(['j', 'f5'], $this->tandai(['f1', 'f5'], 'season-set'));
        $this->assertSame(['f1', 'j'], $this->tandai(['f1', 'f5'], 'flower-set'));
        $this->assertSame(['j'], $this->tandai(['f1'], 'f1'));
    }
}
