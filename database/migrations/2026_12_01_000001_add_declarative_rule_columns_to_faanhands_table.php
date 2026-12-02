<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('faanhands', function (Blueprint $table): void {
            $table->string('kode', 100)->nullable()->after('id_kategorifaan')->index();
            $table->string('label_hasil', 120)->nullable()->after('inggris');
            $table->boolean('is_active')->default(true)->after('syarat');
            $table->string('kelompok_eksklusif', 60)->nullable()->after('is_active');
            $table->json('menggantikan')->nullable()->after('kelompok_eksklusif');
            $table->boolean('per_kejadian')->nullable()->after('menggantikan');
        });

        $alias = [
            'full flush' => 'pure one suit',
            'half flush' => 'mixed one suit',
            'all terminal' => 'all terminals',
            'all terminals' => 'all terminals',
            'all honor' => 'all honours',
            'all honors' => 'all honours',
            'little three dragon' => 'small three dragons',
            'little three dragons' => 'small three dragons',
            'small three dragon' => 'small three dragons',
            'big three dragon' => 'big three dragons',
            'great three dragon' => 'big three dragons',
            'great three dragons' => 'big three dragons',
            'all kong' => 'all kongs',
            'all kongs hand' => 'all kongs',
            'seven pair' => 'seven pairs',
            'thirteen orphans hand' => 'thirteen orphans',
            '13 orphans' => 'thirteen orphans',
            'nine gate' => 'nine gates',
            'concealed pung hand' => 'all pungs',
            'self draw' => 'self draw',
            'no flower' => 'no flowers',
            'four concealed pung' => 'four concealed pungs',
            'pair 2 5 8' => '258 pair',
            'pasangan 2 5 8' => '258 pair',
            'naga giok' => 'jade dragon',
            'min max pong' => 'pong 1 9',
            'pong 1 9' => 'pong 1 9',
            'wind on double kong' => 'win on double kong',
            'win on flower replacement' => 'win on bonus replacement',
            'all green hand' => 'all green',
            'big four wind' => 'big four winds',
            'small four wind' => 'small four winds',
            'all eight flowers seasons' => 'all 8 flowers seasons',
            'all 8 flowers seasons' => 'all 8 flowers seasons',
        ];

        DB::table('faanhands')->orderBy('id')->get()->each(function (object $row) use ($alias): void {
            $inggris = Str::of((string) $row->inggris)->lower()->trim()->value();
            $kode = $alias[$inggris] ?? $inggris;
            $kode = (string) Str::of($kode)
                ->lower()
                ->replaceMatches('/[^a-z0-9]+/', ' ')
                ->trim();

            if ($kode === '') {
                return;
            }

            DB::table('faanhands')->where('id', $row->id)->update(['kode' => $kode]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('faanhands', function (Blueprint $table): void {
            $table->dropIndex(['kode']);
            $table->dropColumn([
                'kode',
                'label_hasil',
                'is_active',
                'kelompok_eksklusif',
                'menggantikan',
                'per_kejadian',
            ]);
        });
    }
};
