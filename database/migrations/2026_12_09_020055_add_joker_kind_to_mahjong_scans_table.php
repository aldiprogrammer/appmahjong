<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table): void {
            if (! Schema::hasColumn('mahjong_scans', 'joker_kind')) {
                $table->string('joker_kind', 32)->nullable()->after('joker_count');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table): void {
            if (Schema::hasColumn('mahjong_scans', 'joker_kind')) {
                $table->dropColumn('joker_kind');
            }
        });
    }
};
