<?php

namespace Tests\Feature;

use App\Models\Aturanmahjong;
use App\Models\Aturanpembayaran;
use App\Models\MahjongScan;
use App\Models\Pengguna;
use App\Models\Rank;
use App\Models\TemanBermain;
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

        $this->post(route('admin.antrian-poin.tarik', $this->scanMenunggu(null, ['status' => MahjongScan::STATUS_CONFIRMED])))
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

    public function test_halaman_menampilkan_nama_aturan_dan_rincian_point_dari_lawan(): void
    {
        $aturan = Aturanmahjong::create([
            'kode' => 'HK-TANPA-PANGKAT',
            'nama_aturan' => 'HK Klasik Tanpa Pangkat',
            'sistem_penilaian' => 'hk',
            'is_active' => true,
        ]);

        Aturanpembayaran::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'nama' => 'Pembayaran standar',
            'pengali_nilai' => 1,
            'kali_tarik_sendiri' => 1,
            'tetap_tarik_sendiri' => 0,
            'kali_pembuang' => 2,
            'tetap_pembuang' => 0,
            'kali_lainnya' => 1,
            'tetap_lainnya' => 0,
            'is_active' => true,
        ]);

        $pemindai = $this->pengguna();
        $pemenang = $this->penggunaLain('PEMENANG');
        $lawanSatu = $this->penggunaLain('LAWAN1');
        $lawanDua = $this->penggunaLain('LAWAN2');
        $kodeBooking = 'BKG-ANTRIAN-1';

        foreach ([$pemenang, $lawanSatu, $lawanDua] as $teman) {
            TemanBermain::query()->create([
                'id_pengguna' => (string) $pemindai->id,
                'id_teman' => (string) $teman->id,
                'kode_user' => $teman->kode_user,
                'kode_booking' => $kodeBooking,
            ]);
        }

        $scan = $this->scanMenunggu($pemindai, [
            'id_pemenang' => (string) $pemenang->id,
            'id_aturanmahjong' => (string) $aturan->id,
            'kode_booking' => $kodeBooking,
            'sumber_kemenangan' => 'tarik_sendiri',
            'scoring_mode' => 'hk',
            'aturan_main' => 'HK Klasik Tanpa Pangkat',
        ]);

        $this->admin()
            ->get(route('admin.antrian-poin.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('scans.data.0.aturan.nama', 'HK Klasik Tanpa Pangkat')
                ->where('scans.data.0.aturan.mode_label', 'HK Klasik')
                ->where('scans.data.0.pembagian_point.jenis', 'Zimo (tarik sendiri)')
                ->where('scans.data.0.pembagian_point.total_diterima', 18)
                ->where('scans.data.0.pembagian_point.total_dibayar', 18)
                ->has('scans.data.0.pembagian_point.rincian', 4)
            );

        $this->admin()
            ->post(route('admin.antrian-poin.setujui', $scan))
            ->assertSessionHas('success');

        $this->admin()
            ->get(route('admin.antrian-poin.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('riwayat.0.aturan.nama', 'HK Klasik Tanpa Pangkat')
                ->where('riwayat.0.pembagian_point.total_diterima', 18)
                ->where('riwayat.0.pembagian_point.rincian.0.nama', 'Pemain PEMENANG')
                ->where('riwayat.0.pembagian_point.rincian.0.jumlah', 18)
                ->where('riwayat.0.pembagian_point.rincian.0.peran', 'penerima')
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

    public function test_admin_menarik_poin_yang_sudah_disetujui_dan_mengembalikan_ke_antrian(): void
    {
        $pengguna = $this->pengguna();
        $scan = $this->scanMenunggu($pengguna);

        $this->admin()
            ->post(route('admin.antrian-poin.setujui', $scan))
            ->assertSessionHas('success');

        $this->assertSame(6, $pengguna->refresh()->points);
        $this->assertSame(MahjongScan::STATUS_CONFIRMED, $scan->refresh()->status);
        $this->assertNotEmpty($scan->distribusi_point['poin'] ?? []);

        $this->admin()
            ->from(route('admin.antrian-poin.index'))
            ->post(route('admin.antrian-poin.tarik', $scan))
            ->assertRedirect(route('admin.antrian-poin.index'))
            ->assertSessionHas('success');

        $this->assertSame(0, $pengguna->refresh()->points);
        $this->assertSame(MahjongScan::STATUS_MENUNGGU, $scan->refresh()->status);
        $this->assertNull($scan->confirmed_at);
        $this->assertNull($scan->distribusi_point);
        $this->assertSame(0, Rank::query()->get()->sum(fn (Rank $rank): int => (int) $rank->point));
    }

    public function test_poin_yang_belum_disetujui_tidak_bisa_ditarik(): void
    {
        $pengguna = $this->pengguna();
        $scan = $this->scanMenunggu($pengguna);

        $this->admin()
            ->from(route('admin.antrian-poin.index'))
            ->post(route('admin.antrian-poin.tarik', $scan))
            ->assertRedirect(route('admin.antrian-poin.index'))
            ->assertSessionHas('error');

        $this->assertSame(0, $pengguna->refresh()->points);
        $this->assertSame(MahjongScan::STATUS_MENUNGGU, $scan->refresh()->status);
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

    private function penggunaLain(string $suffix): Pengguna
    {
        return Pengguna::create([
            'kode_user' => 'PG-ANTRIAN-'.$suffix,
            'nama_depan' => 'Pemain',
            'nama_balakang' => $suffix,
            'email' => strtolower($suffix).'@example.com',
            'nowa' => '0812000000'.random_int(10, 99),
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
