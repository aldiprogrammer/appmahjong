<?php

namespace Tests\Feature;

use App\Models\MahjongScan;
use App\Models\Pengguna;
use App\Models\Rank;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminAntrianPoinTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): static
    {
        return $this->withSession(['admin_id' => 1]);
    }

    public function test_tamu_tidak_bisa_membuka_antrian_poin(): void
    {
        $this->get(route('admin.antrian-poin.index'))
            ->assertRedirect(route('admin.login'));

        $this->post(route('admin.antrian-poin.setujui', $this->scanMenunggu()))
            ->assertRedirect(route('admin.login'));
    }

    public function test_halaman_menampilkan_permintaan_poin_yang_menunggu(): void
    {
        $pengguna = $this->pengguna();
        $scan = $this->scanMenunggu($pengguna, ['tiles' => ['w1', 'w2', 'w3']]);

        $this->admin()
            ->get(route('admin.antrian-poin.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AntrianPoin/Index')
                ->has('scans.data', 1)
                ->where('scans.data.0.id', $scan->id)
                ->where('scans.data.0.pengguna', 'Pemain Uji')
                ->where('scans.data.0.points', 6)
                ->where('scans.data.0.aturan.mode_label', 'Chicken Hand')
                ->where('scans.data.0.tiles', ['w1', 'w2', 'w3'])
                ->where('scans.data.0.jumlah_ubin', 3)
                ->where('ringkasan.menunggu', 1)
            );
    }

    public function test_admin_menyetujui_klaim_dan_point_langsung_masuk(): void
    {
        $pengguna = $this->pengguna();
        $scan = $this->scanMenunggu($pengguna);

        $this->admin()
            ->from(route('admin.antrian-poin.index'))
            ->post(route('admin.antrian-poin.setujui', $scan))
            ->assertRedirect(route('admin.antrian-poin.index'))
            ->assertSessionHas('success');

        $this->assertSame(MahjongScan::STATUS_CONFIRMED, $scan->refresh()->status);
        $this->assertSame(6, $pengguna->refresh()->points);
        $this->assertDatabaseHas('ranks', [
            'kode_user' => $pengguna->kode_user,
            'point' => '6',
        ]);
    }

    public function test_admin_menolak_klaim_dan_point_tidak_ditambahkan(): void
    {
        $pengguna = $this->pengguna();
        $scan = $this->scanMenunggu($pengguna);

        $this->admin()
            ->from(route('admin.antrian-poin.index'))
            ->post(route('admin.antrian-poin.tolak', $scan))
            ->assertRedirect(route('admin.antrian-poin.index'))
            ->assertSessionHas('success');

        $this->assertSame(MahjongScan::STATUS_DITOLAK, $scan->refresh()->status);
        $this->assertSame(0, $pengguna->refresh()->points);
        $this->assertSame(0, Rank::query()->count());
    }

    public function test_scan_yang_belum_diklaim_tidak_bisa_disetujui(): void
    {
        $pengguna = $this->pengguna();
        $scan = $this->scanMenunggu($pengguna, ['status' => MahjongScan::STATUS_PENDING]);

        $this->admin()
            ->from(route('admin.antrian-poin.index'))
            ->post(route('admin.antrian-poin.setujui', $scan))
            ->assertSessionHas('error');

        $this->assertSame(MahjongScan::STATUS_PENDING, $scan->refresh()->status);
        $this->assertSame(0, $pengguna->refresh()->points);
    }

    private function pengguna(): Pengguna
    {
        return Pengguna::create([
            'kode_user' => 'PG-ANTRIAN-1',
            'nama_depan' => 'Pemain',
            'nama_balakang' => 'Uji',
            'email' => 'antrian@example.com',
            'nowa' => '081200000002',
            'password' => bcrypt('password'),
            'status' => 'aktif',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function scanMenunggu(?Pengguna $pengguna = null, array $data = []): MahjongScan
    {
        $pengguna ??= $this->pengguna();

        return MahjongScan::create(array_merge([
            'id_pengguna' => (string) $pengguna->id,
            'id_pemenang' => (string) $pengguna->id,
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => 'Menunggu persetujuan admin.',
            'is_winning_hand' => true,
            'points' => 6,
            'scoring_mode' => 'chicken',
            'faan' => 6,
            'faan_details' => [],
            'sumber_kemenangan' => 'tarik_sendiri',
            'status' => MahjongScan::STATUS_MENUNGGU,
        ], $data));
    }
}
