<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyimpan kode verifikasi pendaftaran reverse OTP: pengguna mengirim
     * kode unik dari WhatsApp-nya sendiri ke WhatsApp admin.
     */
    public function up(): void
    {
        Schema::create('verifikasi_registrasis', function (Blueprint $table) {
            $table->id();
            $table->string('nowa', 20);
            $table->string('nowa_pengirim', 20)->nullable();
            $table->string('kode', 10)->unique();
            $table->string('status', 20)->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['status', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('verifikasi_registrasis');
    }
};
