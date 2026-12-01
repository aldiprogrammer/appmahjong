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
        Schema::create('aturanpembayarans', function (Blueprint $table) {
            $table->id();
            $table->string('id_aturanmahjong', 11);
            $table->string('nama', 100);
            $table->string('kode', 50)->nullable();
            $table->unsignedInteger('pengali_nilai')->default(1);
            $table->unsignedInteger('kali_tarik_sendiri')->default(1);
            $table->unsignedInteger('tetap_tarik_sendiri')->default(0);
            $table->unsignedInteger('kali_pembuang')->default(2);
            $table->unsignedInteger('tetap_pembuang')->default(0);
            $table->unsignedInteger('kali_lainnya')->default(1);
            $table->unsignedInteger('tetap_lainnya')->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->index(['id_aturanmahjong', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aturanpembayarans');
    }
};
