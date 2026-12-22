<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $aturanIds = $this->aturanHkNew18Ids();

        if ($aturanIds === []) {
            return;
        }

        $kategoriCaraMenang = $this->kategoriId('Cara Menang');
        $kategoriPola = $this->kategoriId('Pola HK New 18');

        foreach ($aturanIds as $aturanId) {
            $this->tambahFaanJikaBelumAda(
                $aturanId,
                ['kode' => 'fully exposed', 'inggris' => 'Fully Exposed'],
                [
                    'id_aturanmahjong' => (string) $aturanId,
                    'id_kategorifaan' => (string) $kategoriCaraMenang,
                    'kode' => 'fully exposed',
                    'nama_faan' => 'Semua dari Buangan',
                    'inggris' => 'Fully Exposed',
                    'label_hasil' => '全求人 (Fully Exposed)',
                    'syarat' => json_encode([
                        ['grup' => 'menang', 'kunci' => 'fully_exposed', 'opsi' => []],
                    ], JSON_UNESCAPED_UNICODE),
                    'is_active' => true,
                    'per_kejadian' => false,
                    'faan_asli' => '2',
                    'faan' => '2',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );

            $this->tambahFaanJikaBelumAda(
                $aturanId,
                ['kode' => 'four into one', 'inggris' => 'Four Into One'],
                [
                    'id_aturanmahjong' => (string) $aturanId,
                    'id_kategorifaan' => (string) $kategoriPola,
                    'kode' => 'four into one',
                    'nama_faan' => 'Empat Jadi Satu',
                    'inggris' => 'Four Into One',
                    'label_hasil' => '四归一 (Four Into One)',
                    'syarat' => json_encode([
                        ['grup' => 'ubin', 'kunci' => 'empat_jadi_satu', 'opsi' => []],
                    ], JSON_UNESCAPED_UNICODE),
                    'is_active' => true,
                    'per_kejadian' => true,
                    'faan_asli' => '1',
                    'faan' => '1',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );

            DB::table('faanhands')
                ->where('id_aturanmahjong', (string) $aturanId)
                ->where(function ($query): void {
                    $query->whereIn('kode', ['Single-Wait-hk18', 'single wait', 'single-wait'])
                        ->orWhere('inggris', 'Single Wait');
                })
                ->update([
                    'syarat' => json_encode([
                        ['grup' => 'menang', 'kunci' => 'single_wait', 'opsi' => []],
                    ], JSON_UNESCAPED_UNICODE),
                    'is_active' => true,
                    'faan' => '1',
                    'updated_at' => now(),
                ]);

            DB::table('faanhands')
                ->where('id_aturanmahjong', (string) $aturanId)
                ->where(function ($query): void {
                    $query->whereIn('kode', ['concealed hand', 'Concealed-Hand'])
                        ->orWhere('inggris', 'Concealed Hand');
                })
                ->update([
                    'is_active' => true,
                    'faan' => '1',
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

        $ids = array_map(strval(...), $aturanIds);

        DB::table('faanhands')
            ->whereIn('id_aturanmahjong', $ids)
            ->whereIn('kode', ['fully exposed', 'four into one'])
            ->delete();

        DB::table('faanhands')
            ->whereIn('id_aturanmahjong', $ids)
            ->where(function ($query): void {
                $query->whereIn('kode', ['Single-Wait-hk18', 'single wait', 'single-wait'])
                    ->orWhere('inggris', 'Single Wait');
            })
            ->update([
                'syarat' => json_encode([
                    ['grup' => 'menang', 'kunci' => 'tunggu_satu', 'opsi' => []],
                ], JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);
    }

    private function kategoriId(string $nama): int|string
    {
        $id = DB::table('kategorifaans')->where('nama', $nama)->value('id');

        if ($id !== null) {
            return $id;
        }

        return DB::table('kategorifaans')->insertGetId([
            'nama' => $nama,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<int, string>  $kodeAtauInggris
     * @param  array<string, mixed>  $data
     */
    private function tambahFaanJikaBelumAda(int|string $aturanId, array $kodeAtauInggris, array $data): void
    {
        $sudahAda = DB::table('faanhands')
            ->where('id_aturanmahjong', (string) $aturanId)
            ->where(function ($query) use ($kodeAtauInggris): void {
                $query->whereIn('kode', $kodeAtauInggris)
                    ->orWhereIn('inggris', $kodeAtauInggris);
            })
            ->exists();

        if ($sudahAda) {
            return;
        }

        DB::table('faanhands')->insert($data);
    }

    /** @return array<int, string|int> */
    private function aturanHkNew18Ids(): array
    {
        return DB::table('aturanmahjongs')
            ->where('sistem_penilaian', 'hk')
            ->where(function ($query): void {
                $query->where('nama_aturan', 'like', 'HK New 18%')
                    ->orWhere('kode', 'AM002')
                    ->orWhere('kode', 'AM004')
                    ->orWhere('kode', 'hk-new-18')
                    ->orWhere('kode', 'hk_new_18')
                    ->orWhere('kode', 'hk-new-18-tanpa-pangkat');
            })
            ->pluck('id')
            ->all();
    }
};
