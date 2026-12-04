<?php

namespace Tests\Feature;

use App\Services\AturanFaanService;
use App\Services\FaanRuleDefinition;
use App\Services\MahjongCombinationService;
use Tests\TestCase;

class AturanFaanServiceTest extends TestCase
{
    public function test_kunci_aturan_memetakan_kode_nama_dan_ejaan_lama_ke_kode_kanonik(): void
    {
        $service = app(AturanFaanService::class);

        $this->assertSame('red dragon pung', $service->kunciAturan('red dragon pung'));
        $this->assertSame('red dragon pung', $service->kunciAturan('Red Dragon Pung'));
        $this->assertSame('red dragon pung', $service->kunciAturan('red dragon'));
        $this->assertSame('green dragon pung', $service->kunciAturan('green dragon'));
        $this->assertSame('white dragon pung', $service->kunciAturan('white dragon'));
        $this->assertSame('ruby dragon', $service->kunciAturan('naga rubi'));
        $this->assertSame('ruby dragon', $service->kunciAturan('Ruby Dragon'));
        $this->assertSame('ruby dragon', $service->kunciAturan('Naga Rubi'));
        $this->assertSame('big three dragons', $service->kunciAturan('Big Three Dragons'));
        $this->assertSame('small three dragons', $service->kunciAturan('Small three dragon'));
    }

    public function test_naga_rubi_bukan_kode_ubin_dan_naga_pung_memakai_kode_z5(): void
    {
        $kombinasi = app(MahjongCombinationService::class);

        // 'naga rubi' adalah nama kombinasi, bukan ubin; ubin Naga Merah = z5.
        $this->assertNull($kombinasi->normalisasiKode('naga rubi'));
        $this->assertSame('z5', $kombinasi->normalisasiKode('naga merah'));
        $this->assertSame('ruby dragon', FaanRuleDefinition::kunciDariNama('naga rubi'));
    }
}
