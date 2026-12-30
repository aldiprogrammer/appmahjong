<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pilihan aturan mahjong aktif yang ditampilkan di layar TV (null = semua).
     */
    public function up(): void
    {
        Schema::table('pengaturan_tvs', function (Blueprint $table) {
            $table->json('aturan_tampil')->nullable()->after('periode');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_tvs', function (Blueprint $table) {
            $table->dropColumn('aturan_tampil');
        });
    }
};
