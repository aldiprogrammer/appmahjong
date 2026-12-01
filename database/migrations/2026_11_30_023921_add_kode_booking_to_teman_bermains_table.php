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
        Schema::table('teman_bermains', function (Blueprint $table) {
            $table->string('kode_booking', 50)->nullable()->after('kode_user');
            $table->index('kode_booking');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('teman_bermains', function (Blueprint $table) {
            $table->dropIndex(['kode_booking']);
            $table->dropColumn('kode_booking');
        });
    }
};
