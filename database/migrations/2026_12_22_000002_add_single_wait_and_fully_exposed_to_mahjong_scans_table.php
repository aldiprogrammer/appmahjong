<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table): void {
            $table->boolean('is_single_wait')->default(false)->after('is_three_concealed_pungs');
            $table->boolean('is_fully_exposed')->default(false)->after('is_single_wait');
        });
    }

    public function down(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table): void {
            $table->dropColumn(['is_single_wait', 'is_fully_exposed']);
        });
    }
};
