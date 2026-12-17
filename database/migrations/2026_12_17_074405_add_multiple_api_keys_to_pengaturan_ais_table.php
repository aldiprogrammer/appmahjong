<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pengaturan_ais', function (Blueprint $table) {
            $table->text('gemini_api_keys')->nullable()->after('gemini_api_key');
            $table->text('openai_api_keys')->nullable()->after('openai_api_key');
        });

        $rows = DB::table('pengaturan_ais')->get(['id', 'gemini_api_key', 'openai_api_key']);

        foreach ($rows as $row) {
            $gemini = $this->dekripsi($row->gemini_api_key);
            $openai = $this->dekripsi($row->openai_api_key);

            DB::table('pengaturan_ais')
                ->where('id', $row->id)
                ->update([
                    'gemini_api_keys' => $gemini !== null ? Crypt::encryptString(json_encode([$gemini])) : null,
                    'openai_api_keys' => $openai !== null ? Crypt::encryptString(json_encode([$openai])) : null,
                ]);
        }

        Schema::table('pengaturan_ais', function (Blueprint $table) {
            $table->dropColumn(['gemini_api_key', 'openai_api_key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengaturan_ais', function (Blueprint $table) {
            $table->text('gemini_api_key')->nullable()->after('id');
            $table->text('openai_api_key')->nullable()->after('gemini_api_key');
        });

        $rows = DB::table('pengaturan_ais')->get(['id', 'gemini_api_keys', 'openai_api_keys']);

        foreach ($rows as $row) {
            $gemini = $this->keyPertama($row->gemini_api_keys);
            $openai = $this->keyPertama($row->openai_api_keys);

            DB::table('pengaturan_ais')
                ->where('id', $row->id)
                ->update([
                    'gemini_api_key' => $gemini !== null ? Crypt::encryptString($gemini) : null,
                    'openai_api_key' => $openai !== null ? Crypt::encryptString($openai) : null,
                ]);
        }

        Schema::table('pengaturan_ais', function (Blueprint $table) {
            $table->dropColumn(['gemini_api_keys', 'openai_api_keys']);
        });
    }

    private function dekripsi(?string $nilai): ?string
    {
        if (blank($nilai)) {
            return null;
        }

        $hasil = trim(Crypt::decryptString($nilai));

        return $hasil === '' ? null : $hasil;
    }

    private function keyPertama(?string $nilai): ?string
    {
        if (blank($nilai)) {
            return null;
        }

        $daftar = json_decode(Crypt::decryptString($nilai), true);

        if (! is_array($daftar)) {
            return null;
        }

        foreach ($daftar as $key) {
            if (is_string($key) && trim($key) !== '') {
                return trim($key);
            }
        }

        return null;
    }
};
