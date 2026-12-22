<?php

namespace Tests\Feature;

use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use App\Models\MahjongScan;
use App\Models\Pengguna;
use App\Services\AturanFaanService;
use App\Services\MahjongCombinationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HkNew18SpecialEventsFaanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<int, array<string, mixed>>  $syarat
     */
    private function buatFaan(
        Aturanmahjong $aturan,
        Kategorifaan $kategori,
        string $kode,
        string $nama,
        int $faan,
        array $syarat,
        bool $perKejadian = false,
    ): void {
        Faanhand::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'id_kategorifaan' => (string) $kategori->id,
            'kode' => $kode,
            'nama_faan' => $nama,
            'inggris' => $nama,
            'label_hasil' => $nama,
            'syarat' => $syarat,
            'is_active' => true,
            'per_kejadian' => $perKejadian,
            'faan_asli' => (string) $faan,
            'faan' => (string) $faan,
        ]);
    }

    private function buatAturan(): Aturanmahjong
    {
        $aturan = Aturanmahjong::query()->create([
            'kode' => 'AM-HKNEW18-SPECIAL',
            'nama_aturan' => 'HK New 18 Special',
            'sistem_penilaian' => 'hk',
            'is_active' => true,
        ]);

        Aturandasarfaan::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'minimal_faan' => 0,
            'batas_faan' => 13,
            'hitung_kelipatan' => false,
        ]);

        $kategori = Kategorifaan::query()->create(['nama' => 'Cara Menang']);
        $this->buatFaan($aturan, $kategori, AturanFaanService::KUNCI_FULLY_EXPOSED, 'Fully Exposed', 2, [
            ['grup' => 'menang', 'kunci' => 'fully_exposed', 'opsi' => []],
        ]);
        $this->buatFaan($aturan, $kategori, AturanFaanService::KUNCI_SINGLE_WAIT, 'Single Wait', 1, [
            ['grup' => 'menang', 'kunci' => 'single_wait', 'opsi' => []],
        ]);
        $this->buatFaan($aturan, $kategori, AturanFaanService::KUNCI_FOUR_INTO_ONE, 'Four Into One', 1, [
            ['grup' => 'ubin', 'kunci' => 'empat_jadi_satu', 'opsi' => []],
        ], true);
        $this->buatFaan($aturan, $kategori, AturanFaanService::KUNCI_THREE_CONCEALED_PUNGS, 'Three Concealed Pungs', 2, [
            ['grup' => 'menang', 'kunci' => 'tiga_pong_tertutup', 'opsi' => []],
        ]);

        return $aturan;
    }

    /** @return array<int, string> */
    private function detailNama(array $hasil): array
    {
        return array_column($hasil['faan_details'], 'nama_faan');
    }

    public function test_single_wait_hanya_aktif_jika_hanya_satu_ubin_menyelesaikan_tangan(): void
    {
        $this->buatAturan();
        $servis = app(MahjongCombinationService::class);

        $tunggal = $servis->analisa(
            ['w1', 'w2', 'w3', 't1', 't2', 't3', 'b1', 'b2', 'b3', 'z5', 'z5', 'z5', 'w9', 'w9'],
            MahjongCombinationService::MODE_HK,
            ['winning_tile' => 'w9', 'self_draw' => true, 'single_wait' => true],
        );

        $ganda = $servis->analisa(
            ['w1', 'w2', 'w3', 'b1', 'b2', 'b3', 'z5', 'z5', 'z5', 'b9', 'b9', 't3', 't4', 't5'],
            MahjongCombinationService::MODE_HK,
            ['winning_tile' => 't3', 'self_draw' => true, 'single_wait' => true],
        );

        $this->assertTrue($tunggal['is_winning_hand']);
        $this->assertContains('Single Wait', $this->detailNama($tunggal));
        $this->assertTrue($ganda['is_winning_hand']);
        $this->assertNotContains('Single Wait', $this->detailNama($ganda));
    }

    public function test_fully_exposed_hanya_aktif_tangan_terbuka_dan_menang_dari_buangan_pasangan(): void
    {
        $this->buatAturan();
        $servis = app(MahjongCombinationService::class);
        $tiles = ['w1', 'w2', 'w3', 't1', 't2', 't3', 'b1', 'b2', 'b3', 'z5', 'z5', 'z5', 'w9', 'w9'];
        $dasar = [
            'winning_tile' => 'w9',
            'concealed' => false,
            'self_draw' => false,
            'fully_exposed' => true,
        ];

        $terbuka = $servis->analisa($tiles, MahjongCombinationService::MODE_HK, $dasar);
        $tertutup = $servis->analisa($tiles, MahjongCombinationService::MODE_HK, [...$dasar, 'concealed' => true]);
        $tarikSendiri = $servis->analisa($tiles, MahjongCombinationService::MODE_HK, [...$dasar, 'self_draw' => true]);
        $bukanPasangan = $servis->analisa($tiles, MahjongCombinationService::MODE_HK, [...$dasar, 'winning_tile' => 'w3']);

        $this->assertContains('Fully Exposed', $this->detailNama($terbuka));
        $this->assertSame(2, collect($terbuka['faan_details'])->firstWhere('nama_faan', 'Fully Exposed')['faan']);
        $this->assertNotContains('Fully Exposed', $this->detailNama($tertutup));
        $this->assertNotContains('Fully Exposed', $this->detailNama($tarikSendiri));
        $this->assertNotContains('Fully Exposed', $this->detailNama($bukanPasangan));
    }

    public function test_four_into_one_dihitung_per_jenis_dan_mengabaikan_kong(): void
    {
        $this->buatAturan();
        $servis = app(MahjongCombinationService::class);

        $satu = $servis->analisa(
            ['w1', 'w1', 'w1', 'w1', 'w2', 'w3', 't1', 't2', 't3', 'b1', 'b2', 'b3', 'z5', 'z5'],
            MahjongCombinationService::MODE_HK,
        );

        $dua = $servis->analisa(
            ['w1', 'w1', 'w1', 'w1', 'w2', 'w3', 't1', 't1', 't1', 't1', 't2', 't3', 'b1', 'b1'],
            MahjongCombinationService::MODE_HK,
        );

        $kong = $servis->analisa(
            ['w1', 'w1', 'w1', 'w1', 't1', 't2', 't3', 'b1', 'b2', 'b3', 'z5', 'z5', 'z5', 't7', 't7'],
            MahjongCombinationService::MODE_HK,
        );

        $this->assertTrue($satu['is_winning_hand']);
        $this->assertSame(1, collect($satu['faan_details'])->where('nama_faan', 'Four Into One')->count());
        $this->assertSame(2, collect($dua['faan_details'])->where('nama_faan', 'Four Into One')->count());
        $this->assertSame(2, collect($dua['faan_details'])->where('nama_faan', 'Four Into One')->sum('faan'));
        $this->assertTrue($kong['is_winning_hand']);
        $this->assertSame(0, collect($kong['faan_details'])->where('nama_faan', 'Four Into One')->count());
    }

    public function test_three_concealed_pungs_mengurangi_pong_yang_menang_dari_buangan(): void
    {
        $this->buatAturan();
        $servis = app(MahjongCombinationService::class);
        $tiles = ['w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 't2', 't3', 't4', 'b9', 'b9'];
        $dasar = [
            'concealed' => true,
            'self_draw' => false,
            'three_concealed_pungs' => true,
        ];

        $menangPong = $servis->analisa($tiles, MahjongCombinationService::MODE_HK, [...$dasar, 'winning_tile' => 'w1']);
        $menangPasangan = $servis->analisa($tiles, MahjongCombinationService::MODE_HK, [...$dasar, 'winning_tile' => 'b9']);
        $menangChow = $servis->analisa($tiles, MahjongCombinationService::MODE_HK, [...$dasar, 'winning_tile' => 't4']);

        $this->assertNotContains('Three Concealed Pungs', $this->detailNama($menangPong));
        $this->assertContains('Three Concealed Pungs', $this->detailNama($menangPasangan));
        $this->assertContains('Three Concealed Pungs', $this->detailNama($menangChow));
    }

    public function test_kartu_menyimpan_single_wait_dan_fully_exposed(): void
    {
        $this->buatAturan();
        $pengguna = Pengguna::create([
            'kode_user' => 'PG-HKNEW18',
            'nama_depan' => 'Hk',
            'nama_balakang' => 'New18',
            'email' => 'hknew18@example.com',
            'nowa' => '081200000098',
            'password' => bcrypt('password'),
            'status' => 'aktif',
        ]);
        $scan = MahjongScan::create([
            'id_pengguna' => (string) $pengguna->id,
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => '',
            'is_winning_hand' => false,
            'points' => 0,
            'scoring_mode' => MahjongCombinationService::MODE_HK,
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
        ]);

        $tilesTertutup = ['w1', 'w2', 'w3', 't1', 't2', 't3', 'b1', 'b2', 'b3', 'z5', 'z5', 'z5', 'w9', 'w9'];
        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => $tilesTertutup,
                'seat_wind' => 'z1',
                'self_draw' => 1,
                'concealed' => 1,
                'winning_tile' => 'w9',
                'single_wait' => 1,
                'fully_exposed' => 0,
            ])
            ->assertRedirect();
        $scan->refresh();
        $this->assertTrue($scan->is_single_wait);
        $this->assertFalse($scan->is_fully_exposed);
        $this->assertContains('Single Wait', array_column($scan->faan_details ?? [], 'nama_faan'));

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => $tilesTertutup,
                'seat_wind' => 'z1',
                'self_draw' => 0,
                'concealed' => 0,
                'winning_tile' => 'w9',
                'single_wait' => 0,
                'fully_exposed' => 1,
            ])
            ->assertRedirect();
        $scan->refresh();
        $this->assertFalse($scan->is_single_wait);
        $this->assertTrue($scan->is_fully_exposed);
        $this->assertContains('Fully Exposed', array_column($scan->faan_details ?? [], 'nama_faan'));
    }
}
