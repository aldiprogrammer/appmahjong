<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Lengkapi faan Empat Pong di tangan untuk aturan HK New 18 dan aturan
     * aktif yang belum memilikinya. Nilai 10 mengikuti pola All Concealed
     * Triplets pada HK New 18, bukan limit hand HK klasik.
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

        $aturanTanpaFaan = $aturanIds->filter(fn ($aturanId): bool => ! DB::table('faanhands')
            ->where('id_aturanmahjong', (string) $aturanId)
            ->where('inggris', 'Four Concealed Pungs')
            ->exists());

        if ($aturanTanpaFaan->isEmpty()) {
            return;
        }

        $kategoriId = DB::table('kategorifaans')->where('nama', 'Aturan Rumah')->value('id');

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
                'nama_faan' => 'Empat Pong di tangan',
                'inggris' => 'Four Concealed Pungs',
                'faan_asli' => '10',
                'faan' => '10',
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
        DB::table('faanhands')
            ->where('inggris', 'Four Concealed Pungs')
            ->where('faan', '10')
            ->delete();
    }
};
