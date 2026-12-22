<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NAMA_BARU = 'Tiles terakhir dari tengah';

    private const NAMA_LAMA = 'Ubin terakhir dinding';

    public function up(): void
    {
        $aturanIds = $this->aturanHkNew18Ids();

        if ($aturanIds === []) {
            return;
        }

        $kategoriId = $this->kategoriId('Cara Menang');

        foreach ($aturanIds as $aturanId) {
            $baris = DB::table('faanhands')
                ->where('id_aturanmahjong', (string) $aturanId)
                ->where(function ($query): void {
                    $query->whereIn('kode', ['last tile', 'Last tile', 'last-tile', 'Moon Under The Sea'])
                        ->orWhereIn('inggris', ['Last tile', 'Last Tile']);
                })
                ->orderBy('id')
                ->first();

            if ($baris !== null) {
                DB::table('faanhands')
                    ->where('id', $baris->id)
                    ->update([
                        'nama_faan' => self::NAMA_BARU,
                        'inggris' => 'Last tile',
                        'faan' => '1',
                        'is_active' => true,
                        'updated_at' => now(),
                    ]);

                continue;
            }

            DB::table('faanhands')->insert([
                'id_aturanmahjong' => (string) $aturanId,
                'id_kategorifaan' => (string) $kategoriId,
                'kode' => 'last tile',
                'nama_faan' => self::NAMA_BARU,
                'inggris' => 'Last tile',
                'label_hasil' => 'Moon Under The Sea',
                'syarat' => json_encode([
                    ['grup' => 'menang', 'kunci' => 'kartu_terakhir', 'opsi' => []],
                ], JSON_UNESCAPED_UNICODE),
                'is_active' => true,
                'per_kejadian' => false,
                'faan_asli' => '1',
                'faan' => '1',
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

        $ids = array_map(strval(...), $aturanIds);

        // Kembalikan nama baris lama yang sudah ada sebelumnya.
        DB::table('faanhands')
            ->whereIn('id_aturanmahjong', $ids)
            ->whereIn('kode', ['Moon Under The Sea', 'Last tile', 'last-tile'])
            ->where('nama_faan', self::NAMA_BARU)
            ->update([
                'nama_faan' => self::NAMA_LAMA,
                'updated_at' => now(),
            ]);

        // Hapus baris baru yang ditambahkan migration ini.
        DB::table('faanhands')
            ->whereIn('id_aturanmahjong', $ids)
            ->where('kode', 'last tile')
            ->where('nama_faan', self::NAMA_BARU)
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
