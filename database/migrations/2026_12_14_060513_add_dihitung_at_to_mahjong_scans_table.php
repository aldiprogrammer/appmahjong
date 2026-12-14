<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table): void {
            if (! Schema::hasColumn('mahjong_scans', 'dihitung_at')) {
                $table->timestamp('dihitung_at')->nullable()->after('confirmed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mahjong_scans', function (Blueprint $table): void {
            if (Schema::hasColumn('mahjong_scans', 'dihitung_at')) {
                $table->dropColumn('dihitung_at');
            }
        });
    }
};
