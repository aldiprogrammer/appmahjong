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
        Schema::create('meja_sesi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('meja_id')->constrained('mejas')->cascadeOnDelete();
            $table->date('tanggal');
            $table->unsignedInteger('urutan')->default(1);
            $table->string('status', 20)->default('aktif');
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamps();

            $table->unique(['meja_id', 'tanggal', 'urutan']);
            $table->index(['meja_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meja_sesi');
    }
};
