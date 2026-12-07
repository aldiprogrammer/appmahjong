<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vanue extends Model
{
    protected $appends = [
        'logo_url',
        'banner_url',
    ];

    protected $fillable = [
        'nama',
        'alamat',
        'logo',
        'banner',
        'fasilitas',
        'latitude',
        'longitude',
        'status',
        'aturan_main_mode',
        'aturan_main_default',
        'aturan_main_options',
    ];

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    protected function casts(): array
    {
        return [
            'fasilitas' => 'array',
            'aturan_main_options' => 'array',
        ];
    }

    public function bolehDitampilkan(): bool
    {
        return $this->status !== self::STATUS_NONAKTIF;
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->logo ? asset('storage/'.$this->logo) : null);
    }

    protected function bannerUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->banner ? asset('storage/'.$this->banner) : null);
    }

    public function admins(): HasMany
    {
        return $this->hasMany(Admin::class);
    }

    public function mejas(): HasMany
    {
        return $this->hasMany(Meja::class);
    }

    public function kategorimenus(): HasMany
    {
        return $this->hasMany(Kategorimenu::class);
    }

    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class);
    }

    /**
     * @return HasMany<hargajammain, $this>
     */
    public function hargaJamMains(): HasMany
    {
        return $this->hasMany(hargajammain::class);
    }
}
