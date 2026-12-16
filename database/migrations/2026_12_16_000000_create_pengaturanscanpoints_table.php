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
        Schema::create('pengaturanscanpoints', function (Blueprint $table) {
            $table->id();
            $table->boolean('wajib_kode_booking')->default(true);
            $table->unsignedSmallInteger('toleransi_menit')->default(30);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaturanscanpoints');
    }
};
