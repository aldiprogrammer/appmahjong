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
            $table->unsignedInteger('poin_dasar')->default(1)->after('hitung_kelipatan');
            $table->decimal('pangkat', 8, 2)->default(2)->after('poin_dasar');
            $table->unsignedInteger('faan_dasar')->default(0)->after('pangkat');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aturandasarfaans', function (Blueprint $table) {
            $table->dropColumn(['poin_dasar', 'pangkat', 'faan_dasar']);
        });
    }
};
