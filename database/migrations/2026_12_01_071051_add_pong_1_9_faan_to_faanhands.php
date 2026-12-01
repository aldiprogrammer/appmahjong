<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tambahkan faan Pong 1 & 9 (Min-Max Pong) +1 ke aturan HK yang belum
     * memilikinya. Nilai faan tetap bisa diubah admin per aturan.
     */
    public function up(): void
    {
        $aturanIds = DB::table('aturanmahjongs')
            ->where('sistem_penilaian', 'hk')
            ->pluck('id');

        if ($aturanIds->isEmpty()) {
            return;
        }

        $aturanTanpaFaan = $aturanIds->filter(fn ($aturanId): bool => ! DB::table('faanhands')
            ->where('id_aturanmahjong', (string) $aturanId)
            ->where(function ($query): void {
                $query->where('inggris', 'Pong 1 & 9')
                    ->orWhere('inggris', 'Min-Max Pong')
                    ->orWhere('nama_faan', 'Pong 1 & 9');
            })
            ->exists());

        if ($aturanTanpaFaan->isEmpty()) {
            return;
        }

        $kategoriId = DB::table('kategorifaans')->where('nama', 'Aturan Rumah')->value('id');

        if ($kategoriId === null) {
            $kategoriId = DB::table('kategorifaans')->where('nama', 'Combo Tangan')->value('id');
        }

        if ($kategoriId === null) {
            $kategoriId = DB::table('kategorifaans')->insertGetId([
                'nama' => 'Aturan Rumah',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($aturanTanpaFaan as $aturanId) {
            DB::table('faanhands')->insert([
                'id_aturanmahjong' => (string) $aturanId,
                'id_kategorifaan' => (string) $kategoriId,
                'nama_faan' => 'Pong 1 & 9',
                'inggris' => 'Pong 1 & 9',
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
        DB::table('faanhands')->where('inggris', 'Pong 1 & 9')->delete();
    }
};
