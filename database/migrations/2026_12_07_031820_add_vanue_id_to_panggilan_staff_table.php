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
        Schema::table('panggilan_staff', function (Blueprint $table) {
            $table->foreignId('vanue_id')->nullable()->after('kode_user')->constrained('vanues')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('panggilan_staff', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vanue_id');
        });
    }
};
