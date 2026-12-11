<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aturandasarfaans', function (Blueprint $table): void {
            if (! Schema::hasColumn('aturandasarfaans', 'minimal_point')) {
                $table->unsignedInteger('minimal_point')->nullable()->after('hitung_kelipatan');
            }

            if (! Schema::hasColumn('aturandasarfaans', 'maksimal_point')) {
                $table->unsignedInteger('maksimal_point')->nullable()->after('minimal_point');
            }
        });
    }

    public function down(): void
    {
        Schema::table('aturandasarfaans', function (Blueprint $table): void {
            if (Schema::hasColumn('aturandasarfaans', 'minimal_point')) {
                $table->dropColumn('minimal_point');
            }

            if (Schema::hasColumn('aturandasarfaans', 'maksimal_point')) {
                $table->dropColumn('maksimal_point');
            }
        });
    }
};
