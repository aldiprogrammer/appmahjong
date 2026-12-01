<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table) {
            $table->string('id_pemenang', 50)->nullable()->after('id_pengguna');
            $table->string('sumber_kemenangan', 20)->nullable()->after('id_pemenang');
            $table->string('id_pembuang', 50)->nullable()->after('sumber_kemenangan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table) {
            $table->dropColumn(['id_pemenang', 'sumber_kemenangan', 'id_pembuang']);
        });
    }
};
