<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $aturanIds = DB::table('aturanmahjongs')
            ->where('sistem_penilaian', 'pb_orama')
            ->pluck('id');

        foreach ($aturanIds as $aturanId) {
            $faanHands = DB::table('faanhands')
                ->where('id_aturanmahjong', (string) $aturanId)
                ->get();

            $kodeKanonik = $faanHands->contains(
                fn (object $faanHand): bool => trim((string) ($faanHand->kode ?? '')) === 'pure-one-suit',
            );

            if ($kodeKanonik) {
                continue;
            }

            $legacy = $faanHands->first(function (object $faanHand): bool {
                $kode = mb_strtolower(trim((string) ($faanHand->kode ?? '')));

                return in_array($kode, ['all flush', 'all-flush', 'all_flush', 'pure one suit'], true);
            });

            if ($legacy !== null) {
                $data = [
                    'kode' => 'pure-one-suit',
                    'updated_at' => now(),
                ];

                // Nilai printed ORAMA: 15 dengan joker, 25 tanpa joker.
                // Nilai admin yang sudah disesuaikan tidak ditimpa.
                if ((int) ($legacy->faan ?? 0) === 25 && (int) ($legacy->faan_asli ?? 0) === 25) {
                    $data['faan'] = '15';
                    $data['faan_asli'] = '25';
                }

                DB::table('faanhands')
                    ->where('id', $legacy->id)
                    ->update($data);

                continue;
            }

            $kategoriId = DB::table('kategorifaans')->where('nama', 'Aturan Rumah')->value('id');

            if ($kategoriId === null) {
                $kategoriId = DB::table('kategorifaans')->insertGetId([
                    'nama' => 'Aturan Rumah',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('faanhands')->insert([
                'id_aturanmahjong' => (string) $aturanId,
                'id_kategorifaan' => (string) $kategoriId,
                'kode' => 'pure-one-suit',
                'nama_faan' => 'Seragam Lengkap',
                'inggris' => 'All Flush',
                'label_hasil' => 'Seragam Lengkap (All Flush)',
                'syarat' => json_encode([], JSON_UNESCAPED_UNICODE),
                'is_active' => true,
                'per_kejadian' => false,
                'faan_asli' => '25',
                'faan' => '15',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Jangan hapus atau mengembalikan poin admin yang mungkin sudah diubah.
    }
};
