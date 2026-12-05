<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tiga Pong Tertutup dicentang manual oleh pemain, jadi statusnya perlu
     * disimpan bersama kondisi tangan lainnya.
     */
    public function up(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table): void {
            $table->boolean('is_three_concealed_pungs')->default(false)->after('is_concealed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table): void {
            $table->dropColumn('is_three_concealed_pungs');
        });
    }
};
