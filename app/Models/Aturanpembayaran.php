<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Aturanpembayaran extends Model
{
    public const POLA_MANUAL = 'manual';

    public const MODE_TRANSFER = 'transfer';

    public const MODE_ADDITIVE = 'additive';

    /**
     * @var array<string, array{label: string, deskripsi: string, nilai: array<string, int>}>
     */
    public const POLA_BUANGAN = [
        'pembuang_2_lainnya_1' => [
            'label' => 'Yang buang 2×, lainnya 1×',
            'deskripsi' => 'Pemenang dapat 4× nilai. Yang buang minus 2×, dua pemain lain masing-masing 1×.',
            'nilai' => [
                'kali_pembuang' => 2,
                'tetap_pembuang' => 0,
                'kali_lainnya' => 1,
                'tetap_lainnya' => 0,
            ],
        ],
        'pembuang_2_saja' => [
            'label' => 'Hanya yang buang, 2×',
            'deskripsi' => 'Pemenang dapat 2× nilai. Dua pemain lain tidak minus.',
            'nilai' => [
                'kali_pembuang' => 2,
                'tetap_pembuang' => 0,
                'kali_lainnya' => 0,
                'tetap_lainnya' => 0,
            ],
        ],
        'pembuang_1_saja' => [
            'label' => 'Hanya yang buang, 1×',
            'deskripsi' => 'Pemenang dapat 1× nilai. Dua pemain lain tidak minus.',
            'nilai' => [
                'kali_pembuang' => 1,
                'tetap_pembuang' => 0,
                'kali_lainnya' => 0,
                'tetap_lainnya' => 0,
            ],
        ],
        'pembuang_tanggung_semua' => [
            'label' => 'Yang buang tanggung semua',
            'deskripsi' => 'Pemenang dapat 4× nilai. Yang buang minus 4×, dua pemain lain tidak minus.',
            'nilai' => [
                'kali_pembuang' => 4,
                'tetap_pembuang' => 0,
                'kali_lainnya' => 0,
                'tetap_lainnya' => 0,
            ],
        ],
        // Dipakai aturan Chicken Hand: pembayaran tetap, tidak ikut point hasil scan.
        'pembuang_6_lainnya_4' => [
            'label' => 'Yang buang 6, lainnya 4',
            'deskripsi' => 'Pemenang dapat 14 nilai. Yang buang minus 6, dua pemain lain masing-masing 4.',
            'nilai' => [
                'kali_pembuang' => 0,
                'tetap_pembuang' => 6,
                'kali_lainnya' => 0,
                'tetap_lainnya' => 4,
            ],
        ],
    ];

    /**
     * @var array<string, array{label: string, deskripsi: string, nilai: array<string, int>}>
     */
    public const POLA_ZIMO = [
        'tiap_1' => [
            'label' => 'Tiap pemain 1×',
            'deskripsi' => 'Tiga lawan masing-masing minus 1× nilai. Pemenang dapat 3× nilai.',
            'nilai' => [
                'kali_tarik_sendiri' => 1,
                'tetap_tarik_sendiri' => 0,
            ],
        ],
        'tiap_2' => [
            'label' => 'Tiap pemain 2×',
            'deskripsi' => 'Tiga lawan masing-masing minus 2× nilai. Pemenang dapat 6× nilai.',
            'nilai' => [
                'kali_tarik_sendiri' => 2,
                'tetap_tarik_sendiri' => 0,
            ],
        ],
        // Dipakai aturan Chicken Hand: zimo tetap 6 per lawan.
        'tiap_6' => [
            'label' => 'Tiap pemain 6',
            'deskripsi' => 'Tiga lawan masing-masing minus 6 nilai. Pemenang dapat 18 nilai.',
            'nilai' => [
                'kali_tarik_sendiri' => 0,
                'tetap_tarik_sendiri' => 6,
            ],
        ],
    ];

    /**
     * @var array<int, string>
     */
    protected $appends = [
        'pola_buangan',
        'pola_zimo',
    ];

    protected $fillable = [
        'id_aturanmahjong',
        'nama',
        'kode',
        'pengali_nilai',
        'kali_tarik_sendiri',
        'tetap_tarik_sendiri',
        'kali_pembuang',
        'tetap_pembuang',
        'kali_lainnya',
        'tetap_lainnya',
        'mode_pembayaran',
        'orama_kali_zimo',
        'orama_kali_makan_buangan',
        'orama_kali_lainnya',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pengali_nilai' => 'integer',
            'kali_tarik_sendiri' => 'integer',
            'tetap_tarik_sendiri' => 'integer',
            'kali_pembuang' => 'integer',
            'tetap_pembuang' => 'integer',
            'kali_lainnya' => 'integer',
            'tetap_lainnya' => 'integer',
            'orama_kali_zimo' => 'integer',
            'orama_kali_makan_buangan' => 'integer',
            'orama_kali_lainnya' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected function polaBuangan(): Attribute
    {
        return Attribute::get(fn (): string => $this->cocokPola(
            self::POLA_BUANGAN,
            ['kali_pembuang', 'tetap_pembuang', 'kali_lainnya', 'tetap_lainnya'],
        ));
    }

    protected function polaZimo(): Attribute
    {
        return Attribute::get(fn (): string => $this->cocokPola(
            self::POLA_ZIMO,
            ['kali_tarik_sendiri', 'tetap_tarik_sendiri'],
        ));
    }

    /**
     * @param  array<string, array{nilai: array<string, int>}>  $pola
     * @param  array<int, string>  $field
     */
    private function cocokPola(array $pola, array $field): string
    {
        foreach ($pola as $kunci => $item) {
            $cocok = true;

            foreach ($field as $nama) {
                if ((int) $this->{$nama} !== (int) $item['nilai'][$nama]) {
                    $cocok = false;

                    break;
                }
            }

            if ($cocok) {
                return (string) $kunci;
            }
        }

        return self::POLA_MANUAL;
    }

    public function aturanMahjong(): BelongsTo
    {
        return $this->belongsTo(Aturanmahjong::class, 'id_aturanmahjong');
    }
}
