<?php

namespace Tests\Feature;

use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Booking;
use App\Models\MahjongScan;
use App\Models\Meja;
use App\Models\MejaPemain;
use App\Models\MejaSesi;
use App\Models\PanggilanStaff;
use App\Models\Pengguna;
use App\Models\Vanue;
use App\Services\MejaSesiService;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MejaPageTest extends TestCase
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

    private function buatMeja(string $kodeMeja, string $namaMeja): Meja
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

    /**
     * @param  array<string, mixed>  $tambahan
     */
    private function buatBooking(Pengguna $pengguna, Meja $meja, array $tambahan = []): Booking
    {
        return Booking::create(array_merge([
            'kode_booking' => 'BK-'.strtoupper($pengguna->kode_user),
            'id_pengguna' => (string) $pengguna->id,
            'nama_pengguna' => trim($pengguna->nama_depan.' '.$pengguna->nama_balakang),
            'id_meja' => $meja->kode_meja,
            'jam_mulai' => '11:00',
            'jam_selesai' => '13:00',
            'tgl_main' => Carbon::today()->toDateString(),
            'tgl_booking' => Carbon::today()->toDateString(),
            'sistem_pembayaran' => 'transfer',
            'harga' => '50000',
            'total_harga' => '50000',
            'bukti_pembayaran' => '',
            'status_booking' => '200',
            'status_pembayaran' => 'lunas',
            'status_hapus' => '0',
        ], $tambahan));
    }

    public function test_halaman_meja_menampilkan_meja_pertama_dengan_empat_kursi_kosong(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 12:00:00'));
        $this->buatMeja('MJ-01', 'Meja 1');

        $this->get('/meja')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Meja')
                ->has('mejas', 1)
                ->where('mejaTerpilih.kode_meja', 'MJ-01')
                ->where('mejaTerpilih.nama_meja', 'Meja 1')
                ->where('sudahDuduk', false)
                ->where('jumlahKosong', 4)
                ->has('kursi', 4)
                ->where('kursi.0', null)
            );
    }

    public function test_halaman_meja_menampilkan_pemain_yang_sedang_duduk_dan_menandai_pengguna_sendiri(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 12:00:00'));
        $meja = $this->buatMeja('MJ-01', 'Meja 1');
        $saya = $this->buatPengguna('PG-MEJA01', 'Andi');
        $teman = $this->buatPengguna('PG-MEJA02', 'Bunga');

        $this->buatBooking($saya, $meja);
        $this->buatBooking($teman, $meja, [
            'kode_booking' => 'BK-TEMAN',
            'jam_mulai' => '11:30',
            'jam_selesai' => '12:30',
        ]);

        // Booking yang sudah lewat jamnya tidak boleh mengisi kursi.
        $lewat = $this->buatPengguna('PG-MEJA03', 'Candra');
        $this->buatBooking($lewat, $meja, [
            'kode_booking' => 'BK-LEWAT',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:00',
        ]);

        $this->withSession(['pengguna_id' => $saya->id])
            ->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Meja')
                ->where('sudahDuduk', true)
                ->where('jumlahKosong', 2)
                ->has('kursi', 4)
                ->where('kursi.0.nama', 'Andi Mahjong')
                ->where('kursi.0.saya', true)
                ->where('kursi.1.nama', 'Bunga Mahjong')
                ->where('kursi.1.saya', false)
                ->where('kursi.2', null)
                ->where('kursi.3', null)
            );
    }

    public function test_halaman_meja_memilih_meja_sesuai_query(): void
    {
        $this->buatMeja('MJ-01', 'Meja 1');
        $this->buatMeja('MJ-02', 'Meja 2');

        $this->get('/meja?meja=MJ-02')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Meja')
                ->has('mejas', 2)
                ->where('mejaTerpilih.kode_meja', 'MJ-02')
                ->where('mejaTerpilih.nama_meja', 'Meja 2')
            );
    }

    public function test_kursi_menampilkan_point_setiap_pemain(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 12:00:00'));
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        $pemainBooking = $this->buatPengguna('PG-POIN01', 'Andi');
        $pemainBooking->update(['points' => 150]);
        $this->buatBooking($pemainBooking, $meja);

        $pemainManual = $this->buatPengguna('PG-POIN02', 'Budi');
        $pemainManual->update(['points' => 42]);

        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 1,
            'pengguna_id' => $pemainManual->id,
            'nama' => 'Budi Mahjong',
            'tipe' => MejaPemain::TIPE_MEMBER,
        ]);

        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 2,
            'pengguna_id' => null,
            'nama' => 'Tamu Tanpa Akun',
            'tipe' => MejaPemain::TIPE_TAMU,
        ]);

        $this->withSession(['pengguna_id' => $pemainBooking->id])
            ->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kursi.0.nama', 'Andi Mahjong')
                ->where('kursi.0.points', 150)
                ->where('kursi.1.nama', 'Budi Mahjong')
                ->where('kursi.1.points', 42)
                ->where('kursi.2.nama', 'Tamu Tanpa Akun')
                ->where('kursi.2.points', null)
                ->where('kursi.3', null)
            );
    }

    public function test_tamu_bisa_ditambahkan_ke_kursi_kosong_dan_tampil_di_meja(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 12:00:00'));
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/pemain", [
                'kursi' => 1,
                'tipe' => 'tamu',
                'nama' => 'Budi Tamu',
            ])
            ->assertRedirect('/meja?meja=MJ-01')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('meja_pemains', [
            'meja_id' => $meja->id,
            'kursi' => 1,
            'pengguna_id' => null,
            'nama' => 'Budi Tamu',
            'tipe' => 'tamu',
        ]);

        $this->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('jumlahKosong', 3)
                ->where('kursi.0', null)
                ->where('kursi.1.nama', 'Budi Tamu')
                ->where('kursi.1.tipe', 'tamu')
                ->where('kursi.1.sumber', 'manual')
                ->where('kursi.2', null)
                ->where('kursi.3', null)
            );
    }

    public function test_member_terdaftar_bisa_ditambahkan_dan_tidak_bisa_duplikat(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 12:00:00'));
        $meja = $this->buatMeja('MJ-01', 'Meja 1');
        $member = $this->buatPengguna('PG-MEMBER1', 'Siti');

        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/pemain", [
                'kursi' => 0,
                'tipe' => 'member',
                'pengguna_id' => $member->id,
            ])
            ->assertRedirect('/meja?meja=MJ-01')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('meja_pemains', [
            'meja_id' => $meja->id,
            'kursi' => 0,
            'pengguna_id' => $member->id,
            'nama' => 'Siti Mahjong',
            'tipe' => 'member',
        ]);

        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/pemain", [
                'kursi' => 2,
                'tipe' => 'member',
                'pengguna_id' => $member->id,
            ])
            ->assertSessionHasErrors('pengguna_id');

        $this->assertDatabaseCount('meja_pemains', 1);
    }

    public function test_pemain_manual_bisa_dihapus_dari_meja(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 12:00:00'));
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        $this->post("/meja/{$meja->id}/pemain", [
            'kursi' => 3,
            'tipe' => 'tamu',
            'nama' => 'Tamu Hapus',
        ]);

        $pemain = MejaPemain::query()->firstOrFail();

        $this->delete("/meja/{$meja->id}/pemain/{$pemain->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('meja_pemains', ['id' => $pemain->id]);
    }

    public function test_tidak_bisa_menambah_pemain_ke_kursi_yang_sudah_terisi(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 12:00:00'));
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        $this->post("/meja/{$meja->id}/pemain", [
            'kursi' => 2,
            'tipe' => 'tamu',
            'nama' => 'Pemain Pertama',
        ]);

        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/pemain", [
                'kursi' => 2,
                'tipe' => 'tamu',
                'nama' => 'Pemain Kedua',
            ])
            ->assertSessionHasErrors('kursi');

        $this->assertDatabaseCount('meja_pemains', 1);
    }

    public function test_pencarian_member_berdasarkan_nama_atau_kode(): void
    {
        $andi = $this->buatPengguna('PG-CARI01', 'Andi');
        $this->buatPengguna('PG-CARI02', 'Bunga');

        $this->getJson('/meja/cari-pengguna?q=Andi')
            ->assertOk()
            ->assertJsonCount(1, 'pengguna')
            ->assertJsonPath('pengguna.0.id', $andi->id)
            ->assertJsonPath('pengguna.0.kode_user', 'PG-CARI01')
            ->assertJsonPath('pengguna.0.nama', 'Andi Mahjong');

        $this->getJson('/meja/cari-pengguna?q=PG-CARI02')
            ->assertOk()
            ->assertJsonCount(1, 'pengguna')
            ->assertJsonPath('pengguna.0.nama', 'Bunga Mahjong');

        $this->getJson('/meja/cari-pengguna?q=A')
            ->assertOk()
            ->assertJsonCount(0, 'pengguna');
    }

    public function test_pemain_bisa_menukar_posisi_dan_dealer_ikut_berpindah(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 12:00:00'));
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        $this->post("/meja/{$meja->id}/pemain", [
            'kursi' => 0,
            'tipe' => 'tamu',
            'nama' => 'Pemain A',
        ]);
        $this->post("/meja/{$meja->id}/pemain", [
            'kursi' => 2,
            'tipe' => 'tamu',
            'nama' => 'Pemain B',
        ]);
        $this->post("/meja/{$meja->id}/dealer", ['kursi' => 0])
            ->assertSessionHasNoErrors();

        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/tukar-kursi", [
                'kursi_a' => 0,
                'kursi_b' => 2,
            ])
            ->assertRedirect('/meja?meja=MJ-01')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('meja_pemains', [
            'meja_id' => $meja->id,
            'kursi' => 2,
            'nama' => 'Pemain A',
        ]);
        $this->assertDatabaseHas('meja_pemains', [
            'meja_id' => $meja->id,
            'kursi' => 0,
            'nama' => 'Pemain B',
        ]);
        $this->assertDatabaseHas('mejas', [
            'id' => $meja->id,
            'dealer_kursi' => 2,
        ]);

        $this->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kursi.0.nama', 'Pemain B')
                ->where('kursi.0.dealer', false)
                ->where('kursi.2.nama', 'Pemain A')
                ->where('kursi.2.dealer', true)
            );
    }

    public function test_tukar_posisi_gagal_jika_kursi_kosong_atau_sama(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 12:00:00'));
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        $this->post("/meja/{$meja->id}/pemain", [
            'kursi' => 0,
            'tipe' => 'tamu',
            'nama' => 'Pemain A',
        ]);

        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/tukar-kursi", [
                'kursi_a' => 0,
                'kursi_b' => 1,
            ])
            ->assertSessionHasErrors('kursi');

        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/tukar-kursi", [
                'kursi_a' => 0,
                'kursi_b' => 0,
            ])
            ->assertSessionHasErrors('kursi_b');

        $this->assertDatabaseHas('meja_pemains', [
            'meja_id' => $meja->id,
            'kursi' => 0,
            'nama' => 'Pemain A',
        ]);
    }

    public function test_pemain_booking_bisa_ditukar_tetapi_tidak_bisa_dihapus_dari_halaman_meja(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 12:00:00'));
        $meja = $this->buatMeja('MJ-01', 'Meja 1');
        $member = $this->buatPengguna('PG-BOOK01', 'Andi');
        $this->buatBooking($member, $meja);

        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 0,
            'pengguna_id' => null,
            'nama' => 'Tamu Undangan',
            'tipe' => MejaPemain::TIPE_TAMU,
        ]);

        // Booking aktif mengisi kursi kosong berikutnya (kursi 1) saat meja disusun.
        $this->get('/meja?meja=MJ-01')->assertOk();

        $barisBooking = MejaPemain::query()
            ->where('meja_id', $meja->id)
            ->where('tipe', MejaPemain::TIPE_BOOKING)
            ->firstOrFail();
        $this->assertSame(1, (int) $barisBooking->kursi);

        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/tukar-kursi", [
                'kursi_a' => 0,
                'kursi_b' => 1,
            ])
            ->assertSessionHasNoErrors();

        $barisBooking->refresh();
        $this->assertSame(0, (int) $barisBooking->kursi);

        $this->assertDatabaseHas('meja_pemains', [
            'meja_id' => $meja->id,
            'kursi' => 1,
            'nama' => 'Tamu Undangan',
        ]);

        $this->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kursi.0.nama', 'Andi Mahjong')
                ->where('kursi.0.sumber', 'booking')
                ->where('kursi.0.id_pemain', null)
                ->where('kursi.1.nama', 'Tamu Undangan')
                ->where('kursi.1.sumber', 'manual')
            );

        $this->delete("/meja/{$meja->id}/pemain/{$barisBooking->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('meja_pemains', ['id' => $barisBooking->id]);
    }

    public function test_dealer_bisa_ditentukan_manual_dan_dihapus_dengan_klik_ulang(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 12:00:00'));
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        $this->post("/meja/{$meja->id}/pemain", [
            'kursi' => 2,
            'tipe' => 'tamu',
            'nama' => 'Calon Dealer',
        ]);

        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/dealer", ['kursi' => 2])
            ->assertRedirect('/meja?meja=MJ-01')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mejas', [
            'id' => $meja->id,
            'dealer_kursi' => 2,
        ]);

        $this->get('/meja?meja=MJ-01')
            ->assertInertia(fn (Assert $page) => $page
                ->where('kursi.2.dealer', true)
            );

        // Klik kursi dealer yang sama akan menghapus penanda dealer.
        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/dealer", ['kursi' => 2])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mejas', [
            'id' => $meja->id,
            'dealer_kursi' => null,
        ]);

        // Kursi kosong tidak bisa dijadikan dealer.
        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/dealer", ['kursi' => 0])
            ->assertSessionHasErrors('kursi');
    }

    public function test_kocok_dealer_memilih_kursi_yang_terisi(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 12:00:00'));
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        // Meja kosong belum bisa dikocok.
        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/dealer/kocok")
            ->assertSessionHasErrors('kursi');

        $this->post("/meja/{$meja->id}/pemain", [
            'kursi' => 0,
            'tipe' => 'tamu',
            'nama' => 'Pemain A',
        ]);
        $this->post("/meja/{$meja->id}/pemain", [
            'kursi' => 3,
            'tipe' => 'tamu',
            'nama' => 'Pemain B',
        ]);

        for ($i = 0; $i < 10; $i++) {
            $this->from('/meja?meja=MJ-01')
                ->post("/meja/{$meja->id}/dealer/kocok")
                ->assertRedirect('/meja?meja=MJ-01')
                ->assertSessionHasNoErrors();

            $meja->refresh();
            $this->assertContains((int) $meja->dealer_kursi, [0, 3]);
        }
    }

    public function test_meja_menyediakan_layanan_pesan_makanan_aturan_dan_panggil_staff(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 12:00:00'));
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        $this->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('mejaTerpilih.vanue_id', $meja->vanue_id)
                ->where('pesan_url', route('pesan', ['meja' => $meja->kode_meja]))
                ->where('aturan_url', route('aturan'))
                ->where('panggilanStaffTerakhir', null)
            );

        $this->from('/meja?meja=MJ-01')
            ->post('/panggil-staff', [
                'vanue_id' => $meja->vanue_id,
                'jenis_panggilan' => 'bantuan',
                'nomor_meja' => $meja->kode_meja,
            ])
            ->assertRedirect('/meja?meja=MJ-01')
            ->assertSessionHasNoErrors();

        $this->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('panggilanStaffTerakhir.label', 'Bantuan')
                ->where('panggilanStaffTerakhir.nomor_meja', 'MJ-01')
                ->where('panggilanStaffTerakhir.vanue_nama', 'Mahjong Center')
                ->where('panggilanStaffTerakhir.status', 'baru')
            );

        $panggilan = PanggilanStaff::query()->firstOrFail();

        $this->from('/meja?meja=MJ-01')
            ->patch("/panggil-staff/{$panggilan->id}/batal")
            ->assertRedirect('/meja?meja=MJ-01');

        $this->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('panggilanStaffTerakhir', null)
            );
    }

    public function test_meja_menampilkan_aturan_main_aktif_dan_pengguna_bisa_memilih_serta_menggantinya(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 12:00:00'));
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        $aktif = Aturanmahjong::create([
            'kode' => 'AM001',
            'nama_aturan' => 'HK New 18',
            'keterangan' => 'Aturan Hong Kong klasik.',
            'sistem_penilaian' => 'hk',
            'is_active' => true,
        ]);
        $nonaktif = Aturanmahjong::create([
            'kode' => 'AM009',
            'nama_aturan' => 'Aturan Nonaktif',
            'sistem_penilaian' => 'hk',
            'is_active' => false,
        ]);

        $this->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('mejaTerpilih.aturan_main_terpilih', null)
                ->has('aturan_main_aktif', 1)
                ->where('aturan_main_aktif.0.value', $aktif->id)
                ->where('aturan_main_aktif.0.label', 'HK New 18')
                ->where('aturan_main_aktif.0.kode', 'AM001')
                ->where('aturan_main_aktif.0.sistem', 'hk')
            );

        // Aturan nonaktif tidak dapat dipilih.
        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/aturan-main", ['aturan_id' => $nonaktif->id])
            ->assertSessionHasErrors('aturan_id');

        $this->assertDatabaseHas('mejas', [
            'id' => $meja->id,
            'aturan_main_terpilih' => null,
        ]);

        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/aturan-main", ['aturan_id' => $aktif->id])
            ->assertRedirect('/meja?meja=MJ-01')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mejas', [
            'id' => $meja->id,
            'aturan_main_terpilih' => 'HK New 18',
        ]);

        $this->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('mejaTerpilih.aturan_main_terpilih', 'HK New 18')
            );

        // Pengguna dapat mengganti aturan main yang sudah dipilih.
        $pengganti = Aturanmahjong::create([
            'kode' => 'AM010',
            'nama_aturan' => 'MCR Chinese Official',
            'sistem_penilaian' => 'mcr',
            'is_active' => true,
        ]);

        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/aturan-main", ['aturan_id' => $pengganti->id])
            ->assertRedirect('/meja?meja=MJ-01')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mejas', [
            'id' => $meja->id,
            'aturan_main_terpilih' => 'MCR Chinese Official',
        ]);
    }

    public function test_qr_meja_dapat_diakses_publik_sebagai_png(): void
    {
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        $response = $this->get(route('meja.qr', $meja));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG", $response->getContent());
    }

    public function test_siapa_menang_menolak_kursi_kosong_dan_ubin_tidak_dikenal(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => ['w1', 'w2', 'w3'],
        ])->assertStatus(422)
            ->assertJsonValidationErrors('kursi');

        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 0,
            'nama' => 'Andi Mahjong',
            'tipe' => MejaPemain::TIPE_MEMBER,
        ]);

        $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => ['w1', 'ubin-ajaib'],
        ])->assertStatus(422)
            ->assertJsonValidationErrors('tiles.1');
    }

    public function test_siapa_menang_menanyakan_bukaan_lalu_menghitung_faan_tangan_menang(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $meja = $this->buatMeja('MJ-01', 'Meja 1');
        $meja->update(['aturan_main_terpilih' => 'HK Klasik Tanpa Pangkat']);

        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 2,
            'nama' => 'Andi Mahjong',
            'tipe' => MejaPemain::TIPE_MEMBER,
        ]);

        $tiles = ['w1', 'w2', 'w3', 't4', 't5', 't6', 'b7', 'b8', 'b9', 'z1', 'z1', 'z1', 't9', 't9'];

        $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 2,
            'tiles' => $tiles,
        ])->assertOk()
            ->assertJson([
                'perlu_ditanya' => true,
                'paksa_tertutup' => false,
                'alasan' => 'berbeda',
            ]);

        $tertutup = $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 2,
            'tiles' => $tiles,
            'concealed' => true,
        ])->assertOk()
            ->assertJson([
                'nama_pemenang' => 'Andi Mahjong',
                'kursi' => 2,
                'nama_aturan' => 'HK Klasik Tanpa Pangkat',
                'concealed' => true,
                'is_winning_hand' => true,
            ])
            ->json();

        $terbuka = $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 2,
            'tiles' => $tiles,
            'concealed' => false,
        ])->assertOk()
            ->assertJson([
                'is_winning_hand' => true,
                'concealed' => false,
            ])
            ->json();

        $this->assertTrue($tertutup['is_winning_hand']);
        $this->assertGreaterThan(0, $tertutup['faan']);
        $this->assertNotEmpty($tertutup['faan_details']);
        $this->assertNotSame($tertutup['faan'], $terbuka['faan']);
    }

    public function test_halaman_meja_mengirim_daftar_kondisi_spesial_dari_aturan_aktif(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $meja = $this->buatMeja('MJ-01', 'Meja 1');
        $meja->update(['aturan_main_terpilih' => 'HK Klasik Tanpa Pangkat']);

        $this->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Meja')
                ->where('kondisi_tangan', function ($kondisi): bool {
                    $kunci = collect($kondisi)->pluck('key');

                    return $kunci->contains('threeConcealedPungs')
                        && $kunci->contains('lastTile')
                        && $kunci->contains('robbingKong')
                        && $kunci->contains('heavenly')
                        && $kunci->contains('blessing');
                })
            );
    }

    public function test_siapa_menang_menerapkan_kondisi_spesial_pada_perhitungan_faan(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $meja = $this->buatMeja('MJ-01', 'Meja 1');
        $meja->update(['aturan_main_terpilih' => 'HK Klasik Tanpa Pangkat']);

        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 0,
            'nama' => 'Andi Mahjong',
            'tipe' => MejaPemain::TIPE_MEMBER,
        ]);

        $tiles = ['w1', 'w1', 'w1', 't4', 't4', 't4', 'b7', 'b7', 'b7', 'w2', 'w3', 'w4', 't9', 't9'];

        $tanpaKondisi = $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => $tiles,
            'concealed' => true,
        ])->assertOk()->json();

        $denganKondisi = $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => $tiles,
            'concealed' => true,
            'three_concealed_pungs' => true,
            'last_tile' => true,
        ])->assertOk()->json();

        $this->assertGreaterThan($tanpaKondisi['faan'], $denganKondisi['faan']);
        $this->assertTrue($denganKondisi['kondisi_khusus']['three_concealed_pungs']);
        $this->assertTrue($denganKondisi['kondisi_khusus']['last_tile']);
        $this->assertTrue($denganKondisi['kondisi_khusus']['self_draw']);

        $labelFaan = collect($denganKondisi['faan_details'])
            ->map(fn (array $detail): string => (string) ($detail['nama_faan'] ?? $detail['label'] ?? ''))
            ->implode(' | ');

        $this->assertStringContainsString('Tiga Pong Tertutup', $labelFaan);
        $this->assertStringContainsString('Ubin terakhir dinding', $labelFaan);

        $heavenly = $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => $tiles,
            'concealed' => true,
            'heavenly' => true,
        ])->assertOk()->json();

        $this->assertTrue($heavenly['kondisi_khusus']['heavenly']);
        $this->assertTrue($heavenly['kondisi_khusus']['self_draw']);
        $this->assertTrue(collect($heavenly['faan_details'])
            ->contains(fn (array $detail): bool => ($detail['nama_faan'] ?? '') === 'Menang dari tangan awal'));
    }

    public function test_siapa_menang_tujuh_pasang_selalu_tertutup_dan_tanpa_pertanyaan_bukaan(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 3,
            'nama' => 'Budi Tamu',
            'tipe' => MejaPemain::TIPE_TAMU,
        ]);

        $tiles = ['w1', 'w1', 'w3', 'w3', 't2', 't2', 't7', 't7', 'b4', 'b4', 'b9', 'b9', 'z5', 'z5'];

        $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 3,
            'tiles' => $tiles,
        ])->assertOk()
            ->assertJson([
                'perlu_ditanya' => false,
                'paksa_tertutup' => true,
                'alasan' => 'selalu_tertutup',
            ]);

        $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 3,
            'tiles' => $tiles,
            'concealed' => true,
        ])->assertOk()
            ->assertJson([
                'nama_pemenang' => 'Budi Tamu',
                'is_winning_hand' => true,
            ]);
    }

    public function test_siapa_menang_memakai_aturan_aktif_default_bila_aturan_meja_nonaktif(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $meja = $this->buatMeja('MJ-01', 'Meja 1');
        $meja->update(['aturan_main_terpilih' => 'Aturan Lama Nonaktif']);

        Aturanmahjong::create([
            'kode' => 'AM-NONAKTIF',
            'nama_aturan' => 'Aturan Lama Nonaktif',
            'sistem_penilaian' => 'hk',
            'is_active' => false,
        ]);

        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 0,
            'nama' => 'Candra Mahjong',
            'tipe' => MejaPemain::TIPE_MEMBER,
        ]);

        $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => ['w1', 'w2', 'w3', 't4', 't5', 't6', 'b7', 'b8', 'b9', 'z1', 'z1', 'z1', 't9', 't9'],
            'concealed' => true,
        ])->assertOk()
            ->assertJson([
                'nama_aturan' => 'HK Klasik Tanpa Pangkat',
                'is_winning_hand' => true,
            ]);
    }

    public function test_halaman_meja_dapat_mengatur_angin_putaran_dengan_default_timur(): void
    {
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        $this->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Meja')
                ->where('mejaTerpilih.round_wind', 'z1')
            );

        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/angin-putaran", ['round_wind' => 'z2'])
            ->assertRedirect('/meja?meja=MJ-01')
            ->assertSessionHasNoErrors();

        $this->assertSame('z2', $meja->refresh()->round_wind);

        $this->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Meja')
                ->where('mejaTerpilih.round_wind', 'z2')
            );

        $this->from('/meja?meja=MJ-01')
            ->post("/meja/{$meja->id}/angin-putaran", ['round_wind' => 'z9'])
            ->assertSessionHasErrors('round_wind');

        $this->assertSame('z2', $meja->refresh()->round_wind);
    }

    public function test_siapa_menang_memakai_angin_putaran_meja_yang_dipilih(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $meja = $this->buatMeja('MJ-01', 'Meja 1');
        $meja->update([
            'aturan_main_terpilih' => 'HK Klasik Tanpa Pangkat',
            'round_wind' => 'z2',
        ]);

        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 0,
            'nama' => 'Andi Mahjong',
            'tipe' => MejaPemain::TIPE_MEMBER,
        ]);

        $tiles = ['w1', 'w2', 'w3', 't4', 't5', 't6', 'b7', 'b8', 'b9', 'z2', 'z2', 'z2', 't9', 't9'];

        $timur = $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'round_wind' => 'z1',
            'tiles' => $tiles,
            'concealed' => true,
        ])->assertOk()->json();

        $selatan = $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'round_wind' => 'z2',
            'tiles' => $tiles,
            'concealed' => true,
        ])->assertOk()->json();

        $this->assertGreaterThan($timur['faan'], $selatan['faan']);

        $labelSelatan = collect($selatan['faan_details'])
            ->map(fn (array $detail): string => (string) ($detail['nama_faan'] ?? $detail['label'] ?? ''))
            ->implode(' | ');

        $this->assertStringContainsString('angin putaran', strtolower($labelSelatan));

        // Payload tanpa round_wind memakai pilihan meja, bukan default Timur.
        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 0,
            'tiles' => $tiles,
            'concealed' => true,
        ])->assertOk();

        $scan = MahjongScan::query()->firstOrFail();
        $this->assertSame('z2', $scan->round_wind);
        $this->assertSame((int) $selatan['faan'], (int) $scan->faan);
    }

    public function test_halaman_meja_mengirim_mode_aturan_orama(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $meja = $this->buatMeja('MJ-01', 'Meja 1');
        $meja->update(['aturan_main_terpilih' => 'HK Klasik Tanpa Pangkat']);

        Aturanmahjong::query()->where('kode', 'AM001')->update(['sistem_penilaian' => 'pb_orama']);

        $this->get('/meja?meja=MJ-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Meja')
                ->where('mejaTerpilih.mode_aturan', 'pb_orama')
            );
    }

    public function test_siapa_menang_orama_menerima_joker_kind_dan_menyimpannya(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $meja = $this->buatMeja('MJ-01', 'Meja 1');
        $meja->update(['aturan_main_terpilih' => 'HK Klasik Tanpa Pangkat']);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturan->update(['sistem_penilaian' => 'pb_orama']);
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_point' => 0,
                'maksimal_point' => null,
            ]);

        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 0,
            'nama' => 'Andi Mahjong',
            'tipe' => MejaPemain::TIPE_MEMBER,
        ]);

        $tiles = ['w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9'];

        $tanpaJoker = $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => $tiles,
            'concealed' => false,
        ])->assertOk()
            ->assertJson([
                'is_winning_hand' => true,
                'joker_kind' => 'none',
            ])
            ->json();

        $denganJoker = $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => $tiles,
            'concealed' => false,
            'joker_kind' => 'w1',
        ])->assertOk()
            ->assertJson([
                'is_winning_hand' => true,
                'joker_kind' => 'w1',
            ])
            ->json();

        $adaDetailJoker = fn (array $hasil): bool => collect($hasil['faan_details'])
            ->contains(fn (array $detail): bool => str_contains((string) ($detail['id'] ?? ''), 'joker'));

        $this->assertFalse($adaDetailJoker($tanpaJoker));
        $this->assertTrue($adaDetailJoker($denganJoker));
        $this->assertGreaterThan($tanpaJoker['faan'], $denganJoker['faan']);

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 0,
            'tiles' => $tiles,
            'concealed' => false,
            'joker_kind' => 'w1',
        ])->assertOk()
            ->assertJson(['joker_kind' => 'w1']);

        $scan = MahjongScan::query()->firstOrFail();
        $this->assertSame('w1', $scan->joker_kind);
        $this->assertTrue((bool) $scan->is_using_joker);
        $this->assertSame((int) $denganJoker['faan'], (int) $scan->faan);
    }

    public function test_siapa_menang_orama_mengonversi_zimo_x8_dan_makan_buangan_x6(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $meja = $this->buatMeja('MJ-01', 'Meja 1');
        $meja->update(['aturan_main_terpilih' => 'HK Klasik Tanpa Pangkat']);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturan->update(['sistem_penilaian' => 'pb_orama']);
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_point' => 0,
                'maksimal_point' => null,
            ]);

        $pemenang = $this->buatPengguna('PG-ORAMA-1', 'Pemenang');
        $pembuang = $this->buatPengguna('PG-ORAMA-2', 'Pembuang');

        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 0,
            'pengguna_id' => $pemenang->id,
            'nama' => 'Pemenang',
            'tipe' => MejaPemain::TIPE_MEMBER,
        ]);
        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 1,
            'pengguna_id' => $pembuang->id,
            'nama' => 'Pembuang',
            'tipe' => MejaPemain::TIPE_MEMBER,
        ]);

        $tiles = ['w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9'];

        $zimo = $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => $tiles,
            'concealed' => false,
            'self_draw' => true,
            'joker_kind' => 'none',
        ])->assertOk()
            ->assertJson(['sumber_kemenangan' => 'tarik_sendiri'])
            ->json();

        $this->assertSame((int) $zimo['faan'] * 8, (int) $zimo['points']);

        $hu = $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => $tiles,
            'concealed' => false,
            'self_draw' => false,
            'id_pembuang' => $pembuang->id,
            'joker_kind' => 'none',
        ])->assertOk()
            ->assertJson(['sumber_kemenangan' => 'makan_buangan'])
            ->json();

        $this->assertSame((int) $hu['faan'] * 6, (int) $hu['points']);
        $this->assertSame(1, $hu['kursi_pembuang']);

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 0,
            'tiles' => $tiles,
            'concealed' => false,
            'self_draw' => false,
            'id_pembuang' => $pembuang->id,
            'joker_kind' => 'none',
        ])->assertOk()
            ->assertJsonPath('hand.kursi_pembuang', 1)
            ->assertJsonPath('hand.pembagian.0', (int) $hu['points'])
            ->assertJsonPath('hand.pembagian.1', 0);

        $scan = MahjongScan::query()->firstOrFail();
        $this->assertSame('makan_buangan', $scan->sumber_kemenangan);
        $this->assertSame((string) $pembuang->id, (string) $scan->id_pembuang);
        $this->assertSame((int) $hu['faan'], (int) $scan->faan);
        $this->assertSame((int) $hu['faan'] * 6, (int) $scan->points);
        $this->assertSame(1, (int) $scan->mejaSesiHand->kursi_pembuang);
    }

    public function test_daftar_hand_orama_makan_buangan_membagi_poin_ke_pemain_lain_dan_pembuang_nol(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $meja = $this->buatMeja('MJ-01', 'Meja 1');
        $meja->update(['aturan_main_terpilih' => 'HK Klasik Tanpa Pangkat']);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturan->update(['sistem_penilaian' => 'pb_orama']);
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_point' => 0,
                'maksimal_point' => null,
            ]);

        $nama = ['Pemenang', 'Pembuang', 'Kiri', 'Kanan'];

        foreach ($nama as $kursi => $namaPemain) {
            $pengguna = $this->buatPengguna('PG-ORAMA-'.$kursi, $namaPemain);

            MejaPemain::create([
                'meja_id' => $meja->id,
                'kursi' => $kursi,
                'pengguna_id' => $pengguna->id,
                'nama' => $namaPemain,
                'tipe' => MejaPemain::TIPE_MEMBER,
            ]);
        }

        $pembuang = MejaPemain::query()->where('meja_id', $meja->id)->where('kursi', 1)->firstOrFail();
        $tiles = ['w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9'];

        $hu = $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => $tiles,
            'concealed' => false,
            'self_draw' => false,
            'id_pembuang' => $pembuang->pengguna_id,
            'kursi_pembuang' => 1,
            'joker_kind' => 'none',
        ])->assertOk()
            ->json();

        $poinLain = (int) $hu['faan'];

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 0,
            'tiles' => $tiles,
            'concealed' => false,
            'self_draw' => false,
            'id_pembuang' => $pembuang->pengguna_id,
            'kursi_pembuang' => 1,
            'joker_kind' => 'none',
        ])->assertOk()
            ->assertJsonPath('hand.kursi_pembuang', 1)
            ->assertJsonPath('hand.pembagian', [
                (int) $hu['points'],
                0,
                $poinLain,
                $poinLain,
            ]);

        $sesi = MejaSesi::query()->with('hands')->firstOrFail();
        $payload = app(MejaSesiService::class)->payload($sesi);

        $this->assertSame(1, $payload['hands'][0]['kursi_pembuang']);
        $this->assertSame([(int) $hu['points'], 0, $poinLain, $poinLain], $payload['hands'][0]['pembagian']);
    }

    public function test_siapa_menang_orama_makan_buangan_boleh_pembuang_tamu(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $meja = $this->buatMeja('MJ-01', 'Meja 1');
        $meja->update(['aturan_main_terpilih' => 'HK Klasik Tanpa Pangkat']);

        $aturan = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturan->update(['sistem_penilaian' => 'pb_orama']);
        Aturandasarfaan::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->update([
                'minimal_point' => 0,
                'maksimal_point' => null,
            ]);

        $pemenang = $this->buatPengguna('PG-ORAMA-1', 'Pemenang');

        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 0,
            'pengguna_id' => $pemenang->id,
            'nama' => 'Pemenang',
            'tipe' => MejaPemain::TIPE_MEMBER,
        ]);
        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 1,
            'pengguna_id' => null,
            'nama' => 'Tamu Pembuang',
            'tipe' => MejaPemain::TIPE_TAMU,
        ]);

        $tiles = ['w1', 'w1', 'w1', 'w3', 'w3', 'w3', 'w5', 'w5', 'w5', 'w7', 'w7', 'w7', 'w9', 'w9'];

        $hu = $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => $tiles,
            'concealed' => false,
            'self_draw' => false,
            'pembuang_tamu' => true,
            'joker_kind' => 'none',
        ])->assertOk()
            ->assertJson([
                'sumber_kemenangan' => 'makan_buangan',
                'pembuang_tamu' => true,
            ])
            ->json();

        $this->assertNull($hu['id_pembuang']);
        $this->assertSame((int) $hu['faan'] * 6, (int) $hu['points']);

        $this->postJson("/meja/{$meja->id}/siapa-menang/simpan", [
            'kursi' => 0,
            'tiles' => $tiles,
            'concealed' => false,
            'self_draw' => false,
            'pembuang_tamu' => true,
            'joker_kind' => 'none',
        ])->assertOk();

        $scan = MahjongScan::query()->firstOrFail();
        $this->assertSame('makan_buangan', $scan->sumber_kemenangan);
        $this->assertNull($scan->id_pembuang);
        $this->assertSame((int) $hu['faan'] * 6, (int) $scan->points);
        $this->assertSame(1, (int) $scan->mejaSesiHand->kursi_pembuang);
    }

    public function test_siapa_menang_non_orama_menolak_pembuang_tamu(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 0,
            'nama' => 'Andi Mahjong',
            'tipe' => MejaPemain::TIPE_MEMBER,
        ]);

        $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => ['w1', 'w2', 'w3'],
            'concealed' => true,
            'self_draw' => false,
            'pembuang_tamu' => true,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('id_pembuang');
    }

    public function test_siapa_menang_menolak_jenis_joker_tidak_dikenal(): void
    {
        $this->seed(FaanRuleSeeder::class);
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        MejaPemain::create([
            'meja_id' => $meja->id,
            'kursi' => 0,
            'nama' => 'Andi Mahjong',
            'tipe' => MejaPemain::TIPE_MEMBER,
        ]);

        $this->postJson("/meja/{$meja->id}/siapa-menang/hitung", [
            'kursi' => 0,
            'tiles' => ['w1', 'w2', 'w3'],
            'concealed' => true,
            'joker_kind' => 'ubin-ajaib',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('joker_kind');
    }

    public function test_siapa_menang_foto_ubin_harus_berkas_gambar_dan_mengembalikan_daftar_ubin(): void
    {
        $meja = $this->buatMeja('MJ-01', 'Meja 1');

        $this->postJson("/meja/{$meja->id}/siapa-menang/foto", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('foto');

        $this->postJson("/meja/{$meja->id}/siapa-menang/foto", [
            'foto' => UploadedFile::fake()->image('ubin.jpg'),
        ])->assertOk()
            ->assertJsonStructure(['tiles', 'pesan']);
    }
}
