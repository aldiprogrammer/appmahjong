<?php

namespace Tests\Feature;

use App\Models\PanggilanStaff;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PanggilanStaffTest extends TestCase
{
    use RefreshDatabase;

    public function test_jam_panggilan_staff_ditampilkan_dalam_waktu_indonesia(): void
    {
        $pengguna = Pengguna::create([
            'kode_user' => 'PG-PANGGIL01',
            'nama_depan' => 'Panggil',
            'nama_balakang' => 'Tester',
            'email' => 'panggil@example.com',
            'nowa' => '081200000099',
            'password' => bcrypt('password'),
            'status' => 'aktif',
        ]);

        // Database menyimpan UTC; halaman user harus menampilkan WIB (UTC+7).
        PanggilanStaff::create([
            'kode_user' => $pengguna->kode_user,
            'jenis_panggilan' => PanggilanStaff::JENIS_BANTUAN,
            'nomor_meja' => 'A1',
            'jam_panggilan' => Carbon::parse('2026-12-14 06:30:00', 'UTC'),
            'status' => PanggilanStaff::STATUS_BARU,
        ]);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('panggilanStaffTerakhir.jam_panggilan', '13:30')
                ->etc());
    }
}
