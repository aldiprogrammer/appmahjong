<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Services\PbOrmaScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PbOrmaMinMaxPointTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, string> */
    private function hand(): array
    {
        return ['w1', 'j', 'w3', 't1', 't2', 't3', 'b1', 'b2', 'b3', 't1', 't2', 't3', 'w1', 'w1'];
    }

    private function aturanOrma(array $data = []): Aturanmahjong
    {
        return Aturanmahjong::query()->create([
            'kode' => 'AM-ORMA-MINMAX',
            'nama_aturan' => 'Poin 108 PB ORAMA',
            'sistem_penilaian' => PbOrmaScoringService::MODE,
            'is_active' => true,
            ...$data,
        ]);
    }

    private function admin(): static
    {
        $admin = Admin::query()->create([
            'username' => 'admin_orma_minmax',
            'password' => 'password123',
            'role' => 'admin',
            'hak_akses' => ['aturan-dasar-faans'],
        ]);

        return $this->withSession(['admin_id' => $admin->id]);
    }

    /** @param  array<string, mixed>  $data */
    private function payloadAturan(Aturanmahjong $aturan, array $data = []): array
    {
        return [
            'id_aturanmahjong' => $aturan->id,
            'minimal_faan' => 3,
            'batas_faan' => 13,
            ...$data,
        ];
    }

    public function test_admin_orama_bisa_mengatur_minimal_dan_maksimal_point(): void
    {
        $aturan = $this->aturanOrma();

        $this->admin()
            ->post('/admin/aturan-dasar-faans', $this->payloadAturan($aturan, [
                'minimal_point' => 5,
                'maksimal_point' => 108,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('aturandasarfaans', [
            'id_aturanmahjong' => (string) $aturan->id,
            'minimal_point' => 5,
            'maksimal_point' => 108,
        ]);
    }

    public function test_admin_orama_tidak_meminta_minimal_dan_batas_faan_hk(): void
    {
        $aturan = $this->aturanOrma();

        $this->admin()
            ->post('/admin/aturan-dasar-faans', [
                'id_aturanmahjong' => $aturan->id,
                'minimal_point' => 5,
                'maksimal_point' => 108,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('aturandasarfaans', [
            'id_aturanmahjong' => (string) $aturan->id,
            'minimal_point' => 5,
            'maksimal_point' => 108,
        ]);
    }

    public function test_admin_orama_maksimal_point_0_dianggap_tanpa_batas(): void
    {
        $aturan = $this->aturanOrma();

        $this->admin()
            ->post('/admin/aturan-dasar-faans', $this->payloadAturan($aturan, [
                'minimal_point' => 5,
                'maksimal_point' => 0,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('aturandasarfaans', [
            'id_aturanmahjong' => (string) $aturan->id,
            'minimal_point' => 5,
            'maksimal_point' => null,
        ]);
    }

    public function test_admin_orama_bisa_kosongkan_maksimal_point(): void
    {
        $aturan = $this->aturanOrma();
        $dasar = Aturandasarfaan::query()->create([
            ...$this->payloadAturan($aturan),
            'minimal_point' => 5,
            'maksimal_point' => 108,
        ]);

        $this->admin()
            ->put('/admin/aturan-dasar-faans/'.$dasar->id, $this->payloadAturan($aturan, [
                'minimal_point' => 5,
                'maksimal_point' => null,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertNull($dasar->refresh()->maksimal_point);
    }

    public function test_maksimal_point_0_tidak_membatasi_poin_orama(): void
    {
        $aturan = $this->aturanOrma();
        Aturandasarfaan::query()->create([
            ...$this->payloadAturan($aturan),
            'minimal_point' => 5,
            'maksimal_point' => 0,
        ]);

        $hasil = app(PbOrmaScoringService::class)->analisa($this->hand(), [
            'concealed' => true,
            'self_draw' => true,
        ]);

        $this->assertTrue($hasil['is_winning_hand'], $hasil['message']);
        $this->assertGreaterThan(0, $hasil['faan']);
        $this->assertSame($hasil['faan'] * 8, $hasil['points']);
    }

    public function test_maksimal_point_tidak_boleh_kurang_dari_minimal_point(): void
    {
        $aturan = $this->aturanOrma();

        $this->admin()
            ->post('/admin/aturan-dasar-faans', $this->payloadAturan($aturan, [
                'minimal_point' => 5,
                'maksimal_point' => 4,
            ]))
            ->assertSessionHasErrors('maksimal_point');
    }

    public function test_minimal_dan_maksimal_point_orama_wajib_angka_bilangan_bulat(): void
    {
        $aturan = $this->aturanOrma();

        $this->admin()
            ->post('/admin/aturan-dasar-faans', $this->payloadAturan($aturan, [
                'minimal_point' => 'lima',
                'maksimal_point' => 1.5,
            ]))
            ->assertSessionHasErrors(['minimal_point', 'maksimal_point']);
    }

    public function test_minimal_dan_maksimal_point_tidak_diubah_untuk_aturan_hk(): void
    {
        $aturan = $this->aturanOrma(['sistem_penilaian' => 'hk']);

        $this->admin()
            ->post('/admin/aturan-dasar-faans', $this->payloadAturan($aturan, [
                'minimal_point' => 5,
                'maksimal_point' => 108,
            ]))
            ->assertSessionHasNoErrors();

        $dasar = Aturandasarfaan::query()->where('id_aturanmahjong', (string) $aturan->id)->firstOrFail();
        $this->assertSame(0, (int) $dasar->minimal_point);
        $this->assertNull($dasar->maksimal_point);
    }

    public function test_minimal_poin_orama_diatur_admin_dan_tidak_hardcoded(): void
    {
        $aturan = $this->aturanOrma();
        Aturandasarfaan::query()->create([
            ...$this->payloadAturan($aturan),
            'minimal_point' => 7,
            'maksimal_point' => null,
        ]);

        $hasil = app(PbOrmaScoringService::class)->analisa($this->hand(), ['concealed' => true]);

        $this->assertFalse($hasil['is_winning_hand']);
        $this->assertStringContainsString('minimal 7 poin', $hasil['message']);
        $this->assertSame(0, $hasil['faan']);
    }

    public function test_maksimal_poin_orama_menjadi_cap_total_dan_match_score(): void
    {
        $aturan = $this->aturanOrma();
        Aturandasarfaan::query()->create([
            ...$this->payloadAturan($aturan),
            'minimal_point' => 1,
            'maksimal_point' => 3,
        ]);

        $hasil = app(PbOrmaScoringService::class)->analisa($this->hand(), ['concealed' => true, 'self_draw' => true]);

        $this->assertTrue($hasil['is_winning_hand']);
        $this->assertSame(3, $hasil['faan']);
        $this->assertSame(3, $hasil['poin_orama']);
        $this->assertSame(24, $hasil['points']);
        $this->assertStringContainsString('poin asli', $hasil['message']);
    }
}
