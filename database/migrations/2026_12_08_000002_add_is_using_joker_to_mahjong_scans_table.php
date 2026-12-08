<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pemain menandai manual apakah tangan memakai joker. Penanda ini
     * menentukan nilai point PB ORAMA yang dipakai.
     */
    public function up(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table): void {
            $table->boolean('is_using_joker')->default(false)->after('is_three_concealed_pungs');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table): void {
            $table->dropColumn('is_using_joker');
        });
    }
};
