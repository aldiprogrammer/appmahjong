<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $kategoriLimit = $this->kategoriId('Limit hand');

        foreach ($this->aturanHkNew6Ids() as $aturanId) {
            $this->tambahFaanJikaBelumAda(
                $aturanId,
                ['all kongs', 'All Kongs', 'all kong', 'All Kong', 'Semua Kong'],
                [
                    'id_aturanmahjong' => (string) $aturanId,
                    'id_kategorifaan' => (string) $kategoriLimit,
                    'kode' => 'all kongs',
                    'nama_faan' => 'Semua Kong',
                    'inggris' => 'All Kongs',
                    'label_hasil' => '四槓 (All Kongs)',
                    'syarat' => json_encode([
                        ['grup' => 'set', 'kunci' => 'bentuk', 'opsi' => ['shape' => 'all-kongs']],
                    ], JSON_UNESCAPED_UNICODE),
                    'is_active' => true,
                    'menggantikan' => json_encode([], JSON_UNESCAPED_UNICODE),
                    'per_kejadian' => false,
                    'faan_asli' => '13',
                    'faan' => '13',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        }
    }

    public function down(): void
    {
        $aturanIds = $this->aturanHkNew6Ids();

        if ($aturanIds === []) {
            return;
        }

        DB::table('faanhands')
            ->whereIn('id_aturanmahjong', array_map(strval(...), $aturanIds))
            ->whereIn('kode', ['all kongs', 'All Kongs', 'all kong', 'All Kong'])
            ->where('faan_asli', '13')
            ->where('faan', '13')
            ->where('label_hasil', '四槓 (All Kongs)')
            ->delete();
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
                    ->orWhereIn('inggris', $kodeAtauInggris)
                    ->orWhereIn('nama_faan', $kodeAtauInggris);
            })
            ->exists();

        if ($sudahAda) {
            return;
        }

        DB::table('faanhands')->insert($data);
    }

    /** @return array<int, string|int> */
    private function aturanHkNew6Ids(): array
    {
        return DB::table('aturanmahjongs')
            ->where('sistem_penilaian', 'hk')
            ->where(function ($query): void {
                $query->where('nama_aturan', 'like', 'HK New 6%')
                    ->orWhere('kode', 'AM005');
            })
            ->pluck('id')
            ->all();
    }
};
