<?php

namespace Tests\Feature;

use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use App\Services\MahjongCombinationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Am005FaanAnginDanFullyConcealedTest extends TestCase
{
    use RefreshDatabase;

    /** @param  array<int, array<string, mixed>>  $syarat */
    private function buatFaan(string $kode, string $nama, string $inggris, string $label, int $faan, array $syarat, int $aturanId, int $kategoriId): void
    {
        Faanhand::query()->create([
            'id_aturanmahjong' => (string) $aturanId,
            'id_kategorifaan' => (string) $kategoriId,
            'kode' => $kode,
            'nama_faan' => $nama,
            'inggris' => $inggris,
            'label_hasil' => $label,
            'syarat' => $syarat,
            'is_active' => true,
            'per_kejadian' => false,
            'faan_asli' => (string) $faan,
            'faan' => (string) $faan,
        ]);
    }

    /**
     * @return array{aturan: Aturanmahjong, hasil: array<string, mixed>, hasilKembar: array<string, mixed>}
     */
    private function siapkanAm005DanHitung(): array
    {
        $aturan = Aturanmahjong::query()->create([
            'kode' => 'AM005',
            'nama_aturan' => 'HK New 6 tanpa pangkat',
            'sistem_penilaian' => 'hk',
            'is_active' => true,
        ]);
        Aturandasarfaan::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'minimal_faan' => 0,
            'batas_faan' => 13,
        ]);
        $kategoriNagaAngin = Kategorifaan::query()->create(['nama' => 'Naga & Angin']);
        $kategoriCaraMenang = Kategorifaan::query()->create(['nama' => 'Cara Menang']);

        $this->buatFaan('seat wind', 'Pong angin kursi', 'Seat Wind', '', 1, [], $aturan->id, $kategoriNagaAngin->id);
        $this->buatFaan('Round Wind', 'Angin putaran', 'Round Wind', 'Round Wind', 1, [], $aturan->id, $kategoriNagaAngin->id);
        $this->buatFaan('concealed hand', 'Semua di tangan', 'Concealed Hand', 'Concealed Hand', 2, [
            ['grup' => 'menang', 'kunci' => 'tertutup', 'opsi' => []],
        ], $aturan->id, $kategoriCaraMenang->id);
        $this->buatFaan('self draw', 'Tarik Sendiri', 'Self Draw', 'Self Draw', 1, [
            ['grup' => 'menang', 'kunci' => 'tarik_sendiri', 'opsi' => []],
        ], $aturan->id, $kategoriCaraMenang->id);

        $migrasi = require database_path('migrations/2026_12_24_000001_perbaiki_faan_angin_dan_fully_concealed_hk_new_6.php');
        $migrasi->up();

        $kombinasi = app(MahjongCombinationService::class);
        $kombinasi->gunakanAturan($aturan);

        $kartu = ['z1', 'z1', 'z1', 'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 't2', 't3', 't4', 'b5', 'b5'];
        $opsiDasar = ['concealed' => true, 'self_draw' => true];

        return [
            'aturan' => $aturan,
            'hasil' => $kombinasi->analisa($kartu, MahjongCombinationService::MODE_HK, $opsiDasar + [
                'seat_wind' => 'z1',
                'round_wind' => 'z2',
            ]),
            'hasilKembar' => $kombinasi->analisa($kartu, MahjongCombinationService::MODE_HK, $opsiDasar + [
                'seat_wind' => 'z1',
                'round_wind' => 'z1',
            ]),
        ];
    }

    public function test_migrasi_memperbaiki_faan_angin_dan_menambah_fully_concealed_di_am005(): void
    {
        $data = $this->siapkanAm005DanHitung();
        $aturanId = (string) $data['aturan']->id;

        $kursi = Faanhand::query()->where('id_aturanmahjong', $aturanId)->where('kode', 'seat wind pung')->firstOrFail();
        $putaran = Faanhand::query()->where('id_aturanmahjong', $aturanId)->where('kode', 'prevailing wind pung')->firstOrFail();
        $tertutup = Faanhand::query()->where('id_aturanmahjong', $aturanId)->where('kode', 'fully concealed self draw')->firstOrFail();

        $this->assertSame('Pong angin kursi', $kursi->nama_faan);
        $this->assertSame('{ubin} (angin kursi)', $kursi->label_hasil);
        $this->assertTrue((bool) $kursi->per_kejadian);

        $this->assertSame('Pong angin putaran', $putaran->nama_faan);
        $this->assertSame('Prevailing Wind Pung', $putaran->inggris);
        $this->assertSame('{ubin} (angin putaran)', $putaran->label_hasil);
        $this->assertTrue((bool) $putaran->per_kejadian);

        $this->assertSame('Menang Tertutup Tarik Sendiri', $tertutup->nama_faan);
        $this->assertSame(3, (int) $tertutup->faan);
        $this->assertSame(['concealed hand', 'self draw'], $tertutup->menggantikan);
    }

    public function test_pong_angin_kursi_tampil_dengan_nama_ubin_dan_fully_concealed_menggantikan_faan_lama(): void
    {
        $hasil = $this->siapkanAm005DanHitung()['hasil'];

        $namaFaan = array_column($hasil['faan_details'], 'nama_faan');
        $label = array_column($hasil['faan_details'], 'label');

        $this->assertContains('Angin Timur (angin kursi)', $label);
        $this->assertContains('Pong angin kursi', $namaFaan);
        $this->assertNotContains('Round Wind', $label);
        $this->assertContains('Menang Tertutup Tarik Sendiri', $namaFaan);
        $this->assertContains('門前清自摸 (Fully Concealed)', $label);
        $this->assertNotContains('Semua di tangan', $namaFaan);
        $this->assertNotContains('Tarik Sendiri', $namaFaan);
    }

    public function test_angin_kursi_dan_angin_putaran_sama_sama_dihitung_saat_angin_sama(): void
    {
        $hasil = $this->siapkanAm005DanHitung()['hasilKembar'];
        $label = array_column($hasil['faan_details'], 'label');
        $namaFaan = array_column($hasil['faan_details'], 'nama_faan');

        $this->assertContains('Angin Timur (angin kursi)', $label);
        $this->assertContains('Angin Timur (angin putaran)', $label);
        $this->assertContains('Pong angin kursi', $namaFaan);
        $this->assertContains('Pong angin putaran', $namaFaan);
    }

    public function test_migrasi_menambah_all_kongs_dan_empat_kong_terdeteksi_di_am005(): void
    {
        $aturan = Aturanmahjong::query()->create([
            'kode' => 'AM005',
            'nama_aturan' => 'HK New 6 tanpa pangkat',
            'sistem_penilaian' => 'hk',
            'is_active' => true,
        ]);
        Aturandasarfaan::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'minimal_faan' => 0,
            'batas_faan' => 13,
        ]);

        $migrasi = require database_path('migrations/2026_12_24_083000_tambah_faan_semua_kong_pada_hk_new_6.php');
        $migrasi->up();

        $aturanAllKongs = Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('kode', 'all kongs')
            ->first();

        $this->assertNotNull($aturanAllKongs);
        $this->assertSame('All Kongs', $aturanAllKongs->inggris);

        $kombinasi = app(MahjongCombinationService::class);
        $kombinasi->gunakanAturan($aturan);

        $hasilKong = $kombinasi->analisa([
            'w1', 'w1', 'w1', 'w1',
            't2', 't2', 't2', 't2',
            'b3', 'b3', 'b3', 'b3',
            'z1', 'z1', 'z1', 'z1',
            'b8', 'b8',
        ], MahjongCombinationService::MODE_HK, ['concealed' => true]);

        $this->assertTrue($hasilKong['is_winning_hand']);
        $this->assertContains('四槓 (All Kongs)', array_column($hasilKong['faan_details'], 'label'));

        $hasilPong = $kombinasi->analisa([
            'w1', 'w1', 'w1',
            'w3', 'w3', 'w3',
            'w5', 'w5', 'w5',
            'w7', 'w7', 'w7',
            'w9', 'w9',
        ], MahjongCombinationService::MODE_HK);

        $this->assertTrue($hasilPong['is_winning_hand']);
        $this->assertNotContains('四槓 (All Kongs)', array_column($hasilPong['faan_details'], 'label'));
    }
}
