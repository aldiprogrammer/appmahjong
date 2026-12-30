<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class TvSlide extends Model
{
    /**
     * Batas jumlah slide promo yang boleh tersimpan.
     */
    public const MAKSIMAL = 20;

    protected $appends = [
        'gambar_url',
    ];

    protected $fillable = [
        'judul',
        'gambar',
        'urutan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @param  Builder<TvSlide>  $query
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    protected function gambarUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->gambar ? asset('storage/'.$this->gambar) : null);
    }
}
