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
        Schema::create('panggilan_staff', function (Blueprint $table) {
            $table->id();
            $table->string('kode_user', 30)->nullable()->index();
            $table->string('jenis_panggilan', 30);
            $table->string('nomor_meja', 20);
            $table->timestamp('jam_panggilan');
            $table->string('status', 20)->default('baru')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('panggilan_staff');
    }
};
