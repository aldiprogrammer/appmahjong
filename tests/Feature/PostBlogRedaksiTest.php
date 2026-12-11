<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PostBlogRedaksiTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): Admin
    {
        return Admin::create([
            'username' => 'admin_utama',
            'role' => 'super_admin',
            'hak_akses' => null,
            'password' => 'password123',
        ]);
    }

    private function masukSebagai(Admin $admin): static
    {
        return $this->withSession(['admin_id' => $admin->id]);
    }

    public function test_halaman_redaksi_menampilkan_post_aktif_ber_slug_redaksi(): void
    {
        Post::create([
            'judul' => 'Redaksi Medan Mahjong Club',
            'slug' => Post::SLUG_REDAKSI,
            'isi' => "Paragraf pertama.\n\nParagraf kedua.",
            'status' => Post::STATUS_AKTIF,
        ]);

        $this->get('/redaksi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Redaksi')
                ->where('post.judul', 'Redaksi Medan Mahjong Club')
                ->where('post.isi', "Paragraf pertama.\n\nParagraf kedua.")
            );
    }

    public function test_halaman_redaksi_tidak_menampilkan_post_nonaktif(): void
    {
        Post::create([
            'judul' => 'Redaksi Lama',
            'slug' => Post::SLUG_REDAKSI,
            'isi' => 'Tulisan lama.',
            'status' => Post::STATUS_NONAKTIF,
        ]);

        $this->get('/redaksi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Redaksi')
                ->where('post', null)
            );
    }

    public function test_admin_bisa_menambah_post_dan_slug_dibuat_otomatis_dari_judul(): void
    {
        Storage::fake('public');

        $this->masukSebagai($this->buatAdmin())
            ->post('/admin/posts', [
                'judul' => 'Redaksi',
                'slug' => '',
                'isi' => 'Tulisan redaksi.',
                'gambar' => UploadedFile::fake()->image('redaksi.jpg'),
                'status' => Post::STATUS_AKTIF,
            ])
            ->assertRedirect(route('admin.posts.index'))
            ->assertSessionHas('success', 'Post blog berhasil ditambahkan.');

        $post = Post::query()->where('slug', Post::SLUG_REDAKSI)->first();

        $this->assertNotNull($post);
        $this->assertSame('Redaksi', $post->judul);
        $this->assertNotNull($post->gambar);
        Storage::disk('public')->assertExists($post->gambar);
    }

    public function test_slug_duplikat_mendapat_akhiran(): void
    {
        Post::create([
            'judul' => 'Redaksi',
            'slug' => Post::SLUG_REDAKSI,
            'isi' => 'Tulisan pertama.',
            'status' => Post::STATUS_AKTIF,
        ]);

        $this->masukSebagai($this->buatAdmin())
            ->post('/admin/posts', [
                'judul' => 'Redaksi',
                'slug' => '',
                'isi' => 'Tulisan kedua.',
                'status' => Post::STATUS_AKTIF,
            ])
            ->assertRedirect(route('admin.posts.index'));

        $this->assertDatabaseHas('posts', ['slug' => Post::SLUG_REDAKSI]);
        $this->assertDatabaseHas('posts', ['slug' => Post::SLUG_REDAKSI.'-2']);
    }

    public function test_admin_bisa_memperbarui_post(): void
    {
        $post = Post::create([
            'judul' => 'Redaksi',
            'slug' => Post::SLUG_REDAKSI,
            'isi' => 'Tulisan lama.',
            'status' => Post::STATUS_AKTIF,
        ]);

        $this->masukSebagai($this->buatAdmin())
            ->put("/admin/posts/{$post->id}", [
                'judul' => 'Redaksi Baru',
                'slug' => Post::SLUG_REDAKSI,
                'isi' => 'Tulisan baru.',
                'status' => Post::STATUS_NONAKTIF,
            ])
            ->assertRedirect(route('admin.posts.index'))
            ->assertSessionHas('success', 'Post blog berhasil diperbarui.');

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'judul' => 'Redaksi Baru',
            'isi' => 'Tulisan baru.',
            'status' => Post::STATUS_NONAKTIF,
        ]);
    }

    public function test_admin_bisa_menghapus_post_beserta_gambarnya(): void
    {
        Storage::fake('public');

        $gambar = UploadedFile::fake()->image('redaksi.jpg')->store('posts', 'public');

        $post = Post::create([
            'judul' => 'Redaksi',
            'slug' => Post::SLUG_REDAKSI,
            'gambar' => $gambar,
            'isi' => 'Tulisan redaksi.',
            'status' => Post::STATUS_AKTIF,
        ]);

        $this->masukSebagai($this->buatAdmin())
            ->delete("/admin/posts/{$post->id}")
            ->assertRedirect(route('admin.posts.index'))
            ->assertSessionHas('success', 'Post blog berhasil dihapus.');

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        Storage::disk('public')->assertMissing($gambar);
    }
}
