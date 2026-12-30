<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengaturan tampilan layar TV venue (panel admin -> Layar TV).
     */
    public function up(): void
    {
        Schema::create('pengaturan_tvs', function (Blueprint $table) {
            $table->id();
            $table->boolean('papan_peringkat')->default(true);
            $table->boolean('papan_meja')->default(true);
            $table->boolean('slide_aktif')->default(false);
            $table->string('periode', 20)->default('today');
            $table->boolean('rotasi_otomatis')->default(false);
            $table->unsignedSmallInteger('detik_rotasi')->default(12);
            $table->unsignedSmallInteger('zoom')->default(100);
            $table->unsignedSmallInteger('jumlah_pemain')->default(10);
            $table->boolean('rayain_hand_besar')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_tvs');
    }
};
