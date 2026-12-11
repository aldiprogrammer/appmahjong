<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    /**
     * Slug halaman Redaksi. Post dengan slug ini tampil di halaman /redaksi.
     */
    public const SLUG_REDAKSI = 'redaksi';

    protected $appends = [
        'gambar_url',
    ];

    protected $fillable = [
        'judul',
        'slug',
        'gambar',
        'isi',
        'status',
    ];

    /**
     * @param  Builder<Post>  $query
     */
    public function scopeAktif(Builder $query): void
    {
        $query->where('status', self::STATUS_AKTIF);
    }

    protected function gambarUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->gambar ? asset('storage/'.$this->gambar) : null);
    }
}
