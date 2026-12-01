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
            $table->boolean('is_double_kong')->default(false)->after('is_kong_replacement');
            $table->boolean('is_bonus_replacement')->default(false)->after('is_double_kong');
            $table->boolean('is_heavenly')->default(false)->after('is_bonus_replacement');
            $table->boolean('is_earthly')->default(false)->after('is_heavenly');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table) {
            $table->dropColumn([
                'is_double_kong',
                'is_bonus_replacement',
                'is_heavenly',
                'is_earthly',
            ]);
        });
    }
};
