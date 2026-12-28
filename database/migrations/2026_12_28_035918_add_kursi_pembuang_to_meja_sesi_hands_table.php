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
        Schema::table('meja_sesi_hands', function (Blueprint $table) {
            $table->unsignedTinyInteger('kursi_pembuang')->nullable()->after('kursi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('meja_sesi_hands', function (Blueprint $table) {
            $table->dropColumn('kursi_pembuang');
        });
    }
};
