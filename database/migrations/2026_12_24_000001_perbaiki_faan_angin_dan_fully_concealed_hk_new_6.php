<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const KODE_FULLY_CONCEALED = 'fully concealed self draw';

    public function up(): void
    {
        $aturanIds = $this->aturanHkNew6Ids();

        if ($aturanIds === []) {
            return;
        }

        $kategoriNagaAngin = $this->kategoriId('Naga & Angin');
        $kategoriCaraMenang = $this->kategoriId('Cara Menang');

        foreach ($aturanIds as $aturanId) {
            $this->perbaikiFaanAngin(
                $aturanId,
                ['seat wind', 'seat wind pung', 'Seat Wind', 'Seat Wind Pung', 'seat wind pung'],
                [
                    'kode' => 'seat wind pung',
                    'nama_faan' => 'Pong angin kursi',
                    'inggris' => 'Seat Wind pung',
                    'label_hasil' => '{ubin} (angin kursi)',
                    'syarat' => [
                        ['grup' => 'set', 'kunci' => 'pung_dari', 'opsi' => ['of' => 'seat-wind', 'op' => 'min', 'n' => 1, 'concealed' => false]],
                    ],
                    'faan_asli' => '1',
                    'faan' => '1',
                    'per_kejadian' => true,
                    'id_kategorifaan' => (string) $kategoriNagaAngin,
                ],
            );

            $this->perbaikiFaanAngin(
                $aturanId,
                ['Round Wind', 'round wind', 'round wind pung', 'prevailing wind pung', 'Prevailing Wind Pung', 'Round Wind Pung'],
                [
                    'kode' => 'prevailing wind pung',
                    'nama_faan' => 'Pong angin putaran',
                    'inggris' => 'Prevailing Wind Pung',
                    'label_hasil' => '{ubin} (angin putaran)',
                    'syarat' => [
                        ['grup' => 'set', 'kunci' => 'pung_dari', 'opsi' => ['of' => 'round-wind', 'op' => 'min', 'n' => 1, 'concealed' => false]],
                    ],
                    'faan_asli' => '1',
                    'faan' => '1',
                    'per_kejadian' => true,
                    'id_kategorifaan' => (string) $kategoriNagaAngin,
                ],
            );

            $this->tambahFaanJikaBelumAda(
                $aturanId,
                [self::KODE_FULLY_CONCEALED, 'fully-concealed-self-draw', 'fully concealed'],
                [
                    'id_aturanmahjong' => (string) $aturanId,
                    'id_kategorifaan' => (string) $kategoriCaraMenang,
                    'kode' => self::KODE_FULLY_CONCEALED,
                    'nama_faan' => 'Menang Tertutup Tarik Sendiri',
                    'inggris' => 'Fully Concealed',
                    'label_hasil' => '門前清自摸 (Fully Concealed)',
                    'syarat' => json_encode([
                        ['grup' => 'menang', 'kunci' => 'tertutup', 'opsi' => []],
                        ['grup' => 'menang', 'kunci' => 'tarik_sendiri', 'opsi' => []],
                    ], JSON_UNESCAPED_UNICODE),
                    'is_active' => true,
                    'menggantikan' => json_encode(['concealed hand', 'self draw'], JSON_UNESCAPED_UNICODE),
                    'per_kejadian' => false,
                    'faan_asli' => '3',
                    'faan' => '3',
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
            ->whereIn('kode', [self::KODE_FULLY_CONCEALED, 'fully-concealed-self-draw', 'fully concealed'])
            ->delete();
    }

    /**
     * @param  array<int, string>  $kodeKandidat
     * @param  array<string, mixed>  $data
     */
    private function perbaikiFaanAngin(int|string $aturanId, array $kodeKandidat, array $data): void
    {
        $data = [
            ...$data,
            'syarat' => json_encode($data['syarat'], JSON_UNESCAPED_UNICODE),
            'is_active' => true,
            'updated_at' => now(),
        ];

        $baris = DB::table('faanhands')
            ->where('id_aturanmahjong', (string) $aturanId)
            ->where(function ($query) use ($kodeKandidat): void {
                $query->whereIn('kode', $kodeKandidat)
                    ->orWhereIn('inggris', $kodeKandidat);
            })
            ->get();

        if ($baris->isNotEmpty()) {
            $pertama = $baris->first();

            DB::table('faanhands')
                ->where('id', $pertama->id)
                ->update($data);

            $idLain = $baris->pluck('id')->reject(fn ($id): bool => (int) $id === (int) $pertama->id)->all();

            if ($idLain !== []) {
                DB::table('faanhands')->whereIn('id', $idLain)->delete();
            }

            return;
        }

        DB::table('faanhands')->insert([
            'id_aturanmahjong' => (string) $aturanId,
            ...$data,
            'created_at' => now(),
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
