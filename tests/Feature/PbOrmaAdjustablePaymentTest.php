<?php

namespace Tests\Feature;

use App\Http\Controllers\User\PointController;
use App\Models\Aturanmahjong;
use App\Models\Aturanpembayaran;
use App\Models\MahjongScan;
use App\Models\Pengguna;
use App\Services\PbOrmaScoringService;
use App\Services\PembayaranPointService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class PbOrmaAdjustablePaymentTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: array<int, Pengguna>, 1: array<int, string>} */
    private function pemain(): array
    {
        $pemain = [];

        for ($indeks = 1; $indeks <= 4; $indeks++) {
            $pengguna = Pengguna::query()->create([
                'kode_user' => 'ORMA-X-'.$indeks,
                'nama_depan' => 'Orma',
                'nama_balakang' => (string) $indeks,
                'email' => 'orma-x'.$indeks.'@example.com',
                'nowa' => '08130000000'.$indeks,
                'password' => bcrypt('password'),
                'status' => 'aktif',
            ]);
            $pengguna->points = 100;
            $pengguna->save();
            $pemain[] = $pengguna->refresh();
        }

        $ids = array_map(fn (Pengguna $pengguna): string => (string) $pengguna->id, $pemain);

        return [$pemain, $ids];
    }

    private function aturanOrma(): Aturanmahjong
    {
        return Aturanmahjong::query()->create([
            'kode' => 'AM-ORMA-X',
            'nama_aturan' => 'Poin 108 PB ORAMA',
            'sistem_penilaian' => PbOrmaScoringService::MODE,
            'is_active' => true,
        ]);
    }

    /** @param  array<string, int>  $pengali */
    private function pembayaranOrma(Aturanmahjong $aturan, array $pengali): Aturanpembayaran
    {
        return Aturanpembayaran::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'nama' => 'ORAMA fleksibel',
            'kode' => 'orma-fleksibel',
            'pengali_nilai' => 1,
            'kali_tarik_sendiri' => 1,
            'tetap_tarik_sendiri' => 0,
            'kali_pembuang' => 1,
            'tetap_pembuang' => 0,
            'kali_lainnya' => 1,
            'tetap_lainnya' => 0,
            'is_active' => true,
            ...$pengali,
        ]);
    }

    /** @param  array<int, string>  $ids */
    private function scan(array $ids, string $sumber, int $poin = 4): MahjongScan
    {
        return MahjongScan::query()->create([
            'id_pengguna' => $ids[0],
            'id_pemenang' => $ids[0],
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => 'test',
            'is_winning_hand' => true,
            'points' => 0,
            'scoring_mode' => PbOrmaScoringService::MODE,
            'faan' => $poin,
            'faan_details' => [],
            'status' => MahjongScan::STATUS_MENUNGGU,
            'sumber_kemenangan' => $sumber,
            'id_pembuang' => $sumber === 'makan_buangan' ? $ids[1] : null,
        ]);
    }

    /** @param  array<int, Pengguna>  $pemain @param  array<int, string>  $ids */
    private function konfirmasi(array $pemain, array $ids, MahjongScan $scan): void
    {
        $method = new ReflectionMethod(PointController::class, 'konfirmasiPbOrma');
        $method->setAccessible(true);
        $method->invoke(app(PointController::class), $pemain[0], $scan, $ids, $ids[0]);
    }

    /** @param  array<int, Pengguna>  $pemain @return array<int, int> */
    private function poin(array $pemain): array
    {
        return array_map(fn (Pengguna $pengguna): int => (int) $pengguna->refresh()->points, $pemain);
    }

    public function test_admin_orama_bisa_menyimpan_pengali_zimo_makan_buangan_dan_lainnya(): void
    {
        $aturan = $this->aturanOrma();

        $this->withSession(['admin_id' => 1])
            ->from(route('admin.aturan-pembayarans.index'))
            ->post('/admin/aturan-pembayarans', [
                'id_aturanmahjong' => $aturan->id,
                'nama' => 'ORAMA fleksibel',
                'kode' => 'orma-fleksibel',
                'pengali_nilai' => 1,
                'kali_tarik_sendiri' => 1,
                'tetap_tarik_sendiri' => 0,
                'kali_pembuang' => 1,
                'tetap_pembuang' => 0,
                'kali_lainnya' => 1,
                'tetap_lainnya' => 0,
                'orama_kali_zimo' => 12,
                'orama_kali_makan_buangan' => 5,
                'orama_kali_lainnya' => 2,
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.aturan-pembayarans.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('aturanpembayarans', [
            'id_aturanmahjong' => (string) $aturan->id,
            'orama_kali_zimo' => 12,
            'orama_kali_makan_buangan' => 5,
            'orama_kali_lainnya' => 2,
        ]);
    }

    public function test_orama_zimo_mengikuti_pengali_admin(): void
    {
        [$pemain, $ids] = $this->pemain();
        $aturan = $this->aturanOrma();
        $this->pembayaranOrma($aturan, ['orama_kali_zimo' => 4]);
        $scan = $this->scan($ids, 'tarik_sendiri');

        $this->konfirmasi($pemain, $ids, $scan);

        $this->assertSame([116, 100, 100, 100], $this->poin($pemain));
    }

    public function test_orama_makan_buangan_dan_lainnya_mengikuti_pengali_admin_tanpa_pengurangan(): void
    {
        [$pemain, $ids] = $this->pemain();
        $aturan = $this->aturanOrma();
        $this->pembayaranOrma($aturan, [
            'orama_kali_makan_buangan' => 3,
            'orama_kali_lainnya' => 2,
        ]);
        $scan = $this->scan($ids, 'makan_buangan');

        $this->konfirmasi($pemain, $ids, $scan);

        $this->assertSame([112, 100, 108, 108], $this->poin($pemain));
    }

    public function test_orama_lainnya_bisa_diisi_nol_dan_pembuang_tetap_tidak_berkurang(): void
    {
        [$pemain, $ids] = $this->pemain();
        $aturan = $this->aturanOrma();
        $this->pembayaranOrma($aturan, [
            'orama_kali_makan_buangan' => 3,
            'orama_kali_lainnya' => 0,
        ]);
        $scan = $this->scan($ids, 'makan_buangan');

        $this->konfirmasi($pemain, $ids, $scan);

        $this->assertSame([112, 100, 100, 100], $this->poin($pemain));
    }

    public function test_ringkasan_pembayaran_orama_menampilkan_pengali_admin(): void
    {
        $aturan = $this->aturanOrma();
        $this->pembayaranOrma($aturan, [
            'orama_kali_zimo' => 10,
            'orama_kali_makan_buangan' => 4,
            'orama_kali_lainnya' => 2,
        ]);

        $ringkasan = app(PembayaranPointService::class)->ringkasan();

        $this->assertNotNull($ringkasan);
        $this->assertSame('Pemenang +10× poin; lawan tidak berkurang', $ringkasan['tarikSendiri']);
        $this->assertSame('Makan Buangan (HU): pemenang +4× poin; pembuang 0; setiap pemain lain +2× poin', $ringkasan['pembuang']);
        $this->assertSame('Setiap pemain lain mendapat +2× poin saat HU; pemenang +4×', $ringkasan['lainnya']);
    }

    public function test_orama_tanpa_pembayaran_aktif_tidak_memakai_pembayaran_hk(): void
    {
        $aturanOrma = $this->aturanOrma();
        $aturanHk = Aturanmahjong::query()->create([
            'kode' => 'AM-HK-FALLBACK',
            'nama_aturan' => 'HK Klasik',
            'sistem_penilaian' => 'hk',
            'is_active' => true,
        ]);
        Aturanpembayaran::query()->create([
            'id_aturanmahjong' => (string) $aturanHk->id,
            'nama' => 'HK Klasik',
            'pengali_nilai' => 1,
            'kali_tarik_sendiri' => 1,
            'tetap_tarik_sendiri' => 0,
            'kali_pembuang' => 2,
            'tetap_pembuang' => 0,
            'kali_lainnya' => 1,
            'tetap_lainnya' => 0,
            'orama_kali_zimo' => 99,
            'orama_kali_makan_buangan' => 99,
            'orama_kali_lainnya' => 99,
            'is_active' => true,
        ]);

        [, $ids] = $this->pemain();
        $scan = $this->scan($ids, 'tarik_sendiri', 10);
        $scan->points = 80;

        $service = app(PembayaranPointService::class);

        // ORAMA tidak boleh memakai pratinjau/hitung pembayaran HK (80 × 3 = 240).
        $this->assertNull($service->pratinjau($scan, $aturanOrma, $ids));
        $this->assertNull($service->hitung($scan, $ids, $ids[0], $aturanOrma));

        $ringkasan = $service->ringkasan($aturanOrma);
        $this->assertNotNull($ringkasan);
        $this->assertStringContainsString('+8×', $ringkasan['tarikSendiri']);
        $this->assertStringNotContainsString('+99×', $ringkasan['tarikSendiri']);
    }

    public function test_pengaturan_orama_tidak_mengubah_pembayaran_hk(): void
    {
        $aturanHk = Aturanmahjong::query()->create([
            'kode' => 'AM-HK',
            'nama_aturan' => 'HK Klasik',
            'sistem_penilaian' => 'hk',
            'is_active' => true,
        ]);
        Aturanpembayaran::query()->create([
            'id_aturanmahjong' => (string) $aturanHk->id,
            'nama' => 'HK Klasik',
            'pengali_nilai' => 1,
            'kali_tarik_sendiri' => 1,
            'tetap_tarik_sendiri' => 0,
            'kali_pembuang' => 2,
            'tetap_pembuang' => 0,
            'kali_lainnya' => 1,
            'tetap_lainnya' => 0,
            'orama_kali_zimo' => 99,
            'orama_kali_makan_buangan' => 99,
            'orama_kali_lainnya' => 99,
            'is_active' => true,
        ]);
        [, $ids] = $this->pemain();
        $scan = $this->scan($ids, 'makan_buangan');
        $scan->points = 4;

        $hasil = app(PembayaranPointService::class)->hitung($scan, $ids, $ids[0]);

        $this->assertNotNull($hasil);
        $this->assertSame([
            $ids[1] => 8,
            $ids[2] => 4,
            $ids[3] => 4,
        ], $hasil['transfers']);
        $this->assertSame(16, $hasil['total']);
    }
}
