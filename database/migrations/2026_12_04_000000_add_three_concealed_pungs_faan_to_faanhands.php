<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tambahkan faan Tiga Pong Tertutup (Three Concealed Pungs) ke aturan HK
     * New 18 dan aturan aktif yang belum memilikinya. Nilai 6 mengikuti pola
     * 三暗刻 pada HK klasik; admin tetap bisa mengubah nilainya per aturan.
     * Kondisi ini dicentang manual oleh pemain di card Cara Menang.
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

        $kategoriId = DB::table('kategorifaans')->where('nama', 'Aturan Rumah')->value('id');

        if ($kategoriId === null) {
            $kategoriId = DB::table('kategorifaans')->insertGetId([
                'nama' => 'Aturan Rumah',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $syarat = json_encode([
            ['grup' => 'menang', 'kunci' => 'tiga_pong_tertutup', 'opsi' => []],
        ], JSON_UNESCAPED_UNICODE);

        foreach ($aturanIds as $aturanId) {
            $sudahAda = DB::table('faanhands')
                ->where('id_aturanmahjong', (string) $aturanId)
                ->where(function ($query): void {
                    $query->where('kode', 'three concealed pungs')
                        ->orWhere('inggris', 'Three Concealed Pungs')
                        ->orWhere('nama_faan', 'Tiga Pong Tertutup');
                })
                ->exists();

            if ($sudahAda) {
                continue;
            }

            DB::table('faanhands')->insert([
                'id_aturanmahjong' => (string) $aturanId,
                'id_kategorifaan' => (string) $kategoriId,
                'kode' => 'three concealed pungs',
                'nama_faan' => 'Tiga Pong Tertutup',
                'inggris' => 'Three Concealed Pungs',
                'label_hasil' => '三暗刻 (Three Concealed Pungs)',
                'syarat' => $syarat,
                'is_active' => true,
                'per_kejadian' => false,
                'faan_asli' => '6',
                'faan' => '6',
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
            ->where(function ($query): void {
                $query->where('kode', 'three concealed pungs')
                    ->orWhere('inggris', 'Three Concealed Pungs');
            })
            ->delete();
    }
};
