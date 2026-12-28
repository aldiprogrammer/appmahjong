<?php

namespace Tests\Feature;

use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Aturanpembayaran;
use App\Models\Booking;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use App\Models\MahjongScan;
use App\Models\Pengaturanscanpoint;
use App\Models\Pengguna;
use App\Models\Rank;
use App\Models\TemanBermain;
use App\Services\MahjongCombinationService;
use App\Services\PbOrmaScoringService;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PointScanTest extends TestCase
{
    use RefreshDatabase;

    private const WINNING_TILES = ['w1', 'w2', 'w3', 't4', 't5', 't6', 'b7', 'b8', 'b9', 'z1', 'z1', 'z1', 't9', 't9'];

    /**
     * Tangan dengan kondisi faan berlimpah (full flush + all pungs = 10 faan)
     * agar point PB ORAMA tidak nol dan batas minimal/maksimal bisa diuji.
     */
    private const PB_TILES = ['w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9'];

    public function test_service_mendeteksi_winning_hand_dan_menghitung_point(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa(self::WINNING_TILES);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(6, $hasil['points']);
        $this->assertCount(5, $hasil['combinations']);
        $this->assertSame(
            ['chow', 'chow', 'chow', 'pung', 'pair'],
            array_column($hasil['combinations'], 'type'),
        );
    }

    public function test_service_mendeteksi_tujuh_pasang_sebagai_winning_hand(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w3', 'w3', 't2', 't2', 't7', 't7', 'b4', 'b4', 'b9', 'b9', 'z5', 'z5',
        ]);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(0, $hasil['points']);
    }

    public function test_service_menghitung_point_per_meld_chicken_hand(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'b1', 'b2', 'b3',
            'b4', 'b5', 'b6', 'b6', 'b6', 'b6',
            'w5', 'w5', 'w5',
            't8', 't8',
        ]);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(
            ['pung', 'chow', 'chow', 'pung', 'pair'],
            array_column($hasil['combinations'], 'type'),
        );
        $this->assertSame(8, $hasil['points']);
    }

    public function test_service_menghitung_kong_satu_point(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w1', 'w1',
            't2', 't3', 't4',
            'b5', 'b6', 'b7',
            'z1', 'z1', 'z1',
            't9', 't9',
        ]);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertContains('kong', array_column($hasil['combinations'], 'type'));
        $this->assertSame(6, $hasil['points']);
    }

    public function test_service_bunga_tanpa_posisi_duduk_tidak_menambah_point(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([...self::WINNING_TILES, 'f1', 'f5', 'f3']);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(6, $hasil['points']);
        $this->assertSame(['f1', 'f3', 'f5'], $hasil['flowers']);
    }

    public function test_service_set_bunga_sesuai_posisi_duduk_menambah_satu_point(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa(
            [...self::WINNING_TILES, 'f1', 'f3'],
            MahjongCombinationService::MODE_CHICKEN,
            ['seat_wind' => 'z1'],
        );

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(7, $hasil['points']);
        $this->assertContains('special', array_column($hasil['combinations'], 'type'));
        $this->assertStringContainsString('bunga kursi', strtolower((string) $hasil['message']));
    }

    public function test_service_bunga_bukan_posisi_duduk_tidak_menambah_point(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa(
            [...self::WINNING_TILES, 'f2', 'f6'],
            MahjongCombinationService::MODE_CHICKEN,
            ['seat_wind' => 'z1'],
        );

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(6, $hasil['points']);
        $this->assertNotContains('special', array_column($hasil['combinations'], 'type'));
    }

    public function test_service_mengembalikan_nol_point_untuk_susunan_bukan_winning(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa(['w1', 'w3', 'w5', 't2', 'b8', 'z1']);

        $this->assertFalse($hasil['is_winning_hand']);
        $this->assertSame(0, $hasil['points']);
    }

    public function test_hk_klasik_empat_kong_tertutup_hanya_menampilkan_pola_limit(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w1', 'w1',
            't2', 't2', 't2', 't2',
            'b3', 'b3', 'b3', 'b3',
            'z1', 'z1', 'z1', 'z1',
            'b8', 'b8',
        ], MahjongCombinationService::MODE_HK, ['concealed' => true]);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(13, $hasil['faan']);
        $this->assertSame(13, $hasil['points']);
        $this->assertSame(
            ['四槓 (All Kongs)', '四暗刻 (Four Concealed Pungs)'],
            array_column($hasil['faan_details'], 'label'),
        );
    }

    public function test_hk_klasik_empat_kong_terbuka_hanya_menampilkan_all_kongs(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w1', 'w1',
            't2', 't2', 't2', 't2',
            'b3', 'b3', 'b3', 'b3',
            'z1', 'z1', 'z1', 'z1',
            'b8', 'b8',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(13, $hasil['faan']);
        $this->assertSame(
            ['四槓 (All Kongs)'],
            array_column($hasil['faan_details'], 'label'),
        );
    }

    public function test_hk_klasik_faan_semua_kong_mengikuti_nilai_di_tabel_faanhands(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update(['batas_faan' => '20']);
        Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('inggris', 'All Kongs')
            ->update(['faan' => '8']);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w1', 'w1',
            't2', 't2', 't2', 't2',
            'b3', 'b3', 'b3', 'b3',
            'z1', 'z1', 'z1', 'z1',
            'b8', 'b8',
        ], MahjongCombinationService::MODE_HK, ['concealed' => true]);

        $detailAllKongs = collect($hasil['faan_details'])
            ->firstWhere('label', '四槓 (All Kongs)');

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(20, $hasil['faan']);
        $this->assertSame(8, $detailAllKongs['faan']);
        $this->assertSame(
            ['四槓 (All Kongs)', '四暗刻 (Four Concealed Pungs)'],
            array_column($hasil['faan_details'], 'label'),
        );
    }

    public function test_hk_klasik_satu_kong_tetap_dihitung_walaupun_tiga_belas_kartu_lebih(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w1', 'w1',
            'z5', 'z5', 'z5',
            'z6', 'z6', 'z6',
            'b7', 'b8', 'b9',
            'b2', 'b2',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        // Kong +1, pung naga +1 masing-masing, pasangan 2/5/8 (b2) +1 (258 Pair aktif).
        $this->assertSame(4, $hasil['faan']);
        $this->assertContains('槓 (Kong) 1 Wan', array_column($hasil['faan_details'], 'label'));
    }

    public function test_hk_klasik_di_bawah_tiga_faan_belum_bisa_menang(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 't2', 't3', 't4', 'b7', 'b8', 'b9', 't9', 't9',
        ], MahjongCombinationService::MODE_HK);

        $this->assertFalse($hasil['is_winning_hand']);
        $this->assertSame(MahjongCombinationService::MODE_HK, $hasil['scoring_mode']);
        $this->assertSame(1, $hasil['faan']);
        $this->assertSame(0, $hasil['points']);
        $this->assertStringContainsString('minimal 3 faan', $hasil['message']);
        $this->assertContains('平胡 (All Chows)', array_column($hasil['faan_details'], 'label'));
    }

    public function test_hk_klasik_menghitung_full_flush_dan_all_pungs(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(10, $hasil['faan']);
        $this->assertSame(10, $hasil['points']);
        $this->assertContains('清一色 (Full Flush)', array_column($hasil['faan_details'], 'label'));
        $this->assertContains('對對胡 (All Pungs)', array_column($hasil['faan_details'], 'label'));
    }

    public function test_hk_klasik_all_pong_tidak_memicu_all_kong_dan_sebaliknya(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update(['batas_faan' => '20']);
        Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('inggris', 'All Kongs')
            ->update(['faan' => '8']);

        $tanganPong = [
            'w1', 'w1', 'w1',
            'w3', 'w3', 'w3',
            'w5', 'w5', 'w5',
            'w7', 'w7', 'w7',
            'w9', 'w9',
        ];
        $tanganKong = [
            'w1', 'w1', 'w1', 'w1',
            't2', 't2', 't2', 't2',
            'b3', 'b3', 'b3', 'b3',
            'z1', 'z1', 'z1', 'z1',
            'w9', 'w9',
        ];
        $service = app(MahjongCombinationService::class);

        $hasilPong = $service->analisa($tanganPong, MahjongCombinationService::MODE_HK);
        $labelPong = array_column($hasilPong['faan_details'], 'label');

        $this->assertTrue($hasilPong['is_winning_hand']);
        $this->assertContains('對對胡 (All Pungs)', $labelPong);
        $this->assertNotContains('四槓 (All Kongs)', $labelPong);

        $hasilKong = $service->analisa($tanganKong, MahjongCombinationService::MODE_HK);
        $labelKong = array_column($hasilKong['faan_details'], 'label');

        $this->assertTrue($hasilKong['is_winning_hand']);
        $this->assertContains('四槓 (All Kongs)', $labelKong);
        $this->assertNotContains('對對胡 (All Pungs)', $labelKong);

        $syaratPong = [['grup' => 'set', 'kunci' => 'semua_pung', 'opsi' => []]];
        $syaratKong = [['grup' => 'set', 'kunci' => 'bentuk', 'opsi' => ['shape' => 'all-kongs']]];

        $this->assertTrue($service->ujiKombinasi($tanganPong, '', $syaratPong)['cocok']);
        $this->assertFalse($service->ujiKombinasi($tanganKong, '', $syaratPong)['cocok']);
        $this->assertTrue($service->ujiKombinasi($tanganKong, '', $syaratKong)['cocok']);
        $this->assertFalse($service->ujiKombinasi($tanganPong, '', $syaratKong)['cocok']);
    }

    public function test_hk_klasik_mendeteksi_thirteen_orphans(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w9', 't1', 't9', 'b1', 'b9', 'z1', 'z2', 'z3', 'z4', 'z5', 'z6', 'z7',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(13, $hasil['faan']);
        $this->assertSame(13, $hasil['points']);
        $this->assertSame('special', $hasil['combinations'][0]['type']);
    }

    public function test_hk_klasik_membatasi_maksimum_tiga_belas_faan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'z1', 'z1', 'z1', 'z2', 'z2', 'z2', 'z3', 'z3', 'z3', 'z4', 'z4', 'z4', 'z5', 'z5',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(13, $hasil['faan']);
        $this->assertSame(13, $hasil['points']);
    }

    public function test_hk_klasik_mendeteksi_tujuh_pasang_sebagai_empat_faan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w3', 'w3', 't2', 't2', 't7', 't7', 'b4', 'b4', 'b9', 'b9', 'z5', 'z5',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(4, $hasil['faan']);
        $this->assertSame(4, $hasil['points']);
    }

    public function test_hk_klasik_menghitung_self_draw_dan_kartu_tertutup(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1',
        ], MahjongCombinationService::MODE_HK, [
            'self_draw' => true,
            'concealed' => true,
        ]);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(6, $hasil['faan']);
        $labels = array_column($hasil['faan_details'], 'label');
        $this->assertContains('自摸 (Self-draw)', $labels);
        $this->assertContains('門前清 (Concealed Hand)', $labels);
    }

    public function test_hk_klasik_menghitung_kondisi_tambahan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1',
        ], MahjongCombinationService::MODE_HK, [
            'self_draw' => true,
            'concealed' => true,
            'no_flowers' => true,
            'last_tile' => true,
            'robbing_kong' => true,
            'kong_replacement' => true,
        ]);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(10, $hasil['faan']);

        $labels = array_column($hasil['faan_details'], 'label');

        $this->assertContains('自摸 (Self-draw)', $labels);
        $this->assertContains('門前清 (Concealed Hand)', $labels);
        $this->assertContains('無花 (No Flowers)', $labels);
        $this->assertContains('海底撈月 (Last Tile)', $labels);
        $this->assertContains('搶槓 (Robbing Kong)', $labels);
        $this->assertContains('槓上開花 (Kong Replacement)', $labels);
    }

    public function test_hk_klasik_menghitung_ganti_kong_ganti_bunga_dan_kong_dobel(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $tiles = [
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1',
        ];
        $kombinasi = app(MahjongCombinationService::class);

        $gantiKong = $kombinasi->analisa($tiles, MahjongCombinationService::MODE_HK, [
            'kong_replacement' => true,
        ]);
        $this->assertSame(6, $gantiKong['faan']);
        $this->assertContains('自摸 (Self-draw)', array_column($gantiKong['faan_details'], 'label'));
        $this->assertContains('槓上開花 (Kong Replacement)', array_column($gantiKong['faan_details'], 'label'));

        $kongDobel = $kombinasi->analisa($tiles, MahjongCombinationService::MODE_HK, [
            'double_kong' => true,
            'kong_replacement' => true,
        ]);
        $this->assertSame(6, $kongDobel['faan']);
        $this->assertContains('槓上槓 (Double Kong)', array_column($kongDobel['faan_details'], 'label'));
        $this->assertNotContains('槓上開花 (Kong Replacement)', array_column($kongDobel['faan_details'], 'label'));

        $gantiBunga = $kombinasi->analisa($tiles, MahjongCombinationService::MODE_HK, [
            'bonus_replacement' => true,
        ]);
        $this->assertSame(6, $gantiBunga['faan']);
        $this->assertContains('自摸 (Self-draw)', array_column($gantiBunga['faan_details'], 'label'));
        $this->assertContains('花上開花 (Bonus Replacement)', array_column($gantiBunga['faan_details'], 'label'));
    }

    public function test_hk_klasik_limit_hand_dari_cara_menang(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $tiles = [
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1',
        ];
        $kombinasi = app(MahjongCombinationService::class);

        $surga = $kombinasi->analisa($tiles, MahjongCombinationService::MODE_HK, [
            'heavenly' => true,
        ]);
        $this->assertSame(13, $surga['faan']);
        $this->assertSame(['天和 (Heavenly Hand)'], array_column($surga['faan_details'], 'label'));

        $bumi = $kombinasi->analisa($tiles, MahjongCombinationService::MODE_HK, [
            'seat_wind' => 'z1',
            'earthly' => true,
        ]);
        $this->assertSame(13, $bumi['faan']);
        $this->assertSame(['地和 (Earthly Hand)'], array_column($bumi['faan_details'], 'label'));

        $bumiTarikSendiri = $kombinasi->analisa($tiles, MahjongCombinationService::MODE_HK, [
            'seat_wind' => 'z2',
            'self_draw' => true,
            'earthly' => true,
        ]);
        $this->assertSame(13, $bumiTarikSendiri['faan']);
        $this->assertSame(['地和 (Earthly Hand)'], array_column($bumiTarikSendiri['faan_details'], 'label'));

        $keduanya = $kombinasi->analisa($tiles, MahjongCombinationService::MODE_HK, [
            'seat_wind' => 'z2',
            'heavenly' => true,
            'earthly' => true,
        ]);
        $this->assertSame(13, $keduanya['faan']);
        $this->assertSame(['地和 (Earthly Hand)'], array_column($keduanya['faan_details'], 'label'));
    }

    public function test_hk_membedakan_earthly_tarik_sendiri_dan_blessing_buangan_pertama(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $tiles = [
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1',
        ];
        $kombinasi = app(MahjongCombinationService::class);

        $earthly = $kombinasi->analisa($tiles, MahjongCombinationService::MODE_HK, [
            'seat_wind' => 'z2',
            'self_draw' => true,
            'earthly' => true,
        ]);
        $labelEarthly = array_column($earthly['faan_details'], 'label');
        $this->assertContains('地和 (Earthly Hand)', $labelEarthly);
        $this->assertNotContains('Blessing Of Man', $labelEarthly);

        $blessing = $kombinasi->analisa($tiles, MahjongCombinationService::MODE_HK, [
            'seat_wind' => 'z2',
            'self_draw' => false,
            'blessing' => true,
        ]);
        $labelBlessing = array_column($blessing['faan_details'], 'label');
        $this->assertContains('Blessing Of Man', $labelBlessing);
        $this->assertNotContains('地和 (Earthly Hand)', $labelBlessing);
        $this->assertSame(
            10,
            collect($blessing['faan_details'])->firstWhere('label', 'Blessing Of Man')['faan'],
        );
    }

    public function test_hk_klasik_mendeteksi_own_flower_dari_bunga_pada_foto(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1', 'f5',
        ], MahjongCombinationService::MODE_HK, ['seat_wind' => 'z1']);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(['f5'], $hasil['flowers']);
        $this->assertContains('f5', $hasil['tiles']);
        $this->assertContains('正花 (Own Flowers)', array_column($hasil['faan_details'], 'label'));
        $this->assertSame(5, $hasil['faan']);
    }

    public function test_hk_kelipatan_mengubah_lima_faan_menjadi_tiga_dua_poin(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Aturandasarfaan::query()->update(['hitung_kelipatan' => true]);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1', 'f5',
        ], MahjongCombinationService::MODE_HK, ['seat_wind' => 'z1']);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(5, $hasil['faan']);
        $this->assertSame(32, $hasil['points']);
    }

    public function test_hk_sistem_point_memakai_poin_dasar_dan_pangkat_dari_aturan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Aturandasarfaan::query()->update([
            'hitung_kelipatan' => true,
            'poin_dasar' => 8,
            'pangkat' => 2,
            'faan_dasar' => 1,
        ]);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1', 'f5',
        ], MahjongCombinationService::MODE_HK, ['seat_wind' => 'z1']);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(5, $hasil['faan']);
        $this->assertSame(128, $hasil['points']);
    }

    public function test_hk_kelipatan_mengubah_limit_tiga_belas_faan_menjadi_delapan_ribu_poin(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Aturandasarfaan::query()->update(['hitung_kelipatan' => true]);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'z1', 'z1', 'z1', 'z2', 'z2', 'z2', 'z3', 'z3', 'z3', 'z4', 'z4', 'z4', 'z5', 'z5',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(13, $hasil['faan']);
        $this->assertSame(8192, $hasil['points']);
    }

    public function test_hk_klasik_mendeteksi_own_season_dari_bunga_pada_foto(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1', 'f1',
        ], MahjongCombinationService::MODE_HK, ['seat_wind' => 'z1']);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(['f1'], $hasil['flowers']);
        $this->assertContains('f1', $hasil['tiles']);
        $this->assertContains('季節 (Own Season)', array_column($hasil['faan_details'], 'label'));
        $this->assertSame(5, $hasil['faan']);
    }

    public function test_hk_klasik_no_flowers_diabaikan_saat_ada_bunga_terdeteksi(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1', 'f5',
        ], MahjongCombinationService::MODE_HK, [
            'seat_wind' => 'z1',
            'no_flowers' => true,
        ]);

        $labels = array_column($hasil['faan_details'], 'label');

        $this->assertContains('正花 (Own Flowers)', $labels);
        $this->assertNotContains('無花 (No Flowers)', $labels);
    }

    public function test_hk_klasik_pung_angin_hanya_dihitung_saat_cocok_angin_kursi_atau_meja(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $tiles = ['w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z1', 'z1', 'z1', 'z2', 'z2'];

        $tanpa = app(MahjongCombinationService::class)->analisa($tiles, MahjongCombinationService::MODE_HK);
        $dengan = app(MahjongCombinationService::class)->analisa($tiles, MahjongCombinationService::MODE_HK, [
            'seat_wind' => 'z1',
            'round_wind' => 'z3',
        ]);

        $this->assertSame(3, $tanpa['faan']);
        $this->assertSame(4, $dengan['faan']);
        $this->assertContains('Angin Timur (angin kursi)', array_column($dengan['faan_details'], 'label'));

        $putaran = app(MahjongCombinationService::class)->analisa($tiles, MahjongCombinationService::MODE_HK, [
            'round_wind' => 'z1',
        ]);

        $this->assertSame(4, $putaran['faan']);
        $this->assertContains('Angin Timur (angin putaran)', array_column($putaran['faan_details'], 'label'));
    }

    public function test_hk_klasik_kartu_tertutup_semua_pung_menjadi_si_an_ke(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9',
        ], MahjongCombinationService::MODE_HK, ['concealed' => true]);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(13, $hasil['faan']);
        $this->assertSame(
            ['四暗刻 (Four Concealed Pungs)'],
            array_column($hasil['faan_details'], 'label'),
        );
    }

    public function test_faan_terhitung_menampilkan_nama_faan_dari_faan_hand(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9',
        ], MahjongCombinationService::MODE_HK, ['concealed' => true]);

        $empatPong = collect($hasil['faan_details'])->firstWhere('label', '四暗刻 (Four Concealed Pungs)');

        $this->assertNotNull($empatPong);
        $this->assertSame('Empat Pong di tangan', $empatPong['nama_faan'] ?? null);
    }

    public function test_pong_1_dan_9_dari_jenis_sama_dihitung(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'b1', 'b1', 'b1', 'b5', 'b5', 'b5', 'b9', 'b9', 'b9', 'z6', 'z6', 'z6', 'b7', 'b7',
        ], MahjongCombinationService::MODE_HK);

        $this->assertContains('Pong 1 & 9 (Min-Max Pong)', array_column($hasil['faan_details'], 'label'));
    }

    public function test_naga_giok_terdeteksi_dan_menggantikan_satu_warna(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();

        // Aktifkan Naga Giok pada aturan yang bukan aturan khusus New 18.
        $kategori = Kategorifaan::query()->where('nama', 'Aturan Rumah')->firstOrFail();
        Faanhand::query()->firstOrCreate(
            ['id_aturanmahjong' => (string) $aturan->id, 'inggris' => 'Jade Dragon'],
            ['id_kategorifaan' => (string) $kategori->id, 'nama_faan' => 'Naga Giok', 'faan_asli' => '13', 'faan' => '13'],
        );

        $hasil = app(MahjongCombinationService::class)->analisa([
            'b1', 'b1', 'b1', 'b5', 'b5', 'b5', 'b9', 'b9', 'b9', 'z6', 'z6', 'z6', 'b7', 'b7',
        ], MahjongCombinationService::MODE_HK);

        $label = array_column($hasil['faan_details'], 'label');

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(13, $hasil['faan']);
        $this->assertContains('Naga Giok (Jade Dragon)', $label);
        $this->assertNotContains('混一色 (Half Flush)', $label);
        $this->assertNotContains('清一色 (Full Flush)', $label);
        // Pong Naga Hijau tetap dihitung.
        $this->assertContains('Naga Hijau', $label);
    }

    public function test_naga_giok_tidak_aktif_bila_aturan_tidak_memilihnya(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('inggris', 'Jade Dragon')
            ->delete();

        $hasil = app(MahjongCombinationService::class)->analisa([
            'b1', 'b1', 'b1', 'b5', 'b5', 'b5', 'b9', 'b9', 'b9', 'z6', 'z6', 'z6', 'b7', 'b7',
        ], MahjongCombinationService::MODE_HK);

        $label = array_column($hasil['faan_details'], 'label');

        $this->assertNotContains('Naga Giok (Jade Dragon)', $label);
        $this->assertContains('混一色 (Half Flush)', $label);
    }

    public function test_hk_faan_empat_pong_tersembunyi_yang_tidak_dipilih_tidak_tampil_nol(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('inggris', 'Four Concealed Pungs')
            ->delete();

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9',
        ], MahjongCombinationService::MODE_HK, ['concealed' => true]);

        $label = array_column($hasil['faan_details'], 'label');

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertNotContains('四暗刻 (Four Concealed Pungs)', $label);
        $this->assertContains('對對胡 (All Pungs)', $label);
        $this->assertSame(
            [],
            array_values(array_filter($hasil['faan_details'], fn (array $detail): bool => $detail['faan'] === 0)),
        );
    }

    public function test_hk_faan_kong_yang_tidak_dipilih_tidak_tampil_nol(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('inggris', 'Kong')
            ->delete();

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w1', 'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w8', 'w8', 'w9', 'w9',
        ], MahjongCombinationService::MODE_HK);

        $label = array_column($hasil['faan_details'], 'label');

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertNotContains('槓 (Kong) 1 Wan', $label);
        $this->assertSame(
            [],
            array_values(array_filter($hasil['faan_details'], fn (array $detail): bool => $detail['faan'] === 0)),
        );
    }

    public function test_hk_ubin_kemenangan_yang_menutup_pung_membatalkan_empat_pung_tersembunyi(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $tiles = ['w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9'];
        $servis = app(MahjongCombinationService::class);

        $dariPung = $servis->analisa($tiles, MahjongCombinationService::MODE_HK, [
            'concealed' => true,
            'winning_tile' => 'w1',
        ]);
        $dariPasangan = $servis->analisa($tiles, MahjongCombinationService::MODE_HK, [
            'concealed' => true,
            'winning_tile' => 'w9',
        ]);

        $this->assertSame(11, $dariPung['faan']);
        $this->assertContains('對對胡 (All Pungs)', array_column($dariPung['faan_details'], 'label'));
        $this->assertNotContains('三暗刻 (Three Concealed Pungs)', array_column($dariPung['faan_details'], 'label'));
        $this->assertNotContains('四暗刻 (Four Concealed Pungs)', array_column($dariPung['faan_details'], 'label'));

        $this->assertSame(13, $dariPasangan['faan']);
        $this->assertContains('四暗刻 (Four Concealed Pungs)', array_column($dariPasangan['faan_details'], 'label'));
    }

    public function test_kartu_menyimpan_ubin_kemenangan_dan_menghitung_ulang_faan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $tiles = ['w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9'];
        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, $tiles, MahjongCombinationService::MODE_HK);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => $tiles,
                'seat_wind' => 'z1',
                'concealed' => 1,
                'winning_tile' => 'w1',
            ])
            ->assertRedirect();

        $scan->refresh();

        $this->assertSame('w1', $scan->winning_tile);
        $this->assertTrue($scan->is_concealed);
        $this->assertSame(11, $scan->faan);
        $this->assertSame(11, $scan->points);
        $this->assertNotContains('三暗刻 (Three Concealed Pungs)', array_column($scan->faan_details ?? [], 'label'));
        $this->assertNotContains('四暗刻 (Four Concealed Pungs)', array_column($scan->faan_details ?? [], 'label'));
    }

    public function test_kartu_menyimpan_kejadian_khusus_dan_meneruskannya_ke_hasil(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $tiles = ['w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1'];
        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, $tiles, MahjongCombinationService::MODE_HK);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => $tiles,
                'seat_wind' => 'z1',
                'double_kong' => 1,
                'kong_replacement' => 1,
                'bonus_replacement' => 1,
                'heavenly' => 0,
                'earthly' => 0,
            ])
            ->assertRedirect();

        $scan->refresh();

        $this->assertTrue($scan->is_double_kong);
        $this->assertFalse($scan->is_kong_replacement);
        $this->assertTrue($scan->is_bonus_replacement);
        $this->assertTrue($scan->is_self_draw);
        $this->assertSame('tarik_sendiri', $scan->sumber_kemenangan);
        $this->assertSame(7, $scan->faan);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => $tiles,
                'seat_wind' => 'z2',
                'double_kong' => 0,
                'kong_replacement' => 0,
                'bonus_replacement' => 0,
                'heavenly' => 1,
                'earthly' => 0,
            ])
            ->assertRedirect();

        $scan->refresh();

        $this->assertSame('z1', $scan->seat_wind);
        $this->assertTrue($scan->is_heavenly);
        $this->assertFalse($scan->is_double_kong);
        $this->assertFalse($scan->is_bonus_replacement);
        $this->assertTrue($scan->is_self_draw);
        $this->assertSame(13, $scan->faan);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/HasilPoint')
                ->where('scan.is_heavenly', true)
                ->where('scan.is_double_kong', false)
                ->where('faanValues.doubleKong', 1)
                ->where('faanValues.bonusReplacement', 1)
                ->where('faanValues.heavenly', 13)
                ->where('faanValues.earthly', 13)
            );
    }

    public function test_kartu_menyimpan_blessing_of_man_terpisah_dari_earthly(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $tiles = ['w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1'];
        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, $tiles, MahjongCombinationService::MODE_HK);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => $tiles,
                'seat_wind' => 'z1',
                'blessing' => 1,
                'earthly' => 1,
                'heavenly' => 0,
            ])
            ->assertRedirect();

        $scan->refresh();

        $this->assertTrue($scan->is_blessing);
        $this->assertFalse($scan->is_earthly);
        $this->assertFalse($scan->is_heavenly);
        $this->assertFalse($scan->is_self_draw);
        $this->assertSame('z2', $scan->seat_wind);
        $this->assertContains('Blessing Of Man', array_column($scan->faan_details ?? [], 'label'));
        $this->assertNotContains('地和 (Earthly Hand)', array_column($scan->faan_details ?? [], 'label'));
    }

    public function test_kartu_dapat_menonaktifkan_concealed_hand(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $tiles = ['w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9'];
        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, $tiles, MahjongCombinationService::MODE_HK);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => $tiles,
                'seat_wind' => 'z1',
                'concealed' => 1,
            ])
            ->assertRedirect();

        $faanTertutup = $scan->refresh()->faan;

        $this->assertTrue($scan->is_concealed);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => $tiles,
                'seat_wind' => 'z1',
                'concealed' => 0,
            ])
            ->assertRedirect();

        $scan->refresh();

        $this->assertFalse($scan->is_concealed);
        $this->assertNotSame($faanTertutup, $scan->faan);
    }

    public function test_kartu_boleh_melewati_penandaan_ubin_kemenangan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $tiles = ['w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9'];
        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, $tiles, MahjongCombinationService::MODE_HK);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => $tiles,
                'seat_wind' => 'z1',
                'concealed' => 1,
                'winning_tile' => 'w1',
            ]);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => $tiles,
                'seat_wind' => 'z1',
                'concealed' => 1,
                'winning_tile' => null,
            ])
            ->assertRedirect();

        $scan->refresh();

        $this->assertNull($scan->winning_tile);
        $this->assertSame(13, $scan->faan);
        $this->assertContains('四暗刻 (Four Concealed Pungs)', array_column($scan->faan_details ?? [], 'label'));
    }

    public function test_kartu_menolak_ubin_kemenangan_yang_tidak_dikenal(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, self::WINNING_TILES);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => self::WINNING_TILES,
                'seat_wind' => 'z1',
                'winning_tile' => 'bukan-ubin',
            ])
            ->assertSessionHasErrors('winning_tile');

        $this->assertNull($scan->refresh()->winning_tile);
    }

    public function test_bandingkan_bukaan_menanyakan_pilihan_saat_faan_tertutup_dan_terbuka_beda(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $tiles = ['w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9'];
        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, $tiles, MahjongCombinationService::MODE_HK);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.bandingkan', $scan), [
                'tiles' => $tiles,
                'seat_wind' => 'z1',
                'concealed' => 0,
            ])
            ->assertOk()
            ->assertJson([
                'perlu_ditanya' => true,
                'paksa_tertutup' => false,
                'alasan' => 'foto',
            ]);
    }

    public function test_bandingkan_bukaan_menanyakan_pilihan_saat_hanya_tertutup_yang_mencapai_minimal(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, self::WINNING_TILES, MahjongCombinationService::MODE_HK);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.bandingkan', $scan), [
                'tiles' => self::WINNING_TILES,
                'seat_wind' => 'z1',
                'self_draw' => 1,
                'concealed' => 0,
            ])
            ->assertOk()
            ->assertJson([
                'perlu_ditanya' => true,
                'paksa_tertutup' => false,
                'alasan' => 'foto',
            ]);
    }

    public function test_bandingkan_bukaan_melewati_pertanyaan_untuk_tujuh_pasang(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $tiles = ['w1', 'w1', 'w3', 'w3', 't2', 't2', 't7', 't7', 'b4', 'b4', 'b9', 'b9', 'z5', 'z5'];
        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, $tiles, MahjongCombinationService::MODE_HK);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.bandingkan', $scan), [
                'tiles' => $tiles,
                'seat_wind' => 'z1',
                'concealed' => 0,
            ])
            ->assertOk()
            ->assertJson([
                'perlu_ditanya' => false,
                'paksa_tertutup' => true,
                'alasan' => 'selalu_tertutup',
            ]);
    }

    public function test_bandingkan_bukaan_chicken_bertanya_karena_faan_berubah(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Aturanmahjong::query()
            ->where('kode', 'AM001')
            ->update(['sistem_penilaian' => MahjongCombinationService::MODE_CHICKEN]);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, self::WINNING_TILES, MahjongCombinationService::MODE_CHICKEN);

        // Rincian faan Chicken Hand mengikuti pola faan hand (mis. Concealed
        // Hand), jadi Concealed/Exposed tetap ditanyakan walau pembayaran tetap.
        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.bandingkan', $scan), [
                'tiles' => self::WINNING_TILES,
                'mode' => MahjongCombinationService::MODE_HK,
                'seat_wind' => 'z1',
                'concealed' => 0,
            ])
            ->assertOk()
            ->assertJson([
                'perlu_ditanya' => true,
                'paksa_tertutup' => false,
                'alasan' => 'foto',
            ]);
    }

    public function test_bandingkan_bukaan_hanya_boleh_melihat_scan_sendiri(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pemilik = $this->buatPengguna('PG-POINT-PEMILIK', 'pemilik@example.com');
        $lain = $this->buatPengguna('PG-POINT-LAIN', 'lain@example.com');
        $scan = $this->buatScan($pemilik, self::WINNING_TILES, MahjongCombinationService::MODE_HK);

        $this->withSession(['pengguna_id' => $lain->id])
            ->post(route('point.bandingkan', $scan), [
                'tiles' => self::WINNING_TILES,
                'seat_wind' => 'z1',
            ])
            ->assertNotFound();
    }

    public function test_hk_tiga_naga_besar_tidak_menambah_faan_pong_naga_individu(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w2', 'w3', 'w4', 'b8', 'b8', 'z5', 'z5', 'z5', 'z6', 'z6', 'z6', 'z7', 'z7', 'z7',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        // 3 Naga Besar +8; pung naga individual digantikan; pasangan 2/5/8 (b8) +1 (258 Pair aktif).
        $this->assertSame(9, $hasil['faan']);
        $this->assertSame(9, $hasil['points']);

        $label = array_column($hasil['faan_details'], 'label');

        $this->assertContains('大三元 (Great Three Dragons)', $label);
        $this->assertNotContains('Naga Merah', $label);
        $this->assertNotContains('Naga Hijau', $label);
        $this->assertNotContains('Naga Putih', $label);
    }

    public function test_menggantikan_kode_lama_naga_pung_tetap_menggantikan_faan_individu(): void
    {
        $this->seed(FaanRuleSeeder::class);

        // Data lama memakai kode singkat; menggantikan harus tetap menghapus faan pung naga.
        $aturan = Aturanmahjong::query()->firstWhere('kode', 'AM001');
        Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('kode', 'big three dragons')
            ->update(['menggantikan' => ['red dragon', 'green dragon', 'white dragon']]);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w2', 'w3', 'w4', 'b1', 'b1', 'z5', 'z5', 'z5', 'z6', 'z6', 'z6', 'z7', 'z7', 'z7',
        ], MahjongCombinationService::MODE_HK);

        $label = array_column($hasil['faan_details'], 'label');

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertContains('大三元 (Great Three Dragons)', $label);
        $this->assertNotContains('Naga Merah', $label);
        $this->assertNotContains('Naga Hijau', $label);
        $this->assertNotContains('Naga Putih', $label);
    }

    public function test_hk_tiga_naga_kecil_tidak_menambah_faan_pong_naga_individu(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa([
            'z5', 'z5', 'z5', 'z6', 'z6', 'z6', 'z7', 'z7', 'w2', 'w3', 'w4', 't2', 't3', 't4',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(5, $hasil['faan']);
        $this->assertSame(5, $hasil['points']);

        $label = array_column($hasil['faan_details'], 'label');

        $this->assertContains('小三元 (Small Three Dragons)', $label);
        $this->assertNotContains('Naga Merah', $label);
        $this->assertNotContains('Naga Hijau', $label);
    }

    public function test_hk_new_18_menghitung_pasangan_258(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $this->tambahFaan258();

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6',
            't1', 't2', 't3', 'b7', 'b8', 'b9',
            't5', 't5',
        ], MahjongCombinationService::MODE_HK, ['self_draw' => true]);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(3, $hasil['faan']);
        $this->assertContains('二五八將 (258 Pair)', array_column($hasil['faan_details'], 'label'));
    }

    public function test_hk_new_18_tidak_menghitung_pasangan_selain_258(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $this->tambahFaan258();

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6',
            't1', 't2', 't3', 'b7', 'b8', 'b9',
            't4', 't4',
        ], MahjongCombinationService::MODE_HK, ['self_draw' => true]);

        $this->assertFalse($hasil['is_winning_hand']);
        $this->assertSame(2, $hasil['faan']);
        $this->assertNotContains('二五八將 (258 Pair)', array_column($hasil['faan_details'], 'label'));
    }

    public function test_lima_jenis_bisa_ditumpuk_pada_tujuh_pasang(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $kategori = Kategorifaan::query()->where('nama', 'Combo Tangan')->firstOrFail();

        Faanhand::query()->firstOrCreate(
            [
                'id_aturanmahjong' => (string) $aturan->id,
                'kode' => 'lima-jenis-uji',
            ],
            [
                'id_kategorifaan' => (string) $kategori->id,
                'nama_faan' => 'Lima Jenis Uji',
                'inggris' => 'All Types',
                'label_hasil' => 'Lima Jenis Uji',
                'syarat' => [['grup' => 'ubin', 'kunci' => 'lima_jenis', 'opsi' => []]],
                'is_active' => true,
                'faan_asli' => '1',
                'faan' => '1',
            ],
        );

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 't2', 't2', 'b3', 'b3', 'w4', 'w4', 't5', 't5', 'z1', 'z1', 'z5', 'z5',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertContains('Lima Jenis Uji', array_column($hasil['faan_details'], 'label'));

        $tanpaNaga = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 't2', 't2', 'b3', 'b3', 'w4', 'w4', 't5', 't5', 'b6', 'b6', 'z1', 'z1',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($tanpaNaga['is_winning_hand']);
        $this->assertNotContains('Lima Jenis Uji', array_column($tanpaNaga['faan_details'], 'label'));
    }

    public function test_hk_new_18_tidak_menghitung_258_pada_tujuh_pasang(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $this->tambahFaan258();

        $hasil = app(MahjongCombinationService::class)->analisa([
            'w1', 'w1', 'w3', 'w3', 't2', 't2', 't7', 't7', 'b4', 'b4', 'b9', 'b9', 'z5', 'z5',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(4, $hasil['faan']);
        $this->assertNotContains('二五八將 (258 Pair)', array_column($hasil['faan_details'], 'label'));
    }

    public function test_scan_menyimpan_penanda_manual_hk(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config([
            'services.gemini.key' => 'gemini-test-key',
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
            'services.gemini.model' => 'gemini-test-model',
            'services.gemini.fallback_models' => [],
            'services.openai.key' => null,
        ]);

        Http::fake([
            'gemini.test/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode(['tiles' => [
                                'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1',
                            ]]),
                        ]],
                    ],
                ]],
            ]),
        ]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
                'round_wind' => 'z2',
                'self_draw' => 1,
                'concealed' => 1,
            ])
            ->assertRedirect(route('point.hasil'));

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertSame('z1', $scan->seat_wind);
        $this->assertSame('z2', $scan->round_wind);
        $this->assertTrue($scan->is_self_draw);
        $this->assertTrue($scan->is_concealed);
        $this->assertSame(6, $scan->faan);
        $this->assertSame(6, $scan->points);
    }

    public function test_scan_menyimpan_kondisi_hk_tambahan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config([
            'services.gemini.key' => 'gemini-test-key',
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
            'services.gemini.model' => 'gemini-test-model',
            'services.gemini.fallback_models' => [],
            'services.openai.key' => null,
        ]);

        Http::fake([
            'gemini.test/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode(['tiles' => [
                                'w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9',
                            ]]),
                        ]],
                    ],
                ]],
            ]),
        ]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
                'no_flowers' => 1,
                'last_tile' => 1,
                'robbing_kong' => 1,
                'kong_replacement' => 1,
            ])
            ->assertRedirect(route('point.hasil'));

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertTrue($scan->is_no_flowers);
        $this->assertTrue($scan->is_last_tile);
        $this->assertTrue($scan->is_robbing_kong);
        $this->assertTrue($scan->is_kong_replacement);
        $this->assertSame(13, $scan->faan);
        $this->assertSame(13, $scan->points);
    }

    public function test_scan_menyimpan_foto_dan_membuat_scan_pending(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config(['services.openai.key' => null, 'services.gemini.key' => null]);
        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
            ])
            ->assertRedirect(route('point.hasil'));

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertSame('pending', $scan->status);
        $this->assertSame('z1', $scan->seat_wind);
        $this->assertStringStartsWith(
            'https://res.cloudinary.com/test-cloud/image/upload/',
            (string) $scan->image_path,
        );
        $this->assertStringContainsString('/scanning-point/', (string) $scan->image_path);
        $this->assertSame($scan->image_path, MahjongScan::imageUrl($scan->image_path));
        $this->assertSame([], Storage::disk('public')->files('mahjong-scans'));

        Http::assertSent(fn ($request): bool => $request->url() === 'https://api.cloudinary.com/v1_1/test-cloud/image/upload'
            && str_starts_with((string) $this->parameterCloudinary($request, 'public_id'), 'scanning-point/'));
    }

    public function test_scan_menyimpan_pemenang_dan_sumber_makan_buangan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config(['services.openai.key' => null, 'services.gemini.key' => null]);

        $pemilik = $this->buatPengguna();
        $teman = $this->buatPengguna('PG-PEMENANG', 'pemenang@example.com');
        $kodeBooking = $this->kodeBookingUntuk($pemilik);

        TemanBermain::query()->create([
            'id_pengguna' => (string) $pemilik->id,
            'id_teman' => (string) $teman->id,
            'kode_user' => $teman->kode_user,
            'kode_booking' => $kodeBooking,
        ]);

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $kodeBooking,
                'seat_wind' => 'z1',
                'pemenang_id' => (string) $teman->id,
                'sumber_kemenangan' => 'makan_buangan',
                'id_pembuang' => (string) $pemilik->id,
            ])
            ->assertRedirect(route('point.hasil'))
            ->assertSessionHasNoErrors();

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertSame((string) $teman->id, (string) $scan->id_pemenang);
        $this->assertSame('makan_buangan', $scan->sumber_kemenangan);
        $this->assertSame((string) $pemilik->id, (string) $scan->id_pembuang);
        $this->assertFalse($scan->is_self_draw);
    }

    public function test_scan_menyimpan_sumber_tarik_sendiri(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config(['services.openai.key' => null, 'services.gemini.key' => null]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
                'pemenang_id' => (string) $pengguna->id,
                'sumber_kemenangan' => 'tarik_sendiri',
            ])
            ->assertRedirect(route('point.hasil'))
            ->assertSessionHasNoErrors();

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertSame((string) $pengguna->id, (string) $scan->id_pemenang);
        $this->assertSame('tarik_sendiri', $scan->sumber_kemenangan);
        $this->assertNull($scan->id_pembuang);
        $this->assertTrue($scan->is_self_draw);
    }

    public function test_scan_menolak_pemenang_yang_tidak_ada_di_meja(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config(['services.openai.key' => null, 'services.gemini.key' => null]);

        $pengguna = $this->buatPengguna();
        $orangLain = $this->buatPengguna('PG-LUAR', 'luar@example.com');

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
                'pemenang_id' => (string) $orangLain->id,
                'sumber_kemenangan' => 'tarik_sendiri',
            ])
            ->assertSessionHasErrors('pemenang_id');

        $this->assertSame(0, MahjongScan::query()->count());
    }

    public function test_scan_menolak_pembuang_yang_sama_dengan_pemenang(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config(['services.openai.key' => null, 'services.gemini.key' => null]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
                'pemenang_id' => (string) $pengguna->id,
                'sumber_kemenangan' => 'makan_buangan',
                'id_pembuang' => (string) $pengguna->id,
            ])
            ->assertSessionHasErrors(['id_pembuang' => 'Pemain yang membuang tidak boleh sama dengan pemenang.']);

        $this->assertSame(0, MahjongScan::query()->count());
    }

    public function test_scan_mewajibkan_pembuang_saat_makan_buangan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config(['services.openai.key' => null, 'services.gemini.key' => null]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
                'pemenang_id' => (string) $pengguna->id,
                'sumber_kemenangan' => 'makan_buangan',
            ])
            ->assertSessionHasErrors(['id_pembuang' => 'Pilih pemain yang membuang ubin.']);

        $this->assertSame(0, MahjongScan::query()->count());
    }

    public function test_scan_manual_membuat_susunan_kosong_dengan_metadata_pemenang(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Http::preventStrayRequests();
        config(['services.openai.key' => null, 'services.gemini.key' => null]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan.manual'), [
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
                'pemenang_id' => (string) $pengguna->id,
                'sumber_kemenangan' => 'tarik_sendiri',
            ])
            ->assertRedirect(route('point.hasil'))
            ->assertSessionHasNoErrors();

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertSame('pending', $scan->status);
        $this->assertSame([], $scan->tiles);
        $this->assertNull($scan->image_path);
        $this->assertSame((string) $pengguna->id, (string) $scan->id_pemenang);
        $this->assertSame('tarik_sendiri', $scan->sumber_kemenangan);
        $this->assertNull($scan->id_pembuang);
        $this->assertTrue($scan->is_self_draw);
    }

    public function test_scan_manual_baru_belum_dihitung_dan_berubah_setelah_hitung_point(): void
    {
        $this->seed(FaanRuleSeeder::class);

        config(['services.openai.key' => null, 'services.gemini.key' => null]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan.manual'), [
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
                'pemenang_id' => (string) $pengguna->id,
                'sumber_kemenangan' => 'tarik_sendiri',
            ])
            ->assertRedirect(route('point.hasil'))
            ->assertSessionHasNoErrors();

        $scan = MahjongScan::query()->firstOrFail();

        // Scan manual belum dihitung, jadi tombolnya masih "Hitung Point".
        $this->assertNull($scan->dihitung_at);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('scan.sudah_dihitung', false)
                ->etc());

        $tiles = ['w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1'];

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => $tiles,
                'seat_wind' => 'z1',
            ])
            ->assertRedirect();

        $this->assertNotNull($scan->refresh()->dihitung_at);

        // Setelah dihitung sekali, label berubah menjadi "Hitung Ulang".
        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('scan.sudah_dihitung', true)
                ->etc());
    }

    public function test_scan_manual_mempertahankan_aturan_main_yang_dipilih_saat_scan_ulang(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Http::preventStrayRequests();
        config(['services.openai.key' => null, 'services.gemini.key' => null]);

        $pengguna = $this->buatPengguna();
        $kodeBooking = $this->kodeBookingUntuk($pengguna);

        MahjongScan::create([
            'id_pengguna' => (string) $pengguna->id,
            'kode_booking' => $kodeBooking,
            'aturan_main' => 'Taiwan',
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => null,
            'is_winning_hand' => false,
            'points' => 0,
            'scoring_mode' => 'hk',
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
        ]);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan.manual'), [
                'kode_booking' => $kodeBooking,
                'seat_wind' => 'z1',
                'pemenang_id' => (string) $pengguna->id,
                'sumber_kemenangan' => 'tarik_sendiri',
            ])
            ->assertRedirect(route('point.hasil'))
            ->assertSessionHasNoErrors();

        $scan = MahjongScan::query()->where('status', 'pending')->firstOrFail();

        $this->assertSame('Taiwan', $scan->aturan_main);
    }

    public function test_scan_mempertahankan_aturan_main_yang_dipilih_saat_scan_ulang(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config(['services.openai.key' => null, 'services.gemini.key' => null]);

        $pengguna = $this->buatPengguna();
        $kodeBooking = $this->kodeBookingUntuk($pengguna);

        MahjongScan::create([
            'id_pengguna' => (string) $pengguna->id,
            'kode_booking' => $kodeBooking,
            'aturan_main' => 'Taiwan',
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => null,
            'is_winning_hand' => false,
            'points' => 0,
            'scoring_mode' => 'hk',
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
        ]);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $kodeBooking,
                'seat_wind' => 'z1',
                'pemenang_id' => (string) $pengguna->id,
                'sumber_kemenangan' => 'tarik_sendiri',
            ])
            ->assertRedirect(route('point.hasil'))
            ->assertSessionHasNoErrors();

        $scan = MahjongScan::query()->where('status', 'pending')->firstOrFail();

        $this->assertSame('Taiwan', $scan->aturan_main);
    }

    public function test_gagal_unggah_foto_scan_ke_cloudinary_tidak_membuat_scan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        config([
            'services.cloudinary.cloud_name' => 'test-cloud',
            'services.cloudinary.api_key' => 'test-key',
            'services.cloudinary.api_secret' => 'test-secret',
        ]);
        Http::fake([
            'api.cloudinary.com/*' => Http::response(['error' => ['message' => 'Server error']], 500),
        ]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
            ])
            ->assertSessionHas('error', 'Gagal mengunggah foto scan ke Cloudinary. Silakan coba lagi.');

        $this->assertSame(0, MahjongScan::query()->count());
    }

    public function test_scan_ulang_tetap_menghitung_dengan_aturan_yang_dipilih(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config([
            'services.gemini.key' => 'gemini-test-key',
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
            'services.gemini.model' => 'gemini-test-model',
            'services.gemini.fallback_models' => [],
            'services.openai.key' => null,
        ]);

        Http::fake([
            'gemini.test/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode(['tiles' => self::WINNING_TILES]),
                        ]],
                    ],
                ]],
            ]),
            'api.cloudinary.com/*' => Http::response([
                'secure_url' => 'https://res.cloudinary.com/test-cloud/image/upload/scan.jpg',
                'public_id' => 'scan',
            ]),
        ]);

        $aturanPertama = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturanKedua = Aturanmahjong::query()->create([
            'kode' => 'AM002',
            'nama_aturan' => 'Aturan Dua',
            'sistem_penilaian' => $aturanPertama->sistem_penilaian ?: 'hk',
            'is_active' => true,
        ]);
        $dasar = $aturanPertama->aturanDasarFaans->first();

        Aturandasarfaan::query()->create([
            'id_aturanmahjong' => (string) $aturanKedua->id,
            'minimal_faan' => $dasar?->minimal_faan ?? 0,
            'batas_faan' => $dasar?->batas_faan ?? 13,
            'hitung_kelipatan' => false,
            'poin_dasar' => $dasar?->poin_dasar ?? 1,
            'pangkat' => $dasar?->pangkat ?? 2,
            'faan_dasar' => $dasar?->faan_dasar ?? 0,
        ]);

        Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturanPertama->id)
            ->get()
            ->each(function (Faanhand $faan) use ($aturanKedua): void {
                Faanhand::query()->create([
                    'id_aturanmahjong' => (string) $aturanKedua->id,
                    'id_kategorifaan' => (string) $faan->id_kategorifaan,
                    'kode' => $faan->kode,
                    'nama_faan' => $faan->nama_faan,
                    'inggris' => $faan->inggris,
                    'label_hasil' => $faan->label_hasil,
                    'pola_kartu' => $faan->pola_kartu,
                    'syarat' => $faan->syarat,
                    'is_active' => $faan->is_active,
                    'kelompok_eksklusif' => $faan->kelompok_eksklusif,
                    'menggantikan' => $faan->menggantikan,
                    'per_kejadian' => $faan->per_kejadian,
                    'faan_asli' => $faan->faan_asli,
                    'faan' => (int) $faan->faan + 1,
                ]);
            });

        $pengguna = $this->buatPengguna();
        $kodeBooking = $this->kodeBookingUntuk($pengguna);

        MahjongScan::create([
            'id_pengguna' => (string) $pengguna->id,
            'kode_booking' => $kodeBooking,
            'id_aturanmahjong' => (string) $aturanKedua->id,
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => null,
            'is_winning_hand' => false,
            'points' => 0,
            'scoring_mode' => 'hk',
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
        ]);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $kodeBooking,
                'seat_wind' => 'z1',
            ])
            ->assertRedirect(route('point.hasil'))
            ->assertSessionHasNoErrors();

        $scan = MahjongScan::query()->where('status', 'pending')->firstOrFail();

        $this->assertSame((string) $aturanKedua->id, (string) $scan->id_aturanmahjong);
        $this->assertSame(2, (int) $scan->faan);
    }

    public function test_scan_ulang_gagal_upload_tidak_menghapus_aturan_main_yang_dipilih(): void
    {
        $this->seed(FaanRuleSeeder::class);

        config([
            'services.cloudinary.cloud_name' => 'test-cloud',
            'services.cloudinary.api_key' => 'test-key',
            'services.cloudinary.api_secret' => 'test-secret',
        ]);
        Http::fake([
            'api.cloudinary.com/*' => Http::response(['error' => ['message' => 'Server error']], 500),
        ]);

        $pengguna = $this->buatPengguna();
        $kodeBooking = $this->kodeBookingUntuk($pengguna);

        MahjongScan::create([
            'id_pengguna' => (string) $pengguna->id,
            'kode_booking' => $kodeBooking,
            'aturan_main' => 'Taiwan',
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => null,
            'is_winning_hand' => false,
            'points' => 0,
            'scoring_mode' => 'hk',
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
        ]);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $kodeBooking,
                'seat_wind' => 'z1',
            ])
            ->assertSessionHas('error', 'Gagal mengunggah foto scan ke Cloudinary. Silakan coba lagi.');

        $scan = MahjongScan::query()->where('status', 'pending')->firstOrFail();

        $this->assertSame('Taiwan', $scan->aturan_main);
    }

    public function test_url_gambar_scan_lokal_lama_tetap_memakai_storage(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $this->assertSame(
            asset('storage/mahjong-scans/lama.jpg'),
            MahjongScan::imageUrl('mahjong-scans/lama.jpg'),
        );
        $this->assertNull(MahjongScan::imageUrl(null));
    }

    public function test_scan_menyimpan_faan_dan_point_sesuai_aturan_aktif(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config([
            'services.gemini.key' => 'gemini-test-key',
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
            'services.gemini.model' => 'gemini-test-model',
            'services.gemini.fallback_models' => [],
            'services.openai.key' => null,
        ]);

        $tiles = ['w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9'];

        Http::fake([
            'gemini.test/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode(['tiles' => $tiles]),
                        ]],
                    ],
                ]],
            ]),
        ]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
            ])
            ->assertRedirect(route('point.hasil'));

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertSame(MahjongCombinationService::MODE_HK, $scan->scoring_mode);
        $this->assertSame(10, $scan->faan);
        $this->assertSame(10, $scan->points);
        $this->assertTrue($scan->is_winning_hand);
    }

    public function test_kartu_mengabaikan_mode_request_dan_memakai_aturan_aktif(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $tiles = ['w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9'];
        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, $tiles);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => $tiles,
                'mode' => MahjongCombinationService::MODE_CHICKEN,
                'seat_wind' => 'z1',
            ])
            ->assertRedirect();

        $scan->refresh();

        $this->assertSame(MahjongCombinationService::MODE_HK, $scan->scoring_mode);
        $this->assertSame(10, $scan->faan);
        $this->assertSame(10, $scan->points);
    }

    public function test_kartu_memakai_sistem_chicken_saat_aturan_aktif_chicken(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Aturanmahjong::query()
            ->where('kode', 'AM001')
            ->update(['sistem_penilaian' => MahjongCombinationService::MODE_CHICKEN]);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, self::WINNING_TILES, MahjongCombinationService::MODE_HK);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => self::WINNING_TILES,
                'mode' => MahjongCombinationService::MODE_HK,
                'seat_wind' => 'z1',
            ])
            ->assertRedirect();

        $scan->refresh();

        $this->assertSame(MahjongCombinationService::MODE_CHICKEN, $scan->scoring_mode);
        $this->assertSame(6, $scan->points);
    }

    public function test_konfirmasi_hk_menambahkan_point_sesuai_faan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, [
            'w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9',
        ], MahjongCombinationService::MODE_HK);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.konfirmasi', $scan))
            ->assertRedirect(route('point'));

        $this->assertSame(MahjongScan::STATUS_MENUNGGU, $scan->refresh()->status);
        $this->assertSame(0, $pengguna->refresh()->points);

        $this->setujuiOlehAdmin($scan);

        $this->assertSame(MahjongScan::STATUS_CONFIRMED, $scan->refresh()->status);
        $this->assertSame(10, $pengguna->refresh()->points);
        $this->assertDatabaseHas('ranks', [
            'kode_user' => $pengguna->kode_user,
            'point' => '10',
        ]);
    }

    public function test_konfirmasi_menambahkan_point_ke_pemenang_yang_dipilih(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pemindai = $this->buatPengguna('PG-PEMINDAI', 'pemindai@example.com');
        $pemenang = $this->buatPengguna('PG-PEMENANG-KONFIRMASI', 'pemenang-konfirmasi@example.com');
        $kodeBooking = $this->kodeBookingUntuk($pemindai);

        TemanBermain::query()->create([
            'id_pengguna' => (string) $pemindai->id,
            'id_teman' => (string) $pemenang->id,
            'kode_user' => $pemenang->kode_user,
            'kode_booking' => $kodeBooking,
        ]);

        $scan = $this->buatScan($pemindai, self::WINNING_TILES);
        $scan->update([
            'id_pemenang' => (string) $pemenang->id,
            'sumber_kemenangan' => 'tarik_sendiri',
        ]);

        $poinAwalPemindai = (int) $pemindai->points;

        $this->withSession(['pengguna_id' => $pemindai->id])
            ->post(route('point.konfirmasi', $scan))
            ->assertRedirect(route('point'));

        $this->assertSame(MahjongScan::STATUS_MENUNGGU, $scan->refresh()->status);
        $this->assertSame(0, $pemenang->refresh()->points);

        $this->setujuiOlehAdmin($scan);

        $this->assertSame($scan->points, $pemenang->refresh()->points);
        $this->assertSame($poinAwalPemindai, $pemindai->refresh()->points);
        $this->assertDatabaseHas('ranks', [
            'kode_user' => $pemenang->kode_user,
            'point' => (string) $scan->points,
        ]);
        $this->assertDatabaseMissing('ranks', ['kode_user' => $pemindai->kode_user]);
    }

    public function test_konfirmasi_dengan_pembayaran_aktif_membagi_minus_ke_tiga_lawan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $meja = $this->buatMeja('BAYAR-SENDIRI');
        $this->buatAturanPembayaranAktif('AM-BAYAR-SENDIRI');

        $scan = $this->buatScan($meja['pemindai'], self::WINNING_TILES);
        $scan->update([
            'id_pemenang' => (string) $meja['pemenang']->id,
            'sumber_kemenangan' => 'tarik_sendiri',
        ]);

        $this->withSession(['pengguna_id' => $meja['pemindai']->id])
            ->post(route('point.konfirmasi', $scan))
            ->assertRedirect(route('point'));

        $this->assertSame(MahjongScan::STATUS_MENUNGGU, $scan->refresh()->status);
        $this->assertSame(0, $meja['pemenang']->refresh()->points);

        $this->setujuiOlehAdmin($scan);

        $this->assertStringContainsString('Point berhasil dibagikan', (string) session('success'));
        $this->assertSame(18, $meja['pemenang']->refresh()->points);

        foreach ([$meja['pemindai'], $meja['lawan_satu'], $meja['lawan_dua']] as $lawan) {
            $this->assertSame(-6, $lawan->refresh()->points);
            $this->assertDatabaseHas('ranks', [
                'kode_user' => $lawan->kode_user,
                'point' => '-6',
            ]);
        }

        $this->assertDatabaseHas('ranks', [
            'kode_user' => $meja['pemenang']->kode_user,
            'point' => '18',
        ]);
    }

    public function test_konfirmasi_dengan_pembayaran_aktif_pembuang_membayar_dua_kali(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $meja = $this->buatMeja('BAYAR-BUANGAN');
        $this->buatAturanPembayaranAktif('AM-BAYAR-BUANGAN');

        $scan = $this->buatScan($meja['pemindai'], self::WINNING_TILES);
        $scan->update([
            'id_pemenang' => (string) $meja['pemenang']->id,
            'sumber_kemenangan' => 'makan_buangan',
            'id_pembuang' => (string) $meja['lawan_satu']->id,
        ]);

        $this->withSession(['pengguna_id' => $meja['pemindai']->id])
            ->post(route('point.konfirmasi', $scan))
            ->assertRedirect(route('point'));

        $this->assertSame(MahjongScan::STATUS_MENUNGGU, $scan->refresh()->status);

        $this->setujuiOlehAdmin($scan);

        $this->assertSame(24, $meja['pemenang']->refresh()->points);
        $this->assertSame(-12, $meja['lawan_satu']->refresh()->points);
        $this->assertSame(-6, $meja['pemindai']->refresh()->points);
        $this->assertSame(-6, $meja['lawan_dua']->refresh()->points);
        $this->assertDatabaseHas('ranks', [
            'kode_user' => $meja['lawan_satu']->kode_user,
            'point' => '-12',
        ]);
        $this->assertDatabaseHas('ranks', [
            'kode_user' => $meja['pemenang']->kode_user,
            'point' => '24',
        ]);
    }

    public function test_aturan_pembayaran_nonaktif_tidak_mengubah_perilaku_lama(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $meja = $this->buatMeja('BAYAR-NONAKTIF');
        $this->buatAturanPembayaranAktif('AM-BAYAR-NONAKTIF', ['is_active' => false]);

        $scan = $this->buatScan($meja['pemindai'], self::WINNING_TILES);
        $scan->update(['id_pemenang' => (string) $meja['pemenang']->id]);

        $this->withSession(['pengguna_id' => $meja['pemindai']->id])
            ->post(route('point.konfirmasi', $scan))
            ->assertRedirect(route('point'));

        $this->assertSame(MahjongScan::STATUS_MENUNGGU, $scan->refresh()->status);

        $this->setujuiOlehAdmin($scan);

        $this->assertStringContainsString('Point berhasil ditambahkan', (string) session('success'));
        $this->assertSame(6, $meja['pemenang']->refresh()->points);
        $this->assertSame(0, $meja['pemindai']->refresh()->points);
        $this->assertSame(0, $meja['lawan_satu']->refresh()->points);
        $this->assertSame(0, $meja['lawan_dua']->refresh()->points);
        $this->assertSame(1, Rank::query()->count());
    }

    public function test_konfirmasi_menolak_pembuang_yang_sudah_keluar_dari_meja(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $meja = $this->buatMeja('BAYAR-TOLAK');
        $pembuangLuarMeja = $this->buatPengguna('PG-BAYAR-LUAR', 'bayar-luar@example.com');
        $this->buatAturanPembayaranAktif('AM-BAYAR-TOLAK');

        $scan = $this->buatScan($meja['pemindai'], self::WINNING_TILES);
        $scan->update([
            'id_pemenang' => (string) $meja['pemenang']->id,
            'sumber_kemenangan' => 'makan_buangan',
            'id_pembuang' => (string) $pembuangLuarMeja->id,
        ]);

        $this->withSession(['pengguna_id' => $meja['pemindai']->id])
            ->post(route('point.konfirmasi', $scan));

        $this->setujuiOlehAdmin($scan)
            ->assertSessionHas('error', 'Pemain yang membuang tidak lagi terdaftar di meja ini. Point belum dibagikan.');

        $this->assertSame(MahjongScan::STATUS_MENUNGGU, $scan->refresh()->status);
        $this->assertSame(0, Rank::query()->count());
        foreach ([$meja['pemenang'], $meja['pemindai'], $meja['lawan_satu'], $meja['lawan_dua']] as $anggota) {
            $this->assertSame(0, $anggota->refresh()->points);
        }
    }

    public function test_konfirmasi_menolak_pembuang_yang_sama_dengan_pemenang(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $meja = $this->buatMeja('BAYAR-SAMA');
        $this->buatAturanPembayaranAktif('AM-BAYAR-SAMA');

        $scan = $this->buatScan($meja['pemindai'], self::WINNING_TILES);
        $scan->update([
            'id_pemenang' => (string) $meja['pemenang']->id,
            'sumber_kemenangan' => 'makan_buangan',
            'id_pembuang' => (string) $meja['pemenang']->id,
        ]);

        $this->withSession(['pengguna_id' => $meja['pemindai']->id])
            ->post(route('point.konfirmasi', $scan));

        $this->setujuiOlehAdmin($scan)
            ->assertSessionHas('error', 'Pemain yang membuang tidak boleh sama dengan pemenang. Point belum dibagikan.');

        $this->assertSame(MahjongScan::STATUS_MENUNGGU, $scan->refresh()->status);
        $this->assertSame(0, $meja['pemenang']->refresh()->points);
        $this->assertSame(0, Rank::query()->count());
    }

    public function test_pemenang_melihat_scan_yang_dikonfirmasi_pemindai_di_riwayat(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pemindai = $this->buatPengguna('PG-PEMINDAI-RIWAYAT', 'pemindai-riwayat@example.com');
        $pemenang = $this->buatPengguna('PG-PEMENANG-RIWAYAT', 'pemenang-riwayat@example.com');
        $kodeBooking = $this->kodeBookingUntuk($pemindai);

        TemanBermain::query()->create([
            'id_pengguna' => (string) $pemindai->id,
            'id_teman' => (string) $pemenang->id,
            'kode_user' => $pemenang->kode_user,
            'kode_booking' => $kodeBooking,
        ]);

        $scan = $this->buatScan($pemindai, self::WINNING_TILES);
        $scan->update([
            'id_pemenang' => (string) $pemenang->id,
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);

        $this->withSession(['pengguna_id' => $pemenang->id])
            ->get(route('point'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Point')
                ->has('riwayat', 1)
                ->where('riwayat.0.id', $scan->id)
            );
    }

    public function test_konfirmasi_menolak_pemenang_yang_sudah_keluar_dari_meja(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pemindai = $this->buatPengguna('PG-PEMINDAI-TOLAK', 'pemindai-tolak@example.com');
        $pemenang = $this->buatPengguna('PG-PEMENANG-TOLAK', 'pemenang-tolak@example.com');
        $kodeBooking = $this->kodeBookingUntuk($pemindai);

        $relasi = TemanBermain::query()->create([
            'id_pengguna' => (string) $pemindai->id,
            'id_teman' => (string) $pemenang->id,
            'kode_user' => $pemenang->kode_user,
            'kode_booking' => $kodeBooking,
        ]);

        $scan = $this->buatScan($pemindai, self::WINNING_TILES);
        $scan->update(['id_pemenang' => (string) $pemenang->id]);
        $relasi->delete();

        $this->withSession(['pengguna_id' => $pemindai->id])
            ->post(route('point.konfirmasi', $scan))
            ->assertSessionHas('error', 'Pemenang tidak lagi terdaftar di meja ini. Point belum ditambahkan.');

        $this->assertSame('pending', $scan->refresh()->status);
        $this->assertSame(0, $pemenang->refresh()->points);
        $this->assertSame(0, Rank::query()->count());
    }

    public function test_scan_wajib_berupa_gambar(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), ['image' => 'bukan-file'])
            ->assertSessionHasErrors('image');

        $this->assertSame(0, MahjongScan::query()->count());
    }

    public function test_scan_foto_lebih_besar_dari_5mb_tetap_diterima(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config([
            'services.openai.key' => null,
            'services.gemini.key' => null,
        ]);

        Http::preventStrayRequests();

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg')->size(6144),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
            ])
            ->assertRedirect(route('point.hasil'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, MahjongScan::query()->count());
    }

    public function test_scan_wajib_pilih_posisi_duduk(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
            ])
            ->assertSessionHasErrors('seat_wind');

        $this->assertSame(0, MahjongScan::query()->count());
    }

    public function test_scan_wajib_menyertakan_kode_booking(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'seat_wind' => 'z1',
            ])
            ->assertSessionHasErrors(['kode_booking' => 'Kode booking wajib diisi sebelum scan point.']);

        $this->assertSame(0, MahjongScan::query()->count());
    }

    public function test_konfirmasi_winning_hand_menambahkan_point(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, self::WINNING_TILES);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.konfirmasi', $scan))
            ->assertRedirect(route('point'));

        $this->assertSame(MahjongScan::STATUS_MENUNGGU, $scan->refresh()->status);
        $this->assertSame(0, $pengguna->refresh()->points);

        $this->setujuiOlehAdmin($scan);

        $scan->refresh();
        $pengguna->refresh();

        $this->assertSame('confirmed', $scan->status);
        $this->assertNotNull($scan->confirmed_at);
        $this->assertSame(6, $pengguna->points);
        $this->assertDatabaseHas('ranks', [
            'kode_user' => $pengguna->kode_user,
            'point' => '6',
        ]);
    }

    public function test_konfirmasi_kedua_kali_tidak_menambah_point_lagi(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, self::WINNING_TILES);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.konfirmasi', $scan));

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.konfirmasi', $scan))
            ->assertSessionHas('success');

        $this->assertSame(0, $pengguna->refresh()->points);

        $this->setujuiOlehAdmin($scan);
        $this->assertSame(6, $pengguna->refresh()->points);

        $this->setujuiOlehAdmin($scan)->assertSessionHas('error');
        $this->assertSame(6, $pengguna->refresh()->points);
    }

    public function test_susunan_bukan_winning_tidak_bisa_dikonfirmasi(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, ['w1', 'w3', 'w5', 't2']);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.konfirmasi', $scan))
            ->assertSessionHas('error');

        $this->assertSame('pending', $scan->refresh()->status);
        $this->assertSame(0, $pengguna->refresh()->points);
    }

    public function test_pengguna_lain_tidak_bisa_mengonfirmasi_scan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pemilik = $this->buatPengguna();
        $penggunaLain = $this->buatPengguna('PG-POINT02', 'lain@example.com');
        $scan = $this->buatScan($pemilik, self::WINNING_TILES);

        $this->withSession(['pengguna_id' => $penggunaLain->id])
            ->post(route('point.konfirmasi', $scan))
            ->assertNotFound();

        $this->assertSame(0, $pemilik->refresh()->points);
    }

    public function test_label_deteksi_dinormalisasi_ke_kode_internal(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $service = app(MahjongCombinationService::class);

        $this->assertSame('w1', $service->normalisasiKode('1m'));
        $this->assertSame('t2', $service->normalisasiKode('2p'));
        $this->assertSame('b3', $service->normalisasiKode('3s'));
        $this->assertSame('w4', $service->normalisasiKode('4man'));
        $this->assertSame('t5', $service->normalisasiKode('pin5'));
        $this->assertSame('b6', $service->normalisasiKode('6-bamboo'));
        $this->assertSame('z5', $service->normalisasiKode('Red Dragon'));
        $this->assertSame('z7', $service->normalisasiKode('nagaputih'));
        $this->assertSame('f1', $service->normalisasiKode('spring'));
        $this->assertSame('f5', $service->normalisasiKode('bungaplum'));
        $this->assertNull($service->normalisasiKode('bukan-ubin'));
    }

    public function test_scan_memakai_hasil_deteksi_ai_untuk_winning_hand(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Aturanmahjong::query()
            ->where('kode', 'AM001')
            ->update(['sistem_penilaian' => MahjongCombinationService::MODE_CHICKEN]);

        Storage::fake('public');
        $this->fakeCloudinary();
        config([
            'services.openai.key' => 'test-key',
            'services.openai.base_url' => 'https://api.openai.test/v1',
            'services.gemini.key' => null,
        ]);

        Http::fake([
            'api.openai.test/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode(['tiles' => self::WINNING_TILES]),
                    ],
                ]],
            ]),
        ]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
            ])
            ->assertRedirect(route('point.hasil'));

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertTrue($scan->is_winning_hand);
        $this->assertSame(
            app(MahjongCombinationService::class)->analisa(self::WINNING_TILES)['tiles'],
            $scan->tiles,
        );
        $this->assertSame(6, $scan->points);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.openai.test/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer test-key')
                && ($request['model'] ?? null) === config('services.mahjong_ai.model');
        });
    }

    public function test_scan_tetap_berjalan_saat_openai_belum_dikonfigurasi(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config([
            'services.openai.key' => null,
            'services.gemini.key' => null,
            'services.mahjong_ai.model' => 'gpt-4o-mini',
        ]);

        Http::preventStrayRequests();

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
            ])
            ->assertRedirect(route('point.hasil'))
            ->assertSessionHas('success');

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertFalse($scan->is_winning_hand);
        $this->assertSame([], $scan->tiles);
        $this->assertStringContainsString('belum dikonfigurasi', (string) session('success'));
    }

    public function test_scan_memakai_gemini_saat_api_key_tersedia(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Aturanmahjong::query()
            ->where('kode', 'AM001')
            ->update(['sistem_penilaian' => MahjongCombinationService::MODE_CHICKEN]);

        Storage::fake('public');
        $this->fakeCloudinary();
        config([
            'services.gemini.key' => 'gemini-test-key',
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
            'services.gemini.model' => 'gemini-test-model',
            'services.gemini.max_output_tokens' => 8192,
            'services.gemini.media_resolution' => 'high',
            'services.gemini.thinking_level' => 'low',
            'services.openai.key' => null,
        ]);

        Http::fake([
            'gemini.test/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode(['tiles' => self::WINNING_TILES]),
                        ]],
                    ],
                ]],
            ]),
        ]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
            ])
            ->assertRedirect(route('point.hasil'));

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertTrue($scan->is_winning_hand);
        $this->assertSame(6, $scan->points);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://gemini.test/v1beta/models/gemini-test-model:generateContent'
                && $request->hasHeader('x-goog-api-key', 'gemini-test-key')
                /*
                 * Gemini 3.x memakai sebagian besar token untuk "thinking".
                 * Batas kecil membuat JSON terpotong sehingga kartu kosong,
                 * jadi pastikan anggaran output tetap besar.
                 */
                && ($request['generationConfig']['maxOutputTokens'] ?? 0) >= 4096
                && ($request['generationConfig']['mediaResolution'] ?? null) === 'MEDIA_RESOLUTION_HIGH'
                && ($request['generationConfig']['thinkingConfig']['thinkingLevel'] ?? null) === 'low'
                && isset($request['contents'][0]['parts'][1]['inline_data']['data']);
        });
    }

    public function test_balasan_gemini_yang_terpotong_tidak_menghasilkan_kartu_palsu(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config([
            'services.gemini.key' => 'gemini-test-key',
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
            'services.gemini.model' => 'gemini-test-model',
            'services.openai.key' => null,
        ]);

        Http::fake([
            'gemini.test/*' => Http::response([
                'candidates' => [[
                    'finishReason' => 'MAX_TOKENS',
                    'content' => [
                        'parts' => [
                            ['text' => '{"tiles":["'],
                        ],
                    ],
                ]],
            ]),
        ]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
            ])
            ->assertRedirect(route('point.hasil'));

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertSame([], $scan->tiles);
        $this->assertFalse($scan->is_winning_hand);
        $this->assertSame(0, $scan->points);
        $this->assertStringContainsString('tidak dapat dibaca', (string) session('success'));
    }

    public function test_scan_berpindah_ke_model_cadangan_saat_model_utama_kena_limit(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Aturanmahjong::query()
            ->where('kode', 'AM001')
            ->update(['sistem_penilaian' => MahjongCombinationService::MODE_CHICKEN]);

        Storage::fake('public');
        $this->fakeCloudinary();
        config([
            'services.gemini.key' => 'gemini-test-key',
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
            'services.gemini.model' => 'gemini-utama',
            'services.gemini.fallback_models' => ['gemini-cadangan'],
            'services.openai.key' => null,
        ]);

        Http::fake([
            'gemini.test/v1beta/models/gemini-utama:generateContent' => Http::response([
                'error' => [
                    'code' => 429,
                    'status' => 'RESOURCE_EXHAUSTED',
                    'message' => 'Quota exceeded.',
                ],
            ], 429),
            'gemini.test/v1beta/models/gemini-cadangan:generateContent' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode(['tiles' => self::WINNING_TILES]),
                        ]],
                    ],
                ]],
            ]),
        ]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
            ])
            ->assertRedirect(route('point.hasil'));

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertTrue($scan->is_winning_hand);
        $this->assertSame(6, $scan->points);

        Http::assertSent(fn ($request): bool => $request->url() === 'https://gemini.test/v1beta/models/gemini-cadangan:generateContent');
    }

    public function test_pesan_kuota_muncul_saat_semua_model_kena_limit(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config([
            'services.gemini.key' => 'gemini-test-key',
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
            'services.gemini.model' => 'gemini-utama',
            'services.gemini.fallback_models' => ['gemini-cadangan'],
            'services.openai.key' => null,
        ]);

        Http::fake([
            'gemini.test/*' => Http::response([
                'error' => [
                    'code' => 429,
                    'status' => 'RESOURCE_EXHAUSTED',
                    'message' => 'Quota exceeded.',
                    'details' => [[
                        '@type' => 'type.googleapis.com/google.rpc.RetryInfo',
                        'retryDelay' => '3600s',
                    ]],
                ],
            ], 429),
        ]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
            ])
            ->assertRedirect(route('point.hasil'));

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertSame([], $scan->tiles);
        $this->assertStringContainsString('Kuota gratis', (string) session('success'));
        $this->assertStringContainsString('60 menit', (string) session('success'));
    }

    /**
     * @return array{pemindai: Pengguna, pemenang: Pengguna, lawan_satu: Pengguna, lawan_dua: Pengguna}
     */
    private function buatMeja(string $prefix): array
    {
        $emailPrefix = strtolower($prefix);
        $pemindai = $this->buatPengguna($prefix.'-PEMINDAI', $emailPrefix.'-pemindai@example.com');
        $pemenang = $this->buatPengguna($prefix.'-PEMENANG', $emailPrefix.'-pemenang@example.com');
        $lawanSatu = $this->buatPengguna($prefix.'-LAWAN-1', $emailPrefix.'-lawan1@example.com');
        $lawanDua = $this->buatPengguna($prefix.'-LAWAN-2', $emailPrefix.'-lawan2@example.com');
        $kodeBooking = $this->kodeBookingUntuk($pemindai, 'BKG-'.$prefix);

        foreach ([$pemenang, $lawanSatu, $lawanDua] as $teman) {
            TemanBermain::query()->create([
                'id_pengguna' => (string) $pemindai->id,
                'id_teman' => (string) $teman->id,
                'kode_user' => $teman->kode_user,
                'kode_booking' => $kodeBooking,
            ]);
        }

        return [
            'pemindai' => $pemindai,
            'pemenang' => $pemenang,
            'lawan_satu' => $lawanSatu,
            'lawan_dua' => $lawanDua,
        ];
    }

    private function buatAturanPembayaranAktif(string $kode, array $data = []): Aturanpembayaran
    {
        $aturanMahjong = Aturanmahjong::create([
            'kode' => $kode,
            'nama_aturan' => 'Aturan pembayaran pengujian',
            'is_active' => true,
        ]);

        return Aturanpembayaran::query()->create([
            'id_aturanmahjong' => (string) $aturanMahjong->id,
            'nama' => 'Pembayaran standar',
            'pengali_nilai' => 1,
            'kali_tarik_sendiri' => 1,
            'tetap_tarik_sendiri' => 0,
            'kali_pembuang' => 2,
            'tetap_pembuang' => 0,
            'kali_lainnya' => 1,
            'tetap_lainnya' => 0,
            'is_active' => true,
            ...$data,
        ]);
    }

    private function tambahFaan258(): void
    {
        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $kategori = Kategorifaan::query()->where('nama', 'Combo Tangan')->firstOrFail();

        Faanhand::query()->firstOrCreate(
            [
                'id_aturanmahjong' => (string) $aturan->id,
                'inggris' => '258 Pair',
            ],
            [
                'id_kategorifaan' => (string) $kategori->id,
                'nama_faan' => 'Pasangan 2/5/8',
                'faan_asli' => '1',
                'faan' => '1',
            ],
        );
    }

    /**
     * @param  array<int, string>  $tiles
     */
    private function buatScan(Pengguna $pengguna, array $tiles, string $mode = MahjongCombinationService::MODE_CHICKEN): MahjongScan
    {
        $hasil = app(MahjongCombinationService::class)->analisa($tiles, $mode);

        return MahjongScan::create([
            'id_pengguna' => (string) $pengguna->id,
            'tiles' => $hasil['tiles'],
            'combinations' => $hasil['combinations'],
            'unmatched' => $hasil['unmatched'],
            'message' => $hasil['message'],
            'is_winning_hand' => $hasil['is_winning_hand'],
            'points' => $hasil['points'],
            'scoring_mode' => $hasil['scoring_mode'],
            'faan' => $hasil['faan'],
            'faan_details' => $hasil['faan_details'],
            'status' => 'pending',
        ]);
    }

    /**
     * Setujui klaim point lewat panel admin, seperti admin menekan tombol
     * "Setujui" pada halaman antrian poin.
     */
    private function setujuiOlehAdmin(MahjongScan $scan): TestResponse
    {
        $response = $this->withSession(['admin_id' => 1])
            ->from(route('admin.antrian-poin.index'))
            ->post(route('admin.antrian-poin.setujui', $scan));

        $response->assertRedirect(route('admin.antrian-poin.index'));

        return $response;
    }

    private function buatPengguna(string $kode = 'PG-POINT01', string $email = 'point@example.com'): Pengguna
    {
        return Pengguna::create([
            'kode_user' => $kode,
            'nama_depan' => 'Point',
            'nama_balakang' => 'Tester',
            'email' => $email,
            'nowa' => '081200000001',
            'password' => bcrypt('password'),
            'status' => 'aktif',
        ]);
    }

    private function kodeBookingUntuk(
        Pengguna $pengguna,
        string $kode = 'BKG-POINT-TEST',
        ?string $tanggal = null,
        ?string $jamMulai = null,
        ?string $jamSelesai = null,
    ): string {
        $sekarang = Carbon::now('Asia/Jakarta');

        Booking::create([
            'kode_booking' => $kode,
            'id_pengguna' => (string) $pengguna->id,
            'id_meja' => '1',
            'jam_mulai' => $jamMulai ?? $sekarang->copy()->subHour()->format('H:i'),
            'jam_selesai' => $jamSelesai ?? $sekarang->format('H:i'),
            'tgl_main' => $tanggal ?? $sekarang->toDateString(),
            'tgl_booking' => now()->toDateString(),
            'sistem_pembayaran' => 'transfer',
            'harga' => '50000',
            'total_harga' => '50000',
            'bukti_pembayaran' => '',
            'status_booking' => '100',
            'status_pembayaran' => 'lunas',
            'status_hapus' => '0',
        ]);

        return $kode;
    }

    public function test_cek_booking_menolak_kode_yang_tidak_dikenal(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->postJson(route('point.cek-booking'), ['kode_booking' => 'BKG-TIDAK-ADA'])
            ->assertStatus(422)
            ->assertJson(['valid' => false]);

        $this->assertSame(0, MahjongScan::query()->count());
    }

    public function test_cek_booking_menerima_kode_milik_pengguna_lain(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $penggunaLain = $this->buatPengguna('PG-POINT02', 'point2@example.com');
        $kode = $this->kodeBookingUntuk($penggunaLain);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->postJson(route('point.cek-booking'), ['kode_booking' => $kode])
            ->assertOk()
            ->assertJson(['valid' => true]);
    }

    public function test_pengguna_lain_bisa_scan_memakai_kode_booking_teman_satu_meja(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        config(['services.openai.key' => null, 'services.gemini.key' => null]);

        $pengguna = $this->buatPengguna();
        $penggunaLain = $this->buatPengguna('PG-POINT02', 'point2@example.com');
        $kode = $this->kodeBookingUntuk($penggunaLain);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'kode_booking' => $kode,
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'seat_wind' => 'z1',
            ])
            ->assertRedirect(route('point.hasil'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, MahjongScan::query()->count());
        $this->assertSame(
            (string) $pengguna->id,
            (string) MahjongScan::query()->firstOrFail()->id_pengguna,
        );
    }

    public function test_cek_booking_menerima_scan_sampai_tiga_puluh_menit_setelah_jam_selesai(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $kode = $this->kodeBookingUntuk($pengguna, 'BKG-POINT-TEST', '2026-11-20', '09:00', '10:00');

        $this->travelTo(Carbon::parse('2026-11-20 10:30:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->postJson(route('point.cek-booking'), ['kode_booking' => $kode])
            ->assertOk()
            ->assertJson(['valid' => true]);
    }

    public function test_cek_booking_menolak_scan_lewat_tiga_puluh_menit_setelah_jam_selesai(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $kode = $this->kodeBookingUntuk($pengguna, 'BKG-POINT-TEST', '2026-11-20', '09:00', '10:00');

        $this->travelTo(Carbon::parse('2026-11-20 10:31:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->postJson(route('point.cek-booking'), ['kode_booking' => $kode])
            ->assertStatus(422)
            ->assertJson(['valid' => false]);
    }

    public function test_cek_booking_menolak_scan_sebelum_jam_main_dimulai(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $kode = $this->kodeBookingUntuk($pengguna, 'BKG-POINT-TEST', '2026-11-20', '18:00', '19:00');
        $this->kodeBookingUntuk($pengguna, $kode, '2026-11-20', '19:00', '20:00');

        $this->travelTo(Carbon::parse('2026-11-20 17:00:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->postJson(route('point.cek-booking'), ['kode_booking' => $kode])
            ->assertStatus(422)
            ->assertJson([
                'valid' => false,
                'message' => 'Scan point baru bisa dilakukan mulai jam 18:00 WIB sesuai jadwal booking.',
            ]);
    }

    public function test_cek_booking_menerima_scan_tepat_saat_jam_main_dimulai(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $kode = $this->kodeBookingUntuk($pengguna, 'BKG-POINT-TEST', '2026-11-20', '18:00', '19:00');
        $this->kodeBookingUntuk($pengguna, $kode, '2026-11-20', '19:00', '20:00');

        $this->travelTo(Carbon::parse('2026-11-20 18:00:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->postJson(route('point.cek-booking'), ['kode_booking' => $kode])
            ->assertOk()
            ->assertJson(['valid' => true]);
    }

    public function test_cek_booking_menerima_kode_beberapa_sesi_pada_sesi_kedua(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $kode = $this->kodeBookingUntuk($pengguna, 'BKG-POINT-TEST', '2026-11-20', '18:00', '19:00');
        $this->kodeBookingUntuk($pengguna, $kode, '2026-11-20', '19:00', '20:00');

        $this->travelTo(Carbon::parse('2026-11-20 19:05:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->postJson(route('point.cek-booking'), ['kode_booking' => $kode])
            ->assertOk()
            ->assertJson(['valid' => true]);
    }

    public function test_cek_booking_beberapa_sesi_memakai_jam_selesai_paling_akhir(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        // Sesi kedua disimpan lebih dulu untuk memastikan urutan id tidak
        // menentukan batas waktu scan.
        $kode = $this->kodeBookingUntuk($pengguna, 'BKG-POINT-TEST', '2026-11-20', '19:00', '20:00');
        $this->kodeBookingUntuk($pengguna, $kode, '2026-11-20', '18:00', '19:00');

        $this->travelTo(Carbon::parse('2026-11-20 19:45:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->postJson(route('point.cek-booking'), ['kode_booking' => $kode])
            ->assertOk()
            ->assertJson(['valid' => true]);
    }

    public function test_cek_booking_beberapa_sesi_tetap_berakhir_tiga_puluh_menit_setelah_sesi_terakhir(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $kode = $this->kodeBookingUntuk($pengguna, 'BKG-POINT-TEST', '2026-11-20', '18:00', '19:00');
        $this->kodeBookingUntuk($pengguna, $kode, '2026-11-20', '19:00', '20:00');

        $this->travelTo(Carbon::parse('2026-11-20 20:31:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->postJson(route('point.cek-booking'), ['kode_booking' => $kode])
            ->assertStatus(422)
            ->assertJson(['valid' => false]);
    }

    public function test_cek_booking_menolak_kode_dari_hari_sebelumnya(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $kode = $this->kodeBookingUntuk($pengguna, 'BKG-POINT-TEST', '2026-11-19', '09:00', '10:00');

        $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->postJson(route('point.cek-booking'), ['kode_booking' => $kode])
            ->assertStatus(422)
            ->assertJson(['valid' => false]);
    }

    public function test_cek_booking_menolak_scan_sebelum_hari_booking(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $kode = $this->kodeBookingUntuk($pengguna, 'BKG-POINT-TEST', '2026-11-26', '14:00', '15:00');

        // Hari Rabu, booking baru hari Kamis.
        $this->travelTo(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->postJson(route('point.cek-booking'), ['kode_booking' => $kode])
            ->assertStatus(422)
            ->assertJson(['valid' => false]);
    }

    public function test_scan_menolak_kode_booking_yang_sudah_lewat(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Storage::fake('public');
        $this->fakeCloudinary();
        $pengguna = $this->buatPengguna();
        $kode = $this->kodeBookingUntuk($pengguna, 'BKG-POINT-TEST', '2026-11-18', '09:00', '10:00');

        $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'kode_booking' => $kode,
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'seat_wind' => 'z1',
            ])
            ->assertSessionHasErrors('kode_booking');

        $this->assertSame(0, MahjongScan::query()->count());
    }

    public function test_service_memakai_nilai_faan_hand_dari_admin(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('inggris', 'All chow')
            ->update(['faan' => 5]);

        $hasil = app(MahjongCombinationService::class)->analisa(self::WINNING_TILES);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(18, $hasil['points']);
    }

    public function test_service_memakai_kombinasi_kartu_custom_dari_admin(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $kategori = Kategorifaan::query()->where('nama', 'Combo Tangan')->firstOrFail();
        Faanhand::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'id_kategorifaan' => (string) $kategori->id,
            'nama_faan' => 'Combo Tiga Chow Timur',
            'inggris' => 'Custom Combo',
            'pola_kartu' => 'pair:t1,pung:z1,chow:w7,chow:w4,chow:w1',
            'faan_asli' => '6',
            'faan' => '6',
        ]);

        $tiles = [
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9',
            'z1', 'z1', 'z1', 't1', 't1',
        ];
        $hasil = app(MahjongCombinationService::class)->analisa($tiles, MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(6, $hasil['faan']);
        $this->assertSame(6, $hasil['points']);
        $this->assertContains(
            ['label' => 'Combo Tiga Chow Timur', 'faan' => 6],
            $hasil['faan_details'],
        );
    }

    public function test_kombinasi_custom_tidak_cocok_bila_kode_ubin_beda(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $kategori = Kategorifaan::query()->where('nama', 'Combo Tangan')->firstOrFail();
        Faanhand::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'id_kategorifaan' => (string) $kategori->id,
            'nama_faan' => 'Combo Bambu',
            'inggris' => 'Wrong Combo',
            'pola_kartu' => 'chow:b1,pung:z1,chow:w4,chow:w7,pair:t1',
            'faan_asli' => '6',
            'faan' => '6',
        ]);

        $tiles = [
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9',
            'z1', 'z1', 'z1', 't1', 't1',
        ];
        $hasil = app(MahjongCombinationService::class)->analisa($tiles, MahjongCombinationService::MODE_HK);

        $this->assertFalse($hasil['is_winning_hand']);
        $this->assertSame(0, $hasil['faan']);
        $this->assertSame([], $hasil['faan_details']);
    }

    public function test_kombinasi_custom_limit_hand_menggantikan_faan_biasa(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $kategori = Kategorifaan::query()->where('nama', 'Limit hand')->firstOrFail();
        Faanhand::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'id_kategorifaan' => (string) $kategori->id,
            'nama_faan' => 'Empat Chow Sempurna',
            'inggris' => 'Custom Limit Combo',
            'pola_kartu' => 'chow:w1,chow:w4,chow:w7,chow:t2,pair:t9',
            'faan_asli' => '13',
            'faan' => '13',
        ]);

        $tiles = [
            'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9',
            't2', 't3', 't4', 't9', 't9',
        ];
        $hasil = app(MahjongCombinationService::class)->analisa($tiles, MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(13, $hasil['faan']);
        $this->assertSame([
            ['label' => 'Empat Chow Sempurna', 'faan' => 13],
        ], $hasil['faan_details']);
    }

    public function test_service_memakai_syarat_combo_dari_admin(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $kategori = Kategorifaan::query()->where('nama', 'Combo Tangan')->firstOrFail();
        Faanhand::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'id_kategorifaan' => (string) $kategori->id,
            'nama_faan' => 'Satu Suit Tertutup',
            'inggris' => 'Concealed Flush Combo',
            'syarat' => [
                ['grup' => 'ubin', 'kunci' => 'satu_jenis', 'opsi' => ['suit' => 'w']],
                ['grup' => 'menang', 'kunci' => 'tertutup', 'opsi' => []],
            ],
            'faan_asli' => '8',
            'faan' => '8',
        ]);

        $tiles = [
            'w1', 'w1', 'w1', 'w2', 'w2', 'w2', 'w3', 'w3', 'w3', 'w4', 'w4', 'w4', 'w5', 'w5',
        ];

        $hasil = app(MahjongCombinationService::class)->analisa(
            $tiles,
            MahjongCombinationService::MODE_HK,
            ['concealed' => true],
        );

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertContains(
            ['label' => 'Satu Suit Tertutup', 'faan' => 8],
            $hasil['faan_details'],
        );

        $hasilTerbuka = app(MahjongCombinationService::class)->analisa(
            $tiles,
            MahjongCombinationService::MODE_HK,
            ['concealed' => false],
        );

        $this->assertNotContains(
            ['label' => 'Satu Suit Tertutup', 'faan' => 8],
            $hasilTerbuka['faan_details'],
        );
    }

    public function test_service_memakai_minimal_dan_batas_faan_dari_admin(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $dasar = Aturandasarfaan::query()->where('id_aturanmahjong', (string) $aturan->id);

        $dasar->update(['minimal_faan' => '2', 'batas_faan' => '3']);

        $tiles = [
            'w1', 'w1', 'w3', 'w3', 't2', 't2', 't7', 't7', 'b4', 'b4', 'b9', 'b9', 'z5', 'z5',
        ];
        $hasil = app(MahjongCombinationService::class)->analisa($tiles, MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(3, $hasil['faan']);
        $this->assertSame(3, $hasil['points']);

        $dasar->update(['minimal_faan' => '5', 'batas_faan' => '13']);

        $hasil = app(MahjongCombinationService::class)->analisa($tiles, MahjongCombinationService::MODE_HK);

        $this->assertFalse($hasil['is_winning_hand']);
        $this->assertSame(4, $hasil['faan']);
        $this->assertStringContainsString('minimal 5 faan', $hasil['message']);
    }

    public function test_service_tanpa_aturan_aktif_menolak_perhitungan(): void
    {
        $hasil = app(MahjongCombinationService::class)->analisa(self::WINNING_TILES);

        $this->assertFalse($hasil['is_winning_hand']);
        $this->assertSame(0, $hasil['points']);
        $this->assertSame(
            'Aturan point belum dikonfigurasi. Aktifkan satu aturan mahjong dan lengkapi aturan dasar faan serta faan hand di admin.',
            $hasil['message'],
        );
    }

    public function test_halaman_point_menandai_aturan_point_belum_tersedia(): void
    {
        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Point')
                ->where('aturanPoint.tersedia', false)
                ->where('hkMinFaan', 0)
                ->where('hkMaxFaan', 0)
            );
    }

    public function test_halaman_point_mengirim_mode_hk_dari_aturan_aktif(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Point')
                ->where('aturanPoint.tersedia', true)
                ->where('aturanPoint.mode', MahjongCombinationService::MODE_HK)
            );
    }

    public function test_halaman_point_mengirim_mode_chicken_dari_aturan_aktif(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Aturanmahjong::query()
            ->where('kode', 'AM001')
            ->update(['sistem_penilaian' => MahjongCombinationService::MODE_CHICKEN]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Point')
                ->where('aturanPoint.tersedia', true)
                ->where('aturanPoint.mode', MahjongCombinationService::MODE_CHICKEN)
            );
    }

    public function test_halaman_hasil_mengirim_kondisi_tangan_dari_aturan_aktif(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $this->buatScan($pengguna, self::WINNING_TILES);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/HasilPoint')
                ->has('kondisiTangan', 12)
                ->where('kondisiTangan.0.key', 'selfDraw')
                ->where('kondisiTangan.0.label', 'Tarik Sendiri')
                ->where('kondisiTangan.0.faan', 1)
                ->where('kondisiTangan.2.key', 'threeConcealedPungs')
                ->where('kondisiTangan.2.faan', 6)
                ->where('kondisiTangan.10.key', 'earthly')
                ->where('kondisiTangan.10.label', 'Menang di giliran pertama')
                ->where('kondisiTangan.10.faan', 13)
                ->where('kondisiTangan.11.key', 'blessing')
                ->where('kondisiTangan.11.label', 'Menang buangan putaran pertama')
                ->where('kondisiTangan.11.faan', 10)
            );
    }

    public function test_halaman_hasil_menyembunyikan_kondisi_yang_tidak_aktif_atau_bernilai_nol(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Faanhand::query()
            ->whereIn('kode', [
                'last tile',
                'robbing the kong',
                'win on kong replacement',
                'win on double kong',
                'win on bonus replacement',
                'heavenly hand',
            ])
            ->update(['is_active' => false]);

        Faanhand::query()
            ->where('kode', 'earthly hand')
            ->update(['faan' => '0']);

        Faanhand::query()
            ->whereIn('kode', ['Blessing Of Man', 'blessing of man'])
            ->update(['faan' => '0']);

        $pengguna = $this->buatPengguna();
        $this->buatScan($pengguna, self::WINNING_TILES);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/HasilPoint')
                ->has('kondisiTangan', 4)
                ->where('kondisiTangan.0.key', 'selfDraw')
                ->where('kondisiTangan.1.key', 'concealed')
                ->where('kondisiTangan.2.key', 'threeConcealedPungs')
                ->where('kondisiTangan.3.key', 'noFlowers')
            );
    }

    public function test_kondisi_tangan_tetap_dikenali_walau_kode_baris_berbeda_ejaan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Faanhand::query()
            ->where('kode', 'last tile')
            ->update([
                'kode' => 'Moon Under The Sea',
                'inggris' => 'Moon Under The Sea',
                'nama_faan' => 'Ubin terakhir dinding',
                'faan' => '1',
            ]);

        $pengguna = $this->buatPengguna();
        $this->buatScan($pengguna, self::WINNING_TILES);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/HasilPoint')
                ->where('faanValues.lastTile', 1)
                ->has('kondisiTangan', 12)
                ->where('kondisiTangan.4.key', 'lastTile')
                ->where('kondisiTangan.4.label', 'Ubin terakhir dinding')
            );
    }

    public function test_halaman_point_mengirim_ubin_kemenangan_ke_ui(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, self::WINNING_TILES);
        $scan->update(['winning_tile' => 't9']);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Point')
                ->where('pendingScan.id', $scan->id)
                ->where('pendingScan.winning_tile', 't9')
            );
    }

    public function test_scan_tanpa_aturan_aktif_ditolak_sebelum_menyimpan_scan(): void
    {
        Storage::fake('public');
        $this->fakeCloudinary();
        config(['services.openai.key' => null, 'services.gemini.key' => null]);
        Http::preventStrayRequests();

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => $this->kodeBookingUntuk($pengguna),
                'seat_wind' => 'z1',
            ])
            ->assertSessionHas(
                'error',
                'Aturan point belum dikonfigurasi. Aktifkan satu aturan mahjong dan lengkapi aturan dasar faan serta faan hand di admin.',
            );

        $this->assertSame(0, MahjongScan::query()->count());
    }

    public function test_halaman_hasil_menampilkan_faan_scan_pending(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, self::WINNING_TILES, MahjongCombinationService::MODE_HK);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/HasilPoint')
                ->where('scan.id', $scan->id)
                ->where('scan.faan', $scan->faan)
                ->where('aturanPoint.mode', MahjongCombinationService::MODE_HK)
                ->where('pembayaranPoint', null)
            );
    }

    public function test_halaman_hasil_menampilkan_ringkasan_aturan_pembayaran_aktif(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturanMahjong = Aturanmahjong::query()->where('is_active', true)->firstOrFail();
        Aturanpembayaran::query()->create([
            'id_aturanmahjong' => (string) $aturanMahjong->id,
            'nama' => 'HK pembuang dua kali',
            'kode' => 'hk-bayar-2x',
            'pengali_nilai' => 2,
            'kali_tarik_sendiri' => 1,
            'tetap_tarik_sendiri' => 3,
            'kali_pembuang' => 2,
            'tetap_pembuang' => 0,
            'kali_lainnya' => 1,
            'tetap_lainnya' => 0,
            'is_active' => true,
        ]);

        $pengguna = $this->buatPengguna();
        $this->buatScan($pengguna, self::WINNING_TILES, MahjongCombinationService::MODE_HK);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/HasilPoint')
                ->where('pembayaranPoint.nama', 'HK pembuang dua kali')
                ->where('pembayaranPoint.nilai', 'Point hasil scan')
                ->where('pembayaranPoint.tarikSendiri', '1× nilai + 3')
                ->where('pembayaranPoint.pembuang', '2× nilai')
                ->where('pembayaranPoint.lainnya', '1× nilai')
            );
    }

    public function test_halaman_hasil_redirects_ke_point_tanpa_scan_pending(): void
    {
        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertRedirect(route('point'))
            ->assertSessionHas('error', 'Belum ada susunan mahjong yang menunggu diperiksa.');
    }

    public function test_halaman_hasil_tidak_menampilkan_scan_pengguna_lain(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pemilik = $this->buatPengguna();
        $penggunaLain = $this->buatPengguna('PG-LAIN-HASIL', 'lain-hasil@example.com');
        $this->buatScan($pemilik, self::WINNING_TILES);

        $this->withSession(['pengguna_id' => $penggunaLain->id])
            ->get(route('point.hasil'))
            ->assertRedirect(route('point'))
            ->assertSessionHas('error', 'Belum ada susunan mahjong yang menunggu diperiksa.');
    }

    public function test_pb_orama_menjumlahkan_point_dari_kondisi_tanpa_faan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturan->update(['sistem_penilaian' => 'pb_orama']);
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_point' => 0,
                'maksimal_point' => null,
            ]);

        $hasilHk = app(MahjongCombinationService::class)->analisa(
            self::PB_TILES,
            MahjongCombinationService::MODE_HK,
        );
        $hasil = app(MahjongCombinationService::class)->analisa(
            self::PB_TILES,
            MahjongCombinationService::MODE_PB_ORAMA,
        );

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(MahjongCombinationService::MODE_PB_ORAMA, $hasil['scoring_mode']);
        $this->assertSame(10, $hasilHk['faan']);

        // ORAMA menjumlahkan poin dari kombinasi ORAMA, bukan menyalin faan HK.
        $this->assertSame(
            array_sum(array_column($hasil['faan_details'], 'faan')),
            $hasil['faan'],
        );
        $this->assertSame(
            app(PbOrmaScoringService::class)->konversiMatchOrma($hasil['faan'], true),
            $hasil['points'],
        );
    }

    public function test_pb_orama_membatasi_point_dengan_maksimal_point(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturan->update(['sistem_penilaian' => 'pb_orama']);
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_point' => 0,
                'maksimal_point' => 6,
            ]);

        $hasil = app(MahjongCombinationService::class)->analisa(
            self::PB_TILES,
            MahjongCombinationService::MODE_PB_ORAMA,
        );

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(6, $hasil['faan']);
        $this->assertSame(
            app(PbOrmaScoringService::class)->konversiMatchOrma(6, true),
            $hasil['points'],
        );
    }

    public function test_pb_orama_belum_menang_saat_point_di_bawah_minimal_point(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturan->update(['sistem_penilaian' => 'pb_orama']);
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_point' => 999,
                'maksimal_point' => null,
            ]);

        $hasil = app(MahjongCombinationService::class)->analisa(
            self::PB_TILES,
            MahjongCombinationService::MODE_PB_ORAMA,
        );

        $this->assertFalse($hasil['is_winning_hand']);
        $this->assertSame(0, $hasil['points']);
        $this->assertStringContainsString('minimal 999 poin', $hasil['message']);
    }

    public function test_daftar_kartu_menyediakan_ubin_joker(): void
    {
        $kartu = app(MahjongCombinationService::class)->daftarKartu();

        $this->assertContains('joker', array_column($kartu, 'code'));
    }

    public function test_pb_orama_ubin_joker_mengisi_ubin_yang_kurang(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturan->update(['sistem_penilaian' => 'pb_orama']);
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_point' => 0,
                'maksimal_point' => null,
            ]);

        $tiles = self::PB_TILES;
        $tiles[0] = 'joker';

        $hasil = app(MahjongCombinationService::class)->analisa(
            $tiles,
            MahjongCombinationService::MODE_PB_ORAMA,
        );

        $this->assertTrue($hasil['is_winning_hand']);
    }

    public function test_pb_orama_setiap_joker_menambahkan_point_per_joker(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturan->update(['sistem_penilaian' => 'pb_orama']);
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_point' => 0,
                'maksimal_point' => null,
            ]);

        $kategori = Kategorifaan::query()->where('nama', 'Combo Tangan')->firstOrFail();
        Faanhand::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'id_kategorifaan' => (string) $kategori->id,
            'kode' => 'setiap-joker',
            'nama_faan' => 'Setiap Joker',
            'inggris' => 'Each Joker',
            'label_hasil' => 'Setiap Joker',
            'syarat' => [['grup' => 'ubin', 'kunci' => 'setiap_joker', 'opsi' => []]],
            'is_active' => true,
            'faan_asli' => '1',
            'faan' => '1',
        ]);

        $tiles = self::PB_TILES;
        $tiles[0] = 'joker';
        $tiles[1] = 'joker';
        $tiles[2] = 'joker';

        $dasar = app(MahjongCombinationService::class)->analisa(
            self::PB_TILES,
            MahjongCombinationService::MODE_PB_ORAMA,
        );

        $hasil = app(MahjongCombinationService::class)->analisa(
            $tiles,
            MahjongCombinationService::MODE_PB_ORAMA,
        );

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertGreaterThan($dasar['faan'], $hasil['faan']);
        $this->assertNotEmpty(array_filter(
            $hasil['faan_details'],
            fn (array $detail): bool => str_contains(strtolower((string) $detail['label']), 'joker'),
        ));
    }

    public function test_hk_klasik_dan_chicken_mengabaikan_ubin_joker(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $tiles = self::PB_TILES;
        $tiles[0] = 'joker';

        $kombinasi = app(MahjongCombinationService::class);
        $hk = $kombinasi->analisa($tiles, MahjongCombinationService::MODE_HK);
        $chicken = $kombinasi->analisa($tiles, MahjongCombinationService::MODE_CHICKEN);

        $this->assertFalse($hk['is_winning_hand']);
        $this->assertFalse($chicken['is_winning_hand']);
    }

    public function test_pb_orama_memakai_nilai_pakai_joker_dari_faan_hand(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturan->update(['sistem_penilaian' => 'pb_orama']);
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_point' => 0,
                'maksimal_point' => null,
            ]);

        Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->whereIn('inggris', ['All Pungs', 'Pure one suit'])
            ->get()
            ->each(function (Faanhand $faanHand): void {
                $faanHand->update($faanHand->inggris === 'All Pungs'
                    ? ['faan' => 3]
                    : ['faan' => 15, 'faan_asli' => 25]);
            });

        $tanpaJoker = app(MahjongCombinationService::class)->analisa(
            self::PB_TILES,
            MahjongCombinationService::MODE_PB_ORAMA,
            ['pakai_joker' => false],
        );

        $tilesDenganJoker = self::PB_TILES;
        $tilesDenganJoker[13] = 'j';

        $denganJoker = app(MahjongCombinationService::class)->analisa(
            $tilesDenganJoker,
            MahjongCombinationService::MODE_PB_ORAMA,
            ['pakai_joker' => true],
        );

        $this->assertTrue($tanpaJoker['is_winning_hand']);
        $this->assertTrue($denganJoker['is_winning_hand']);

        $detailTanpa = collect($tanpaJoker['faan_details'])->firstWhere('id', 'pure-one-suit');
        $detailDengan = collect($denganJoker['faan_details'])->firstWhere('id', 'pure-one-suit');

        $this->assertNotNull($detailTanpa);
        $this->assertNotNull($detailDengan);
        $this->assertSame(25, $detailTanpa['faan']);
        $this->assertSame(15, $detailDengan['faan']);
    }

    public function test_pb_orama_jika_nilai_pakai_joker_kosong_menggunakan_nilai_tanpa_joker(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturan->update(['sistem_penilaian' => 'pb_orama']);
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_point' => 0,
                'maksimal_point' => null,
            ]);

        Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->whereIn('inggris', ['All Pungs', 'Pure one suit'])
            ->get()
            ->each(function (Faanhand $faanHand): void {
                $faanHand->update($faanHand->inggris === 'All Pungs'
                    ? ['faan' => 3]
                    : ['faan' => 15, 'faan_asli' => 0]);
            });

        $hasil = app(MahjongCombinationService::class)->analisa(
            self::PB_TILES,
            MahjongCombinationService::MODE_PB_ORAMA,
            ['pakai_joker' => true],
        );

        $detail = collect($hasil['faan_details'])->firstWhere('id', 'pure-one-suit');

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertNotNull($detail);
        $this->assertSame(25, $detail['faan']);
    }

    public function test_hk_klasik_tetap_memakai_nilai_saat_pakai_joker(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa(
            self::PB_TILES,
            MahjongCombinationService::MODE_HK,
            ['pakai_joker' => true],
        );

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(10, $hasil['faan']);
        $this->assertSame(10, $hasil['points']);
    }

    public function test_kartu_menyimpan_flag_pakai_joker_dan_menghitung_ulang_point_pb_orama(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturan->update(['sistem_penilaian' => 'pb_orama']);
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_point' => 0,
                'maksimal_point' => null,
            ]);

        Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->whereIn('inggris', ['All Pungs', 'Pure one suit'])
            ->get()
            ->each(function (Faanhand $faanHand): void {
                $faanHand->update($faanHand->inggris === 'All Pungs'
                    ? ['faan' => 3]
                    : ['faan' => 15, 'faan_asli' => 25]);
            });

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, self::PB_TILES, MahjongCombinationService::MODE_PB_ORAMA);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => self::PB_TILES,
                'seat_wind' => 'z1',
                'pakai_joker' => 0,
            ])
            ->assertRedirect();

        $scan->refresh();
        $this->assertFalse((bool) $scan->is_using_joker);
        $poinTanpaJoker = (int) $scan->points;
        $this->assertGreaterThan(0, $poinTanpaJoker);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => self::PB_TILES,
                'seat_wind' => 'z1',
                'pakai_joker' => 1,
            ])
            ->assertRedirect();

        $scan->refresh();
        $this->assertTrue((bool) $scan->is_using_joker);
        $this->assertSame($poinTanpaJoker, (int) $scan->points);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/HasilPoint')
                ->where('is_using_joker', true)
            );
    }

    public function test_kartu_menyimpan_jenis_joker_orama_dan_menampilkannya_di_hasil(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturan->update(['sistem_penilaian' => 'pb_orama']);
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_point' => 0,
                'maksimal_point' => null,
            ]);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, self::PB_TILES, MahjongCombinationService::MODE_PB_ORAMA);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => self::PB_TILES,
                'seat_wind' => 'z1',
                'joker_kind' => 'w2',
                'pakai_joker' => 1,
            ])
            ->assertRedirect();

        $scan->refresh();
        $this->assertSame('w2', $scan->joker_kind);
        $this->assertTrue((bool) $scan->is_using_joker);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/HasilPoint')
                ->where('scan.joker_kind', 'w2')
                ->where('scan.is_using_joker', true)
                ->where('aturanPoint.mode', MahjongCombinationService::MODE_PB_ORAMA)
            );
    }

    public function test_kartu_orama_menyelaraskan_sumber_kemenangan_dengan_pengali_zimo_dan_hu(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturan->update(['sistem_penilaian' => 'pb_orama']);
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_point' => 0,
                'maksimal_point' => null,
            ]);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, self::PB_TILES, MahjongCombinationService::MODE_PB_ORAMA);
        $scan->update([
            'sumber_kemenangan' => 'makan_buangan',
            'is_self_draw' => false,
        ]);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => self::PB_TILES,
                'seat_wind' => 'z1',
                'self_draw' => 1,
            ])
            ->assertRedirect();

        $scan->refresh();
        $this->assertSame('tarik_sendiri', $scan->sumber_kemenangan);
        $this->assertTrue((bool) $scan->is_self_draw);
        $this->assertNull($scan->id_pembuang);
        $this->assertSame((int) $scan->faan * 8, (int) $scan->points);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => self::PB_TILES,
                'seat_wind' => 'z1',
                'self_draw' => 0,
            ])
            ->assertRedirect();

        $scan->refresh();
        $this->assertSame('makan_buangan', $scan->sumber_kemenangan);
        $this->assertFalse((bool) $scan->is_self_draw);
        $this->assertSame((int) $scan->faan * 6, (int) $scan->points);
    }

    public function test_mengganti_joker_orama_ke_tanpa_joker_tidak_menyisakan_ubin_joker(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturan->update(['sistem_penilaian' => 'pb_orama']);
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_point' => 0,
                'maksimal_point' => null,
            ]);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna, self::PB_TILES, MahjongCombinationService::MODE_PB_ORAMA);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => self::PB_TILES,
                'seat_wind' => 'z1',
                'joker_kind' => 'w1',
                'pakai_joker' => 1,
            ])
            ->assertRedirect();

        $scan->refresh();
        $this->assertSame(self::PB_TILES, $scan->tiles);
        $this->assertSame('w1', $scan->joker_kind);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => $scan->tiles,
                'seat_wind' => 'z1',
                'joker_kind' => 'none',
                'pakai_joker' => 0,
            ])
            ->assertRedirect();

        $scan->refresh();
        $this->assertSame(self::PB_TILES, $scan->tiles);
        $this->assertSame('none', $scan->joker_kind);
        $this->assertFalse((bool) $scan->is_using_joker);

        $rincian = collect($scan->faan_details ?? []);
        $this->assertTrue($rincian->whereIn('id', ['j2-joker', 'j2-joker-pair', 'j2-joker-pung', 'j2-joker-instant'])->isEmpty());

        $tanpaJoker = app(MahjongCombinationService::class)->analisa(
            self::PB_TILES,
            MahjongCombinationService::MODE_PB_ORAMA,
            ['joker_kind' => 'none', 'concealed' => false],
        );
        $this->assertSame($tanpaJoker['faan'], (int) $scan->faan);
    }

    public function test_hk_klasik_tetap_memakai_batas_faan_saat_aturan_pb_orama_ada(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_faan' => 3,
                'batas_faan' => 13,
                'minimal_point' => 999,
            ]);

        $hasil = app(MahjongCombinationService::class)->analisa(
            self::PB_TILES,
            MahjongCombinationService::MODE_HK,
        );

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(MahjongCombinationService::MODE_HK, $hasil['scoring_mode']);
        $this->assertSame(10, $hasil['faan']);
    }

    public function test_scan_manual_tanpa_kode_booking_saat_mode_langsung_scan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Pengaturanscanpoint::create([
            'wajib_kode_booking' => false,
            'toleransi_menit' => 30,
        ]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan.manual'), [
                'seat_wind' => 'z1',
                'self_draw' => 1,
            ])
            ->assertRedirect(route('point.hasil'))
            ->assertSessionHasNoErrors();

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertSame((string) $pengguna->id, (string) $scan->id_pengguna);
        $this->assertSame('', (string) $scan->kode_booking);
        $this->assertSame('pending', $scan->status);
    }

    public function test_scan_manual_tetap_menolak_tanpa_kode_booking_saat_wajib_kode(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan.manual'), [
                'seat_wind' => 'z1',
                'self_draw' => 1,
            ])
            ->assertSessionHasErrors('kode_booking');

        $this->assertSame(0, MahjongScan::query()->count());
    }

    public function test_cek_booking_tanpa_kode_valid_saat_mode_langsung_scan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Pengaturanscanpoint::create([
            'wajib_kode_booking' => false,
            'toleransi_menit' => 30,
        ]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->postJson(route('point.cek-booking'))
            ->assertOk()
            ->assertJson(['valid' => true]);
    }

    public function test_toleransi_dari_pengaturan_admin_dipakai_untuk_cek_booking(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Pengaturanscanpoint::create([
            'wajib_kode_booking' => true,
            'toleransi_menit' => 10,
        ]);

        $pengguna = $this->buatPengguna();
        $kode = $this->kodeBookingUntuk($pengguna, 'BKG-POINT-TEST', '2026-11-20', '09:00', '10:00');

        $this->travelTo(Carbon::parse('2026-11-20 10:09:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->postJson(route('point.cek-booking'), ['kode_booking' => $kode])
            ->assertOk()
            ->assertJson(['valid' => true]);

        $this->travelTo(Carbon::parse('2026-11-20 10:11:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->postJson(route('point.cek-booking'), ['kode_booking' => $kode])
            ->assertStatus(422)
            ->assertJson([
                'valid' => false,
                'message' => 'Waktu main sudah lewat lebih dari 10 menit, scan point tidak dapat dilakukan.',
            ]);
    }

    public function test_halaman_point_mengirim_pengaturan_scan_point(): void
    {
        $this->seed(FaanRuleSeeder::class);

        Pengaturanscanpoint::create([
            'wajib_kode_booking' => false,
            'toleransi_menit' => 45,
        ]);

        $pengguna = $this->buatPengguna();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Point')
                ->where('pengaturanScanPoint.wajib_kode_booking', false)
                ->where('pengaturanScanPoint.toleransi_menit', 45)
            );
    }
}
