<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Simpan identitas pemenang tamu (tanpa akun) agar bisa dibedakan dari
     * pemenang member di antrian poin.
     */
    public function up(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table): void {
            $table->string('tipe_pemenang', 10)->nullable()->after('id_pemenang');
            $table->string('nama_pemenang', 100)->nullable()->after('tipe_pemenang');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table): void {
            $table->dropColumn(['tipe_pemenang', 'nama_pemenang']);
        });
    }
};
