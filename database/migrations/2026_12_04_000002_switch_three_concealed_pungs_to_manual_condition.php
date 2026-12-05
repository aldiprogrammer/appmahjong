<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ubah aturan Tiga Pong Tertutup dari deteksi bentuk otomatis menjadi
     * centang manual di card Cara Menang. Susunan ubin saja tidak bisa
     * membedakan Pong mana yang tertutup dan mana yang terbuka.
     */
    public function up(): void
    {
        $syarat = json_encode([
            ['grup' => 'menang', 'kunci' => 'tiga_pong_tertutup', 'opsi' => []],
        ], JSON_UNESCAPED_UNICODE);

        DB::table('faanhands')
            ->where(function ($query): void {
                $query->where('kode', 'three concealed pungs')
                    ->orWhere('inggris', 'Three Concealed Pungs')
                    ->orWhere('nama_faan', 'Tiga Pong Tertutup');
            })
            ->update([
                'syarat' => $syarat,
                'updated_at' => now(),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $syarat = json_encode([
            ['grup' => 'set', 'kunci' => 'bentuk', 'opsi' => ['shape' => 'three-concealed-pungs']],
        ], JSON_UNESCAPED_UNICODE);

        DB::table('faanhands')
            ->where(function ($query): void {
                $query->where('kode', 'three concealed pungs')
                    ->orWhere('inggris', 'Three Concealed Pungs')
                    ->orWhere('nama_faan', 'Tiga Pong Tertutup');
            })
            ->update([
                'syarat' => $syarat,
                'updated_at' => now(),
            ]);
    }
};
