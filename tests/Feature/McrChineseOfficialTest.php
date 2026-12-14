<?php

namespace Tests\Feature;

use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Aturanpembayaran;
use App\Models\Faanhand;
use App\Models\MahjongScan;
use App\Services\MahjongCombinationService;
use App\Services\McrRuleDefinition;
use App\Services\PembayaranPointService;
use Database\Seeders\FaanRuleSeeder;
use Database\Seeders\McrChineseOfficialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class McrChineseOfficialTest extends TestCase
{
    use RefreshDatabase;

    private function seedMcr(): Aturanmahjong
    {
        $this->seed(McrChineseOfficialSeeder::class);

        $aturan = Aturanmahjong::query()
            ->where('sistem_penilaian', MahjongCombinationService::MODE_MCR)
            ->firstOrFail();

        app(MahjongCombinationService::class)->gunakanAturan($aturan);

        return $aturan;
    }

    public function test_seeder_membuat_81_fan_dan_aturan_nonaktif_minimal_8_fan(): void
    {
        $aturan = $this->seedMcr();

        $this->assertSame('mcr', $aturan->sistem_penilaian);
        $this->assertFalse($aturan->is_active);
        $this->assertCount(81, McrRuleDefinition::semua());
        $this->assertSame(81, Faanhand::query()->where('id_aturanmahjong', (string) $aturan->id)->count());

        $dasar = Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->firstOrFail();

        $this->assertSame(8, (int) $dasar->minimal_faan);
        $this->assertSame(999, (int) $dasar->batas_faan);
        $this->assertFalse((bool) $dasar->hitung_kelipatan);
    }

    public function test_seeder_mcr_tidak_mengubah_aturan_hk_yang_sudah_ada(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturanAktifAwal = Aturanmahjong::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $jumlahAwal = Aturanmahjong::query()->count();

        $this->seed(McrChineseOfficialSeeder::class);

        $aturanAktifSesudah = Aturanmahjong::query()->where('is_active', true)->orderBy('id')->firstOrFail();

        $this->assertSame($jumlahAwal + 1, Aturanmahjong::query()->count());
        $this->assertSame($aturanAktifAwal->id, $aturanAktifSesudah->id);
        $this->assertFalse((bool) Aturanmahjong::query()
            ->where('sistem_penilaian', MahjongCombinationService::MODE_MCR)
            ->firstOrFail()
            ->is_active);
    }

    public function test_pembayaran_mcr_fan_plus_8_untuk_tiap_lawan_saat_zimo(): void
    {
        $aturan = $this->seedMcr();

        $pembayaran = Aturanpembayaran::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('is_active', true)
            ->firstOrFail();

        $this->assertSame(1, (int) $pembayaran->kali_tarik_sendiri);
        $this->assertSame(8, (int) $pembayaran->tetap_tarik_sendiri);
        $this->assertSame(1, (int) $pembayaran->kali_pembuang);
        $this->assertSame(8, (int) $pembayaran->tetap_pembuang);
        $this->assertSame(0, (int) $pembayaran->kali_lainnya);
        $this->assertSame(8, (int) $pembayaran->tetap_lainnya);

        $scan = MahjongScan::query()->create([
            'id_pengguna' => '1',
            'id_pemenang' => '1',
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => 'test',
            'is_winning_hand' => true,
            'points' => 10,
            'scoring_mode' => MahjongCombinationService::MODE_MCR,
            'faan' => 10,
            'faan_details' => [],
            'status' => 'pending',
            'sumber_kemenangan' => 'tarik_sendiri',
        ]);

        $pratinjau = app(PembayaranPointService::class)->pratinjau($scan, $aturan, ['1', '2', '3', '4']);

        // 10 fan + 8 = 18 per lawan, tiga lawan = 54.
        $this->assertSame(18, $pratinjau['per_lawan']);
        $this->assertSame(54, $pratinjau['total']);
    }

    public function test_tangan_mcr_minimal_8_fan_dihitung_dan_point_scan_sama_dengan_fan(): void
    {
        $aturan = $this->seedMcr();
        $service = app(MahjongCombinationService::class);
        $service->gunakanAturan($aturan);

        // Empat chow satu jenis + pasangan: Full Flush, Pure Straight, All Chi,
        // dan fan kecil lain sehingga lolos minimal 8 fan.
        $hasil = $service->analisa([
            'w1', 'w2', 'w3',
            'w4', 'w5', 'w6',
            'w7', 'w8', 'w9',
            'w1', 'w2', 'w3',
            'w5', 'w5',
        ], MahjongCombinationService::MODE_MCR, [
            'self_draw' => true,
            'concealed' => true,
        ]);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(MahjongCombinationService::MODE_MCR, $hasil['scoring_mode']);
        $this->assertGreaterThanOrEqual(8, $hasil['faan']);
        $this->assertSame($hasil['faan'], $hasil['points']);

        $label = array_column($hasil['faan_details'], 'label');
        $this->assertContains('清一色 (Full Flush)', $label);
    }

    public function test_bunga_tidak_menghitung_syarat_minimal_8_fan(): void
    {
        $aturan = $this->seedMcr();
        $service = app(MahjongCombinationService::class);
        $service->gunakanAturan($aturan);

        // Tangan bernilai rendah + dua bunga. Bunga tetap masuk rincian, tetapi
        // tidak boleh membuat tangan di bawah 8 fan menjadi menang.
        $hasil = $service->analisa([
            'w2', 'w3', 'w4',
            't3', 't4', 't5',
            'b5', 'b6', 'b7',
            'w6', 'w7', 'w8',
            't5', 't5',
            'f1', 'f2',
        ], MahjongCombinationService::MODE_MCR, [
            'self_draw' => false,
            'concealed' => false,
        ]);

        $this->assertFalse($hasil['is_winning_hand']);
        $this->assertSame(0, $hasil['points']);
        $this->assertStringContainsString('bunga tidak dihitung', $hasil['message']);
        $this->assertContains('花牌 (Flower Tiles)', array_column($hasil['faan_details'], 'label'));
    }

    public function test_fan_tunggu_mcr_mengikuti_ubin_terakhir_yang_dipilih(): void
    {
        $aturan = $this->seedMcr();
        $service = app(MahjongCombinationService::class);
        $service->gunakanAturan($aturan);

        // Empat chow satu jenis + pasangan 5 Wan. Ubin menang menentukan
        // apakah fan tunggu dihitung sebagai Edge, Closed, atau Single Wait.
        $tiles = [
            'w1', 'w2', 'w3',
            'w1', 'w2', 'w3',
            'w4', 'w5', 'w6',
            'w7', 'w8', 'w9',
            'w5', 'w5',
        ];

        $label = function (string $ubin) use ($service, $tiles): array {
            $hasil = $service->analisa($tiles, MahjongCombinationService::MODE_MCR, [
                'self_draw' => true,
                'concealed' => true,
                'winning_tile' => $ubin,
            ]);

            $this->assertTrue($hasil['is_winning_hand']);

            return array_column($hasil['faan_details'], 'label');
        };

        // Ubin 3 melengkapi 1-2 → Edge Wait.
        $edge = $label('w3');
        $this->assertContains('边张 (Edge Wait)', $edge);
        $this->assertNotContains('嵌张 (Closed Wait)', $edge);
        $this->assertNotContains('单钓将 (Single Wait)', $edge);

        // Ubin 2 di tengah 1-3 → Closed Wait.
        $closed = $label('w2');
        $this->assertContains('嵌张 (Closed Wait)', $closed);
        $this->assertNotContains('边张 (Edge Wait)', $closed);
        $this->assertNotContains('单钓将 (Single Wait)', $closed);

        // Ubin 5 menggenapkan pasangan → Single Wait (prioritas atas Closed).
        $single = $label('w5');
        $this->assertContains('单钓将 (Single Wait)', $single);
        $this->assertNotContains('边张 (Edge Wait)', $single);
        $this->assertNotContains('嵌张 (Closed Wait)', $single);

        // Tanpa ubin menang, tidak ada fan tunggu sama sekali.
        $tanpaUbin = $service->analisa($tiles, MahjongCombinationService::MODE_MCR, [
            'self_draw' => true,
            'concealed' => true,
        ]);
        $labelTanpaUbin = array_column($tanpaUbin['faan_details'], 'label');
        $this->assertNotContains('边张 (Edge Wait)', $labelTanpaUbin);
        $this->assertNotContains('嵌张 (Closed Wait)', $labelTanpaUbin);
        $this->assertNotContains('单钓将 (Single Wait)', $labelTanpaUbin);
    }

    public function test_empat_pong_tertutup_mcr_memperhitungkan_ubin_menang_dan_tarik_sendiri(): void
    {
        $aturan = $this->seedMcr();
        $service = app(MahjongCombinationService::class);
        $service->gunakanAturan($aturan);

        // Empat pong angin + pasangan Naga Merah.
        $tiles = [
            'z1', 'z1', 'z1',
            'z2', 'z2', 'z2',
            'z3', 'z3', 'z3',
            'z4', 'z4', 'z4',
            'z5', 'z5',
        ];

        $label = function (string $ubin, bool $tarikSendiri) use ($service, $tiles): array {
            $hasil = $service->analisa($tiles, MahjongCombinationService::MODE_MCR, [
                'self_draw' => $tarikSendiri,
                'concealed' => true,
                'winning_tile' => $ubin,
            ]);

            $this->assertTrue($hasil['is_winning_hand']);

            return array_column($hasil['faan_details'], 'label');
        };

        // Tarik sendiri: ubin terakhir boleh membentuk pong, semua pong tetap
        // tertutup. Ini yang sebelumnya salah: memilih Angin Timur menghapus
        // Empat Pong Tertutup.
        $zimoAngin = $label('z1', true);
        $this->assertContains('四暗刻 (Four Concealed Pongs)', $zimoAngin);
        $this->assertNotContains('三暗刻 (Three Concealed Pongs)', $zimoAngin);

        $zimoNaga = $label('z5', true);
        $this->assertContains('四暗刻 (Four Concealed Pongs)', $zimoNaga);

        // Menang dari buangan dengan ubin terakhir membentuk pong: pong itu
        // dianggap diklaim, jadi tersisa tiga pong tertutup dan tangan tidak
        // lagi dihitung tertutup.
        $buanganAngin = $label('z1', false);
        $this->assertNotContains('四暗刻 (Four Concealed Pongs)', $buanganAngin);
        $this->assertContains('三暗刻 (Three Concealed Pongs)', $buanganAngin);
        $this->assertNotContains('门前清 (Concealed Hand)', $buanganAngin);

        // Menang dari buangan dengan ubin terakhir menjadi pasangan: semua pong
        // tetap tertutup. Concealed Hand tidak muncul karena sudah digantikan
        // oleh Four Concealed Pongs.
        $buanganNaga = $label('z5', false);
        $this->assertContains('四暗刻 (Four Concealed Pongs)', $buanganNaga);
        $this->assertNotContains('门前清 (Concealed Hand)', $buanganNaga);
    }
}
