<?php

namespace Tests\Feature;

use App\Models\MahjongScan;
use App\Models\Pengguna;
use App\Services\MahjongCombinationService;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ThreeConcealedPungsFaanTest extends TestCase
{
    use RefreshDatabase;

    private const TIGA_PONG_TILES = [
        'w1', 'w1', 'w1',
        'w3', 'w3', 'w3',
        'w5', 'w5', 'w5',
        't2', 't3', 't4',
        'b9', 'b9',
    ];

    public function test_tiga_pong_tertutup_dihitung_saat_dicentang(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa(
            self::TIGA_PONG_TILES,
            MahjongCombinationService::MODE_HK,
            ['concealed' => true, 'three_concealed_pungs' => true],
        );

        $detail = collect($hasil['faan_details'])->firstWhere('label', '三暗刻 (Three Concealed Pungs)');

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertNotNull($detail);
        $this->assertSame(6, $detail['faan']);
    }

    public function test_tiga_pong_tertutup_tidak_dihitung_tanpa_centang(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa(
            self::TIGA_PONG_TILES,
            MahjongCombinationService::MODE_HK,
            ['concealed' => true],
        );

        $this->assertNotContains(
            '三暗刻 (Three Concealed Pungs)',
            array_column($hasil['faan_details'], 'label'),
        );
    }

    public function test_centang_tiga_pong_tertutup_menambah_enam_faan(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $servis = app(MahjongCombinationService::class);
        $tanpa = $servis->analisa(self::TIGA_PONG_TILES, MahjongCombinationService::MODE_HK, ['concealed' => true]);
        $dengan = $servis->analisa(self::TIGA_PONG_TILES, MahjongCombinationService::MODE_HK, [
            'concealed' => true,
            'three_concealed_pungs' => true,
        ]);

        $this->assertSame($tanpa['faan'] + 6, $dengan['faan']);
    }

    public function test_tiga_pong_tertutup_tetap_dihitung_walau_tangan_terbuka(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $hasil = app(MahjongCombinationService::class)->analisa(
            self::TIGA_PONG_TILES,
            MahjongCombinationService::MODE_HK,
            ['concealed' => false, 'three_concealed_pungs' => true],
        );

        $this->assertContains(
            '三暗刻 (Three Concealed Pungs)',
            array_column($hasil['faan_details'], 'label'),
        );
    }

    public function test_kartu_menyimpan_centang_tiga_pong_tertutup(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        $scan = MahjongScan::create([
            'id_pengguna' => (string) $pengguna->id,
            'tiles' => self::TIGA_PONG_TILES,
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

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.kartu', $scan), [
                'tiles' => self::TIGA_PONG_TILES,
                'seat_wind' => 'z1',
                'concealed' => 1,
                'three_concealed_pungs' => 1,
            ])
            ->assertRedirect();

        $scan->refresh();

        $this->assertTrue($scan->is_three_concealed_pungs);
        $this->assertContains(
            '三暗刻 (Three Concealed Pungs)',
            array_column($scan->faan_details ?? [], 'label'),
        );
    }

    public function test_card_cara_menang_menampilkan_centang_tiga_pong_tertutup(): void
    {
        $this->seed(FaanRuleSeeder::class);

        $pengguna = $this->buatPengguna();
        MahjongScan::create([
            'id_pengguna' => (string) $pengguna->id,
            'tiles' => [],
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

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->get(route('point.hasil'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/HasilPoint')
                ->where('kondisiTangan', fn ($items): bool => collect($items)->contains('key', 'threeConcealedPungs'))
            );
    }

    private function buatPengguna(): Pengguna
    {
        return Pengguna::create([
            'kode_user' => 'PG-TIGAPONG01',
            'nama_depan' => 'Tiga',
            'nama_balakang' => 'Pong',
            'email' => 'tigapong@example.com',
            'nowa' => '081200000099',
            'password' => bcrypt('password'),
            'status' => 'aktif',
        ]);
    }
}
