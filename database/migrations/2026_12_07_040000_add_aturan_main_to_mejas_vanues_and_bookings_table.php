<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vanues', function (Blueprint $table) {
            $table->string('aturan_main_mode', 20)->default('tetap')->after('status');
            $table->string('aturan_main_default', 255)->nullable()->after('aturan_main_mode');
            $table->json('aturan_main_options')->nullable()->after('aturan_main_default');
        });

        Schema::table('mejas', function (Blueprint $table) {
            $table->string('aturan_main_mode', 20)->default('ikut_venue')->after('vanue_id');
            $table->string('aturan_main', 255)->nullable()->after('aturan_main_mode');
            $table->json('aturan_main_options')->nullable()->after('aturan_main');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('aturan_main', 255)->nullable()->after('id_meja');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('aturan_main');
        });

        Schema::table('mejas', function (Blueprint $table) {
            $table->dropColumn(['aturan_main_mode', 'aturan_main', 'aturan_main_options']);
        });

        Schema::table('vanues', function (Blueprint $table) {
            $table->dropColumn(['aturan_main_mode', 'aturan_main_default', 'aturan_main_options']);
        });
    }
};
