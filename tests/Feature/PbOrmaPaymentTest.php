<?php

namespace Tests\Feature;

use App\Http\Controllers\User\PointController;
use App\Models\MahjongScan;
use App\Models\Pengguna;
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
}
