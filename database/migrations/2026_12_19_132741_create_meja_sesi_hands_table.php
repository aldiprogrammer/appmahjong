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
        Schema::create('meja_sesi_hands', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('meja_sesi_id')->constrained('meja_sesi')->cascadeOnDelete();
            $table->foreignId('meja_id')->constrained('mejas')->cascadeOnDelete();
            $table->foreignId('meja_pemain_id')->nullable()->constrained('meja_pemains')->nullOnDelete();
            $table->foreignId('pengguna_id')->nullable()->constrained('penggunas')->nullOnDelete();
            $table->foreignId('id_aturanmahjong')->nullable()->constrained('aturanmahjongs')->nullOnDelete();
            $table->unsignedInteger('nomor');
            $table->unsignedTinyInteger('kursi');
            $table->string('nama_pemenang', 100);
            $table->string('nama_aturan', 255)->nullable();
            $table->string('mode', 30);
            $table->string('scoring_mode', 30)->nullable();
            $table->boolean('concealed')->default(false);
            $table->boolean('is_winning_hand')->default(true);
            $table->integer('faan')->default(0);
            $table->integer('points')->default(0);
            $table->json('tiles');
            $table->json('faan_details')->nullable();
            $table->json('combinations')->nullable();
            $table->json('unmatched')->nullable();
            $table->text('message')->nullable();
            $table->timestamps();

            $table->unique(['meja_sesi_id', 'nomor']);
            $table->index(['meja_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meja_sesi_hands');
    }
};
