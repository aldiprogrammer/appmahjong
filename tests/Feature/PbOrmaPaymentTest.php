<?php

namespace Tests\Feature;

use App\Http\Controllers\User\PointController;
use App\Models\Aturanmahjong;
use App\Models\MahjongScan;
use App\Models\Pengguna;
use App\Models\TemanBermain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class PbOrmaPaymentTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: array<int, Pengguna>, 1: array<int, string>} */
    private function pemain(): array
    {
        $pemain = [];

        for ($indeks = 1; $indeks <= 4; $indeks++) {
            $pengguna = Pengguna::query()->create([
                'kode_user' => 'ORMA-'.$indeks,
                'nama_depan' => 'Orma',
                'nama_balakang' => (string) $indeks,
                'email' => 'orma'.$indeks.'@example.com',
                'nowa' => '08120000000'.$indeks,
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
            'points' => $poin * ($sumber === 'makan_buangan' ? 6 : 8),
            'scoring_mode' => 'pb_orama',
            'faan' => $poin,
            'faan_details' => [],
            'status' => MahjongScan::STATUS_MENUNGGU,
            'sumber_kemenangan' => $sumber,
            'id_pembuang' => $sumber === 'makan_buangan' ? $ids[1] : null,
        ]);
    }

    /** @param  array<int, Pengguna>  $pemain @param  array<int, string>  $ids */
    private function konfirmasi(array $pemain, array $ids, MahjongScan $scan, string $idPemenang): void
    {
        $method = new ReflectionMethod(PointController::class, 'konfirmasiPbOrma');
        $method->setAccessible(true);
        $method->invoke(app(PointController::class), $pemain[0], $scan, $ids, $idPemenang);
    }

    /** @return array<int, int> */
    private function poin(array $pemain): array
    {
        return array_map(fn (Pengguna $pengguna): int => (int) $pengguna->refresh()->points, $pemain);
    }

    public function test_hu_orama_tanpa_minus(): void
    {
        [$pemain, $ids] = $this->pemain();
        $scan = $this->scan($ids, 'makan_buangan', 4);
        $this->konfirmasi($pemain, $ids, $scan, $ids[0]);

        // Pemenang +24, pembuang 0 tambahan, dua lainnya +4, tidak ada pengurangan.
        $this->assertSame([124, 100, 104, 104], $this->poin($pemain));
    }

    public function test_zimo_orama_tanpa_minus(): void
    {
        [$pemain, $ids] = $this->pemain();
        $scan = $this->scan($ids, 'tarik_sendiri', 4);
        $this->konfirmasi($pemain, $ids, $scan, $ids[0]);

        $this->assertSame([132, 100, 100, 100], $this->poin($pemain));
    }

    /** @param  array<int, Pengguna>  $pemain @param  array<int, string>  $ids */
    private function siapkanTeman(array $pemain, array $ids): void
    {
        foreach ([1, 2, 3] as $indeks) {
            TemanBermain::query()->create([
                'id_pengguna' => $ids[0],
                'id_teman' => $ids[$indeks],
                'kode_user' => $pemain[$indeks]->kode_user,
            ]);
        }
    }

    private function aktifkanAturanHk(): void
    {
        Aturanmahjong::query()->create([
            'kode' => 'AM-HK-AKTIF',
            'nama_aturan' => 'HK New 18 tanpa pangkat',
            'sistem_penilaian' => 'hk',
            'is_active' => true,
        ]);
    }

    public function test_setujui_scan_orama_zimo_9_poin_tidak_dikalikan_aturan_hk_aktif(): void
    {
        [$pemain, $ids] = $this->pemain();
        $this->aktifkanAturanHk();
        $this->siapkanTeman($pemain, $ids);

        $scan = $this->scan($ids, 'tarik_sendiri', 9);

        $this->withSession(['admin_id' => 1])
            ->from(route('admin.antrian-poin.index'))
            ->post(route('admin.antrian-poin.setujui', $scan))
            ->assertRedirect(route('admin.antrian-poin.index'));

        // 9 poin dasar × 8 (Zimo) = +72, bukan 72 × 3 lawan = +216.
        $this->assertSame([172, 100, 100, 100], $this->poin($pemain));
        $this->assertSame(MahjongScan::STATUS_CONFIRMED, $scan->refresh()->status);
    }

    public function test_setujui_scan_orama_hu_dengan_pembuang_tamu(): void
    {
        [$pemain, $ids] = $this->pemain();
        $this->aktifkanAturanHk();
        $this->siapkanTeman($pemain, $ids);

        $scan = $this->scan($ids, 'makan_buangan', 9);
        $scan->id_pembuang = null;
        $scan->save();

        $this->withSession(['admin_id' => 1])
            ->from(route('admin.antrian-poin.index'))
            ->post(route('admin.antrian-poin.setujui', $scan))
            ->assertRedirect(route('admin.antrian-poin.index'));

        // Pembuang tamu tidak punya akun: pemenang +54 (9 × 6), tiga member lain +9.
        $this->assertSame([154, 109, 109, 109], $this->poin($pemain));
        $this->assertSame(MahjongScan::STATUS_CONFIRMED, $scan->refresh()->status);
    }

    public function test_setujui_scan_orama_hu_9_poin_tidak_dikalikan_aturan_hk_aktif(): void
    {
        [$pemain, $ids] = $this->pemain();
        $this->aktifkanAturanHk();
        $this->siapkanTeman($pemain, $ids);

        $scan = $this->scan($ids, 'makan_buangan', 9);

        $this->withSession(['admin_id' => 1])
            ->from(route('admin.antrian-poin.index'))
            ->post(route('admin.antrian-poin.setujui', $scan))
            ->assertRedirect(route('admin.antrian-poin.index'));

        // HU: pemenang +54 (9 × 6), pembuang 0, dua lainnya +9.
        $this->assertSame([154, 100, 109, 109], $this->poin($pemain));
        $this->assertSame(MahjongScan::STATUS_CONFIRMED, $scan->refresh()->status);
    }
}
