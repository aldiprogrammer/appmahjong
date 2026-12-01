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
        Schema::create('teman_bermains', function (Blueprint $table) {
            $table->id();
            $table->string('id_pengguna', 50);
            $table->string('id_teman', 50);
            $table->string('kode_user', 50);
            $table->timestamps();

            $table->unique(['id_pengguna', 'id_teman']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teman_bermains');
    }
};
