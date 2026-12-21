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
        Schema::table('mahjong_scans', function (Blueprint $table) {
            $table->foreignId('meja_id')
                ->nullable()
                ->after('id_pembuang')
                ->constrained('mejas')
                ->nullOnDelete();
            $table->foreignId('meja_sesi_hand_id')
                ->nullable()
                ->after('meja_id')
                ->constrained('meja_sesi_hands')
                ->nullOnDelete();

            $table->index(['meja_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table) {
            $table->dropIndex(['meja_id', 'status']);
            $table->dropConstrainedForeignId('meja_sesi_hand_id');
            $table->dropConstrainedForeignId('meja_id');
        });
    }
};
