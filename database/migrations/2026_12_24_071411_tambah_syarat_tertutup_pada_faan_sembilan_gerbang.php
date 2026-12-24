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
            if (! $this->adalahSembilanGerbang($row)) {
                continue;
            }

            $syarat = $this->bacaSyarat($row->syarat);

            if ($this->punyaSyaratTertutup($syarat)) {
                continue;
            }

            if ($syarat === []) {
                $syarat = [
                    ['grup' => 'set', 'kunci' => 'bentuk', 'opsi' => ['shape' => 'nine-gates']],
                ];
            }

            $syarat[] = ['grup' => 'menang', 'kunci' => 'tertutup', 'opsi' => []];

            DB::table('faanhands')
                ->where('id', $row->id)
                ->update([
                    'syarat' => json_encode($syarat, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        $rows = DB::table('faanhands')
            ->orderBy('id')
            ->get(['id', 'kode', 'inggris', 'nama_faan', 'syarat']);

        foreach ($rows as $row) {
            if (! $this->adalahSembilanGerbang($row)) {
                continue;
            }

            $syarat = array_values(array_filter(
                $this->bacaSyarat($row->syarat),
                fn (array $item): bool => ($item['kunci'] ?? '') !== 'tertutup',
            ));

            DB::table('faanhands')
                ->where('id', $row->id)
                ->update([
                    'syarat' => json_encode($syarat, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);
        }
    }

    private function adalahSembilanGerbang(object $row): bool
    {
        foreach ([$row->kode ?? '', $row->inggris ?? '', $row->nama_faan ?? ''] as $nilai) {
            $kunci = trim((string) preg_replace('/[^a-z0-9]+/i', ' ', strtolower((string) $nilai)));

            if (in_array($kunci, ['nine gates', 'nine gate', 'sembilan gerbang'], true)) {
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
    private function punyaSyaratTertutup(array $syarat): bool
    {
        foreach ($syarat as $item) {
            if (($item['kunci'] ?? '') === 'tertutup') {
                return true;
            }
        }

        return false;
    }
};
