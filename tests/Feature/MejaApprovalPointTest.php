<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Aturanmahjong;
use App\Models\Aturanpembayaran;
use App\Models\MahjongScan;
use App\Models\Meja;
use App\Models\MejaPemain;
use App\Models\MejaSesiHand;
use App\Models\Pengguna;
use App\Models\Rank;
use App\Models\Vanue;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MejaApprovalPointTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function buatPengguna(string $kodeUser, string $namaDepan): Pengguna
    {
        return Pengguna::create([
            'kode_user' => $kodeUser,
            'nama_depan' => $namaDepan,
            'nama_balakang' => 'Mahjong',
            'email' => strtolower($kodeUser).'@example.test',
            'nowa' => '08120000'.random_int(1000, 9999),
            'password' => bcrypt('password'),
            'status' => 'aktif',
            'points' => 100,
        ]);
    }

    private function buatVanue(string $nama = 'Mahjong Center'): Vanue
    {
        return Vanue::create([
            'nama' => $nama,
            'alamat' => 'Jl. Contoh No. 1',
            'logo' => 'vanues/logo.png',
            'status' => Vanue::STATUS_AKTIF,
        ]);
    }

    private function buatMeja(string $kodeMeja = 'MJ-01', string $namaMeja = 'Meja 1', ?Vanue $vanue = null): Meja
    {
        return Meja::create([
            'kode_meja' => $kodeMeja,
            'nama_meja' => $namaMeja,
            'vanue_id' => ($vanue ?? $this->buatVanue())->id,
        ]);
    }

    private function buatPemain(Meja $meja, int $kursi, string $nama, ?Pengguna $pengguna = null): MejaPemain
    {
        return MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => $kursi,
            'pengguna_id' => $pengguna?->id,
            'nama' => $nama,
            'tipe' => $pengguna ? MejaPemain::TIPE_MEMBER : MejaPemain::TIPE_TAMU,
        ]);
    }

    private function siapkanAturanHk(Meja $meja): Aturanmahjong
    {
        $this->seed(FaanRuleSeeder::class);

        $meja->update(['aturan_main_terpilih' => 'HK Klasik Tanpa Pangkat']);

        return Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
    }

    private function buatAturanPembayaran(Aturanmahjong $aturan): Aturanpembayaran
    {
        return Aturanpembayaran::create([
            'id_aturanmahjong' => (string) $aturan->id,
            'nama' => 'Pembayaran uji meja',
            'pengali_nilai' => 1,
            'kali_tarik_sendiri' => 1,
            'tetap_tarik_sendiri' => 0,
            'kali_pembuang' => 2,
            'tetap_pembuang' => 0,
            'kali_lainnya' => 1,
            'tetap_lainnya' => 0,
            'is_active' => true,
        ]);
    }

    /**
     * @return array{0: Meja, 1: Aturanmahjong, 2: array<int, Pengguna>, 3: array<int, MejaPemain>}
     */
    private function siapkanMejaEmpatPemain(): array
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 14:00:00'));

        $meja = $this->buatMeja();
        $aturan = $this->siapkanAturanHk($meja);
        $this->buatAturanPembayaran($aturan);

        $pengguna = [];
        $pemain = [];

        for ($kursi = 0; $kursi < 4; $kursi++) {
            $orang = $this->buatPengguna('PG-MEJA0'.$kursi, 'Pemain '.$kursi);
            $pengguna[] = $orang;
            $pemain[] = $this->buatPemain($meja, $kursi, 'Pemain '.$kursi.' Mahjong', $orang);
        }

        return [$meja, $aturan, $pengguna, $pemain];
    }

    /**
     * @return array<int, string>
     */
    private function ubinPemenang(): array
    {
        return ['w1', 'w2', 'w3', 't4', 't5', 't6', 'b7', 'b8', 'b9', 'z1', 'z1', 'z1', 't9', 't9'];
    }

    public function test_simpan_hand_meja_menyimpan_kondisi_spesial_yang_dipilih(): void
    {
        [$meja, $aturan, $pengguna, $pemain] = $this->siapkanMejaEmpatPemain();
        $pemenang = $pengguna[0];
        $tiles = ['w1', 'w1', 'w1', 't4', 't4', 't4', 'b7', 'b7', 'b7', 'w2', 'w3', 'w4', 't9', 't9'];

        $response = $this->withSession(['pengguna_id' => (string) $pemenang->id])
            ->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
                'kursi' => 0,
                'tiles' => $tiles,
                'concealed' => true,
                'three_concealed_pungs' => true,
                'last_tile' => true,
                'double_kong' => true,
                'kong_replacement' => true,
            ]);

        $response->assertOk()
            ->assertJsonPath('kondisi_khusus.three_concealed_pungs', true)
            ->assertJsonPath('kondisi_khusus.last_tile', true)
            ->assertJsonPath('kondisi_khusus.double_kong', true)
            ->assertJsonPath('kondisi_khusus.kong_replacement', false)
            ->assertJsonPath('kondisi_khusus.self_draw', true);

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertTrue($scan->is_three_concealed_pungs);
        $this->assertTrue($scan->is_last_tile);
        $this->assertTrue($scan->is_double_kong);
        $this->assertFalse($scan->is_kong_replacement);
        $this->assertTrue($scan->is_self_draw);
        $this->assertSame('tarik_sendiri', $scan->sumber_kemenangan);
        $this->assertSame('z4', $scan->seat_wind);
    }

    public function test_simpan_hand_meja_menolak_tiga_pong_tertutup_jika_pong_kurang_dari_tiga(): void
    {
        [$meja, $aturan, $pengguna, $pemain] = $this->siapkanMejaEmpatPemain();
        $pemenang = $pengguna[0];

        $response = $this->withSession(['pengguna_id' => (string) $pemenang->id])
            ->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
                'kursi' => 0,
                'tiles' => $this->ubinPemenang(),
                'concealed' => true,
                'three_concealed_pungs' => true,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('three_concealed_pungs');

        $this->assertStringContainsString(
            'minimal 3 pong',
            (string) $response->json('errors.three_concealed_pungs.0'),
        );
        $this->assertSame(0, MahjongScan::query()->count());
    }

    public function test_simpan_hand_meja_blessing_of_man_dihitung_makan_buangan(): void
    {
        [$meja, $aturan, $pengguna, $pemain] = $this->siapkanMejaEmpatPemain();
        $pemenang = $pengguna[1];
        $pembuang = $pengguna[0];
        $tiles = $this->ubinPemenang();

        $response = $this->withSession(['pengguna_id' => (string) $pemenang->id])
            ->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
                'kursi' => 1,
                'tiles' => $tiles,
                'concealed' => true,
                'self_draw' => true,
                'id_pembuang' => (string) $pembuang->id,
                'blessing' => true,
                'earthly' => true,
                'kong_replacement' => true,
            ]);

        $response->assertOk()
            ->assertJsonPath('sumber_kemenangan', 'makan_buangan')
            ->assertJsonPath('id_pembuang', (string) $pembuang->id)
            ->assertJsonPath('kondisi_khusus.blessing', true)
            ->assertJsonPath('kondisi_khusus.earthly', false)
            ->assertJsonPath('kondisi_khusus.kong_replacement', false)
            ->assertJsonPath('kondisi_khusus.self_draw', false);

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertTrue($scan->is_blessing);
        $this->assertFalse($scan->is_earthly);
        $this->assertFalse($scan->is_kong_replacement);
        $this->assertFalse($scan->is_self_draw);
        $this->assertSame('makan_buangan', $scan->sumber_kemenangan);
        $this->assertSame((string) $pembuang->id, (string) $scan->id_pembuang);
    }

    public function test_simpan_hand_meja_membuat_antrian_persetujuan_tanpa_langsung_menambah_point(): void
    {
        [$meja, $aturan, $pengguna, $pemain] = $this->siapkanMejaEmpatPemain();
        $pemenang = $pengguna[0];
        $tiles = $this->ubinPemenang();

        $response = $this->withSession(['pengguna_id' => (string) $pemenang->id])
            ->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
                'kursi' => 0,
                'tiles' => $tiles,
                'concealed' => true,
            ]);

        $response->assertOk()
            ->assertJsonPath('hand.nama_pemenang', 'Pemain 0 Mahjong')
            ->assertJsonPath('persetujuan.dibuat', true)
            ->assertJsonPath('persetujuan.status', MahjongScan::STATUS_MENUNGGU);

        $hand = MejaSesiHand::query()->firstOrFail();
        $scan = MahjongScan::query()->firstOrFail();

        $this->assertSame($meja->id, $scan->meja_id);
        $this->assertSame($hand->id, $scan->meja_sesi_hand_id);
        $this->assertSame((string) $pemenang->id, (string) $scan->id_pengguna);
        $this->assertSame((string) $pemenang->id, (string) $scan->id_pemenang);
        $this->assertSame('tarik_sendiri', $scan->sumber_kemenangan);
        $this->assertNull($scan->id_pembuang);
        $this->assertSame(MahjongScan::STATUS_MENUNGGU, $scan->status);
        $this->assertSame($hand->faan, $scan->faan);
        $this->assertSame($hand->points, $scan->points);
        $this->assertTrue($scan->is_winning_hand);
        $this->assertTrue($scan->is_self_draw);
        $this->assertTrue($scan->is_concealed);
        $this->assertSame('z4', $scan->seat_wind);
        $this->assertSame('z1', $scan->round_wind);
        $this->assertSame($aturan->id, $scan->id_aturanmahjong);
        $this->assertSame('HK Klasik Tanpa Pangkat', $scan->aturan_main);
        $this->assertEqualsCanonicalizing($tiles, $scan->tiles);
        $this->assertNotNull($scan->dihitung_at);
        $this->assertSame((string) $pemain[0]->id, (string) $scan->id_pemenang);

        $this->assertDatabaseCount('mahjong_scans', 1);

        foreach ($pengguna as $orang) {
            $this->assertSame(100, (int) $orang->refresh()->points);
        }
    }

    public function test_admin_menyetujui_scan_meja_membagikan_point_dan_mencatat_rank(): void
    {
        [$meja, $aturan, $pengguna, $pemain] = $this->siapkanMejaEmpatPemain();
        $pemenang = $pengguna[0];

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 0,
            'tiles' => $this->ubinPemenang(),
            'concealed' => true,
        ])->assertOk();

        $scan = MahjongScan::query()->firstOrFail();
        $nilaiDasar = (int) $scan->points;
        $this->assertGreaterThan(0, $nilaiDasar);

        $this->withSession(['admin_id' => 1])
            ->post(route('admin.antrian-poin.setujui', $scan))
            ->assertSessionHas('success');

        $scan->refresh();

        $this->assertSame(MahjongScan::STATUS_CONFIRMED, $scan->status);
        $this->assertNotNull($scan->confirmed_at);

        $distribusi = $scan->distribusi_point ?? [];

        $this->assertSame('HK Klasik Tanpa Pangkat', $distribusi['aturan_main'] ?? null);
        $this->assertSame($nilaiDasar * 3, $distribusi['poin'][$pemenang->kode_user] ?? null);
        $this->assertSame(100 + ($nilaiDasar * 3), (int) $pemenang->refresh()->points);

        for ($kursi = 1; $kursi < 4; $kursi++) {
            $lawan = $pengguna[$kursi];
            $this->assertSame(-$nilaiDasar, $distribusi['poin'][$lawan->kode_user] ?? null);
            $this->assertSame(100 - $nilaiDasar, (int) $lawan->refresh()->points);
        }

        $this->assertSame(4, Rank::query()->count());
        $this->assertDatabaseHas('ranks', [
            'kode_user' => $pemenang->kode_user,
            'point' => (string) ($nilaiDasar * 3),
        ]);
        $this->assertDatabaseHas('ranks', [
            'kode_user' => $pengguna[1]->kode_user,
            'point' => (string) (-$nilaiDasar),
        ]);
        $this->assertDatabaseCount('meja_sesi_hands', 1);
    }

    public function test_admin_menolak_scan_meja_tidak_menambah_point(): void
    {
        [$meja, $aturan, $pengguna] = $this->siapkanMejaEmpatPemain();

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 0,
            'tiles' => $this->ubinPemenang(),
            'concealed' => true,
        ])->assertOk();

        $scan = MahjongScan::query()->firstOrFail();

        $this->withSession(['admin_id' => 1])
            ->post(route('admin.antrian-poin.tolak', $scan))
            ->assertSessionHas('success');

        $this->assertSame(MahjongScan::STATUS_DITOLAK, $scan->refresh()->status);
        $this->assertSame(0, Rank::query()->count());

        foreach ($pengguna as $orang) {
            $this->assertSame(100, (int) $orang->refresh()->points);
        }
    }

    public function test_admin_menarik_point_scan_meja_mengembalikan_saldo_dan_antrian(): void
    {
        [$meja, $aturan, $pengguna] = $this->siapkanMejaEmpatPemain();
        $pemenang = $pengguna[0];

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 0,
            'tiles' => $this->ubinPemenang(),
            'concealed' => true,
        ])->assertOk();

        $scan = MahjongScan::query()->firstOrFail();
        $nilaiDasar = (int) $scan->points;

        $this->withSession(['admin_id' => 1])
            ->post(route('admin.antrian-poin.setujui', $scan))
            ->assertSessionHas('success');

        $this->withSession(['admin_id' => 1])
            ->post(route('admin.antrian-poin.tarik', $scan))
            ->assertSessionHas('success');

        $scan->refresh();

        $this->assertSame(MahjongScan::STATUS_MENUNGGU, $scan->status);
        $this->assertNull($scan->confirmed_at);
        $this->assertNull($scan->distribusi_point);

        foreach ($pengguna as $orang) {
            $this->assertSame(100, (int) $orang->refresh()->points);
        }

        $this->assertSame(8, Rank::query()->count());
        $this->assertDatabaseHas('ranks', [
            'kode_user' => $pemenang->kode_user,
            'point' => (string) (-($nilaiDasar * 3)),
        ]);
        $this->assertDatabaseHas('ranks', [
            'kode_user' => $pengguna[1]->kode_user,
            'point' => (string) $nilaiDasar,
        ]);
    }

    public function test_admin_menyetujui_scan_meja_makan_buangan_dengan_pembuang_terdaftar(): void
    {
        [$meja, $aturan, $pengguna] = $this->siapkanMejaEmpatPemain();
        $pemenang = $pengguna[0];
        $pembuang = $pengguna[1];

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 0,
            'tiles' => $this->ubinPemenang(),
            'concealed' => true,
            'self_draw' => false,
            'id_pembuang' => $pembuang->id,
        ])->assertOk()
            ->assertJsonPath('persetujuan.dibuat', true)
            ->assertJsonPath('persetujuan.status', MahjongScan::STATUS_MENUNGGU);

        $scan = MahjongScan::query()->firstOrFail();
        $nilaiDasar = (int) $scan->points;

        $this->assertSame('makan_buangan', $scan->sumber_kemenangan);
        $this->assertSame((string) $pembuang->id, (string) $scan->id_pembuang);
        $this->assertFalse($scan->is_self_draw);

        foreach ($pengguna as $orang) {
            $this->assertSame(100, (int) $orang->refresh()->points);
        }

        $this->withSession(['admin_id' => 1])
            ->post(route('admin.antrian-poin.setujui', $scan))
            ->assertSessionHas('success');

        $scan->refresh();
        $distribusi = $scan->distribusi_point ?? [];

        $this->assertSame(MahjongScan::STATUS_CONFIRMED, $scan->status);
        $this->assertSame($nilaiDasar * 4, (int) $pengguna[0]->refresh()->points - 100);
        $this->assertSame(100 - ($nilaiDasar * 2), (int) $pengguna[1]->refresh()->points);
        $this->assertSame(100 - $nilaiDasar, (int) $pengguna[2]->refresh()->points);
        $this->assertSame(100 - $nilaiDasar, (int) $pengguna[3]->refresh()->points);
        $this->assertSame($nilaiDasar * 4, $distribusi['poin'][$pemenang->kode_user] ?? null);
        $this->assertSame(-($nilaiDasar * 2), $distribusi['poin'][$pembuang->kode_user] ?? null);
    }

    public function test_pemenang_tamu_menyimpan_hand_dan_membuat_scan_persetujuan_bertanda_tamu(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 14:00:00'));
        $meja = $this->buatMeja();
        $this->siapkanAturanHk($meja);
        $pemainTamu = $this->buatPemain($meja, 2, 'Andi Tamu');

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 2,
            'tiles' => $this->ubinPemenang(),
            'concealed' => true,
        ])->assertOk()
            ->assertJsonPath('persetujuan.dibuat', true)
            ->assertJsonPath('persetujuan.status', MahjongScan::STATUS_MENUNGGU);

        $this->assertDatabaseCount('meja_sesi_hands', 1);
        $this->assertDatabaseCount('mahjong_scans', 1);

        $scan = MahjongScan::query()->firstOrFail();

        $this->assertNull($scan->id_pemenang);
        $this->assertSame('tamu', $scan->tipe_pemenang);
        $this->assertSame('Andi Tamu', $scan->nama_pemenang);
        $this->assertSame((string) $pemainTamu->id, (string) $scan->mejaSesiHand->meja_pemain_id);
        $this->assertTrue($scan->pemenangTamu());
    }

    public function test_admin_menyetujui_scan_tamu_tanpa_mengubah_saldo_pemain(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 14:00:00'));
        $meja = $this->buatMeja();
        $aturan = $this->siapkanAturanHk($meja);
        $this->buatAturanPembayaran($aturan);

        $pengguna = [];

        for ($kursi = 0; $kursi < 3; $kursi++) {
            $orang = $this->buatPengguna('PG-TAMU0'.$kursi, 'Pemain '.$kursi);
            $pengguna[] = $orang;
            $this->buatPemain($meja, $kursi, 'Pemain '.$kursi.' Mahjong', $orang);
        }

        $this->buatPemain($meja, 3, 'Andi Tamu');

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 3,
            'tiles' => $this->ubinPemenang(),
            'concealed' => true,
        ])->assertOk();

        $scan = MahjongScan::query()->firstOrFail();

        $this->withSession(['admin_id' => 1])
            ->post(route('admin.antrian-poin.setujui', $scan))
            ->assertSessionHas('success');

        $scan->refresh();

        $this->assertSame(MahjongScan::STATUS_CONFIRMED, $scan->status);
        $this->assertNotNull($scan->confirmed_at);
        $this->assertSame([], $scan->distribusi_point['poin'] ?? null);

        foreach ($pengguna as $orang) {
            $this->assertSame(100, (int) $orang->refresh()->points);
        }

        $this->assertSame(0, Rank::query()->count());

        $this->withSession(['admin_id' => 1])
            ->get(route('admin.antrian-poin.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AntrianPoin/Index')
                ->where('riwayat.0.is_tamu', true)
                ->where('riwayat.0.tipe_pemenang', 'tamu')
                ->where('riwayat.0.pemenang', 'Andi Tamu')
                ->where('riwayat.0.pembagian_point.rincian.0.peran', 'tamu')
            );
    }

    public function test_antrian_poin_menampilkan_pembeda_tamu_dan_member(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 14:00:00'));
        $meja = $this->buatMeja();
        $this->siapkanAturanHk($meja);
        $member = $this->buatPengguna('PG-MEMBER1', 'Budi');
        $this->buatPemain($meja, 0, 'Budi Mahjong', $member);
        $this->buatPemain($meja, 1, 'Cici Tamu');

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 0,
            'tiles' => $this->ubinPemenang(),
            'concealed' => true,
        ])->assertOk();

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 1,
            'tiles' => $this->ubinPemenang(),
            'concealed' => true,
        ])->assertOk();

        $this->withSession(['admin_id' => 1])
            ->get(route('admin.antrian-poin.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AntrianPoin/Index')
                ->has('scans.data', 2)
                ->where('scans.data.0.is_tamu', true)
                ->where('scans.data.0.tipe_pemenang', 'tamu')
                ->where('scans.data.0.pemenang', 'Cici Tamu')
                ->where('scans.data.1.is_tamu', false)
                ->where('scans.data.1.tipe_pemenang', 'member')
            );
    }

    public function test_hitung_tarik_sendiri_menampilkan_total_pembayaran_sesuai_aturan_aktif(): void
    {
        [$meja, $aturan, $pengguna] = $this->siapkanMejaEmpatPemain();

        $data = $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => $this->ubinPemenang(),
            'concealed' => true,
            'self_draw' => true,
        ])->assertOk()->json();

        $nilaiDasar = (int) $data['points'];
        $this->assertGreaterThan(0, $nilaiDasar);

        $this->assertSame('tarik_sendiri', $data['pembayaran_rincian']['jenis']);
        $this->assertSame($nilaiDasar, $data['pembayaran_rincian']['per_lawan']);
        $this->assertSame(3, $data['pembayaran_rincian']['jumlah_lawan']);
        $this->assertSame($nilaiDasar * 3, $data['pembayaran_rincian']['total']);
        $this->assertSame($nilaiDasar * 3, $data['pembayaran_total']);
        $this->assertSame('tarik_sendiri', $data['sumber_kemenangan']);
        $this->assertNull($data['id_pembuang']);
    }

    public function test_hitung_makan_buangan_menampilkan_total_pembayaran_dengan_pembuang_terdaftar(): void
    {
        [$meja, $aturan, $pengguna] = $this->siapkanMejaEmpatPemain();

        $data = $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => $this->ubinPemenang(),
            'concealed' => true,
            'self_draw' => false,
            'id_pembuang' => $pengguna[1]->id,
        ])->assertOk()->json();

        $nilaiDasar = (int) $data['points'];
        $this->assertGreaterThan(0, $nilaiDasar);

        $this->assertSame('makan_buangan', $data['pembayaran_rincian']['jenis']);
        $this->assertSame($nilaiDasar * 2, $data['pembayaran_rincian']['pembuang']);
        $this->assertSame($nilaiDasar, $data['pembayaran_rincian']['lainnya']);
        $this->assertSame(2, $data['pembayaran_rincian']['jumlah_lainnya']);
        $this->assertSame($nilaiDasar * 4, $data['pembayaran_rincian']['total']);
        $this->assertSame($nilaiDasar * 4, $data['pembayaran_total']);
        $this->assertSame('makan_buangan', $data['sumber_kemenangan']);
        $this->assertSame((string) $pengguna[1]->id, $data['id_pembuang']);
    }

    public function test_hitung_makan_buangan_menolak_pembuang_kosong_atau_bukan_pemain_meja(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 14:00:00'));
        $meja = $this->buatMeja();
        $aturan = $this->siapkanAturanHk($meja);
        $this->buatAturanPembayaran($aturan);

        $pengguna = [];

        for ($kursi = 0; $kursi < 4; $kursi++) {
            $orang = $this->buatPengguna('PG-VALID0'.$kursi, 'Pemain '.$kursi);
            $pengguna[] = $orang;
            $this->buatPemain($meja, $kursi, 'Pemain '.$kursi.' Mahjong', $orang);
        }

        $tidakDuduk = $this->buatPengguna('PG-LUAR01', 'Orang Luar');

        $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => $this->ubinPemenang(),
            'concealed' => true,
            'self_draw' => false,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('id_pembuang');

        $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => $this->ubinPemenang(),
            'concealed' => true,
            'self_draw' => false,
            'id_pembuang' => $tidakDuduk->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('id_pembuang');

        $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => $this->ubinPemenang(),
            'concealed' => true,
            'self_draw' => false,
            'id_pembuang' => $pengguna[0]->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('id_pembuang');
    }

    public function test_admin_venue_hanya_melihat_scan_meja_di_venue_miliknya(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 14:00:00'));

        $vanueSatu = $this->buatVanue('Venue Satu');
        $vanueDua = $this->buatVanue('Venue Dua');
        $mejaSatu = $this->buatMeja('MJ-01', 'Meja 1', $vanueSatu);
        $mejaDua = $this->buatMeja('MJ-02', 'Meja 2', $vanueDua);
        $this->siapkanAturanHk($mejaSatu);
        $this->siapkanAturanHk($mejaDua);

        $pengguna = $this->buatPengguna('PG-VENUE01', 'Andi');
        $this->buatPemain($mejaSatu, 0, 'Andi Mahjong', $pengguna);

        $this->postJson("/meja/{$mejaSatu->id}/siapa-menang/simpan", [
            'kursi' => 0,
            'tiles' => $this->ubinPemenang(),
            'concealed' => true,
        ])->assertOk();

        $scan = MahjongScan::query()->firstOrFail();

        $adminSatu = Admin::create([
            'username' => 'admin-venue-satu',
            'role' => 'admin',
            'vanue_id' => $vanueSatu->id,
            'password' => 'password',
        ]);
        $adminDua = Admin::create([
            'username' => 'admin-venue-dua',
            'role' => 'admin',
            'vanue_id' => $vanueDua->id,
            'password' => 'password',
        ]);

        $this->withSession(['admin_id' => $adminSatu->id])
            ->get(route('admin.antrian-poin.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AntrianPoin/Index')
                ->has('scans.data', 1)
                ->where('scans.data.0.id', $scan->id)
            );

        $this->withSession(['admin_id' => $adminDua->id])
            ->get(route('admin.antrian-poin.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AntrianPoin/Index')
                ->has('scans.data', 0)
            );
    }
}
