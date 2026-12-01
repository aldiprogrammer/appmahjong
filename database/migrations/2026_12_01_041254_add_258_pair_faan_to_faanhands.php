<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tambahkan faan Pasangan 2/5/8 ke aturan HK New 18 dan aturan aktif.
     * Aturan HK klasik lain tidak diubah supaya perhitungan lamanya tetap.
     */
    public function up(): void
    {
        $aturanIds = DB::table('aturanmahjongs')
            ->where(function ($query): void {
                $query->whereRaw('LOWER(nama_aturan) LIKE ?', ['%new 18%'])
                    ->orWhere('is_active', true);
            })
            ->pluck('id');

        if ($aturanIds->isEmpty()) {
            return;
        }

        $kategoriId = DB::table('kategorifaans')->where('nama', 'Combo Tangan')->value('id');

        if ($kategoriId === null) {
            $kategoriId = DB::table('kategorifaans')->insertGetId([
                'nama' => 'Combo Tangan',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($aturanIds as $aturanId) {
            $sudahAda = DB::table('faanhands')
                ->where('id_aturanmahjong', (string) $aturanId)
                ->where('inggris', '258 Pair')
                ->exists();

            if ($sudahAda) {
                continue;
            }

            DB::table('faanhands')->insert([
                'id_aturanmahjong' => (string) $aturanId,
                'id_kategorifaan' => (string) $kategoriId,
                'nama_faan' => 'Pasangan 2/5/8',
                'inggris' => '258 Pair',
                'faan_asli' => '1',
                'faan' => '1',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('faanhands')->where('inggris', '258 Pair')->delete();
    }
};
