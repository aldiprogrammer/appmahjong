<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Poin bisa berkurang saat aturan pembayaran poin aktif, jadi kolomnya
     * harus bisa menyimpan nilai negatif.
     */
    public function up(): void
    {
        Schema::table('penggunas', function (Blueprint $table) {
            $table->bigInteger('points')->default(0)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penggunas', function (Blueprint $table) {
            $table->unsignedBigInteger('points')->default(0)->change();
        });
    }
};
