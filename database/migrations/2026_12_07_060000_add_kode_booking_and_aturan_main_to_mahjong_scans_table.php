<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table) {
            $table->string('kode_booking', 50)->nullable()->after('id_pemenang');
            $table->string('aturan_main', 255)->nullable()->after('kode_booking');
        });
    }

    public function down(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table) {
            $table->dropColumn(['kode_booking', 'aturan_main']);
        });
    }
};
