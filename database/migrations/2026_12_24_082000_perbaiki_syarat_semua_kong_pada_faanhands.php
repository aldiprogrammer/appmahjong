<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('faanhands')
            ->orderBy('id')
            ->get(['id', 'kode', 'inggris', 'nama_faan', 'syarat']);

        foreach ($rows as $row) {
            if (! $this->adalahSemuaKong($row)) {
                continue;
            }

            $syarat = $this->bacaSyarat($row->syarat);

            if ($this->punyaBentukSemuaKong($syarat)) {
                continue;
            }

            $hasil = [];
            $sudahAdaBentuk = false;
            $berubah = false;

            foreach ($syarat as $item) {
                $kunci = (string) ($item['kunci'] ?? '');

                if (in_array($kunci, ['semua_pung', 'ada_kong'], true)) {
                    if (! $sudahAdaBentuk) {
                        $hasil[] = $this->syaratBentukSemuaKong();
                        $sudahAdaBentuk = true;
                    }

                    $berubah = true;

                    continue;
                }

                $hasil[] = $item;
            }

            if ($syarat === [] && ! $sudahAdaBentuk) {
                $hasil[] = $this->syaratBentukSemuaKong();
                $berubah = true;
            }

            if (! $berubah) {
                continue;
            }

            DB::table('faanhands')
                ->where('id', $row->id)
                ->update([
                    'syarat' => json_encode($hasil, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Koreksi data; syarat lama yang salah tidak dikembalikan.
    }

    private function adalahSemuaKong(object $row): bool
    {
        foreach ([$row->kode ?? '', $row->inggris ?? '', $row->nama_faan ?? ''] as $nilai) {
            $kunci = trim((string) preg_replace('/[^a-z0-9]+/i', ' ', strtolower((string) $nilai)));

            if (in_array($kunci, [
                'all kong',
                'all kongs',
                'all kong hand',
                'all kongs hand',
                'semua kong',
                'semua kongs',
                'all quad',
                'all quads',
                'semua kuartet',
            ], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function bacaSyarat(mixed $syarat): array
    {
        if (is_string($syarat)) {
            $syarat = json_decode($syarat, true);
        }

        if (! is_array($syarat)) {
            return [];
        }

        return array_values(array_filter($syarat, fn (mixed $item): bool => is_array($item)));
    }

    /**
     * @param  array<int, array<string, mixed>>  $syarat
     */
    private function punyaBentukSemuaKong(array $syarat): bool
    {
        foreach ($syarat as $item) {
            if (($item['kunci'] ?? '') === 'bentuk'
                && ($item['opsi']['shape'] ?? null) === 'all-kongs') {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{grup: string, kunci: string, opsi: array{shape: string}}
     */
    private function syaratBentukSemuaKong(): array
    {
        return ['grup' => 'set', 'kunci' => 'bentuk', 'opsi' => ['shape' => 'all-kongs']];
    }
};
