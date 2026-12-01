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
        Schema::table('aturandasarfaans', function (Blueprint $table) {
            $table->boolean('hitung_kelipatan')->default(false)->after('batas_faan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aturandasarfaans', function (Blueprint $table) {
            $table->dropColumn('hitung_kelipatan');
        });
    }
};
