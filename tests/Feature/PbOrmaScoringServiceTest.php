<?php

namespace Tests\Feature;

use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use App\Models\Kategorifaan;
use App\Services\PbOrmaScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PbOrmaScoringServiceTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, string> */
    private function empatDeretDenganJoker(int $jokers = 0): array
    {
        $tiles = ['w1', 'w2', 'w3', 't1', 't2', 't3', 'b1', 'b2', 'b3', 't1', 't2', 't3', 'w1', 'w1'];
        // Bangun ulang agar dua joker valid dari susunan empat deret.
        if ($jokers === 1) {
            return ['w1', 'j', 'w3', 't1', 't2', 't3', 'b1', 'b2', 'b3', 't1', 't2', 't3', 'w1', 'w1'];
        }

        if ($jokers === 2) {
            return ['w1', 'j', 'w3', 't1', 't2', 'j', 'b1', 'b2', 'b3', 't1', 't2', 't3', 'w1', 'w1'];
        }

        return $tiles;
    }

    /** @return array<int, string> */
    private function pasanganJoker(): array
    {
        return ['w1', 'w1', 'w2', 'w2', 'w3', 'w3', 'w4', 'w4', 'w5', 'w5', 'w6', 'w6', 'j', 'j'];
    }

    /** @return array<int, string> */
    private function trioJoker(): array
    {
        // Contoh printed ORAMA: satu set joker + sisa kartu.
        return ['w1', 'w2', 'w3', 't1', 't2', 't3', 'b1', 'b2', 'b3', 't4', 't4', 'j', 'j', 'j'];
    }

    /** @return array<int, array<string, mixed>> */
    private function detailsById(array $result, string $id): array
    {
        return array_values(array_filter($result['faan_details'], fn (array $item): bool => $item['id'] === $id));
    }

    public function test_joker_di_susunan_kartu_bisa_menggantikan_kartu_dan_setiap_joker_dihitung_per_joker(): void
    {
        $service = app(PbOrmaScoringService::class);

        $tanpaJoker = $service->analisa($this->empatDeretDenganJoker(0), ['concealed' => true]);
        $satuJoker = $service->analisa($this->empatDeretDenganJoker(1), ['concealed' => true]);
        $duaJoker = $service->analisa($this->empatDeretDenganJoker(2), ['concealed' => true]);

        $this->assertTrue($tanpaJoker['is_winning_hand']);
        $this->assertNotSame([], $this->detailsById($tanpaJoker, 'j2-no-joker'));
        $this->assertSame([], $this->detailsById($tanpaJoker, 'j2-joker'));

        $this->assertTrue($satuJoker['is_winning_hand'], $satuJoker['message']);
        $this->assertCount(1, $this->detailsById($satuJoker, 'j2-joker'));
        $this->assertSame([], $this->detailsById($satuJoker, 'j2-no-joker'));

        $this->assertTrue($duaJoker['is_winning_hand'], $duaJoker['message']);
        $this->assertCount(2, $this->detailsById($duaJoker, 'j2-joker'));
    }

    public function test_joker_bisa_menggantikan_angin_dan_naga_di_tangan(): void
    {
        // Empat pung + pasangan; satu joker menggantikan Naga Merah.
        $tiles = ['w1', 'w1', 'w1', 'w2', 'w2', 'w2', 'z5', 'z5', 'j', 'w4', 'w4', 'w4', 'w3', 'w3'];
        $result = app(PbOrmaScoringService::class)->analisa($tiles, ['concealed' => true]);

        $this->assertTrue($result['is_winning_hand'], $result['message']);
        $this->assertNotSame([], $this->detailsById($result, 'dragon-pung-red'));
        $this->assertNotSame([], $this->detailsById($result, 'j2-joker'));
    }

    public function test_pasangan_joker_trio_joker_dan_4_joker(): void
    {
        $service = app(PbOrmaScoringService::class);

        $pasangan = $service->analisa($this->pasanganJoker(), ['concealed' => true]);
        $this->assertTrue($pasangan['is_winning_hand'], $pasangan['message']);
        $this->assertNotSame([], $this->detailsById($pasangan, 'j2-joker-pair'));
        $this->assertSame([], $this->detailsById($pasangan, 'j2-joker'));
        $this->assertSame([], $this->detailsById($pasangan, 'j2-pair-2-8'));

        $trio = $service->analisa($this->trioJoker(), ['concealed' => true]);
        $this->assertTrue($trio['is_winning_hand'], $trio['message']);
        $this->assertNotSame([], $this->detailsById($trio, 'j2-joker-pung'));
        $this->assertSame([], $this->detailsById($trio, 'j2-joker'));

        $empat = $service->analisa(['j', 'j', 'j', 'j'], ['concealed' => true, 'self_draw' => true]);
        $this->assertTrue($empat['is_winning_hand'], $empat['message']);
        $this->assertNotSame([], $this->detailsById($empat, 'j2-joker-instant'));
        $this->assertSame([], $this->detailsById($empat, 'j2-joker'));
    }

    public function test_nilai_setiap_joker_bisa_diubah_admin_dan_bukan_hardcoded(): void
    {
        $aturan = Aturanmahjong::query()->create([
            'kode' => 'AM-ORMA',
            'nama_aturan' => 'Poin 108 PB ORAMA',
            'sistem_penilaian' => PbOrmaScoringService::MODE,
            'is_active' => true,
        ]);
        $kategori = Kategorifaan::query()->create(['nama' => 'Joker']);

        Faanhand::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'id_kategorifaan' => (string) $kategori->id,
            'kode' => 'j2-joker',
            'nama_faan' => 'Setiap Joker',
            'inggris' => 'Each Joker',
            'label_hasil' => '百搭 (Setiap Joker)',
            'faan_asli' => '1',
            'faan' => '3',
            'is_active' => true,
            'per_kejadian' => true,
            'syarat' => [],
        ]);

        $result = app(PbOrmaScoringService::class)->analisa($this->empatDeretDenganJoker(2), ['concealed' => true]);
        $jokerDetails = $this->detailsById($result, 'j2-joker');

        $this->assertCount(2, $jokerDetails);
        $this->assertSame(3, $jokerDetails[0]['faan']);
        $this->assertSame(3, $jokerDetails[1]['faan']);
    }

    public function test_contoh_4_deret_dan_printed_orama_joker_test_bisa_diulang(): void
    {
        $service = app(PbOrmaScoringService::class);
        $result = $service->analisa($this->trioJoker(), ['concealed' => true]);

        $this->assertTrue($result['is_winning_hand'], $result['message']);
        $this->assertSame(PbOrmaScoringService::MODE, $result['scoring_mode']);
        $this->assertGreaterThanOrEqual(1, $result['faan']);
    }

    public function test_susunan_semua_kuartet_all_quads_dapat_dibaca_dan_memberi_poin_orama(): void
    {
        $kartu = array_merge(
            array_fill(0, 4, 'w2'),
            array_fill(0, 4, 't5'),
            array_fill(0, 4, 'z4'),
            array_fill(0, 4, 'z5'),
            array_fill(0, 2, 'b3'),
        );

        $hasil = app(PbOrmaScoringService::class)->analisa($kartu, ['concealed' => true]);
        $details = $this->detailsById($hasil, 'all-kongs');

        $this->assertTrue($hasil['is_winning_hand'], $hasil['message']);
        $this->assertNotSame([], $details);
        $this->assertSame(50, $details[0]['faan']);
    }

    public function test_semua_kuartet_all_quads_dapat_memakai_joker_dan_memakai_faan_dengan_joker(): void
    {
        $kartu = [
            'w1', 'w1', 'w1', 'w1',
            'w2', 'w2', 'w2', 'w2',
            'w3', 'w3', 'w3', 'w3',
            'w4', 'w4', 'w4', 'w4',
            'w5', 'w5',
        ];
        $kartu[0] = 'j';
        $kartu[4] = 'j';
        $kartu[8] = 'j';
        $kartu[12] = 'j';

        $hasil = app(PbOrmaScoringService::class)->analisa($kartu, ['concealed' => true]);
        $details = $this->detailsById($hasil, 'all-kongs');

        $this->assertTrue($hasil['is_winning_hand'], $hasil['message']);
        $this->assertNotSame([], $details);
        $this->assertSame(40, $details[0]['faan']);
    }

    public function test_seragam_lengkap_memakai_15_dengan_joker_dan_25_tanpa_joker(): void
    {
        $aturan = Aturanmahjong::query()->create([
            'kode' => 'AM-ORMA',
            'nama_aturan' => 'Poin 108 PB ORAMA',
            'sistem_penilaian' => PbOrmaScoringService::MODE,
            'is_active' => true,
        ]);
        $kategori = Kategorifaan::query()->create(['nama' => 'Kombinasi ORAMA']);

        Faanhand::query()->create([
            'id_aturanmahjong' => (string) $aturan->id,
            'id_kategorifaan' => (string) $kategori->id,
            'kode' => 'All Flush',
            'nama_faan' => 'Seragam Lengkap',
            'inggris' => 'All Flush',
            'label_hasil' => 'Seragam Lengkap (All Flush)',
            'faan_asli' => '25',
            'faan' => '25',
            'is_active' => true,
            'per_kejadian' => false,
            'syarat' => [],
        ]);

        $tanpaJoker = [
            'b1', 'b1', 'b2', 'b2', 'b3', 'b3', 'b4', 'b4',
            'b5', 'b5', 'b6', 'b6', 'b7', 'b7',
        ];
        $denganJoker = $tanpaJoker;
        array_pop($denganJoker);
        $denganJoker[] = 'j';

        $migration = include database_path('migrations/2026_12_09_030002_repair_pb_orama_all_flush_rule.php');
        $migration->up();

        $service = app(PbOrmaScoringService::class);
        $hasilTanpaJoker = $service->analisa($tanpaJoker, ['concealed' => true]);
        $hasilDenganJoker = $service->analisa($denganJoker, ['concealed' => true]);
        $tanpaJokerDetails = $this->detailsById($hasilTanpaJoker, 'pure-one-suit');
        $denganJokerDetails = $this->detailsById($hasilDenganJoker, 'pure-one-suit');

        $this->assertTrue($hasilTanpaJoker['is_winning_hand'], $hasilTanpaJoker['message']);
        $this->assertNotSame([], $tanpaJokerDetails);
        $this->assertSame(25, $tanpaJokerDetails[0]['faan']);
        $this->assertSame(15, $tanpaJokerDetails[0]['faan_pakai_joker']);
        $this->assertSame(25, $tanpaJokerDetails[0]['faan_tanpa_joker']);
        $this->assertFalse($tanpaJokerDetails[0]['memakai_joker']);
        $this->assertFalse($hasilTanpaJoker['memakai_joker']);
        $this->assertSame($hasilTanpaJoker['faan'], $hasilTanpaJoker['poin_tanpa_joker']);
        $this->assertLessThan($hasilTanpaJoker['poin_tanpa_joker'], $hasilTanpaJoker['poin_pakai_joker']);

        $this->assertTrue($hasilDenganJoker['is_winning_hand'], $hasilDenganJoker['message']);
        $this->assertNotSame([], $denganJokerDetails);
        $this->assertSame(15, $denganJokerDetails[0]['faan']);
        $this->assertSame(15, $denganJokerDetails[0]['faan_pakai_joker']);
        $this->assertSame(25, $denganJokerDetails[0]['faan_tanpa_joker']);
        $this->assertTrue($denganJokerDetails[0]['memakai_joker']);
        $this->assertTrue($hasilDenganJoker['memakai_joker']);
        $this->assertSame($hasilDenganJoker['faan'], $hasilDenganJoker['poin_pakai_joker']);
        $this->assertGreaterThan($hasilDenganJoker['poin_pakai_joker'], $hasilDenganJoker['poin_tanpa_joker']);
    }

    public function test_trio_angin_dengan_tiga_joker_utara_menjadi_trio_joker_bukan_empat_angin_kecil(): void
    {
        $hasil = app(PbOrmaScoringService::class)->analisa(
            [
                'we', 'we', 'we',
                'ws', 'ws', 'ws',
                'ww', 'ww', 'ww',
                'b5', 'b5',
                'wn', 'wn', 'wn',
            ],
            [
                'joker_kind' => 'wn',
                'concealed' => true,
                'self_draw' => true,
                'seat_wind' => 'z4',
                'round_wind' => 'z4',
            ],
        );

        $ids = array_column($hasil['faan_details'], 'id');

        $this->assertTrue($hasil['is_winning_hand'], $hasil['message']);
        $this->assertContains('mixed-one-suit', $ids);
        $this->assertContains('all-pungs', $ids);
        $this->assertContains('j2-joker-pung', $ids);
        $this->assertContains('j2-fully-concealed', $ids);
        $this->assertNotContains('small-four-winds', $ids);
        $this->assertNotContains('big-four-winds', $ids);
        $this->assertSame(29, $hasil['faan']);
    }

    public function test_trio_joker_dengan_joker_keempat_tetap_menghitung_setiap_joker(): void
    {
        $hasil = app(PbOrmaScoringService::class)->analisa(
            [
                'w1', 'w1', 'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'w9', 'w9', 'w1',
            ],
            [
                'joker_kind' => 'w1',
                'concealed' => true,
                'self_draw' => true,
            ],
        );

        $trioJoker = $this->detailsById($hasil, 'j2-joker-pung');
        $setiapJoker = $this->detailsById($hasil, 'j2-joker');

        $this->assertTrue($hasil['is_winning_hand'], $hasil['message']);
        $this->assertCount(1, $trioJoker);
        $this->assertCount(1, $setiapJoker);
        $this->assertSame(1, $setiapJoker[0]['faan']);
    }
}
