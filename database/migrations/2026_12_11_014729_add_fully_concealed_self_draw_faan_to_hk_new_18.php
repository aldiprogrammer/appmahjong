<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const KODE = 'fully concealed self draw';

    public function up(): void
    {
        $aturanIds = $this->aturanHkNew18Ids();

        if ($aturanIds === []) {
            return;
        }

        $kategoriId = DB::table('kategorifaans')->where('nama', 'Cara Menang')->value('id');

        if ($kategoriId === null) {
            $kategoriId = DB::table('kategorifaans')->insertGetId([
                'nama' => 'Cara Menang',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $syarat = [
            ['grup' => 'menang', 'kunci' => 'tertutup', 'opsi' => []],
            ['grup' => 'menang', 'kunci' => 'tarik_sendiri', 'opsi' => []],
        ];

        $menggantikan = ['concealed hand', 'self draw'];

        foreach ($aturanIds as $aturanId) {
            $sudahAda = DB::table('faanhands')
                ->where('id_aturanmahjong', (string) $aturanId)
                ->whereIn('kode', [self::KODE, 'fully-concealed-self-draw', 'fully concealed'])
                ->exists();

            if ($sudahAda) {
                continue;
            }

            DB::table('faanhands')->insert([
                'id_aturanmahjong' => (string) $aturanId,
                'id_kategorifaan' => (string) $kategoriId,
                'kode' => self::KODE,
                'nama_faan' => 'Menang Tertutup Tarik Sendiri',
                'inggris' => 'Fully Concealed',
                'label_hasil' => '門前清自摸 (Fully Concealed)',
                'syarat' => json_encode($syarat, JSON_UNESCAPED_UNICODE),
                'is_active' => true,
                'menggantikan' => json_encode($menggantikan, JSON_UNESCAPED_UNICODE),
                'per_kejadian' => false,
                'faan_asli' => '3',
                'faan' => '3',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $aturanIds = $this->aturanHkNew18Ids();

        if ($aturanIds === []) {
            return;
        }

        DB::table('faanhands')
            ->whereIn('id_aturanmahjong', array_map(strval(...), $aturanIds))
            ->where('kode', self::KODE)
            ->delete();
    }

    /** @return array<int, string|int> */
    private function aturanHkNew18Ids(): array
    {
        return DB::table('aturanmahjongs')
            ->where('sistem_penilaian', 'hk')
            ->where(function ($query): void {
                $query->where('nama_aturan', 'like', 'HK New 18%')
                    ->orWhere('kode', 'AM002')
                    ->orWhere('kode', 'hk-new-18')
                    ->orWhere('kode', 'hk_new_18')
                    ->orWhere('kode', 'hk-new-18-tanpa-pangkat');
            })
            ->pluck('id')
            ->all();
    }
};
