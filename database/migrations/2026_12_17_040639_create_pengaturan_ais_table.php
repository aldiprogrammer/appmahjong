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
        Schema::create('pengaturan_ais', function (Blueprint $table) {
            $table->id();
            $table->text('gemini_api_key')->nullable();
            $table->text('openai_api_key')->nullable();
            $table->string('detektor_aktif', 20)->default('auto');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaturan_ais');
    }
};
