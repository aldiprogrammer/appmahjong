<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->gantiSyaratBlessing('menang_bumi', 'menang_buangan_pertama');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->gantiSyaratBlessing('menang_buangan_pertama', 'menang_bumi');
    }

    private function gantiSyaratBlessing(string $dari, string $ke): void
    {
        $baris = DB::table('faanhands')
            ->select(['id', 'kode', 'inggris', 'nama_faan', 'syarat'])
            ->orderBy('id')
            ->get();

        foreach ($baris as $item) {
            if (! $this->adalahBlessingOfMan($item)) {
                continue;
            }

            $syarat = is_string($item->syarat)
                ? json_decode($item->syarat, true)
                : $item->syarat;

            if (! is_array($syarat)) {
                continue;
            }

            $syaratBaru = $this->gantiKunci($syarat, $dari, $ke);

            if ($syaratBaru === $syarat) {
                continue;
            }

            DB::table('faanhands')
                ->where('id', $item->id)
                ->update(['syarat' => json_encode($syaratBaru, JSON_UNESCAPED_UNICODE)]);
        }
    }

    private function adalahBlessingOfMan(object $item): bool
    {
        $nilai = [
            (string) ($item->kode ?? ''),
            (string) ($item->inggris ?? ''),
            (string) ($item->nama_faan ?? ''),
        ];

        foreach ($nilai as $teks) {
            $normal = strtolower(trim($teks));

            if (in_array($normal, ['blessing of man', 'menang buangan putaran pertama'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int|string, mixed>  $syarat
     * @return array<int|string, mixed>
     */
    private function gantiKunci(array $syarat, string $dari, string $ke): array
    {
        foreach ($syarat as $kunci => $nilai) {
            if ($kunci === 'kunci' && $nilai === $dari) {
                $syarat[$kunci] = $ke;

                continue;
            }

            if (is_array($nilai)) {
                $syarat[$kunci] = $this->gantiKunci($nilai, $dari, $ke);
            }
        }

        return $syarat;
    }
};
