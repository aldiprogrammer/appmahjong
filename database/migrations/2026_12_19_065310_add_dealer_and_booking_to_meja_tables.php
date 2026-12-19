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
        Schema::table('mejas', function (Blueprint $table) {
            $table->unsignedTinyInteger('dealer_kursi')->nullable()->after('aturan_main_options');
        });

        Schema::table('meja_pemains', function (Blueprint $table) {
            $table->foreignId('booking_id')->nullable()->after('pengguna_id')->constrained('bookings')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('meja_pemains', function (Blueprint $table) {
            $table->dropConstrainedForeignId('booking_id');
        });

        Schema::table('mejas', function (Blueprint $table) {
            $table->dropColumn('dealer_kursi');
        });
    }
};
