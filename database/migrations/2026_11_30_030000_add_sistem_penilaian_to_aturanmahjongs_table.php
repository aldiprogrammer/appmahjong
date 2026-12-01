<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('aturanmahjongs', function (Blueprint $table) {
            $table->string('sistem_penilaian', 20)->default('chicken')->after('nama_aturan');
        });

        // Aturan bawaan AM001 memakai penilaian HK klasik.
        DB::table('aturanmahjongs')
            ->where('kode', 'AM001')
            ->update(['sistem_penilaian' => 'hk']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aturanmahjongs', function (Blueprint $table) {
            $table->dropColumn('sistem_penilaian');
        });
    }
};
