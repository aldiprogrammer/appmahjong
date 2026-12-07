<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qrcodevenue', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_venue')->constrained('vanues')->cascadeOnDelete();
            $table->string('alamat_website');
            $table->timestamps();

            $table->unique('id_venue');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qrcodevenue');
    }
};
