<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\MahjongScan;
use App\Models\PengaturanAi;
use App\Models\Pengguna;
use Carbon\Carbon;
use Database\Seeders\FaanRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminPengaturanAiTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): Admin
    {
        return Admin::create([
            'username' => 'super_ai',
            'role' => Admin::ROLE_SUPER_ADMIN,
            'password' => 'password123',
        ]);
    }

    private function masukSebagai(Admin $admin): static
    {
        return $this->withSession(['admin_id' => $admin->id]);
    }

    private function responsTilesOpenAi(): array
    {
        return [
            'choices' => [[
                'message' => [
                    'content' => json_encode(['tiles' => [
                        'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1',
                    ]]),
                ],
            ]],
        ];
    }

    private function responsTilesGemini(): array
    {
        return [
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => json_encode(['tiles' => [
                            'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9', 'z5', 'z5', 'z5', 'z1', 'z1',
                        ]]),
                    ]],
                ],
            ]],
        ];
    }

    public function test_tamu_tidak_bisa_membuka_pengaturan_ai(): void
    {
        $this->get('/admin/pengaturan-ai')->assertRedirect(route('admin.login'));
        $this->put('/admin/pengaturan-ai', [])->assertRedirect(route('admin.login'));
        $this->post('/admin/pengaturan-ai/uji-koneksi', ['provider' => 'gemini'])->assertRedirect(route('admin.login'));
    }

    public function test_admin_bukan_super_admin_tidak_bisa_membuka_pengaturan_ai(): void
    {
        $admin = Admin::create([
            'username' => 'admin_biasa',
            'role' => 'admin',
            'hak_akses' => ['dashboard', 'pengaturan-ai'],
            'password' => 'password123',
        ]);

        $this->assertFalse($admin->bolehAksesMenu(Admin::MENU_PENGATURAN_AI));

        $this->masukSebagai($admin)
            ->get('/admin/pengaturan-ai')
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        $this->masukSebagai($admin)
            ->put('/admin/pengaturan-ai', [
                'tambah_gemini_api_keys' => 'AIzaTIDAKBOLEH',
                'detektor_aktif' => 'gemini',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame(0, PengaturanAi::query()->count());
    }

    public function test_super_admin_bisa_membuka_halaman_dan_melihat_key_env_tersamar(): void
    {
        config([
            'services.gemini.key' => 'AIzaRAHASIA1234567890',
            'services.openai.key' => null,
        ]);

        $response = $this->masukSebagai($this->superAdmin())
            ->get('/admin/pengaturan-ai')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/PengaturanAi/Index')
                ->where('pengaturan.detektor_aktif', 'auto')
                ->where('gemini.aktif', true)
                ->where('gemini.jumlah_tersimpan', 0)
                ->where('gemini.jumlah_aktif', 1)
                ->where('gemini.env_terisi', true)
                ->where('gemini.sumber', 'env')
                ->where('gemini.daftar', [])
                ->where('gemini.env_masked', 'AIza••••7890')
                ->where('openai.aktif', false)
                ->where('openai.sumber', null));
        $this->assertStringNotContainsString('AIzaRAHASIA1234567890', (string) $response->getContent());
    }

    public function test_super_admin_menyimpan_banyak_key_terenkripsi_dan_memilih_detektor(): void
    {
        $this->masukSebagai($this->superAdmin())
            ->put('/admin/pengaturan-ai', [
                'tambah_gemini_api_keys' => "AIzaBARU1234567890abcdef\nAIzaKEDUA1234567890abcdef\n",
                'tambah_openai_api_keys' => 'sk-proj-BARU1234567890abcdef',
                'detektor_aktif' => 'openai',
            ])
            ->assertRedirect(route('admin.pengaturan-ai.index'))
            ->assertSessionHas('success', 'Pengaturan AI berhasil disimpan.');

        $row = PengaturanAi::query()->firstOrFail();

        $this->assertSame(
            ['AIzaBARU1234567890abcdef', 'AIzaKEDUA1234567890abcdef'],
            $row->gemini_api_keys,
        );
        $this->assertSame(['sk-proj-BARU1234567890abcdef'], $row->openai_api_keys);
        $this->assertSame('openai', PengaturanAi::detektorAktif());
        $this->assertSame(
            ['AIzaBARU1234567890abcdef', 'AIzaKEDUA1234567890abcdef'],
            PengaturanAi::geminiKeys(),
        );
        $this->assertSame(['sk-proj-BARU1234567890abcdef'], PengaturanAi::openaiKeys());

        $mentah = DB::table('pengaturan_ais')->first();
        $this->assertStringNotContainsString('AIzaBARU1234567890abcdef', (string) $mentah->gemini_api_keys);
        $this->assertStringNotContainsString('AIzaKEDUA1234567890abcdef', (string) $mentah->gemini_api_keys);
        $this->assertStringNotContainsString('sk-proj-BARU1234567890abcdef', (string) $mentah->openai_api_keys);
    }

    public function test_tambah_dan_hapus_key_mempertahankan_urutan(): void
    {
        $superAdmin = $this->superAdmin();

        $this->masukSebagai($superAdmin)->put('/admin/pengaturan-ai', [
            'tambah_gemini_api_keys' => "AIzaSATU1234567890\nAIzaDUA1234567890\nAIzaTIGA1234567890",
            'tambah_openai_api_keys' => "sk-SATU1234567890\nsk-DUA1234567890",
            'detektor_aktif' => 'gemini',
        ])->assertSessionHasNoErrors();

        $this->masukSebagai($superAdmin)->put('/admin/pengaturan-ai', [
            'hapus_gemini_api_keys' => [1],
            'hapus_openai_api_keys' => [0],
            'tambah_gemini_api_keys' => 'AIzaEMPAT1234567890',
            'detektor_aktif' => 'auto',
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            ['AIzaSATU1234567890', 'AIzaTIGA1234567890', 'AIzaEMPAT1234567890'],
            PengaturanAi::geminiKeys(),
        );
        $this->assertSame(['sk-DUA1234567890'], PengaturanAi::openaiKeys());

        $this->masukSebagai($superAdmin)->put('/admin/pengaturan-ai', [
            'hapus_gemini_api_keys' => [0, 1, 2],
            'hapus_openai_api_keys' => [0],
            'detektor_aktif' => 'auto',
        ])->assertSessionHasNoErrors();

        $row = PengaturanAi::query()->firstOrFail();
        $this->assertNull($row->gemini_api_keys);
        $this->assertNull($row->openai_api_keys);
    }

    public function test_key_kosong_mempertahankan_key_lama_dan_env_menjadi_fallback(): void
    {
        config([
            'services.gemini.key' => 'AIzaENVFALLBACK123456',
            'services.openai.key' => 'sk-ENVFALLBACK123456',
        ]);

        $superAdmin = $this->superAdmin();

        $this->masukSebagai($superAdmin)->put('/admin/pengaturan-ai', [
            'tambah_gemini_api_keys' => 'AIzaDB1234567890abcdef',
            'tambah_openai_api_keys' => 'sk-DB1234567890abcdef',
            'detektor_aktif' => 'gemini',
        ])->assertSessionHasNoErrors();

        $this->masukSebagai($superAdmin)->put('/admin/pengaturan-ai', [
            'tambah_gemini_api_keys' => '',
            'tambah_openai_api_keys' => '',
            'detektor_aktif' => 'auto',
        ])->assertSessionHasNoErrors();

        $this->assertSame(['AIzaDB1234567890abcdef'], PengaturanAi::geminiKeys());
        $this->assertSame(['sk-DB1234567890abcdef'], PengaturanAi::openaiKeys());
        $this->assertSame('auto', PengaturanAi::detektorAktif());

        $this->masukSebagai($superAdmin)->put('/admin/pengaturan-ai', [
            'hapus_gemini_api_keys' => [0],
            'hapus_openai_api_keys' => [0],
            'detektor_aktif' => 'gemini',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, PengaturanAi::query()->count());
        $this->assertNull(PengaturanAi::query()->firstOrFail()->gemini_api_keys);
        $this->assertNull(PengaturanAi::query()->firstOrFail()->openai_api_keys);
        $this->assertSame(['AIzaENVFALLBACK123456'], PengaturanAi::geminiKeys());
        $this->assertSame(['sk-ENVFALLBACK123456'], PengaturanAi::openaiKeys());
        $this->assertSame('gemini', PengaturanAi::detektorAktif());
    }

    public function test_maksimal_lima_puluh_key_per_penyedia(): void
    {
        $keys = [];

        for ($i = 1; $i <= 51; $i++) {
            $keys[] = 'AIzaKEY'.str_pad((string) $i, 3, '0', STR_PAD_LEFT).'1234567890';
        }

        $this->masukSebagai($this->superAdmin())
            ->put('/admin/pengaturan-ai', [
                'tambah_gemini_api_keys' => implode("\n", $keys),
                'detektor_aktif' => 'auto',
            ])
            ->assertSessionHasErrors('tambah_gemini_api_keys');

        $this->assertSame(0, PengaturanAi::query()->count());
    }

    public function test_detektor_aktif_harus_pilihan_yang_dikenal(): void
    {
        $this->masukSebagai($this->superAdmin())
            ->put('/admin/pengaturan-ai', ['detektor_aktif' => 'lainnya'])
            ->assertSessionHasErrors('detektor_aktif');

        $this->assertSame(0, PengaturanAi::query()->count());
    }

    public function test_uji_koneksi_gemini_memakai_key_tersimpan(): void
    {
        config([
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
            'services.gemini.key' => null,
        ]);

        Http::fake([
            'gemini.test/*' => Http::response(['models' => []]),
        ]);

        PengaturanAi::query()->create([
            'gemini_api_keys' => ['AIzaUJI1234567890'],
            'detektor_aktif' => 'auto',
        ]);

        $this->masukSebagai($this->superAdmin())
            ->from('/admin/pengaturan-ai')
            ->post('/admin/pengaturan-ai/uji-koneksi', ['provider' => 'gemini'])
            ->assertRedirect('/admin/pengaturan-ai')
            ->assertSessionHas('success', 'Koneksi Gemini berhasil. API key valid.');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'gemini.test/v1beta/models')
            && $request->hasHeader('x-goog-api-key', 'AIzaUJI1234567890'));
    }

    public function test_uji_koneksi_memeriksa_semua_key_dan_melaporkan_yang_gagal(): void
    {
        config([
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
            'services.gemini.key' => null,
        ]);

        Http::fake([
            'gemini.test/*' => function (Request $request) {
                return $request->hasHeader('x-goog-api-key', 'AIzaBAGUS1234567890')
                    ? Http::response(['models' => []])
                    : Http::response(['error' => ['message' => 'Quota exceeded']], 429);
            },
        ]);

        PengaturanAi::query()->create([
            'gemini_api_keys' => ['AIzaHABIS1234567890', 'AIzaBAGUS1234567890'],
            'detektor_aktif' => 'auto',
        ]);

        $this->masukSebagai($this->superAdmin())
            ->from('/admin/pengaturan-ai')
            ->post('/admin/pengaturan-ai/uji-koneksi', ['provider' => 'gemini'])
            ->assertRedirect('/admin/pengaturan-ai')
            ->assertSessionHas(
                'error',
                '1 dari 2 API key Gemini valid. Gagal: #1 kuota/batas permintaan tercapai (HTTP 429).',
            );

        Http::assertSent(fn (Request $request) => $request->hasHeader('x-goog-api-key', 'AIzaHABIS1234567890'));
        Http::assertSent(fn (Request $request) => $request->hasHeader('x-goog-api-key', 'AIzaBAGUS1234567890'));
    }

    public function test_uji_koneksi_melaporkan_semua_key_valid(): void
    {
        config([
            'services.openai.base_url' => 'https://openai.test/v1',
            'services.openai.key' => null,
        ]);

        Http::fake([
            'openai.test/*' => Http::response(['data' => []]),
        ]);

        PengaturanAi::query()->create([
            'openai_api_keys' => ['sk-SATU1234567890', 'sk-DUA1234567890'],
            'detektor_aktif' => 'auto',
        ]);

        $this->masukSebagai($this->superAdmin())
            ->from('/admin/pengaturan-ai')
            ->post('/admin/pengaturan-ai/uji-koneksi', ['provider' => 'openai'])
            ->assertRedirect('/admin/pengaturan-ai')
            ->assertSessionHas('success', 'Koneksi OpenAI berhasil. Semua 2 API key valid.');

        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer sk-SATU1234567890'));
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer sk-DUA1234567890'));
    }

    public function test_uji_koneksi_openai_melaporkan_key_ditolak(): void
    {
        config([
            'services.openai.base_url' => 'https://openai.test/v1',
            'services.openai.key' => 'sk-UJI1234567890',
        ]);

        Http::fake([
            'openai.test/*' => Http::response(['error' => ['message' => 'Incorrect API key']], 401),
        ]);

        $this->masukSebagai($this->superAdmin())
            ->from('/admin/pengaturan-ai')
            ->post('/admin/pengaturan-ai/uji-koneksi', ['provider' => 'openai'])
            ->assertRedirect('/admin/pengaturan-ai')
            ->assertSessionHas('error', 'API key OpenAI ditolak oleh layanan. Periksa kembali key yang tersimpan.');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'openai.test/v1/models')
            && $request->hasHeader('Authorization', 'Bearer sk-UJI1234567890'));
    }

    public function test_uji_koneksi_memberi_tahu_bila_key_belum_diisi(): void
    {
        config([
            'services.gemini.key' => null,
            'services.openai.key' => null,
        ]);

        Http::fake();

        $this->masukSebagai($this->superAdmin())
            ->from('/admin/pengaturan-ai')
            ->post('/admin/pengaturan-ai/uji-koneksi', ['provider' => 'gemini'])
            ->assertRedirect('/admin/pengaturan-ai')
            ->assertSessionHas('error', 'API key Gemini belum diisi di Pengaturan AI maupun .env.');

        Http::assertNothingSent();
    }

    public function test_scan_memakai_detektor_openai_saat_admin_memilih_openai(): void
    {
        $this->seed(FaanRuleSeeder::class);
        Storage::fake('public');
        $this->fakeCloudinary();

        config([
            'services.gemini.key' => 'AIzaGEMINI1234567890',
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
            'services.gemini.model' => 'gemini-test-model',
            'services.gemini.fallback_models' => [],
            'services.openai.key' => null,
            'services.openai.base_url' => 'https://openai.test/v1',
            'services.mahjong_ai.model' => 'gpt-4o-mini',
        ]);

        Http::fake([
            'gemini.test/*' => Http::response(['candidates' => []]),
            'openai.test/*' => Http::response($this->responsTilesOpenAi()),
        ]);

        PengaturanAi::query()->create([
            'openai_api_keys' => ['sk-OPENAI1234567890'],
            'detektor_aktif' => PengaturanAi::DETEKTOR_OPENAI,
        ]);

        $pengguna = $this->siapkanScan('PG-AI01', 'ai@example.com', 'BKG-AI-TEST');

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => 'BKG-AI-TEST',
                'seat_wind' => 'z1',
                'round_wind' => 'z2',
                'self_draw' => 1,
                'concealed' => 1,
            ])
            ->assertRedirect(route('point.hasil'));

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'gemini.test'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'openai.test/v1/chat/completions')
            && $request->hasHeader('Authorization', 'Bearer sk-OPENAI1234567890'));

        $scan = MahjongScan::query()->firstOrFail();
        $this->assertSame(14, count($scan->tiles));
    }

    public function test_scan_gemini_berpindah_ke_key_berikutnya_saat_key_pertama_habis_kuota(): void
    {
        $this->seed(FaanRuleSeeder::class);
        Storage::fake('public');
        $this->fakeCloudinary();

        config([
            'services.gemini.key' => null,
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
            'services.gemini.model' => 'gemini-utama',
            'services.gemini.fallback_models' => [],
            'services.openai.key' => null,
            'services.openai.base_url' => 'https://openai.test/v1',
            'services.mahjong_ai.model' => 'gpt-4o-mini',
        ]);

        Http::fake([
            'gemini.test/*' => function (Request $request) {
                return $request->hasHeader('x-goog-api-key', 'AIzaKEDUA1234567890')
                    ? Http::response($this->responsTilesGemini())
                    : Http::response(['error' => ['code' => 429, 'status' => 'RESOURCE_EXHAUSTED']], 429);
            },
            'openai.test/*' => Http::response($this->responsTilesOpenAi()),
        ]);

        PengaturanAi::query()->create([
            'gemini_api_keys' => ['AIzaPERTAMA1234567890', 'AIzaKEDUA1234567890'],
            'openai_api_keys' => ['sk-CADANGAN1234567890'],
            'detektor_aktif' => PengaturanAi::DETEKTOR_GEMINI,
        ]);

        $pengguna = $this->siapkanScan('PG-AI04', 'ai4@example.com', 'BKG-AI-MULTI-GEMINI');

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => 'BKG-AI-MULTI-GEMINI',
                'seat_wind' => 'z1',
            ])
            ->assertRedirect(route('point.hasil'));

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'gemini.test')
            && $request->hasHeader('x-goog-api-key', 'AIzaPERTAMA1234567890'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'gemini.test')
            && $request->hasHeader('x-goog-api-key', 'AIzaKEDUA1234567890'));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'openai.test'));

        $this->assertSame(14, count(MahjongScan::query()->firstOrFail()->tiles));
    }

    public function test_scan_openai_berpindah_ke_key_berikutnya_saat_key_pertama_ditolak(): void
    {
        $this->seed(FaanRuleSeeder::class);
        Storage::fake('public');
        $this->fakeCloudinary();

        config([
            'services.gemini.key' => null,
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
            'services.openai.key' => null,
            'services.openai.base_url' => 'https://openai.test/v1',
            'services.mahjong_ai.model' => 'gpt-4o-mini',
        ]);

        Http::fake([
            'openai.test/*' => function (Request $request) {
                return $request->hasHeader('Authorization', 'Bearer sk-KEDUA1234567890')
                    ? Http::response($this->responsTilesOpenAi())
                    : Http::response(['error' => ['message' => 'Incorrect API key']], 401);
            },
            'gemini.test/*' => Http::response($this->responsTilesGemini()),
        ]);

        PengaturanAi::query()->create([
            'gemini_api_keys' => ['AIzaCADANGAN1234567890'],
            'openai_api_keys' => ['sk-PERTAMA1234567890', 'sk-KEDUA1234567890'],
            'detektor_aktif' => PengaturanAi::DETEKTOR_OPENAI,
        ]);

        $pengguna = $this->siapkanScan('PG-AI05', 'ai5@example.com', 'BKG-AI-MULTI-OPENAI');

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => 'BKG-AI-MULTI-OPENAI',
                'seat_wind' => 'z1',
            ])
            ->assertRedirect(route('point.hasil'));

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'openai.test/v1/chat/completions')
            && $request->hasHeader('Authorization', 'Bearer sk-PERTAMA1234567890'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'openai.test/v1/chat/completions')
            && $request->hasHeader('Authorization', 'Bearer sk-KEDUA1234567890'));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'gemini.test'));

        $this->assertSame(14, count(MahjongScan::query()->firstOrFail()->tiles));
    }

    public function test_scan_pindah_ke_openai_saat_semua_key_gemini_gagal(): void
    {
        $this->seed(FaanRuleSeeder::class);
        Storage::fake('public');
        $this->fakeCloudinary();

        config([
            'services.gemini.key' => null,
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
            'services.gemini.model' => 'gemini-utama',
            'services.gemini.fallback_models' => [],
            'services.openai.key' => null,
            'services.openai.base_url' => 'https://openai.test/v1',
            'services.mahjong_ai.model' => 'gpt-4o-mini',
        ]);

        Http::fake([
            'gemini.test/*' => Http::response([
                'error' => [
                    'code' => 429,
                    'status' => 'RESOURCE_EXHAUSTED',
                    'message' => 'Quota exceeded.',
                ],
            ], 429),
            'openai.test/*' => Http::response($this->responsTilesOpenAi()),
        ]);

        PengaturanAi::query()->create([
            'gemini_api_keys' => ['AIzaGEMINI11234567890', 'AIzaGEMINI21234567890'],
            'openai_api_keys' => ['sk-OPENAI1234567890'],
            'detektor_aktif' => PengaturanAi::DETEKTOR_GEMINI,
        ]);

        $pengguna = $this->siapkanScan('PG-AI02', 'ai2@example.com', 'BKG-AI-FALLBACK');

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => 'BKG-AI-FALLBACK',
                'seat_wind' => 'z1',
            ])
            ->assertRedirect(route('point.hasil'));

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'gemini.test')
            && $request->hasHeader('x-goog-api-key', 'AIzaGEMINI11234567890'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'gemini.test')
            && $request->hasHeader('x-goog-api-key', 'AIzaGEMINI21234567890'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'openai.test/v1/chat/completions')
            && $request->hasHeader('Authorization', 'Bearer sk-OPENAI1234567890'));

        $this->assertSame(14, count(MahjongScan::query()->firstOrFail()->tiles));
    }

    public function test_scan_pindah_ke_gemini_saat_semua_key_openai_gagal(): void
    {
        $this->seed(FaanRuleSeeder::class);
        Storage::fake('public');
        $this->fakeCloudinary();

        config([
            'services.gemini.key' => null,
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
            'services.gemini.model' => 'gemini-test-model',
            'services.gemini.fallback_models' => [],
            'services.openai.key' => null,
            'services.openai.base_url' => 'https://openai.test/v1',
            'services.mahjong_ai.model' => 'gpt-4o-mini',
        ]);

        Http::fake([
            'openai.test/*' => Http::response(['error' => ['message' => 'Server error']], 500),
            'gemini.test/*' => Http::response($this->responsTilesGemini()),
        ]);

        PengaturanAi::query()->create([
            'gemini_api_keys' => ['AIzaGEMINI1234567890'],
            'openai_api_keys' => ['sk-OPENAI11234567890', 'sk-OPENAI21234567890'],
            'detektor_aktif' => PengaturanAi::DETEKTOR_OPENAI,
        ]);

        $pengguna = $this->siapkanScan('PG-AI03', 'ai3@example.com', 'BKG-AI-FALLBACK-2');

        $this->withSession(['pengguna_id' => $pengguna->id])
            ->post(route('point.scan'), [
                'image' => UploadedFile::fake()->image('susunan.jpg'),
                'kode_booking' => 'BKG-AI-FALLBACK-2',
                'seat_wind' => 'z1',
            ])
            ->assertRedirect(route('point.hasil'));

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'openai.test/v1/chat/completions')
            && $request->hasHeader('Authorization', 'Bearer sk-OPENAI11234567890'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'openai.test/v1/chat/completions')
            && $request->hasHeader('Authorization', 'Bearer sk-OPENAI21234567890'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'gemini.test')
            && $request->hasHeader('x-goog-api-key', 'AIzaGEMINI1234567890'));

        $this->assertSame(14, count(MahjongScan::query()->firstOrFail()->tiles));
    }

    private function siapkanScan(string $kodeUser, string $email, string $kodeBooking): Pengguna
    {
        $pengguna = Pengguna::create([
            'kode_user' => $kodeUser,
            'nama_depan' => 'Point',
            'nama_balakang' => 'Tester',
            'email' => $email,
            'nowa' => '081200000003',
            'password' => bcrypt('password'),
            'status' => 'aktif',
        ]);

        $sekarang = Carbon::now('Asia/Jakarta');

        Booking::create([
            'kode_booking' => $kodeBooking,
            'id_pengguna' => (string) $pengguna->id,
            'id_meja' => '1',
            'jam_mulai' => $sekarang->copy()->subHour()->format('H:i'),
            'jam_selesai' => $sekarang->format('H:i'),
            'tgl_main' => $sekarang->toDateString(),
            'tgl_booking' => now()->toDateString(),
            'sistem_pembayaran' => 'transfer',
            'harga' => '50000',
            'total_harga' => '50000',
            'bukti_pembayaran' => '',
            'status_booking' => '100',
            'status_pembayaran' => 'lunas',
            'status_hapus' => '0',
        ]);

        return $pengguna;
    }
}
