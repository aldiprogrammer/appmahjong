<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $posts = Post::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('judul', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Post/Index', [
            'posts' => $posts,
            'redaksiPost' => Post::query()->where('slug', Post::SLUG_REDAKSI)->first(),
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi(), $this->pesanValidasi());

        $slugInput = trim((string) ($validated['slug'] ?? ''));
        $validated['slug'] = $this->slugUnik($slugInput !== '' ? $slugInput : $validated['judul']);

        if ($request->hasFile('gambar')) {
            $validated['gambar'] = $request->file('gambar')->store('posts', 'public');
        }

        unset($validated['hapus_gambar']);

        Post::create($validated);

        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'Post blog berhasil ditambahkan.');
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi($post), $this->pesanValidasi());

        $slugInput = trim((string) ($validated['slug'] ?? ''));

        if ($slugInput !== '') {
            $validated['slug'] = $this->slugUnik($slugInput, $post);
        } else {
            unset($validated['slug']);
        }

        if ($request->hasFile('gambar')) {
            if ($post->gambar) {
                Storage::disk('public')->delete($post->gambar);
            }

            $validated['gambar'] = $request->file('gambar')->store('posts', 'public');
        } elseif ($request->boolean('hapus_gambar') && $post->gambar) {
            Storage::disk('public')->delete($post->gambar);

            $validated['gambar'] = null;
        }

        unset($validated['hapus_gambar']);

        $post->update($validated);

        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'Post blog berhasil diperbarui.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        if ($post->gambar) {
            Storage::disk('public')->delete($post->gambar);
        }

        $post->delete();

        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'Post blog berhasil dihapus.');
    }

    /**
     * Slug unik dari judul atau slug yang diketik admin, misalnya "redaksi"
     * menjadi "redaksi-2" bila sudah dipakai post lain.
     */
    private function slugUnik(string $dasar, ?Post $post = null): string
    {
        $dasar = Str::slug($dasar);

        if ($dasar === '') {
            $dasar = 'post';
        }

        $slug = $dasar;
        $urut = 2;

        while (Post::query()
            ->where('slug', $slug)
            ->when($post !== null, fn ($query) => $query->whereKeyNot($post->getKey()))
            ->exists()) {
            $slug = $dasar.'-'.$urut;
            $urut++;
        }

        return $slug;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function aturanValidasi(?Post $post = null): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'slug' => [
                'nullable',
                'string',
                'max:150',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('posts', 'slug')->ignore($post?->id),
            ],
            'isi' => ['required', 'string'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'hapus_gambar' => ['sometimes', 'boolean'],
            'status' => ['required', 'string', Rule::in([Post::STATUS_AKTIF, Post::STATUS_NONAKTIF])],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function pesanValidasi(): array
    {
        return [
            'judul.required' => 'Judul post wajib diisi.',
            'judul.max' => 'Judul post maksimal 150 karakter.',
            'slug.max' => 'Slug maksimal 150 karakter.',
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
            'slug.unique' => 'Slug sudah digunakan oleh post lain.',
            'isi.required' => 'Isi tulisan wajib diisi.',
            'gambar.image' => 'File harus berupa gambar.',
            'gambar.mimes' => 'Gambar harus berformat JPG, JPEG, PNG, atau WEBP.',
            'gambar.max' => 'Ukuran gambar maksimal 5 MB.',
            'status.required' => 'Status post wajib dipilih.',
            'status.in' => 'Status post tidak valid.',
        ];
    }
}
