<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aturanpembayarans', function (Blueprint $table) {
            $table->unsignedInteger('orama_kali_zimo')->default(8);
            $table->unsignedInteger('orama_kali_makan_buangan')->default(6);
            $table->unsignedInteger('orama_kali_lainnya')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('aturanpembayarans', function (Blueprint $table) {
            $table->dropColumn([
                'orama_kali_zimo',
                'orama_kali_makan_buangan',
                'orama_kali_lainnya',
            ]);
        });
    }
};
