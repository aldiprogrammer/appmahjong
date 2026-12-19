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
        Schema::create('meja_pemains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meja_id')->constrained('mejas')->cascadeOnDelete();
            $table->unsignedTinyInteger('kursi');
            $table->foreignId('pengguna_id')->nullable()->constrained('penggunas')->nullOnDelete();
            $table->string('nama', 100);
            $table->string('tipe', 20)->default('member');
            $table->timestamps();

            $table->unique(['meja_id', 'kursi']);
            $table->unique(['meja_id', 'pengguna_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meja_pemains');
    }
};
