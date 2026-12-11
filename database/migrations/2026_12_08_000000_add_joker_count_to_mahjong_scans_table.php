<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jumlah joker (百搭) yang dipakai pada hand. Joker tidak punya ubin fisik
     * di aplikasi, jadi pemain mengisi jumlahnya secara manual dan ubin yang
     * digantikan tetap dimasukkan sebagai ubin biasa.
     */
    public function up(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table): void {
            $table->unsignedTinyInteger('joker_count')->default(0)->after('is_blessing');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table): void {
            $table->dropColumn('joker_count');
        });
    }
};
