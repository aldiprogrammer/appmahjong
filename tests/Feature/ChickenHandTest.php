<?php

namespace Tests\Feature;

use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Aturanpembayaran;
use App\Models\Faanhand;
use App\Models\MahjongScan;
use App\Services\AturanFaanService;
use App\Services\MahjongCombinationService;
use App\Services\PembayaranPointService;
use Database\Seeders\ChickenHandSeeder;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChickenHandTest extends TestCase
{
    use RefreshDatabase;

    private const WINNING_TILES = ['w1', 'w2', 'w3', 't4', 't5', 't6', 'b7', 'b8', 'b9', 'z1', 'z1', 'z1', 't9', 't9'];

    private function seedChicken(): Aturanmahjong
    {
        $this->seed(FaanRuleSeeder::class);
        $this->seed(ChickenHandSeeder::class);

        return Aturanmahjong::query()->where('nama_aturan', 'Chicken Hand')->firstOrFail();
    }

    public function test_seeder_membuat_aturan_chicken_tanpa_faan_dan_pembayaran_tetap(): void
    {
        $aturan = $this->seedChicken();

        $this->assertSame(MahjongCombinationService::MODE_CHICKEN, $aturan->sistem_penilaian);
        $this->assertTrue($aturan->is_active);

        $dasar = Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->firstOrFail();

        $this->assertSame(0, (int) $dasar->minimal_faan);
        $this->assertSame(0, (int) $dasar->batas_faan);
        $this->assertFalse((bool) $dasar->hitung_kelipatan);

        $pembayaran = Aturanpembayaran::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('is_active', true)
            ->firstOrFail();

        $this->assertSame('pembuang_6_lainnya_4', $pembayaran->pola_buangan);
        $this->assertSame('tiap_6', $pembayaran->pola_zimo);

        // Bentuk khusus HK tetap disalin agar validasi tangan tidak berubah.
        $this->assertGreaterThan(0, Faanhand::query()->where('id_aturanmahjong', (string) $aturan->id)->count());
        $this->assertSame(0, (int) Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('faan', '!=', '0')
            ->count());
    }

    public function test_tangan_chicken_tetap_dianggap_menang_tetapi_point_nol(): void
    {
        $aturan = $this->seedChicken();

        $service = app(MahjongCombinationService::class);
        $service->gunakanAturan($aturan);

        $hasil = $service->analisa(self::WINNING_TILES, MahjongCombinationService::MODE_CHICKEN);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(0, $hasil['points']);
        $this->assertSame(0, $hasil['faan']);
        $this->assertSame(0, array_sum(array_column($hasil['faan_details'], 'faan')));
    }

    public function test_rincian_faan_chicken_memakai_pola_faan_hand_bukan_per_meld(): void
    {
        $aturan = $this->seedChicken();

        // Nilai All Chows dari aturan: satu pola untuk seluruh tangan.
        Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('kode', AturanFaanService::KUNCI_CHOW)
            ->update(['faan' => '1']);

        $service = app(MahjongCombinationService::class);
        $service->gunakanAturan($aturan);

        // Empat chow + satu pair: harus dihitung All Chows = 1 faan, bukan 4.
        $hasil = $service->analisa(
            ['b1', 'b2', 'b3', 'b4', 'b5', 'b6', 'b7', 'b8', 'b9', 'w1', 'w2', 'w3', 't9', 't9'],
            MahjongCombinationService::MODE_CHICKEN,
        );

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(1, $hasil['faan']);
        $this->assertCount(1, $hasil['faan_details']);
        $this->assertStringContainsStringIgnoringCase('All Chow', $hasil['faan_details'][0]['label']);
        $this->assertSame(1, $hasil['faan_details'][0]['faan']);

        // Pembayaran tetap tidak terpengaruh nilai faan: zimo 3 lawan x 6.
        $scan = MahjongScan::query()->create([
            'id_pengguna' => '1',
            'id_pemenang' => '1',
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => 'test',
            'is_winning_hand' => true,
            'points' => $hasil['points'],
            'scoring_mode' => 'chicken',
            'faan' => $hasil['faan'],
            'faan_details' => $hasil['faan_details'],
            'status' => 'pending',
            'sumber_kemenangan' => 'tarik_sendiri',
        ]);

        $pratinjau = app(PembayaranPointService::class)->pratinjau($scan, $aturan);

        $this->assertSame(18, $pratinjau['total']);
    }

    public function test_tiga_belas_yatim_tetap_dikenali(): void
    {
        $aturan = $this->seedChicken();

        $service = app(MahjongCombinationService::class);
        $service->gunakanAturan($aturan);

        $hasil = $service->analisa(
            ['w1', 'w9', 't1', 't9', 'b1', 'b9', 'z1', 'z2', 'z3', 'z4', 'z5', 'z6', 'z7', 'z7'],
            MahjongCombinationService::MODE_CHICKEN,
        );

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(0, $hasil['points']);
    }

    public function test_sembilan_gerbang_tetap_dikenali(): void
    {
        $aturan = $this->seedChicken();

        $service = app(MahjongCombinationService::class);
        $service->gunakanAturan($aturan);

        $hasil = $service->analisa(
            ['w1', 'w1', 'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'w9', 'w9', 'w5'],
            MahjongCombinationService::MODE_CHICKEN,
        );

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(0, $hasil['points']);
    }

    public function test_hu_membayar_enam_dari_pembuang_dan_empat_dari_lainnya(): void
    {
        $aturan = $this->seedChicken();
        $anggota = ['1', '2', '3', '4'];

        $scan = MahjongScan::query()->create([
            'id_pengguna' => '1',
            'id_pemenang' => '1',
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => 'test',
            'is_winning_hand' => true,
            'points' => 0,
            'scoring_mode' => 'hk',
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
            'sumber_kemenangan' => 'makan_buangan',
            'id_pembuang' => '2',
        ]);

        $hasil = app(PembayaranPointService::class)->hitung($scan, $anggota, '1', $aturan);

        $this->assertTrue($hasil['ok']);
        $this->assertSame(['2' => 6, '3' => 4, '4' => 4], $hasil['transfers']);
        $this->assertSame(14, $hasil['total']);
    }

    public function test_zimo_membayar_enam_per_lawan(): void
    {
        $aturan = $this->seedChicken();
        $anggota = ['1', '2', '3', '4'];

        $scan = MahjongScan::query()->create([
            'id_pengguna' => '1',
            'id_pemenang' => '1',
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => 'test',
            'is_winning_hand' => true,
            'points' => 0,
            'scoring_mode' => 'hk',
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
            'sumber_kemenangan' => 'tarik_sendiri',
        ]);

        $hasil = app(PembayaranPointService::class)->hitung($scan, $anggota, '1', $aturan);

        $this->assertTrue($hasil['ok']);
        $this->assertSame(['2' => 6, '3' => 6, '4' => 6], $hasil['transfers']);
        $this->assertSame(18, $hasil['total']);
    }

    public function test_pratinjau_chicken_zimo_menampilkan_tiga_lawan_kali_enam(): void
    {
        $aturan = $this->seedChicken();

        $scan = MahjongScan::query()->create([
            'id_pengguna' => '1',
            'id_pemenang' => '1',
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => 'test',
            'is_winning_hand' => true,
            'points' => 0,
            'scoring_mode' => 'hk',
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
            'sumber_kemenangan' => 'tarik_sendiri',
        ]);

        $pratinjau = app(PembayaranPointService::class)->pratinjau($scan, $aturan);

        $this->assertNotNull($pratinjau);
        $this->assertSame('Zimo (tarik sendiri)', $pratinjau['label']);
        $this->assertSame(6, $pratinjau['per_lawan']);
        $this->assertSame(3, $pratinjau['jumlah_lawan']);
        $this->assertSame(18, $pratinjau['total']);
    }

    public function test_pratinjau_chicken_hu_menampilkan_pembuang_enam_dan_lainnya_empat(): void
    {
        $aturan = $this->seedChicken();

        $scan = MahjongScan::query()->create([
            'id_pengguna' => '1',
            'id_pemenang' => '1',
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => 'test',
            'is_winning_hand' => true,
            'points' => 0,
            'scoring_mode' => 'hk',
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
            'sumber_kemenangan' => 'makan_buangan',
            'id_pembuang' => '2',
        ]);

        $pratinjau = app(PembayaranPointService::class)->pratinjau($scan, $aturan);

        $this->assertNotNull($pratinjau);
        $this->assertSame('Makan buangan (HU)', $pratinjau['label']);
        $this->assertSame(6, $pratinjau['pembuang']);
        $this->assertSame(4, $pratinjau['lainnya']);
        $this->assertSame(2, $pratinjau['jumlah_lainnya']);
        $this->assertSame(14, $pratinjau['total']);
    }

    public function test_pratinjau_chicken_mengikuti_jumlah_pemain_dan_hasil_hitung(): void
    {
        $aturan = $this->seedChicken();
        $anggota = ['1', '2', '3'];
        $service = app(PembayaranPointService::class);

        // Zimo dengan 3 pemain: 2 lawan x 6 = 12.
        $zimo = MahjongScan::query()->create([
            'id_pengguna' => '1',
            'id_pemenang' => '1',
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => 'test',
            'is_winning_hand' => true,
            'points' => 0,
            'scoring_mode' => 'chicken',
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
            'sumber_kemenangan' => 'tarik_sendiri',
        ]);

        $pratinjauZimo = $service->pratinjau($zimo, $aturan, $anggota);
        $hitungZimo = $service->hitung($zimo, $anggota, '1', $aturan);

        $this->assertSame(2, $pratinjauZimo['jumlah_lawan']);
        $this->assertSame(12, $pratinjauZimo['total']);
        $this->assertSame(12, $hitungZimo['total']);
        $this->assertSame(['2' => 6, '3' => 6], $hitungZimo['transfers']);

        // Makan buangan dengan 3 pemain: pembuang 6 + 1 lainnya 4 = 10.
        $hu = MahjongScan::query()->create([
            'id_pengguna' => '1',
            'id_pemenang' => '1',
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => 'test',
            'is_winning_hand' => true,
            'points' => 0,
            'scoring_mode' => 'chicken',
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
            'sumber_kemenangan' => 'makan_buangan',
            'id_pembuang' => '2',
        ]);

        $pratinjauHu = $service->pratinjau($hu, $aturan, $anggota);
        $hitungHu = $service->hitung($hu, $anggota, '1', $aturan);

        $this->assertSame(1, $pratinjauHu['jumlah_lainnya']);
        $this->assertSame(10, $pratinjauHu['total']);
        $this->assertSame(10, $hitungHu['total']);
        $this->assertSame(['2' => 6, '3' => 4], $hitungHu['transfers']);
    }

    public function test_chicken_additive_zimo_dan_hu_memberi_total_tanpa_minus(): void
    {
        $aturan = $this->seedChicken();

        $payment = Aturanpembayaran::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('is_active', true)
            ->firstOrFail();

        $payment->update([
            'mode_pembayaran' => 'additive',
            'kali_tarik_sendiri' => 0,
            'kali_pembuang' => 0,
            'kali_lainnya' => 0,
            'tetap_tarik_sendiri' => 2,
            'tetap_pembuang' => 1,
            'tetap_lainnya' => 99, // Diabaikan pada mode additive.
        ]);

        $service = app(PembayaranPointService::class);
        $anggota = ['1', '2', '3', '4'];

        $zimo = MahjongScan::query()->create([
            'id_pengguna' => '1',
            'id_pemenang' => '1',
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => 'test',
            'is_winning_hand' => true,
            'points' => 0,
            'scoring_mode' => 'chicken',
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
            'sumber_kemenangan' => 'tarik_sendiri',
        ]);

        $hitungZimo = $service->hitung($zimo, $anggota, '1', $aturan);
        $pratinjauZimo = $service->pratinjau($zimo, $aturan, $anggota);

        $this->assertSame(2, $hitungZimo['total']);
        $this->assertSame([], $hitungZimo['transfers']);
        $this->assertSame(2, $pratinjauZimo['total']);
        $this->assertTrue($pratinjauZimo['tanpa_minus']);

        $hu = MahjongScan::query()->create([
            'id_pengguna' => '1',
            'id_pemenang' => '1',
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => 'test',
            'is_winning_hand' => true,
            'points' => 0,
            'scoring_mode' => 'chicken',
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
            'sumber_kemenangan' => 'makan_buangan',
            'id_pembuang' => '2',
        ]);

        $hitungHu = $service->hitung($hu, $anggota, '1', $aturan);
        $pratinjauHu = $service->pratinjau($hu, $aturan, $anggota);

        $this->assertSame(1, $hitungHu['total']);
        $this->assertSame([], $hitungHu['transfers']);
        $this->assertSame(1, $pratinjauHu['total']);
        $this->assertTrue($pratinjauHu['tanpa_minus']);
    }

    public function test_admin_membuat_pembayaran_chicken_nilai_tetap(): void
    {
        $aturan = $this->seedChicken();

        $this->withSession(['admin_id' => 1])
            ->from(route('admin.aturan-pembayarans.index'))
            ->post('/admin/aturan-pembayarans', [
                'id_aturanmahjong' => $aturan->id,
                'nama' => 'Chicken tetap admin',
                'mode_chicken' => 1,
                'kali_tarik_sendiri' => 99,
                'tetap_tarik_sendiri' => 10,
                'kali_pembuang' => 99,
                'tetap_pembuang' => 8,
                'kali_lainnya' => 99,
                'tetap_lainnya' => 5,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.aturan-pembayarans.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('aturanpembayarans', [
            'id_aturanmahjong' => (string) $aturan->id,
            'nama' => 'Chicken tetap admin',
            'kali_tarik_sendiri' => 0,
            'tetap_tarik_sendiri' => 10,
            'kali_pembuang' => 0,
            'tetap_pembuang' => 8,
            'kali_lainnya' => 0,
            'tetap_lainnya' => 5,
        ]);
    }

    public function test_admin_membuat_pembayaran_chicken_tanpa_minus(): void
    {
        $aturan = $this->seedChicken();

        $this->withSession(['admin_id' => 1])
            ->from(route('admin.aturan-pembayarans.index'))
            ->post('/admin/aturan-pembayarans', [
                'id_aturanmahjong' => $aturan->id,
                'nama' => 'Chicken additive admin',
                'mode_chicken' => 1,
                'mode_pembayaran' => 'additive',
                'kali_tarik_sendiri' => 99,
                'tetap_tarik_sendiri' => 2,
                'kali_pembuang' => 99,
                'tetap_pembuang' => 1,
                'kali_lainnya' => 99,
                'tetap_lainnya' => 0,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.aturan-pembayarans.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('aturanpembayarans', [
            'id_aturanmahjong' => (string) $aturan->id,
            'nama' => 'Chicken additive admin',
            'mode_pembayaran' => 'additive',
            'kali_tarik_sendiri' => 0,
            'tetap_tarik_sendiri' => 2,
            'kali_pembuang' => 0,
            'tetap_pembuang' => 1,
            'kali_lainnya' => 0,
        ]);
    }

    public function test_wizard_membuat_aturan_chicken_dengan_pembayaran_tetap(): void
    {
        $this->withSession(['admin_id' => 1])
            ->post('/admin/aturan-mahjongs/wizard', [
                'nama_aturan' => 'Chicken wizard',
                'sistem_penilaian' => 'chicken',
                'minimal_faan' => 9,
                'batas_faan' => 2,
                'hitung_kelipatan' => 1,
                'buat_pembayaran' => 1,
                'tetap_tarik_sendiri' => 5,
                'tetap_pembuang' => 7,
                'tetap_lainnya' => 3,
            ])
            ->assertRedirect(route('admin.aturan-mahjongs.index'))
            ->assertSessionHasNoErrors();

        $aturan = Aturanmahjong::query()->where('nama_aturan', 'Chicken wizard')->firstOrFail();
        $dasar = Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->firstOrFail();

        $this->assertSame(MahjongCombinationService::MODE_CHICKEN, $aturan->sistem_penilaian);
        $this->assertSame(0, (int) $dasar->minimal_faan);
        $this->assertSame(0, (int) $dasar->batas_faan);
        $this->assertFalse((bool) $dasar->hitung_kelipatan);

        $this->assertDatabaseHas('aturanpembayarans', [
            'id_aturanmahjong' => (string) $aturan->id,
            'kali_tarik_sendiri' => 0,
            'tetap_tarik_sendiri' => 5,
            'kali_pembuang' => 0,
            'tetap_pembuang' => 7,
            'kali_lainnya' => 0,
            'tetap_lainnya' => 3,
        ]);
    }

    public function test_seeder_idempoten(): void
    {
        $aturan = $this->seedChicken();

        $jumlahFaan = Faanhand::query()->where('id_aturanmahjong', (string) $aturan->id)->count();
        $jumlahPembayaran = Aturanpembayaran::query()->where('id_aturanmahjong', (string) $aturan->id)->count();

        $this->seed(ChickenHandSeeder::class);

        $this->assertSame(1, Aturanmahjong::query()->where('nama_aturan', 'Chicken Hand')->count());
        $this->assertSame($jumlahFaan, Faanhand::query()->where('id_aturanmahjong', (string) $aturan->id)->count());
        $this->assertSame($jumlahPembayaran, Aturanpembayaran::query()->where('id_aturanmahjong', (string) $aturan->id)->count());
    }
}
