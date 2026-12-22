<?php

namespace Tests\Feature;

use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use App\Services\AturanFaanService;
use App\Services\MahjongCombinationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FullyConcealedSelfDrawFaanTest extends TestCase
{
    use RefreshDatabase;

    /** @param  array<int, array<string, mixed>>  $syarat @param  array<int, string>  $menggantikan */
    private function faan(string $kode, string $nama, int $faan, array $syarat, array $menggantikan, int $aturanId, int $kategoriId): void
    {
        Faanhand::query()->create([
            'id_aturanmahjong' => (string) $aturanId,
            'id_kategorifaan' => (string) $kategoriId,
            'kode' => $kode,
            'nama_faan' => $nama,
            'inggris' => $nama,
            'label_hasil' => $nama,
            'syarat' => $syarat,
            'menggantikan' => $menggantikan,
            'is_active' => true,
            'per_kejadian' => false,
            'faan_asli' => (string) $faan,
            'faan' => (string) $faan,
        ]);
    }

    /** @return array<int, string> */
    private function kartu(): array
    {
        return [
            'w1', 'w2', 'w3',
            'w4', 'w5', 'w6',
            'w7', 'w8', 'w9',
            't1', 't2', 't3',
            'b1', 'b1',
        ];
    }

    /** @return array{details: array<int, array<string, mixed>>, faan: int, points: int} */
    private function hitung(bool $concealed, bool $selfDraw, bool $pakaiPangkat = false): array
    {
        $aturan = Aturanmahjong::query()->create([
            'kode' => 'AM-FULLY-CONCEALED',
            'nama_aturan' => 'HK New 18 tanpa pangkat',
            'sistem_penilaian' => 'hk',
            'is_active' => true,
        ]);
        $kategori = Kategorifaan::query()->create(['nama' => 'Cara Menang']);
        Aturandasarfaan::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'minimal_faan' => 0,
            'batas_faan' => 13,
            'hitung_kelipatan' => $pakaiPangkat,
        ]);

        $menangTertutup = ['grup' => 'menang', 'kunci' => 'tertutup', 'opsi' => []];
        $menangTarikSendiri = ['grup' => 'menang', 'kunci' => 'tarik_sendiri', 'opsi' => []];

        $this->faan('concealed hand', 'Semua di tangan', 1, [$menangTertutup], [], $aturan->id, $kategori->id);
        $this->faan('self draw', 'Tarik Sendiri', 1, [$menangTarikSendiri], [], $aturan->id, $kategori->id);
        $this->faan(
            AturanFaanService::KUNCI_FULLY_CONCEALED,
            'Menang Tertutup Tarik Sendiri',
            3,
            [$menangTertutup, $menangTarikSendiri],
            ['concealed hand', 'self draw'],
            $aturan->id,
            $kategori->id,
        );

        $hasil = app(MahjongCombinationService::class)->analisa($this->kartu(), MahjongCombinationService::MODE_HK, [
            'seat_wind' => 'z1',
            'round_wind' => 'z1',
            'concealed' => $concealed,
            'self_draw' => $selfDraw,
        ]);

        return [
            'details' => $hasil['faan_details'],
            'faan' => (int) $hasil['faan'],
            'points' => (int) $hasil['points'],
        ];
    }

    public function test_fully_concealed_self_draw_menjadi_satu_faan_3_dan_menggantikan_concealed_hand_serta_self_draw(): void
    {
        $hasil = $this->hitung(true, true);
        $namaFaan = array_column($hasil['details'], 'nama_faan');
        $label = array_column($hasil['details'], 'label');
        $fullyConcealed = array_values(array_filter(
            $hasil['details'],
            fn (array $detail): bool => ($detail['nama_faan'] ?? null) === 'Menang Tertutup Tarik Sendiri',
        ));

        $this->assertContains('Menang Tertutup Tarik Sendiri', $namaFaan, json_encode($hasil['details'], JSON_UNESCAPED_UNICODE));
        $this->assertNotContains('Semua di tangan', $namaFaan);
        $this->assertNotContains('Tarik Sendiri', $namaFaan);
        $indeksFullyConcealed = array_search('Menang Tertutup Tarik Sendiri', $namaFaan, true);
        $this->assertStringContainsString('Menang Tertutup Tarik Sendiri', $label[$indeksFullyConcealed]);
        $this->assertSame(3, $fullyConcealed[0]['faan']);
    }

    public function test_fully_concealed_self_draw_hk_new_18_pakai_pangkat_tetap_faan_3_dan_point_memakai_kelipatan(): void
    {
        $hasil = $this->hitung(true, true, true);

        $this->assertSame(3, $hasil['faan']);
        $this->assertSame(8, $hasil['points']);
        $this->assertContains('Menang Tertutup Tarik Sendiri', array_column($hasil['details'], 'nama_faan'));
    }

    public function test_fully_concealed_self_draw_tidak_aktif_jika_hanya_concealed_atau_self_draw(): void
    {
        $hanyaTertutup = $this->hitung(true, false);
        $hanyaTarikSendiri = $this->hitung(false, true);

        $this->assertNotContains('Menang Tertutup Tarik Sendiri', array_column($hanyaTertutup['details'], 'nama_faan'));
        $this->assertNotContains('Menang Tertutup Tarik Sendiri', array_column($hanyaTarikSendiri['details'], 'nama_faan'));
    }

    public function test_tujuh_pasang_tarik_sendiri_menggantikan_concealed_hand_dan_self_draw(): void
    {
        $aturan = Aturanmahjong::query()->create([
            'kode' => 'AM-SEVEN-PAIRS-FULLY',
            'nama_aturan' => 'HK New 18 tanpa pangkat',
            'sistem_penilaian' => 'hk',
            'is_active' => true,
        ]);
        $kategori = Kategorifaan::query()->create(['nama' => 'Cara Menang']);
        Aturandasarfaan::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'minimal_faan' => 0,
            'batas_faan' => 13,
            'hitung_kelipatan' => false,
        ]);

        $menangTertutup = ['grup' => 'menang', 'kunci' => 'tertutup', 'opsi' => []];
        $menangTarikSendiri = ['grup' => 'menang', 'kunci' => 'tarik_sendiri', 'opsi' => []];
        $bentukTujuhPasang = ['grup' => 'set', 'kunci' => 'bentuk', 'opsi' => ['shape' => 'seven-pairs']];

        $this->faan('concealed hand', 'Semua di tangan', 2, [$menangTertutup], [], $aturan->id, $kategori->id);
        $this->faan('self draw', 'Tarik sendiri', 1, [$menangTarikSendiri], [], $aturan->id, $kategori->id);
        $this->faan(AturanFaanService::KUNCI_FULLY_CONCEALED, 'Menang Tertutup Tarik Sendiri', 3, [$menangTertutup, $menangTarikSendiri], ['concealed hand', 'self draw'], $aturan->id, $kategori->id);
        $this->faan('seven pairs', 'Tujuh pasang', 4, [$bentukTujuhPasang], [], $aturan->id, $kategori->id);

        $kombinasi = app(MahjongCombinationService::class);
        $kombinasi->gunakanAturan($aturan);

        $tiles = ['w1', 'w1', 'w2', 'w2', 'w3', 'w3', 'w4', 'w4', 't5', 't5', 't6', 't6', 'b9', 'b9'];
        $hasil = $kombinasi->analisa($tiles, MahjongCombinationService::MODE_HK, [
            'seat_wind' => 'z4',
            'round_wind' => 'z1',
            'concealed' => true,
            'self_draw' => true,
        ]);

        $namaFaan = array_column($hasil['faan_details'], 'nama_faan');
        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertContains('Tujuh pasang', $namaFaan);
        $this->assertContains('Menang Tertutup Tarik Sendiri', $namaFaan);
        $this->assertNotContains('Semua di tangan', $namaFaan);
        $this->assertNotContains('Tarik sendiri', $namaFaan);
        $this->assertSame(7, (int) $hasil['faan']);
    }

    public function test_tujuh_pasang_yang_menggantikan_fully_concealed_tetap_mendapat_tarik_sendiri(): void
    {
        $aturan = Aturanmahjong::query()->create([
            'kode' => 'AM-SEVEN-PAIRS-GANTI-FULLY',
            'nama_aturan' => 'HK New 18 tanpa pangkat',
            'sistem_penilaian' => 'hk',
            'is_active' => true,
        ]);
        $kategori = Kategorifaan::query()->create(['nama' => 'Cara Menang']);
        Aturandasarfaan::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'minimal_faan' => 0,
            'batas_faan' => 13,
            'hitung_kelipatan' => false,
        ]);

        $menangTertutup = ['grup' => 'menang', 'kunci' => 'tertutup', 'opsi' => []];
        $menangTarikSendiri = ['grup' => 'menang', 'kunci' => 'tarik_sendiri', 'opsi' => []];
        $bentukTujuhPasang = ['grup' => 'set', 'kunci' => 'bentuk', 'opsi' => ['shape' => 'seven-pairs']];

        $this->faan('concealed hand', 'Semua di tangan', 2, [$menangTertutup], [], $aturan->id, $kategori->id);
        $this->faan('self draw', 'Tarik sendiri', 1, [$menangTarikSendiri], [], $aturan->id, $kategori->id);
        $this->faan(AturanFaanService::KUNCI_FULLY_CONCEALED, 'Menang Tertutup Tarik Sendiri', 3, [$menangTertutup, $menangTarikSendiri], ['concealed hand', 'self draw'], $aturan->id, $kategori->id);
        $this->faan('seven pairs', 'Tujuh pasang', 4, [$bentukTujuhPasang], ['concealed hand', AturanFaanService::KUNCI_FULLY_CONCEALED], $aturan->id, $kategori->id);

        $kombinasi = app(MahjongCombinationService::class);
        $kombinasi->gunakanAturan($aturan);

        $tiles = ['w1', 'w1', 'w2', 'w2', 'w3', 'w3', 'w4', 'w4', 't5', 't5', 't6', 't6', 'b9', 'b9'];
        $hasil = $kombinasi->analisa($tiles, MahjongCombinationService::MODE_HK, [
            'seat_wind' => 'z4',
            'round_wind' => 'z1',
            'concealed' => true,
            'self_draw' => true,
        ]);

        $namaFaan = array_column($hasil['faan_details'], 'nama_faan');
        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertContains('Tujuh pasang', $namaFaan);
        $this->assertContains('Tarik sendiri', $namaFaan);
        $this->assertNotContains('Menang Tertutup Tarik Sendiri', $namaFaan);
        $this->assertNotContains('Semua di tangan', $namaFaan);
        $this->assertSame(5, (int) $hasil['faan']);
    }
}
