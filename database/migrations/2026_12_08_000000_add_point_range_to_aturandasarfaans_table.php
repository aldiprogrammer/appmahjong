<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PB ORAMA tidak memakai faan, tetapi memakai batas minimal dan maksimal
     * point. Maksimal point nullable berarti tanpa batas maksimal.
     */
    public function up(): void
    {
        Schema::table('aturandasarfaans', function (Blueprint $table) {
            $table->unsignedInteger('minimal_point')->default(0)->after('faan_dasar');
            $table->unsignedInteger('maksimal_point')->nullable()->after('minimal_point');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aturandasarfaans', function (Blueprint $table) {
            $table->dropColumn(['minimal_point', 'maksimal_point']);
        });
    }
};
