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
        Schema::table('aturanpembayarans', function (Blueprint $table): void {
            $table->string('mode_pembayaran', 30)->default('transfer');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aturanpembayarans', function (Blueprint $table): void {
            $table->dropColumn('mode_pembayaran');
        });
    }
};
