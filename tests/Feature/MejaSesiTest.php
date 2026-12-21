<?php

namespace Tests\Feature;

use App\Models\Aturanmahjong;
use App\Models\Meja;
use App\Models\MejaPemain;
use App\Models\MejaSesi;
use App\Models\MejaSesiHand;
use App\Models\Pengguna;
use App\Models\Vanue;
use App\Services\MejaSesiService;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MejaSesiTest extends TestCase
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
        ]);
    }

    private function buatMeja(string $kodeMeja = 'MJ-01', string $namaMeja = 'Meja 1'): Meja
    {
        $vanue = Vanue::create([
            'nama' => 'Mahjong Center',
            'alamat' => 'Jl. Contoh No. 1',
            'logo' => 'vanues/logo.png',
            'status' => Vanue::STATUS_AKTIF,
        ]);

        return Meja::create([
            'kode_meja' => $kodeMeja,
            'nama_meja' => $namaMeja,
            'vanue_id' => $vanue->id,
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

    /**
     * @return array<int, string>
     */
    private function ubinPemenangPertama(): array
    {
        return ['w1', 'w2', 'w3', 't4', 't5', 't6', 'b7', 'b8', 'b9', 'z1', 'z1', 'z1', 't9', 't9'];
    }

    /**
     * @return array<int, string>
     */
    private function ubinPemenangKedua(): array
    {
        return ['w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z1', 'z1', 'z1', 'w9', 'w9'];
    }

    public function test_simpan_hand_menyimpan_sesi_dan_hand_ke_database(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 14:00:00'));
        $meja = $this->buatMeja();
        $aturan = $this->siapkanAturanHk($meja);
        $pengguna = $this->buatPengguna('PG-SESI01', 'Andi');
        $pemain = $this->buatPemain($meja, 2, 'Andi Mahjong', $pengguna);
        $tiles = $this->ubinPemenangPertama();

        $sebelum = $this->get('/meja?meja=MJ-01');
        $sebelum->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('User/Meja')
            ->where('sesiMeja', null)
        );

        $response = $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 2,
            'tiles' => $tiles,
            'concealed' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('hand.nama_pemenang', 'Andi Mahjong')
            ->assertJsonPath('hand.kursi', 2)
            ->assertJsonPath('hand.concealed', true)
            ->assertJsonPath('hand.is_winning_hand', true)
            ->assertJsonPath('hand.nama_aturan', 'HK Klasik Tanpa Pangkat')
            ->assertJsonPath('sesi.tanggal', '2026-12-19')
            ->assertJsonPath('sesi.urutan', 1)
            ->assertJsonPath('sesi.status', MejaSesi::STATUS_AKTIF)
            ->assertJsonPath('sesi.ringkasan.total_hand', 1)
            ->assertJsonCount(1, 'sesi.hands');

        $data = $response->json();

        $this->assertGreaterThan(0, $data['hand']['faan']);

        $sesi = MejaSesi::query()->firstOrFail();
        $hand = MejaSesiHand::query()->firstOrFail();

        $this->assertSame($meja->id, $sesi->meja_id);
        $this->assertSame('2026-12-19', $sesi->tanggal?->toDateString());
        $this->assertSame(1, $sesi->urutan);
        $this->assertSame(MejaSesi::STATUS_AKTIF, $sesi->status);
        $this->assertNull($sesi->selesai_pada);

        $this->assertSame($sesi->id, $hand->meja_sesi_id);
        $this->assertSame($meja->id, $hand->meja_id);
        $this->assertSame($pemain->id, $hand->meja_pemain_id);
        $this->assertSame($pengguna->id, $hand->pengguna_id);
        $this->assertSame($aturan->id, $hand->id_aturanmahjong);
        $this->assertSame(1, $hand->nomor);
        $this->assertSame(2, $hand->kursi);
        $this->assertSame('Andi Mahjong', $hand->nama_pemenang);
        $this->assertSame('HK Klasik Tanpa Pangkat', $hand->nama_aturan);
        $this->assertSame('hk', $hand->mode);
        $this->assertTrue($hand->concealed);
        $this->assertTrue($hand->is_winning_hand);
        $this->assertSame($data['hand']['faan'], $hand->faan);
        $this->assertSame($data['hand']['points'], $hand->points);
        $this->assertEqualsCanonicalizing($tiles, $hand->tiles);
        $this->assertSame($data['hand']['tiles'], $hand->tiles);
        $this->assertNotEmpty($hand->faan_details);

        $this->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Meja')
                ->where('sesiMeja.id', $sesi->id)
                ->where('sesiMeja.tanggal', '2026-12-19')
                ->where('sesiMeja.ringkasan.total_hand', 1)
                ->has('sesiMeja.hands', 1)
                ->where('sesiMeja.hands.0.nama_pemenang', 'Andi Mahjong')
                ->where('sesiMeja.hands.0.nomor', 1)
            );
    }

    public function test_hand_berturut_turut_masuk_sesi_yang_sama_dan_ringkasan_menghitung_pemenang(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 14:00:00'));
        $meja = $this->buatMeja();
        $this->siapkanAturanHk($meja);
        $andi = $this->buatPengguna('PG-SESI02', 'Andi');
        $budi = $this->buatPengguna('PG-SESI03', 'Budi');

        $this->buatPemain($meja, 0, 'Andi Mahjong', $andi);
        $this->buatPemain($meja, 1, 'Budi Mahjong', $budi);

        $pertama = $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 0,
            'tiles' => $this->ubinPemenangPertama(),
            'concealed' => true,
        ])->assertOk()->json();

        $kedua = $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 1,
            'tiles' => $this->ubinPemenangKedua(),
            'concealed' => false,
        ])->assertOk()->json();

        $this->assertSame($pertama['sesi']['id'], $kedua['sesi']['id']);
        $this->assertSame(1, $pertama['hand']['nomor']);
        $this->assertSame(2, $kedua['hand']['nomor']);
        $this->assertSame(2, $kedua['sesi']['ringkasan']['total_hand']);
        $this->assertSame(2, $kedua['sesi']['ringkasan']['jumlah_pemain']);
        $this->assertCount(2, $kedua['sesi']['hands']);

        $this->assertDatabaseCount('meja_sesi', 1);
        $this->assertDatabaseCount('meja_sesi_hands', 2);

        $ringkasan = $kedua['sesi']['ringkasan'];
        $namaPemain = array_column($ringkasan['pemain'], 'nama');

        $this->assertContains('Andi Mahjong', $namaPemain);
        $this->assertContains('Budi Mahjong', $namaPemain);

        $faanTertinggi = max($pertama['hand']['faan'], $kedua['hand']['faan']);
        $namaTertinggi = $pertama['hand']['faan'] >= $kedua['hand']['faan'] ? 'Andi Mahjong' : 'Budi Mahjong';

        $this->assertSame($faanTertinggi, $ringkasan['tertinggi_faan']['nilai']);
        $this->assertSame($namaTertinggi, $ringkasan['tertinggi_faan']['nama_pemenang']);
        $this->assertSame(1, collect($ringkasan['pemain'])->firstWhere('nama', 'Andi Mahjong')['menang']);
        $this->assertSame(1, collect($ringkasan['pemain'])->firstWhere('nama', 'Budi Mahjong')['menang']);

        $this->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Meja')
                ->where('sesiMeja.ringkasan.total_hand', 2)
                ->where('sesiMeja.ringkasan.jumlah_pemain', 2)
                ->has('sesiMeja.hands', 2)
                ->where('sesiMeja.hands.0.nomor', 1)
                ->where('sesiMeja.hands.1.nomor', 2)
            );
    }

    public function test_ringkasan_sesi_mengurutkan_pemain_dan_menentukan_skor_tertinggi(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 15:00:00'));
        $meja = $this->buatMeja();
        $sesi = MejaSesi::create([
            'meja_id' => $meja->id,
            'tanggal' => '2026-12-19',
            'urutan' => 1,
            'status' => MejaSesi::STATUS_AKTIF,
        ]);

        $andi = $this->buatPengguna('PG-RINGKASAN01', 'Andi');
        $budi = $this->buatPengguna('PG-RINGKASAN02', 'Budi');

        $baris = [
            ['pengguna_id' => $andi->id, 'nama_pemenang' => 'Andi Mahjong', 'nomor' => 1, 'faan' => 4, 'points' => 0, 'mode' => 'hk'],
            ['pengguna_id' => $budi->id, 'nama_pemenang' => 'Budi Mahjong', 'nomor' => 2, 'faan' => 6, 'points' => 0, 'mode' => 'hk'],
            ['pengguna_id' => $andi->id, 'nama_pemenang' => 'Andi Mahjong', 'nomor' => 3, 'faan' => 3, 'points' => 0, 'mode' => 'hk'],
            ['pengguna_id' => null, 'nama_pemenang' => 'Cici Tamu', 'nomor' => 4, 'faan' => 5, 'points' => 8, 'mode' => 'pb_orama'],
            ['pengguna_id' => $budi->id, 'nama_pemenang' => 'Budi Mahjong', 'nomor' => 5, 'faan' => 2, 'points' => 2, 'mode' => 'pb_orama'],
        ];

        foreach ($baris as $item) {
            MejaSesiHand::create([
                'meja_sesi_id' => $sesi->id,
                'meja_id' => $meja->id,
                'pengguna_id' => $item['pengguna_id'],
                'nomor' => $item['nomor'],
                'kursi' => 0,
                'nama_pemenang' => $item['nama_pemenang'],
                'mode' => $item['mode'],
                'faan' => $item['faan'],
                'points' => $item['points'],
                'tiles' => ['w1', 'w2', 'w3'],
            ]);
        }

        $payload = app(MejaSesiService::class)->payload($sesi);
        $ringkasan = $payload['ringkasan'];

        $this->assertSame(5, $ringkasan['total_hand']);
        $this->assertSame(3, $ringkasan['jumlah_pemain']);
        $this->assertSame(['Cici Tamu', 'Budi Mahjong', 'Andi Mahjong'], array_column($ringkasan['pemain'], 'nama'));

        $this->assertSame([
            'nama' => 'Cici Tamu',
            'pengguna_id' => null,
            'menang' => 1,
            'total_faan' => 5,
            'total_points' => 8,
            'tertinggi_faan' => 5,
            'tertinggi_points' => 8,
        ], $ringkasan['pemain'][0]);

        $this->assertSame([
            'nama' => 'Budi Mahjong',
            'pengguna_id' => $budi->id,
            'menang' => 2,
            'total_faan' => 8,
            'total_points' => 2,
            'tertinggi_faan' => 6,
            'tertinggi_points' => 2,
        ], $ringkasan['pemain'][1]);

        $this->assertSame([
            'nama' => 'Andi Mahjong',
            'pengguna_id' => $andi->id,
            'menang' => 2,
            'total_faan' => 7,
            'total_points' => 0,
            'tertinggi_faan' => 4,
            'tertinggi_points' => 0,
        ], $ringkasan['pemain'][2]);

        $this->assertSame([
            'nilai' => 6,
            'nama_pemenang' => 'Budi Mahjong',
            'nomor' => 2,
        ], $ringkasan['tertinggi_faan']);

        $this->assertSame([
            'nilai' => 8,
            'nama_pemenang' => 'Cici Tamu',
            'nomor' => 4,
        ], $ringkasan['tertinggi_points']);
    }

    public function test_meja_berbeda_dan_tanggal_berbeda_memiliki_sesi_terpisah(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 14:00:00'));
        $mejaSatu = $this->buatMeja('MJ-01', 'Meja 1');
        $mejaDua = $this->buatMeja('MJ-02', 'Meja 2');
        $this->siapkanAturanHk($mejaSatu);
        $this->siapkanAturanHk($mejaDua);

        $this->buatPemain($mejaSatu, 0, 'Andi Mahjong');
        $this->buatPemain($mejaDua, 1, 'Budi Mahjong');

        $handSatu = $this->postJson("/meja/{$mejaSatu->id}/siapa-menang/simpan", [
            'kursi' => 0,
            'tiles' => $this->ubinPemenangPertama(),
            'concealed' => true,
        ])->assertOk()->json();

        $handDua = $this->postJson("/meja/{$mejaDua->id}/siapa-menang/simpan", [
            'kursi' => 1,
            'tiles' => $this->ubinPemenangKedua(),
            'concealed' => true,
        ])->assertOk()->json();

        $this->assertNotSame($handSatu['sesi']['id'], $handDua['sesi']['id']);
        $this->assertSame(1, MejaSesi::query()->where('meja_id', $mejaSatu->id)->value('urutan'));
        $this->assertSame(1, MejaSesi::query()->where('meja_id', $mejaDua->id)->value('urutan'));
        $this->assertDatabaseCount('meja_sesi', 2);
        $this->assertDatabaseCount('meja_sesi_hands', 2);

        Carbon::setTestNow(Carbon::parse('2026-12-20 10:00:00'));

        $handBesok = $this->postJson("/meja/{$mejaSatu->id}/siapa-menang/simpan", [
            'kursi' => 0,
            'tiles' => $this->ubinPemenangPertama(),
            'concealed' => true,
        ])->assertOk()->json();

        $this->assertNotSame($handSatu['sesi']['id'], $handBesok['sesi']['id']);
        $this->assertSame('2026-12-20', $handBesok['sesi']['tanggal']);
        $this->assertSame(1, $handBesok['sesi']['urutan']);
        $this->assertSame(1, $handBesok['sesi']['ringkasan']['total_hand']);

        $sesiLama = MejaSesi::query()->findOrFail($handSatu['sesi']['id']);
        $this->assertSame(MejaSesi::STATUS_SELESAI, $sesiLama->status);
        $this->assertNotNull($sesiLama->selesai_pada);
        $this->assertSame(3, MejaSesi::query()->count());
        $this->assertSame(3, MejaSesiHand::query()->count());
    }

    public function test_kosongkan_sesi_menyembunyikan_riwayat_dan_hand_berikutnya_memulai_sesi_baru(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 14:00:00'));
        $meja = $this->buatMeja();
        $this->siapkanAturanHk($meja);
        $this->buatPemain($meja, 2, 'Andi Mahjong');

        $pertama = $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 2,
            'tiles' => $this->ubinPemenangPertama(),
            'concealed' => true,
        ])->assertOk()->json();

        $meja->update(['dealer_kursi' => 2]);
        $sesiAwal = MejaSesi::query()->findOrFail($pertama['sesi']['id']);

        $this->deleteJson("/meja/{$meja->id}/sesi")
            ->assertOk()
            ->assertJsonPath('message', 'Sesi main selesai. Riwayat hand disembunyikan dan susunan meja dikosongkan.')
            ->assertJsonPath('sesi', null);

        $sesiAwal->refresh();
        $this->assertSame(MejaSesi::STATUS_SELESAI, $sesiAwal->status);
        $this->assertNotNull($sesiAwal->selesai_pada);
        $this->assertDatabaseCount('meja_sesi', 1);
        $this->assertDatabaseCount('meja_sesi_hands', 1);
        $this->assertDatabaseCount('meja_pemains', 0);
        $meja->refresh();
        $this->assertNull($meja->dealer_kursi);

        $this->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Meja')
                ->where('sesiMeja', null)
            );

        $this->buatPemain($meja, 2, 'Andi Mahjong');

        $kedua = $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 2,
            'tiles' => $this->ubinPemenangPertama(),
            'concealed' => false,
        ])->assertOk()->json();

        $this->assertNotSame($pertama['sesi']['id'], $kedua['sesi']['id']);
        $this->assertSame(2, $kedua['sesi']['urutan']);
        $this->assertSame(1, $kedua['sesi']['ringkasan']['total_hand']);
        $this->assertSame(2, MejaSesi::query()->count());
        $this->assertSame(2, MejaSesiHand::query()->count());
        $this->assertSame(1, MejaSesiHand::query()->where('meja_sesi_id', $pertama['sesi']['id'])->count());
        $this->assertSame(1, MejaSesiHand::query()->where('meja_sesi_id', $kedua['sesi']['id'])->count());
    }

    public function test_selesai_main_dari_halaman_mengembalikan_redirect_dengan_pesan(): void
    {
        $meja = $this->buatMeja();
        $this->buatPemain($meja, 1, 'Andi Mahjong');

        $this->from('/meja?meja=MJ-01')
            ->delete("/meja/{$meja->id}/sesi")
            ->assertRedirect('/meja?meja=MJ-01')
            ->assertSessionHas('success', 'Sesi main selesai. Riwayat hand disembunyikan dan susunan meja dikosongkan.');

        $this->assertDatabaseCount('meja_pemains', 0);
    }

    public function test_simpan_hand_menolak_data_tidak_valid_tanpa_membuat_sesi(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 14:00:00'));
        $meja = $this->buatMeja();
        $this->siapkanAturanHk($meja);

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 2,
            'tiles' => $this->ubinPemenangPertama(),
        ])->assertStatus(422)
            ->assertJsonValidationErrors('concealed');

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 2,
            'tiles' => $this->ubinPemenangPertama(),
            'concealed' => true,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('kursi');

        $this->buatPemain($meja, 2, 'Andi Mahjong');

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 2,
            'tiles' => ['w1', 'w2', 'w3'],
            'concealed' => true,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('tiles');

        $this->assertDatabaseCount('meja_sesi', 0);
        $this->assertDatabaseCount('meja_sesi_hands', 0);
    }

    public function test_menghapus_pemain_tidak_menghapus_riwayat_hand(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 14:00:00'));
        $meja = $this->buatMeja();
        $this->siapkanAturanHk($meja);
        $pemain = $this->buatPemain($meja, 2, 'Andi Mahjong');

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 2,
            'tiles' => $this->ubinPemenangPertama(),
            'concealed' => true,
        ])->assertOk();

        $this->delete("/meja/{$meja->id}/pemain/{$pemain->id}")
            ->assertRedirect();

        $hand = MejaSesiHand::query()->firstOrFail();

        $this->assertNull($hand->meja_pemain_id);
        $this->assertSame('Andi Mahjong', $hand->nama_pemenang);
        $this->assertDatabaseCount('meja_sesi_hands', 1);
        $this->assertDatabaseCount('meja_sesi', 1);
    }
}
