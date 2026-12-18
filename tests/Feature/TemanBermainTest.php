<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Pengaturanscanpoint;
use App\Models\Pengguna;
use App\Models\TemanBermain;
use App\Services\TemanBermainService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TemanBermainTest extends TestCase
{
    use RefreshDatabase;

    public function test_teman_dapat_ditambahkan_dengan_kode_pengguna_manual(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK01', 'pemilik@example.com');
        $teman = $this->buatPengguna('PG-TEMAN01', 'teman@example.com');
        $pemilik->update(['points' => 12]);
        $teman->update(['points' => -4]);
        $kodeBooking = $this->buatBookingAktif();

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => 'pg-teman01',
                'kode_booking' => $kodeBooking,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Teman bermain berhasil ditambahkan.');

        $this->assertDatabaseHas('teman_bermains', [
            'id_pengguna' => (string) $pemilik->id,
            'id_teman' => (string) $teman->id,
            'kode_user' => 'PG-TEMAN01',
        ]);

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->get(route('point'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Point')
                ->where('pengguna.kode_user', 'PG-PEMILIK01')
                ->where('batasTeman', TemanBermainService::BATAS_MAKSIMAL)
                ->where('kapasitasMeja', TemanBermainService::KAPASITAS_MEJA)
                ->has('daftarMain', 2)
                ->where('daftarMain.0.kode_user', 'PG-PEMILIK01')
                ->where('daftarMain.0.points', 12)
                ->where('daftarMain.0.kamu', true)
                ->where('daftarMain.1.kode_user', 'PG-TEMAN01')
                ->where('daftarMain.1.points', -4)
                ->where('temanBermain.0.kode_user', 'PG-TEMAN01')
                ->where('temanBermain.0.nama', 'Teman Tester')
                ->etc());
    }

    public function test_qr_yang_berisi_kode_pengguna_diterima(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK02', 'pemilik2@example.com');
        $teman = $this->buatPengguna('PG-TEMAN02', 'teman2@example.com');
        $kodeBooking = $this->buatBookingAktif();

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => 'https://mahjong.test/profil?kode_user=pg-teman02',
                'kode_booking' => $kodeBooking,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('teman_bermains', [
            'id_pengguna' => (string) $pemilik->id,
            'id_teman' => (string) $teman->id,
        ]);
    }

    public function test_kode_pengguna_yang_tidak_ditemukan_ditolak(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK03', 'pemilik3@example.com');
        $kodeBooking = $this->buatBookingAktif();

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => 'PG-RAHASIA',
                'kode_booking' => $kodeBooking,
            ])
            ->assertSessionHasErrors('kode_user');

        $this->assertSame(0, TemanBermain::query()->count());
    }

    public function test_teman_yang_sudah_ditambahkan_tidak_bisa_diulang(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK04', 'pemilik4@example.com');
        $teman = $this->buatPengguna('PG-TEMAN04', 'teman4@example.com');

        $kodeBooking = $this->buatBookingAktif();
        $data = [
            'kode_user' => $teman->kode_user,
            'kode_booking' => $kodeBooking,
        ];

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), $data)
            ->assertRedirect();

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), $data)
            ->assertSessionHasErrors(['kode_user' => 'Teman ini sudah ditambahkan.']);

        $this->assertSame(1, TemanBermain::query()->count());
    }

    public function test_pengguna_tidak_bisa_menambahkan_dirinya_sendiri(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK05', 'pemilik5@example.com');
        $kodeBooking = $this->buatBookingAktif();

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => $pemilik->kode_user,
                'kode_booking' => $kodeBooking,
            ])
            ->assertSessionHasErrors([
                'kode_user' => 'Kamu tidak bisa menambahkan dirimu sendiri sebagai teman bermain.',
            ]);

        $this->assertSame(0, TemanBermain::query()->count());
    }

    public function test_penambahan_teman_dibatasi_tiga_orang_karena_meja_berisi_empat(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK06', 'pemilik6@example.com');
        $kodeBooking = $this->buatBookingAktif();

        foreach (range(1, TemanBermainService::BATAS_MAKSIMAL) as $nomor) {
            $teman = $this->buatPengguna('PG-TEMAN'.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT), "teman{$nomor}@example.com");

            $this->withSession(['pengguna_id' => $pemilik->id])
                ->post(route('point.teman.store'), [
                    'kode_user' => $teman->kode_user,
                    'kode_booking' => $kodeBooking,
                ])
                ->assertRedirect();
        }

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->get(route('point'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Point')
                ->where('kapasitasMeja', TemanBermainService::KAPASITAS_MEJA)
                ->has('temanBermain', TemanBermainService::BATAS_MAKSIMAL)
                ->has('daftarMain', TemanBermainService::KAPASITAS_MEJA)
                ->etc());

        $temanKeempat = $this->buatPengguna('PG-TEMAN04', 'teman4@example.com');

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => $temanKeempat->kode_user,
                'kode_booking' => $kodeBooking,
            ])
            ->assertSessionHasErrors([
                'kode_user' => 'Meja sudah penuh: kamu dan 3 teman (4 orang). Hapus salah satu teman dulu sebelum menambah yang baru.',
            ]);

        $this->assertSame(TemanBermainService::BATAS_MAKSIMAL, TemanBermain::query()->count());
    }

    public function test_menghapus_teman_membebas_kuota(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK07', 'pemilik7@example.com');
        $kodeBooking = $this->buatBookingAktif();
        $temanTersimpan = null;

        foreach (range(1, TemanBermainService::BATAS_MAKSIMAL) as $nomor) {
            $teman = $this->buatPengguna('PG-TEMAN'.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT), "teman{$nomor}@example.com");
            $temanTersimpan = $nomor === 1 ? $teman : $temanTersimpan;

            $this->withSession(['pengguna_id' => $pemilik->id])
                ->post(route('point.teman.store'), [
                    'kode_user' => $teman->kode_user,
                    'kode_booking' => $kodeBooking,
                ])
                ->assertRedirect();
        }

        $tersimpan = TemanBermain::query()->where('id_teman', (string) $temanTersimpan->id)->firstOrFail();

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->delete(route('point.teman.destroy', $tersimpan))
            ->assertRedirect();

        $temanBaru = $this->buatPengguna('PG-TEMAN05', 'teman5@example.com');

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => $temanBaru->kode_user,
                'kode_booking' => $kodeBooking,
            ])
            ->assertRedirect();

        $this->assertSame(TemanBermainService::BATAS_MAKSIMAL, TemanBermain::query()->count());
        $this->assertDatabaseHas('teman_bermains', [
            'id_pengguna' => (string) $pemilik->id,
            'id_teman' => (string) $temanBaru->id,
        ]);
    }

    public function test_teman_milik_pengguna_lain_tidak_bisa_dihapus(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK08', 'pemilik8@example.com');
        $lain = $this->buatPengguna('PG-PEMILIK09', 'pemilik9@example.com');
        $teman = $this->buatPengguna('PG-TEMAN08', 'teman8@example.com');
        $kodeBooking = $this->buatBookingAktif();

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => $teman->kode_user,
                'kode_booking' => $kodeBooking,
            ])
            ->assertRedirect();

        $tersimpan = TemanBermain::query()->firstOrFail();

        $this->withSession(['pengguna_id' => $lain->id])
            ->delete(route('point.teman.destroy', $tersimpan))
            ->assertNotFound();

        $this->assertSame(1, TemanBermain::query()->count());
    }

    public function test_kode_booking_wajib_diisi_sebelum_menambah_teman(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK11', 'pemilik11@example.com');
        $teman = $this->buatPengguna('PG-TEMAN10', 'teman10@example.com');

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => $teman->kode_user,
                'kode_booking' => '',
            ])
            ->assertSessionHasErrors([
                'kode_booking' => 'Kode booking wajib diisi sebelum menambah teman.',
            ]);

        $this->assertSame(0, TemanBermain::query()->count());
    }

    public function test_tambah_teman_lewat_qr_tanpa_kode_booking_pada_mode_tanpa_kode_booking(): void
    {
        Pengaturanscanpoint::query()->create([
            'wajib_kode_booking' => false,
            'toleransi_menit' => 30,
        ]);

        $pemilik = $this->buatPengguna('PG-PEMILIK18', 'pemilik18@example.com');
        $teman = $this->buatPengguna('PG-TEMAN17', 'teman17@example.com');

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => 'https://mahjong.test/profil?kode_user=pg-teman17',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Teman bermain berhasil ditambahkan.');

        $this->assertDatabaseHas('teman_bermains', [
            'id_pengguna' => (string) $pemilik->id,
            'id_teman' => (string) $teman->id,
            'kode_user' => 'PG-TEMAN17',
            'kode_booking' => null,
        ]);

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->get(route('point'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Point')
                ->where('pengaturanScanPoint.wajib_kode_booking', false)
                ->has('temanBermain', 1)
                ->has('daftarMain', 2)
                ->where('daftarMain.1.kode_user', 'PG-TEMAN17')
                ->where('kodeBookingGrup', null)
                ->etc());

        $this->withSession(['pengguna_id' => $teman->id])
            ->get(route('point'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Point')
                ->has('daftarMain', 2)
                ->where('daftarMain.0.kode_user', 'PG-PEMILIK18')
                ->where('daftarMain.0.kamu', false)
                ->where('daftarMain.1.kode_user', 'PG-TEMAN17')
                ->where('daftarMain.1.kamu', true)
                ->etc());
    }

    public function test_mode_tanpa_kode_booking_tetap_menolak_kode_booking_yang_tidak_valid(): void
    {
        Pengaturanscanpoint::query()->create([
            'wajib_kode_booking' => false,
            'toleransi_menit' => 30,
        ]);

        $pemilik = $this->buatPengguna('PG-PEMILIK19', 'pemilik19@example.com');
        $teman = $this->buatPengguna('PG-TEMAN18', 'teman18@example.com');

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => $teman->kode_user,
                'kode_booking' => 'BKG-TIDAK-ADA',
            ])
            ->assertSessionHasErrors([
                'kode_booking' => 'Kode booking tidak ditemukan.',
            ]);

        $this->assertSame(0, TemanBermain::query()->count());
    }

    public function test_tambah_teman_lewat_kode_manual_tanpa_kode_booking(): void
    {
        Pengaturanscanpoint::query()->create([
            'wajib_kode_booking' => false,
            'toleransi_menit' => 30,
        ]);

        $pemilik = $this->buatPengguna('PG-PEMILIK20', 'pemilik20@example.com');
        $teman = $this->buatPengguna('PG-TEMAN19', 'teman19@example.com');

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => 'pg-teman19',
                'kode_booking' => '',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('teman_bermains', [
            'id_pengguna' => (string) $pemilik->id,
            'id_teman' => (string) $teman->id,
            'kode_booking' => null,
        ]);
    }

    public function test_kode_booking_teman_yang_tidak_ditemukan_ditolak(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK12', 'pemilik12@example.com');
        $teman = $this->buatPengguna('PG-TEMAN11', 'teman11@example.com');

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => $teman->kode_user,
                'kode_booking' => 'BKG-TIDAK-ADA',
            ])
            ->assertSessionHasErrors([
                'kode_booking' => 'Kode booking tidak ditemukan.',
            ]);

        $this->assertSame(0, TemanBermain::query()->count());
    }

    public function test_teman_baru_ditolak_sebelum_jam_booking_dimulai(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK13', 'pemilik13@example.com');
        $teman = $this->buatPengguna('PG-TEMAN12', 'teman12@example.com');
        $kodeBooking = $this->buatBookingAktif();

        $this->travelTo(Carbon::parse('2026-11-30 08:30:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => $teman->kode_user,
                'kode_booking' => $kodeBooking,
            ])
            ->assertSessionHasErrors([
                'kode_booking' => 'Penambahan teman baru bisa dilakukan mulai jam 09:00 WIB sesuai jadwal booking.',
            ]);

        $this->assertSame(0, TemanBermain::query()->count());
    }

    public function test_teman_baru_ditolak_setelah_toleransi_tiga_puluh_menit(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK14', 'pemilik14@example.com');
        $teman = $this->buatPengguna('PG-TEMAN13', 'teman13@example.com');
        $kodeBooking = $this->buatBookingAktif();

        $this->travelTo(Carbon::parse('2026-11-30 10:31:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => $teman->kode_user,
                'kode_booking' => $kodeBooking,
            ])
            ->assertSessionHasErrors([
                'kode_booking' => 'Waktu main sudah lewat lebih dari 30 menit, penambahan teman tidak dapat dilakukan.',
            ]);

        $this->assertSame(0, TemanBermain::query()->count());
    }

    public function test_teman_baru_ditolak_pada_hari_sebelum_booking(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK15', 'pemilik15@example.com');
        $teman = $this->buatPengguna('PG-TEMAN14', 'teman14@example.com');
        $kodeBooking = $this->buatBookingAktif('BKG-TEMAN-HARI', '2026-11-21');

        $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => $teman->kode_user,
                'kode_booking' => $kodeBooking,
            ])
            ->assertSessionHasErrors([
                'kode_booking' => 'Penambahan teman baru bisa dilakukan pada hari booking, yaitu 21 November 2026 (WIB).',
            ]);

        $this->assertSame(0, TemanBermain::query()->count());
    }

    public function test_teman_baru_diterima_tepat_tiga_puluh_menit_setelah_jam_selesai(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK16', 'pemilik16@example.com');
        $teman = $this->buatPengguna('PG-TEMAN15', 'teman15@example.com');
        $kodeBooking = $this->buatBookingAktif();

        $this->travelTo(Carbon::parse('2026-11-30 10:30:00', 'Asia/Jakarta'));

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => $teman->kode_user,
                'kode_booking' => $kodeBooking,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Teman bermain berhasil ditambahkan.');

        $this->assertDatabaseHas('teman_bermains', [
            'id_pengguna' => (string) $pemilik->id,
            'id_teman' => (string) $teman->id,
        ]);
    }

    public function test_kode_booking_milik_pengguna_lain_bisa_dipakai_selama_jadwal_valid(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK17', 'pemilik17@example.com');
        $teman = $this->buatPengguna('PG-TEMAN16', 'teman16@example.com');
        $pemilikBooking = $this->buatPengguna('PG-PEMILIK-BOOKING', 'pemilik-booking@example.com');
        $kodeBooking = $this->buatBookingAktif('BKG-TEMAN-LAIN', '2026-11-30', '09:00', '10:00', $pemilikBooking);

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => $teman->kode_user,
                'kode_booking' => $kodeBooking,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('teman_bermains', [
            'id_pengguna' => (string) $pemilik->id,
            'id_teman' => (string) $teman->id,
        ]);
    }

    public function test_setiap_anggota_melihat_daftar_meja_yang_sama(): void
    {
        $a = $this->buatPengguna('PG-MEJAA', 'meja-a@example.com');
        $b = $this->buatPengguna('PG-MEJAB', 'meja-b@example.com');
        $c = $this->buatPengguna('PG-MEJAC', 'meja-c@example.com');
        $d = $this->buatPengguna('PG-MEJAD', 'meja-d@example.com');
        $kodeBooking = $this->buatBookingAktif('BKG-MEJA-BERSAMA');

        foreach ([$b, $c, $d] as $teman) {
            $this->withSession(['pengguna_id' => $a->id])
                ->post(route('point.teman.store'), [
                    'kode_user' => $teman->kode_user,
                    'kode_booking' => $kodeBooking,
                ])
                ->assertRedirect()
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(3, TemanBermain::query()->where('kode_booking', $kodeBooking)->count());

        $this->assertDaftarMejaUntuk($a, 'PG-MEJAA');
        $this->assertDaftarMejaUntuk($b, 'PG-MEJAB');
        $this->assertDaftarMejaUntuk($c, 'PG-MEJAC');
        $this->assertDaftarMejaUntuk($d, 'PG-MEJAD');
    }

    public function test_tanpa_sesi_tidak_bisa_menambah_teman(): void
    {
        $teman = $this->buatPengguna('PG-TEMAN09', 'teman9@example.com');

        $this->post(route('point.teman.store'), [
            'kode_user' => $teman->kode_user,
        ])->assertRedirect(route('login'));
    }

    public function test_profil_menyediakan_qr_dari_kode_pengguna(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK10', 'pemilik10@example.com');

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->get(route('profil'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Profil')
                ->where('pengguna.kode_user', 'PG-PEMILIK10')
                ->where('kodeQr', fn ($nilai): bool => is_string($nilai) && str_starts_with($nilai, 'data:image'))
                ->etc());
    }

    public function test_teman_melihat_kode_booking_grup_tanpa_mengetik_ulang(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK11', 'pemilik11@example.com');
        $teman = $this->buatPengguna('PG-TEMAN11', 'teman11@example.com');
        $kodeBooking = $this->buatBookingAktif();

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => $teman->kode_user,
                'kode_booking' => $kodeBooking,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Teman yang ditambahkan langsung menerima kode booking grup di
        // halaman Point, jadi tidak perlu mengetik ulang.
        $this->withSession(['pengguna_id' => $teman->id])
            ->get(route('point'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Point')
                ->where('kodeBookingGrup.kode', $kodeBooking)
                ->where('kodeBookingGrup.valid', true)
                ->has('daftarMain', 2)
                ->etc());
    }

    public function test_menambahkan_ulang_teman_dengan_kode_booking_baru_memperbarui_kode_grup(): void
    {
        $pemilik = $this->buatPengguna('PG-PEMILIK12', 'pemilik12@example.com');
        $teman = $this->buatPengguna('PG-TEMAN12', 'teman12@example.com');

        $kodeLama = $this->buatBookingAktif('BKG-TEMAN-LAMA');
        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => $teman->kode_user,
                'kode_booking' => $kodeLama,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $kodeBaru = $this->buatBookingAktif('BKG-TEMAN-BARU', '2026-12-01');

        $this->withSession(['pengguna_id' => $pemilik->id])
            ->post(route('point.teman.store'), [
                'kode_user' => $teman->kode_user,
                'kode_booking' => $kodeBaru,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Kode booking teman bermain diperbarui.');

        $this->assertSame(1, TemanBermain::query()->count());
        $this->assertDatabaseHas('teman_bermains', [
            'id_pengguna' => (string) $pemilik->id,
            'id_teman' => (string) $teman->id,
            'kode_booking' => $kodeBaru,
        ]);

        $this->withSession(['pengguna_id' => $teman->id])
            ->get(route('point'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('kodeBookingGrup.kode', $kodeBaru)
                ->where('kodeBookingGrup.valid', true)
                ->etc());
    }

    private function assertDaftarMejaUntuk(Pengguna $pengguna, string $kodeSaya): void
    {
        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Point')
                ->has('daftarMain', TemanBermainService::KAPASITAS_MEJA)
                ->where('daftarMain.0.kode_user', 'PG-MEJAA')
                ->where('daftarMain.1.kode_user', 'PG-MEJAB')
                ->where('daftarMain.2.kode_user', 'PG-MEJAC')
                ->where('daftarMain.3.kode_user', 'PG-MEJAD')
                ->where('daftarMain.0.kamu', $kodeSaya === 'PG-MEJAA')
                ->where('daftarMain.1.kamu', $kodeSaya === 'PG-MEJAB')
                ->where('daftarMain.2.kamu', $kodeSaya === 'PG-MEJAC')
                ->where('daftarMain.3.kamu', $kodeSaya === 'PG-MEJAD')
                ->where('daftarMain.0.bisa_dihapus', false)
                ->where('daftarMain.1.bisa_dihapus', $kodeSaya === 'PG-MEJAA')
                ->where('daftarMain.2.bisa_dihapus', $kodeSaya === 'PG-MEJAA')
                ->where('daftarMain.3.bisa_dihapus', $kodeSaya === 'PG-MEJAA')
                ->etc());
    }

    private function buatBookingAktif(
        string $kode = 'BKG-TEMAN-TEST',
        string $tanggal = '2026-11-30',
        string $jamMulai = '09:00',
        string $jamSelesai = '10:00',
        ?Pengguna $pemilikBooking = null,
    ): string {
        Booking::create([
            'kode_booking' => $kode,
            'id_pengguna' => $pemilikBooking ? (string) $pemilikBooking->id : null,
            'id_meja' => '1',
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'tgl_main' => $tanggal,
            'tgl_booking' => $tanggal,
            'sistem_pembayaran' => 'transfer',
            'harga' => '50000',
            'total_harga' => '50000',
            'bukti_pembayaran' => '',
            'status_booking' => '100',
            'status_pembayaran' => 'lunas',
            'status_hapus' => '0',
        ]);

        $this->travelTo(Carbon::parse($tanggal.' '.$jamMulai, 'Asia/Jakarta')->addMinutes(30));

        return $kode;
    }

    private function buatPengguna(string $kode, string $email): Pengguna
    {
        return Pengguna::create([
            'kode_user' => $kode,
            'nama_depan' => 'Teman',
            'nama_balakang' => 'Tester',
            'email' => $email,
            'nowa' => '081200000001',
            'password' => bcrypt('password'),
            'status' => 'aktif',
        ]);
    }
}
