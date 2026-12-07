<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Qrcodevenue extends Model
{
    protected $table = 'qrcodevenue';

    protected $fillable = [
        'id_venue',
        'alamat_website',
    ];

    /**
     * @return BelongsTo<Vanue, $this>
     */
    public function vanue(): BelongsTo
    {
        return $this->belongsTo(Vanue::class, 'id_venue');
    }
}
