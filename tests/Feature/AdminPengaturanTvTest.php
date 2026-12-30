<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Aturanmahjong;
use App\Models\Meja;
use App\Models\MejaSesi;
use App\Models\PengaturanTv;
use App\Models\Pengguna;
use App\Models\Rank;
use App\Models\TvSlide;
use App\Models\Vanue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminPengaturanTvTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): Admin
    {
        return Admin::firstOrCreate(
            ['username' => 'super_tv'],
            [
                'role' => Admin::ROLE_SUPER_ADMIN,
                'password' => 'password123',
            ],
        );
    }

    private function masukSebagai(Admin $admin): static
    {
        return $this->withSession(['admin_id' => $admin->id]);
    }

    private function buatPengguna(string $kodeUser, string $nama): Pengguna
    {
        return Pengguna::create([
            'kode_user' => $kodeUser,
            'nama_depan' => $nama,
            'nama_balakang' => 'Pemain',
            'email' => strtolower($kodeUser).'@example.test',
            'nowa' => '6281234567890',
            'password' => 'password123',
            'status' => 'aktif',
        ]);
    }

    private function aturanMahjong(string $nama, bool $aktif = true): Aturanmahjong
    {
        return Aturanmahjong::query()->firstOrCreate(
            ['nama_aturan' => $nama],
            [
                'kode' => 'AM-TV-'.strtoupper(substr(md5($nama), 0, 8)),
                'is_active' => $aktif,
            ],
        );
    }

    private function pengaturanValid(array $tambahan = []): array
    {
        return array_merge([
            'papan_peringkat' => true,
            'papan_meja' => true,
            'slide_aktif' => false,
            'periode' => 'today',
            'rotasi_otomatis' => true,
            'detik_rotasi' => 20,
            'zoom' => 130,
            'jumlah_pemain' => 15,
            'rayain_hand_besar' => true,
        ], $tambahan);
    }

    public function test_tamu_tidak_bisa_membuka_pengaturan_layar_tv(): void
    {
        $this->get('/admin/tv')->assertRedirect(route('admin.login'));
        $this->put('/admin/tv', $this->pengaturanValid())->assertRedirect(route('admin.login'));
        $this->post('/admin/tv/slides', [])->assertRedirect(route('admin.login'));
    }

    public function test_admin_tanpa_menu_tv_dibatasi_hak_aksesnya(): void
    {
        $admin = Admin::create([
            'username' => 'admin_biasa_tv',
            'role' => 'admin',
            'hak_akses' => ['dashboard', 'mejas'],
            'password' => 'password123',
        ]);

        $this->masukSebagai($admin)
            ->get('/admin/tv')
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        $this->masukSebagai($admin)
            ->put('/admin/tv', $this->pengaturanValid())
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame(0, PengaturanTv::query()->count());
    }

    public function test_halaman_layar_tv_membawa_pengaturan_default_dan_menu_tv(): void
    {
        $this->masukSebagai($this->superAdmin())
            ->get('/admin/tv')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/PengaturanTv/Index')
                ->where('pengaturan.papan_peringkat', true)
                ->where('pengaturan.papan_meja', true)
                ->where('pengaturan.slide_aktif', false)
                ->where('pengaturan.periode', 'today')
                ->where('pengaturan.detik_rotasi', 12)
                ->where('pengaturan.zoom', 100)
                ->where('pengaturan.jumlah_pemain', 10)
                ->where('pengaturan.rayain_hand_besar', false)
                ->where('slides', [])
                ->where('tvUrl', route('tv'))
                ->where('adminMenus.tv', 'TV'));
    }

    public function test_admin_bisa_menyimpan_pengaturan_layar_tv(): void
    {
        $this->masukSebagai($this->superAdmin())
            ->put('/admin/tv', $this->pengaturanValid(['periode' => 'week']))
            ->assertRedirect(route('admin.tv.index'))
            ->assertSessionHas('success', 'Pengaturan layar TV berhasil disimpan.')
            ->assertSessionHasNoErrors();

        $pengaturan = PengaturanTv::query()->firstOrFail();

        $this->assertTrue($pengaturan->papan_peringkat);
        $this->assertTrue($pengaturan->papan_meja);
        $this->assertFalse($pengaturan->slide_aktif);
        $this->assertSame('week', $pengaturan->periode);
        $this->assertTrue($pengaturan->rotasi_otomatis);
        $this->assertSame(20, $pengaturan->detik_rotasi);
        $this->assertSame(130, $pengaturan->zoom);
        $this->assertSame(15, $pengaturan->jumlah_pemain);
        $this->assertTrue($pengaturan->rayain_hand_besar);
    }

    public function test_pengaturan_layar_tv_wajib_memakai_pilihan_yang_dikenal(): void
    {
        $this->masukSebagai($this->superAdmin())
            ->put('/admin/tv', $this->pengaturanValid(['periode' => 'kemarin', 'detik_rotasi' => 9]))
            ->assertSessionHasErrors(['periode', 'detik_rotasi']);

        $this->assertSame(0, PengaturanTv::query()->count());
    }

    public function test_slide_baru_tersimpan_dengan_gambar_dan_urutan_akhir(): void
    {
        Storage::fake('public');

        $this->masukSebagai($this->superAdmin())
            ->post('/admin/tv/slides', [
                'judul' => 'Promo member',
                'gambar' => UploadedFile::fake()->image('promo.jpg'),
            ])
            ->assertRedirect(route('admin.tv.index'))
            ->assertSessionHas('success', 'Slide promo berhasil ditambahkan.')
            ->assertSessionHasNoErrors();

        $slide = TvSlide::query()->firstOrFail();

        $this->assertSame('Promo member', $slide->judul);
        $this->assertSame(1, $slide->urutan);
        $this->assertTrue($slide->aktif);
        Storage::disk('public')->assertExists($slide->gambar);

        $this->masukSebagai($this->superAdmin())
            ->post('/admin/tv/slides', [
                'gambar' => UploadedFile::fake()->image('kedua.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, TvSlide::query()->count());
        $this->assertSame(2, TvSlide::query()->orderByDesc('urutan')->first()->urutan);
    }

    public function test_gambar_slide_harus_gambar_besar_maksimal_lima_mb(): void
    {
        $this->masukSebagai($this->superAdmin())
            ->post('/admin/tv/slides', [
                'gambar' => UploadedFile::fake()->create('bukan-gambar.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('gambar');

        $this->masukSebagai($this->superAdmin())
            ->post('/admin/tv/slides', [
                'gambar' => UploadedFile::fake()->create('gede.jpg', 6000, 'image/jpeg'),
            ])
            ->assertSessionHasErrors('gambar');

        $this->assertSame(0, TvSlide::query()->count());
    }

    public function test_slide_dibatasi_maksimal_dua_puluh(): void
    {
        for ($i = 1; $i <= TvSlide::MAKSIMAL; $i++) {
            TvSlide::query()->create([
                'judul' => 'Slide '.$i,
                'gambar' => 'tv-slides/slide-'.$i.'.jpg',
                'urutan' => $i,
            ]);
        }

        $this->masukSebagai($this->superAdmin())
            ->post('/admin/tv/slides', [
                'gambar' => UploadedFile::fake()->image('lebih.jpg'),
            ])
            ->assertSessionHasErrors('gambar');

        $this->assertSame(TvSlide::MAKSIMAL, TvSlide::query()->count());
    }

    public function test_admin_bisa_mengurutkan_dan_menghapus_slide(): void
    {
        Storage::fake('public');

        $pertama = TvSlide::query()->create([
            'judul' => 'Pertama',
            'gambar' => 'tv-slides/pertama.jpg',
            'urutan' => 1,
        ]);
        $kedua = TvSlide::query()->create([
            'judul' => 'Kedua',
            'gambar' => 'tv-slides/kedua.jpg',
            'urutan' => 2,
        ]);

        $this->masukSebagai($this->superAdmin())
            ->put('/admin/tv/slides/urutan', ['ids' => [$kedua->id, $pertama->id]])
            ->assertRedirect(route('admin.tv.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $pertama->fresh()->urutan);
        $this->assertSame(1, $kedua->fresh()->urutan);

        $this->masukSebagai($this->superAdmin())
            ->delete("/admin/tv/slides/{$pertama->id}")
            ->assertRedirect(route('admin.tv.index'))
            ->assertSessionHas('success', 'Slide promo berhasil dihapus.');

        $this->assertSame(1, TvSlide::query()->count());
        $this->assertNull(TvSlide::query()->find($pertama->id));
    }

    public function test_layar_tv_publik_bisa_dibuka_tanpa_login(): void
    {
        $vanue = Vanue::create([
            'nama' => 'Mahjong Center',
            'alamat' => 'Jl. Contoh No. 1',
            'logo' => 'vanues/center.png',
            'status' => Vanue::STATUS_AKTIF,
        ]);

        $this->get('/tv')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tv/Index')
                ->where('vanue.nama', 'Mahjong Center')
                ->where('vanue.logo_url', asset('storage/vanues/center.png'))
                ->where('periode.key', 'today')
                ->where('periode.label', 'HARI INI')
                ->where('klasemen_per_aturan', [])
                ->where('aturan', [])
                ->where('meja', [])
                ->where('slides', [])
                ->where('rayain', null));
    }

    public function test_layar_tv_menampilkan_klasemen_periode_terpilih(): void
    {
        PengaturanTv::simpan($this->pengaturanValid([
            'periode' => 'week',
            'jumlah_pemain' => 5,
            'rayain_hand_besar' => false,
        ]));

        $hariIni = $this->buatPengguna('PG-TV01', 'Hari');
        $mingguLalu = $this->buatPengguna('PG-TV02', 'Lama');

        $this->aturanMahjong('HK');

        Rank::create(['kode_user' => $hariIni->kode_user, 'point' => '80', 'aturan_main' => 'HK']);
        Rank::create(['kode_user' => $mingguLalu->kode_user, 'point' => '120', 'aturan_main' => 'HK']);
        Rank::query()->where('kode_user', $mingguLalu->kode_user)->update([
            'created_at' => now()->subDays(30),
            'updated_at' => now()->subDays(30),
        ]);

        $this->get('/tv')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tv/Index')
                ->where('periode.key', 'week')
                ->where('periode.label', 'MINGGU INI')
                ->has('klasemen_per_aturan', 1)
                ->where('klasemen_per_aturan.0.aturan', 'HK')
                ->has('klasemen_per_aturan.0.klasemen', 1)
                ->where('klasemen_per_aturan.0.klasemen.0.nama', 'Hari Pemain')
                ->where('klasemen_per_aturan.0.klasemen.0.point', 80));

        $this->get('/tv?period=all')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('periode.key', 'all')
                ->has('klasemen_per_aturan.0.klasemen', 2));
    }

    public function test_layar_tv_menampilkan_rayain_hand_besar(): void
    {
        PengaturanTv::simpan($this->pengaturanValid(['rayain_hand_besar' => true]));

        $pemain = $this->buatPengguna('PG-TV03', 'Besar');

        $this->aturanMahjong('HK');

        Rank::create(['kode_user' => $pemain->kode_user, 'point' => '30', 'aturan_main' => 'HK']);

        $this->get('/tv')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('rayain', null));

        Rank::create(['kode_user' => $pemain->kode_user, 'point' => '80', 'aturan_main' => 'HK']);

        $this->get('/tv')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('rayain.nama', 'Besar Pemain')
                ->where('rayain.point', 80)
                ->where('rayain.aturan', 'HK'));
    }

    public function test_klasemen_layar_tv_hanya_menghitung_aturan_mahjong_aktif(): void
    {
        PengaturanTv::simpan($this->pengaturanValid([
            'periode' => 'all',
            'rayain_hand_besar' => false,
        ]));

        $aktif = $this->aturanMahjong('HK New 18 tanpa pangkat');
        $this->aturanMahjong('HK Klasik Tanpa Pangkat', false);

        $pemainAktif = $this->buatPengguna('PG-TV04', 'Aktif');
        $pemainNonaktif = $this->buatPengguna('PG-TV05', 'Nonaktif');
        $pemainTanpaAturan = $this->buatPengguna('PG-TV06', 'Bebas');

        Rank::create(['kode_user' => $pemainAktif->kode_user, 'point' => '60', 'aturan_main' => $aktif->nama_aturan]);
        Rank::create(['kode_user' => $pemainNonaktif->kode_user, 'point' => '90', 'aturan_main' => 'HK Klasik Tanpa Pangkat']);
        Rank::create(['kode_user' => $pemainTanpaAturan->kode_user, 'point' => '70']);

        $this->get('/tv')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tv/Index')
                ->has('aturan', 1)
                ->where('aturan.0', 'HK New 18 tanpa pangkat')
                ->has('klasemen_per_aturan', 1)
                ->where('klasemen_per_aturan.0.klasemen.0.nama', 'Aktif Pemain')
                ->where('klasemen_per_aturan.0.klasemen.0.point', 60));
    }

    public function test_rayain_layar_tv_tidak_muncul_untuk_aturan_nonaktif(): void
    {
        PengaturanTv::simpan($this->pengaturanValid(['rayain_hand_besar' => true]));

        $this->aturanMahjong('HK New 18 tanpa pangkat', false);

        $pemain = $this->buatPengguna('PG-TV07', 'Lama');

        Rank::create(['kode_user' => $pemain->kode_user, 'point' => '80', 'aturan_main' => 'HK New 18 tanpa pangkat']);

        $this->get('/tv')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('rayain', null));
    }

    public function test_layar_tv_menyediakan_klasemen_per_aturan_mahjong_aktif(): void
    {
        PengaturanTv::simpan($this->pengaturanValid([
            'periode' => 'all',
            'rotasi_otomatis' => true,
            'rayain_hand_besar' => false,
        ]));

        $pemainHk = $this->buatPengguna('PG-TV08', 'Pemain HK');
        $pemainSiam = $this->buatPengguna('PG-TV09', 'Pemain Siam');

        $this->aturanMahjong('HK');
        $this->aturanMahjong('Siam');
        $this->aturanMahjong('HK Klasik', false);

        Rank::create(['kode_user' => $pemainHk->kode_user, 'point' => '40', 'aturan_main' => 'HK']);
        Rank::create(['kode_user' => $pemainSiam->kode_user, 'point' => '90', 'aturan_main' => 'Siam']);
        Rank::create(['kode_user' => $pemainHk->kode_user, 'point' => '100', 'aturan_main' => 'HK Klasik']);

        $this->get('/tv')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pengaturan.rotasi_otomatis', true)
                ->where('aturan', ['HK', 'Siam'])
                ->has('klasemen_per_aturan', 2)
                ->where('klasemen_per_aturan.0.aturan', 'HK')
                ->has('klasemen_per_aturan.0.klasemen', 1)
                ->where('klasemen_per_aturan.0.klasemen.0.nama', 'Pemain HK Pemain')
                ->where('klasemen_per_aturan.0.klasemen.0.point', 40)
                ->where('klasemen_per_aturan.1.aturan', 'Siam')
                ->has('klasemen_per_aturan.1.klasemen', 1)
                ->where('klasemen_per_aturan.1.klasemen.0.nama', 'Pemain Siam Pemain')
                ->where('klasemen_per_aturan.1.klasemen.0.point', 90));

        $this->get('/tv?aturan=Siam')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('aturan', ['Siam'])
                ->has('klasemen_per_aturan', 1)
                ->where('klasemen_per_aturan.0.aturan', 'Siam')
                ->where('klasemen_per_aturan.0.klasemen.0.nama', 'Pemain Siam Pemain'));
    }

    public function test_admin_bisa_memilih_aturan_mahjong_yang_tampil_di_tv(): void
    {
        $this->aturanMahjong('HK');
        $this->aturanMahjong('Siam');
        $this->aturanMahjong('HK Klasik', false);

        $pemainHk = $this->buatPengguna('PG-TV12', 'Pemain HK');
        $pemainSiam = $this->buatPengguna('PG-TV13', 'Pemain Siam');

        Rank::create(['kode_user' => $pemainHk->kode_user, 'point' => '40', 'aturan_main' => 'HK']);
        Rank::create(['kode_user' => $pemainSiam->kode_user, 'point' => '90', 'aturan_main' => 'Siam']);

        $this->masukSebagai($this->superAdmin())
            ->get('/admin/tv')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pengaturan.aturan_tampil', [])
                ->where('aturanAktif', ['HK', 'Siam']));

        $this->masukSebagai($this->superAdmin())
            ->put('/admin/tv', $this->pengaturanValid([
                'periode' => 'all',
                'rayain_hand_besar' => false,
                'aturan_tampil' => ['HK'],
            ]))
            ->assertRedirect(route('admin.tv.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(['HK'], PengaturanTv::query()->firstOrFail()->aturan_tampil);

        $this->get('/tv')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pengaturan.aturan_tampil', ['HK'])
                ->where('aturan', ['HK'])
                ->has('klasemen_per_aturan', 1)
                ->where('klasemen_per_aturan.0.aturan', 'HK')
                ->has('klasemen_per_aturan.0.klasemen', 1)
                ->where('klasemen_per_aturan.0.klasemen.0.nama', 'Pemain HK Pemain')
                ->where('klasemen_per_aturan.0.klasemen.0.point', 40));

        $this->masukSebagai($this->superAdmin())
            ->put('/admin/tv', $this->pengaturanValid(['aturan_tampil' => ['HK Klasik']]))
            ->assertSessionHasErrors('aturan_tampil');

        $this->masukSebagai($this->superAdmin())
            ->put('/admin/tv', $this->pengaturanValid(['aturan_tampil' => []]))
            ->assertSessionHasNoErrors();

        $this->assertNull(PengaturanTv::query()->firstOrFail()->aturan_tampil);

        $this->get('/tv')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('aturan', ['HK', 'Siam'])
                ->has('klasemen_per_aturan', 2));
    }

    public function test_layar_tv_menampilkan_papan_meja_dan_slide_aktif(): void
    {
        PengaturanTv::simpan($this->pengaturanValid([
            'papan_meja' => true,
            'slide_aktif' => true,
        ]));

        $vanue = Vanue::create([
            'nama' => 'Mahjong Center',
            'alamat' => 'Jl. Contoh No. 1',
            'logo' => 'vanues/center.png',
            'status' => Vanue::STATUS_AKTIF,
        ]);
        $meja = Meja::create([
            'kode_meja' => 'MJ-TV',
            'nama_meja' => 'Meja TV',
            'vanue_id' => $vanue->id,
        ]);
        MejaSesi::create([
            'meja_id' => $meja->id,
            'tanggal' => now()->toDateString(),
            'urutan' => 1,
            'status' => MejaSesi::STATUS_AKTIF,
        ]);

        TvSlide::query()->create([
            'judul' => 'Promo malam ini',
            'gambar' => 'tv-slides/promo.jpg',
            'urutan' => 1,
            'aktif' => true,
        ]);
        TvSlide::query()->create([
            'judul' => 'Slide nonaktif',
            'gambar' => 'tv-slides/matikan.jpg',
            'urutan' => 2,
            'aktif' => false,
        ]);

        $this->get('/tv')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pengaturan.papan_meja', true)
                ->where('pengaturan.slide_aktif', true)
                ->has('meja', 1)
                ->where('meja.0.nama_meja', 'Meja TV')
                ->where('meja.0.jumlah_hand', 0)
                ->has('slides', 1)
                ->where('slides.0.judul', 'Promo malam ini')
                ->where('slides.0.gambar_url', asset('storage/tv-slides/promo.jpg')));
    }
}
