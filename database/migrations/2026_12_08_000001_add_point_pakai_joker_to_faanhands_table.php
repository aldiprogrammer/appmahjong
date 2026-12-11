<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PB ORAMA memakai point per kondisi. Nilai saat memakai joker bisa
     * berbeda dari nilai tanpa joker, sehingga perlu kolom terpisah.
     */
    public function up(): void
    {
        Schema::table('faanhands', function (Blueprint $table): void {
            $table->unsignedInteger('point_pakai_joker')->nullable()->after('faan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('faanhands', function (Blueprint $table): void {
            $table->dropColumn('point_pakai_joker');
        });
    }
};
