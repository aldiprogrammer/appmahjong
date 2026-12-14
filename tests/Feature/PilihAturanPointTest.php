<?php

namespace Tests\Feature;

use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Booking;
use App\Models\Faanhand;
use App\Models\MahjongScan;
use App\Models\Meja;
use App\Models\Pengguna;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PilihAturanPointTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<int, string>
     */
    private const TILES_MENANG = ['w1', 'w2', 'w3', 't4', 't5', 't6', 'b7', 'b8', 'b9', 'z1', 'z1', 'z1', 't9', 't9'];

    public function test_user_bisa_memilih_aturan_dari_lebih_dari_satu_aturan_aktif_untuk_faan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturanPertama = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();

        $aturanKedua = $this->buatAturanKedua($aturanPertama);

        // Kedua aturan aktif bersamaan; daftar aturan menampilkan keduanya.
        $this->assertTrue($aturanPertama->is_active);
        $this->assertTrue($aturanKedua->is_active);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScanPending($pengguna);

        // Daftar aturan aktif terkirim ke halaman user + aturan yang dipilih.
        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/HasilPoint')
                ->has('daftarAturan', 2)
                ->where('daftarAturan.1.nama', 'Aturan Dua'));

        $payloadKartu = [
            'tiles' => self::TILES_MENANG,
            'seat_wind' => 'z1',
            'self_draw' => true,
        ];

        // Faan dihitung dengan aturan pertama (default aktif pertama).
        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), $payloadKartu);

        $faanPertama = (int) $scan->refresh()->faan;

        // User memilih aturan kedua; hasil perhitungan mengikuti aturan itu.
        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.aturan', $scan), ['aturan_id' => $aturanKedua->id])
            ->assertSessionHasNoErrors();

        $scan->refresh();

        $this->assertSame($aturanKedua->id, $scan->id_aturanmahjong);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), $payloadKartu);

        $faanKedua = (int) $scan->refresh()->faan;

        $this->assertGreaterThan($faanPertama, $faanKedua);

        // Props halaman Point mencerminkan aturan yang dipilih.
        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/HasilPoint')
                ->where('aturanPoint.nama', 'Aturan Dua')
                ->where('aturanId', $aturanKedua->id)
                ->where('aturanPoint.id', $aturanKedua->id));
    }

    public function test_daftar_aturan_mengirim_batas_faan_dan_rincian_hitungan_point(): void
    {
        $aturan = Aturanmahjong::query()->create([
            'kode' => 'AM-DETAIL',
            'nama_aturan' => 'Aturan Detail',
            'sistem_penilaian' => 'hk',
            'is_active' => true,
        ]);

        Aturandasarfaan::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'minimal_faan' => 3,
            'batas_faan' => 13,
            'hitung_kelipatan' => true,
            'poin_dasar' => 2,
            'pangkat' => 3,
            'faan_dasar' => 1,
        ]);

        $pengguna = $this->buatPengguna();
        $this->buatScanPending($pengguna);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/HasilPoint')
                ->where('daftarAturan.0.minimal_faan', 3)
                ->where('daftarAturan.0.batas_faan', 13)
                ->where('daftarAturan.0.hitung_kelipatan', true)
                ->where('daftarAturan.0.poin_dasar', 2)
                ->where('daftarAturan.0.pangkat', 3)
                ->where('daftarAturan.0.faan_dasar', 1)
                ->where('daftarAturan.0.contoh_3_faan', 18));
    }

    public function test_daftar_aturan_mengirim_batas_point_pb_orama(): void
    {
        $aturan = Aturanmahjong::query()->create([
            'kode' => 'AM-PB',
            'nama_aturan' => 'PB ORAMA',
            'sistem_penilaian' => 'pb_orama',
            'is_active' => true,
        ]);

        Aturandasarfaan::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'minimal_faan' => 0,
            'batas_faan' => 0,
            'hitung_kelipatan' => false,
            'minimal_point' => 7,
            'maksimal_point' => 21,
        ]);

        $pengguna = $this->buatPengguna();
        $this->buatScanPending($pengguna);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/HasilPoint')
                ->where('daftarAturan.0.sistem_penilaian', 'pb_orama')
                ->where('daftarAturan.0.minimal_point', 7)
                ->where('daftarAturan.0.maksimal_point', 21));
    }

    public function test_user_bisa_memilih_aturan_main_di_halaman_point(): void
    {
        $pengguna = $this->buatPengguna();

        $meja = Meja::query()->create([
            'kode_meja' => 'M-BEBAS',
            'nama_meja' => 'Meja Bebas',
            'vanue_id' => null,
            'aturan_main_mode' => 'bebas',
            'aturan_main' => null,
            'aturan_main_options' => ['Riichi', 'Taiwan', 'HK Malaysia'],
        ]);

        $kodeBooking = 'BKG-BEBAS-1';

        Booking::query()->create([
            'kode_booking' => $kodeBooking,
            'id_pengguna' => (string) $pengguna->id,
            'id_meja' => (string) $meja->id,
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'tgl_main' => now()->toDateString(),
            'tgl_booking' => now()->toDateString(),
            'sistem_pembayaran' => 'transfer',
            'harga' => '50000',
            'total_harga' => '50000',
            'bukti_pembayaran' => '',
            'status_booking' => '100',
            'status_pembayaran' => 'lunas',
            'status_hapus' => '0',
        ]);

        $scan = $this->buatScanPending($pengguna);
        $scan->update(['kode_booking' => $kodeBooking, 'aturan_main' => null]);

        // Halaman Point mengirim info pilihan aturan main.
        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Point')
                ->where('aturanMain.can_change', true)
                ->where('aturanMain.mode', 'bebas')
                ->has('aturanMain.options', 3)
                ->where('aturanMain.options.0', 'Riichi'));

        // User memilih aturan main di halaman Point.
        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.aturan-main', $scan), ['aturan_main' => 'Taiwan'])
            ->assertSessionHasNoErrors();

        $scan->refresh();
        $this->assertSame('Taiwan', $scan->aturan_main);

        // Pilihan di luar daftar ditolak kalau daftar opsi disediakan.
        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.aturan-main', $scan), ['aturan_main' => 'Bogus'])
            ->assertSessionHasErrors(['aturan_main']);

        $this->assertSame('Taiwan', $scan->refresh()->aturan_main);
    }

    public function test_aturan_main_yang_dipilih_tetap_terpilih_setelah_kembali_ke_halaman_point(): void
    {
        $pengguna = $this->buatPengguna();

        $meja = Meja::query()->create([
            'kode_meja' => 'M-BEBAS-KEMBALI',
            'nama_meja' => 'Meja Bebas',
            'vanue_id' => null,
            'aturan_main_mode' => 'bebas',
            'aturan_main' => null,
            'aturan_main_options' => ['Riichi', 'Taiwan', 'HK Malaysia'],
        ]);

        $kodeBooking = 'BKG-BEBAS-KEMBALI';

        Booking::query()->create([
            'kode_booking' => $kodeBooking,
            'id_pengguna' => (string) $pengguna->id,
            'id_meja' => (string) $meja->id,
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'tgl_main' => now()->toDateString(),
            'tgl_booking' => now()->toDateString(),
            'sistem_pembayaran' => 'transfer',
            'harga' => '50000',
            'total_harga' => '50000',
            'bukti_pembayaran' => '',
            'status_booking' => '100',
            'status_pembayaran' => 'lunas',
            'status_hapus' => '0',
        ]);

        $scan = $this->buatScanPending($pengguna);
        $scan->update(['kode_booking' => $kodeBooking, 'aturan_main' => null]);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.aturan-main', $scan), ['aturan_main' => 'Taiwan'])
            ->assertSessionHasNoErrors();

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Point')
                ->where('aturanMain.current', 'Taiwan'));
    }

    public function test_pilih_aturan_menolak_aturan_yang_tidak_aktif(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturanNonaktif = Aturanmahjong::query()->create([
            'kode' => 'AM002',
            'nama_aturan' => 'Aturan Tidak Aktif',
            'sistem_penilaian' => 'hk',
            'is_active' => false,
        ]);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScanPending($pengguna);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.aturan', $scan), ['aturan_id' => $aturanNonaktif->id])
            ->assertSessionHasErrors(['aturan_id']);

        $this->assertNull($scan->refresh()->id_aturanmahjong);
    }

    public function test_aturan_meja_dipakai_otomatis_dan_tidak_bisa_diganti_lewat_pemilih_aturan_point(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturanMeja = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $aturanLain = $this->buatAturanKedua($aturanMeja);
        $pengguna = $this->buatPengguna();
        $meja = Meja::query()->create([
            'kode_meja' => 'M-TETAP',
            'nama_meja' => 'Meja Tetap',
            'vanue_id' => null,
            'aturan_main_mode' => 'tetap',
            'aturan_main' => $aturanMeja->nama_aturan,
        ]);
        $kodeBooking = 'BKG-MEJA-TETAP';
        $this->buatBooking($pengguna, $meja, $kodeBooking)
            ->update(['aturan_main' => $aturanLain->nama_aturan]);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan.manual'), [
                'kode_booking' => $kodeBooking,
                'seat_wind' => 'z1',
                'pemenang_id' => (string) $pengguna->id,
                'sumber_kemenangan' => 'tarik_sendiri',
            ])
            ->assertRedirect(route('point.hasil'))
            ->assertSessionHasNoErrors();

        $scan = MahjongScan::query()->firstOrFail();

        // Aturan meja langsung dipakai tanpa perlu memilih ulang.
        $this->assertSame($aturanMeja->nama_aturan, $scan->aturan_main);

        // Halaman hasil menandai aturan terkunci dan menyembunyikan pemilih aturan.
        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/HasilPoint')
                ->where('aturanTerkunci', true)
                ->where('aturanMain.can_change', false)
                ->where('aturanMain.current', $aturanMeja->nama_aturan));

        // Endpoint pemilih aturan point menolak perubahan.
        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.aturan', $scan), ['aturan_id' => $aturanLain->id])
            ->assertSessionHasErrors(['aturan_id']);

        $this->assertSame((string) $aturanMeja->id, (string) $scan->refresh()->id_aturanmahjong);
        $this->assertSame($aturanMeja->nama_aturan, $scan->aturan_main);
    }

    public function test_scan_dengan_kode_booking_baru_tidak_mewarisi_aturan_scan_pending_lama(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $aturanMeja = Aturanmahjong::query()->where('kode', 'AM001')->firstOrFail();
        $pengguna = $this->buatPengguna();
        $meja = Meja::query()->create([
            'kode_meja' => 'M-BARU',
            'nama_meja' => 'Meja Baru',
            'vanue_id' => null,
            'aturan_main_mode' => 'tetap',
            'aturan_main' => $aturanMeja->nama_aturan,
        ]);
        $kodeBooking = 'BKG-MEJA-BARU';
        $this->buatBooking($pengguna, $meja, $kodeBooking);

        MahjongScan::query()->create([
            'id_pengguna' => (string) $pengguna->id,
            'kode_booking' => 'BKG-MEJA-LAMA',
            'aturan_main' => 'Aturan Dua',
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => null,
            'is_winning_hand' => false,
            'points' => 0,
            'scoring_mode' => 'hk',
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
        ]);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan.manual'), [
                'kode_booking' => $kodeBooking,
                'seat_wind' => 'z1',
                'pemenang_id' => (string) $pengguna->id,
                'sumber_kemenangan' => 'tarik_sendiri',
            ])
            ->assertRedirect(route('point.hasil'))
            ->assertSessionHasNoErrors();

        $scan = MahjongScan::query()->where('kode_booking', $kodeBooking)->firstOrFail();

        $this->assertSame($aturanMeja->nama_aturan, $scan->aturan_main);
    }

    private function buatBooking(Pengguna $pengguna, Meja $meja, string $kodeBooking): Booking
    {
        $sekarang = now('Asia/Jakarta');

        return Booking::query()->create([
            'kode_booking' => $kodeBooking,
            'id_pengguna' => (string) $pengguna->id,
            'id_meja' => (string) $meja->id,
            'jam_mulai' => $sekarang->copy()->subHour()->format('H:i'),
            'jam_selesai' => $sekarang->format('H:i'),
            'tgl_main' => now()->toDateString(),
            'tgl_booking' => now()->toDateString(),
            'sistem_pembayaran' => 'transfer',
            'harga' => '50000',
            'total_harga' => '50000',
            'bukti_pembayaran' => '',
            'status_booking' => '100',
            'status_pembayaran' => 'lunas',
            'status_hapus' => '0',
        ]);
    }

    private function buatAturanKedua(Aturanmahjong $aturanPertama): Aturanmahjong
    {
        $aturanKedua = Aturanmahjong::query()->create([
            'kode' => 'AM002',
            'nama_aturan' => 'Aturan Dua',
            'sistem_penilaian' => $aturanPertama->sistem_penilaian ?: 'hk',
            'is_active' => true,
        ]);

        $dasar = $aturanPertama->aturanDasarFaans->first();

        Aturandasarfaan::query()->create([
            'id_aturanmahjong' => (string) $aturanKedua->id,
            'minimal_faan' => $dasar?->minimal_faan ?? 0,
            'batas_faan' => $dasar?->batas_faan ?? 13,
            'hitung_kelipatan' => false,
            'poin_dasar' => $dasar?->poin_dasar ?? 1,
            'pangkat' => $dasar?->pangkat ?? 2,
            'faan_dasar' => $dasar?->faan_dasar ?? 0,
        ]);

        Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturanPertama->id)
            ->get()
            ->each(function (Faanhand $faan) use ($aturanKedua): void {
                Faanhand::query()->create([
                    'id_aturanmahjong' => (string) $aturanKedua->id,
                    'id_kategorifaan' => (string) $faan->id_kategorifaan,
                    'kode' => $faan->kode,
                    'nama_faan' => $faan->nama_faan,
                    'inggris' => $faan->inggris,
                    'label_hasil' => $faan->label_hasil,
                    'pola_kartu' => $faan->pola_kartu,
                    'syarat' => $faan->syarat,
                    'is_active' => $faan->is_active,
                    'kelompok_eksklusif' => $faan->kelompok_eksklusif,
                    'menggantikan' => $faan->menggantikan,
                    'per_kejadian' => $faan->per_kejadian,
                    'faan_asli' => $faan->faan_asli,
                    'faan' => (int) $faan->faan + 1,
                ]);
            });

        return $aturanKedua;
    }

    private function buatPengguna(): Pengguna
    {
        return Pengguna::query()->create([
            'kode_user' => 'PG-ATURAN01',
            'nama_depan' => 'Point',
            'nama_balakang' => 'Tester',
            'email' => 'aturan-point@example.com',
            'nowa' => '081200000001',
            'password' => bcrypt('password'),
            'status' => 'aktif',
        ]);
    }

    private function buatScanPending(Pengguna $pengguna): MahjongScan
    {
        return MahjongScan::query()->create([
            'id_pengguna' => (string) $pengguna->id,
            'tiles' => [],
            'combinations' => [],
            'unmatched' => [],
            'message' => null,
            'is_winning_hand' => false,
            'points' => 0,
            'scoring_mode' => 'hk',
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
        ]);
    }
}
