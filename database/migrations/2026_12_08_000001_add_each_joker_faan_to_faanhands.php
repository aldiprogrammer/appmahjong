<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tambahkan faan Setiap Joker / Each Joker (百搭). Nilai default 1 faan per
     * joker dan tetap bisa diubah admin per aturan. Syaratnya hanya "ada joker",
     * tanpa batasan jenis atau kategori ubin.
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
            ['grup' => 'menang', 'kunci' => 'ada_joker', 'opsi' => []],
        ], JSON_UNESCAPED_UNICODE);

        foreach ($aturanIds as $aturanId) {
            $sudahAda = DB::table('faanhands')
                ->where('id_aturanmahjong', (string) $aturanId)
                ->where(function ($query): void {
                    $query->where('kode', 'each joker')
                        ->orWhere('inggris', 'Each Joker')
                        ->orWhere('nama_faan', 'Setiap Joker');
                })
                ->exists();

            if ($sudahAda) {
                continue;
            }

            DB::table('faanhands')->insert([
                'id_aturanmahjong' => (string) $aturanId,
                'id_kategorifaan' => (string) $kategoriId,
                'kode' => 'each joker',
                'nama_faan' => 'Setiap Joker',
                'inggris' => 'Each Joker',
                'label_hasil' => '百搭 (Setiap Joker)',
                'syarat' => $syarat,
                'is_active' => true,
                'per_kejadian' => true,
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
        DB::table('faanhands')
            ->where(function ($query): void {
                $query->where('kode', 'each joker')
                    ->orWhere('inggris', 'Each Joker');
            })
            ->delete();
    }
};
