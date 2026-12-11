<?php

namespace Tests\Feature;

use App\Models\MahjongScan;
use App\Models\Pengguna;
use App\Services\MahjongCombinationService;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EachJokerFaanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Contoh tangan: chi wan 123, chi bambu (joker menggantikan 1 bambu),
     * pong bambu 555, pong tong 111, pasangan wan 22.
     *
     * @var array<int, string>
     */
    private const TANGAN_JOKER = [
        'w1', 'w2', 'w3',
        'b1', 'b2', 'b3',
        'b5', 'b5', 'b5',
        't1', 't1', 't1',
        'w2', 'w2',
    ];

    public function test_setiap_joker_menambah_faan_sesuai_jumlah_joker(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $servis = app(MahjongCombinationService::class);
        $tanpa = $servis->analisa(self::TANGAN_JOKER, MahjongCombinationService::MODE_HK, []);
        $dengan = $servis->analisa(self::TANGAN_JOKER, MahjongCombinationService::MODE_HK, ['joker_count' => 1]);

        $detail = collect($dengan['faan_details'])->firstWhere('nama_faan', 'Setiap Joker');

        $this->assertNotNull($detail);
        $this->assertSame(1, $detail['faan']);
        $this->assertSame($tanpa['faan'] + 1, $dengan['faan']);
    }

    public function test_setiap_joker_tidak_dihitung_bila_tidak_ada_joker(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa(
            self::TANGAN_JOKER,
            MahjongCombinationService::MODE_HK,
            ['joker_count' => 0],
        );

        $this->assertNull(collect($hasil['faan_details'])->firstWhere('nama_faan', 'Setiap Joker'));
    }

    public function test_dua_joker_menambah_dua_faan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $servis = app(MahjongCombinationService::class);
        $satu = $servis->analisa(self::TANGAN_JOKER, MahjongCombinationService::MODE_HK, ['joker_count' => 1]);
        $dua = $servis->analisa(self::TANGAN_JOKER, MahjongCombinationService::MODE_HK, ['joker_count' => 2]);

        $jumlahDetail = collect($dua['faan_details'])->where('nama_faan', 'Setiap Joker')->count();

        $this->assertSame(2, $jumlahDetail);
        $this->assertSame($satu['faan'] + 1, $dua['faan']);
    }

    public function test_kartu_menyimpan_jumlah_joker(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $scan = $this->buatScan($pengguna);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => self::TANGAN_JOKER,
                'seat_wind' => 'z1',
                'joker_count' => 1,
            ])
            ->assertRedirect();

        $scan->refresh();

        $this->assertSame(1, $scan->joker_count);
        $this->assertNotNull(collect($scan->faan_details ?? [])->firstWhere('nama_faan', 'Setiap Joker'));
    }

    public function test_card_cara_menang_menampilkan_nilai_faan_joker(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $this->buatScan($pengguna);

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/HasilPoint')
                ->where('faanJoker', 1)
            );
    }

    private function buatScan(Pengguna $pengguna): MahjongScan
    {
        return MahjongScan::create([
            'id_pengguna' => (string) $pengguna->id,
            'tiles' => self::TANGAN_JOKER,
            'combinations' => [],
            'unmatched' => [],
            'message' => '',
            'is_winning_hand' => false,
            'points' => 0,
            'scoring_mode' => MahjongCombinationService::MODE_HK,
            'faan' => 0,
            'faan_details' => [],
            'status' => 'pending',
        ]);
    }

    private function buatPengguna(): Pengguna
    {
        return Pengguna::create([
            'kode_user' => 'PG-JOKER01',
            'nama_depan' => 'Setiap',
            'nama_balakang' => 'Joker',
            'email' => 'joker@example.com',
            'nowa' => '081200000098',
            'password' => bcrypt('password'),
            'status' => 'aktif',
        ]);
    }
}
