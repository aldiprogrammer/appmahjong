<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Samakan ejaan kategori "Cara Menang" dengan aturan Tilerank.
     */
    public function up(): void
    {
        $this->ubahEjaan('Wind on Double Kong', 'Win on Double Kong');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->ubahEjaan('Win on Double Kong', 'Wind on Double Kong');
    }

    private function ubahEjaan(string $dari, string $ke): void
    {
        DB::table('faanhands')
            ->where('inggris', $dari)
            ->update(['inggris' => $ke]);
    }
};
