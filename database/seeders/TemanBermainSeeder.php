<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use App\Models\TemanBermain;
use App\Services\TemanBermainService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TemanBermainSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Isi contoh teman bermain untuk pengguna pertama. Tidak dipasang di
     * DatabaseSeeder karena daftar teman bersifat pribadi per akun.
     */
    public function run(): void
    {
        $pemilik = Pengguna::query()->oldest()->first();

        if (! $pemilik) {
            return;
        }

        Pengguna::query()
            ->whereKeyNot($pemilik->id)
            ->limit(TemanBermainService::BATAS_MAKSIMAL)
            ->get()
            ->each(function (Pengguna $teman) use ($pemilik): void {
                TemanBermain::query()->updateOrCreate([
                    'id_pengguna' => (string) $pemilik->id,
                    'id_teman' => (string) $teman->id,
                ], [
                    'kode_user' => $teman->kode_user,
                    'kode_booking' => 'BKG-CONTOH',
                ]);
            });
    }
}
