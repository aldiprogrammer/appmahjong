<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Definisi bawaan faan hand.
 *
 * Kelas ini menjadi satu sumber kebenaran untuk seeder, validasi admin, dan
 * mesin hitung. Baris di tabel `faanhands` tetap menjadi sumber nilai faan dan
 * bisa menimpa definisi ini, tetapi pola, label, dan metadata dasarnya tidak
 * perlu ditulis ulang di kode mesin hitung.
 */
class FaanRuleDefinition
{
    /**
     * Ejaan lain yang tetap dipetakan ke kode kanonik.
     *
     * @var array<string, string>
     */
    public const ALIASES = [
        'full flush' => 'pure one suit',
        'half flush' => 'mixed one suit',
        'all chows' => 'all chow',
        'all terminal' => 'all terminals',
        'all terminals' => 'all terminals',
        'all honor' => 'all honours',
        'all honors' => 'all honours',
        'little three dragon' => 'small three dragons',
        'little three dragons' => 'small three dragons',
        'small three dragon' => 'small three dragons',
        'big three dragon' => 'big three dragons',
        'great three dragon' => 'big three dragons',
        'great three dragons' => 'big three dragons',
        'all kong' => 'all kongs',
        'all kongs hand' => 'all kongs',
        'seven pair' => 'seven pairs',
        'thirteen orphans hand' => 'thirteen orphans',
        '13 orphans' => 'thirteen orphans',
        'nine gate' => 'nine gates',
        'concealed pung hand' => 'all pungs',
        'no flower' => 'no flowers',
        'four concealed pung' => 'four concealed pungs',
        'three concealed pung' => 'three concealed pungs',
        'three concealed pongs' => 'three concealed pungs',
        'four concealed pongs' => 'four concealed pungs',
        'setiap joker' => 'each joker',
        'setiap joke' => 'each joker',
        'each joke' => 'each joker',
        'pair 2 5 8' => '258 pair',
        'pasangan 2 5 8' => '258 pair',
        'naga giok' => 'jade dragon',
        'min max pong' => 'pong 1 9',
        'pong 1 9' => 'pong 1 9',
        'wind on double kong' => 'win on double kong',
        'win on flower replacement' => 'win on bonus replacement',
        'fully concealed self-draw' => 'fully concealed self draw',
        'fully concealed' => 'fully concealed self draw',
        'menang tertutup tarik sendiri' => 'fully concealed self draw',
        'menang dari dinding seluruhnya' => 'fully concealed self draw',
        'single wait hk18' => 'single wait',
        'single wait hk 18' => 'single wait',
        'all green hand' => 'all green',
        'big four wind' => 'big four winds',
        'small four wind' => 'small four winds',
        'all eight flowers seasons' => 'all 8 flowers seasons',
        'all 8 flowers seasons' => 'all 8 flowers seasons',
        // Naga pung: nama singkat di data lama diperlakukan sama dengan kode kanonik.
        'red dragon' => 'red dragon pung',
        'green dragon' => 'green dragon pung',
        'white dragon' => 'white dragon pung',
        // 'Naga Rubi' adalah nama tampilan aturan, kode kanoniknya 'ruby dragon'.
        'naga rubi' => 'ruby dragon',
    ];

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function semua(): array
    {
        return [
            'all chow' => [
                'kategori' => 'Combo Tangan',
                'nama' => 'Semua chow',
                'inggris' => 'All chow',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '平胡 (All Chows)',
                'syarat' => [self::syarat('set', 'semua_chow')],
            ],
            'all pungs' => [
                'kategori' => 'Combo Tangan',
                'nama' => 'Semua Pong',
                'inggris' => 'All Pungs',
                'faan_asli' => '1',
                'faan' => '3',
                'label_hasil' => '對對胡 (All Pungs)',
                'syarat' => [self::syarat('set', 'semua_pung')],
            ],
            'concealed hand' => [
                'kategori' => 'Combo Tangan',
                'nama' => 'Semua di tangan',
                'inggris' => 'Concealed Hand',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '門前清 (Concealed Hand)',
                'syarat' => [self::syarat('menang', 'tertutup')],
            ],
            'fully concealed self draw' => [
                'kategori' => 'Cara Menang',
                'nama' => 'Menang Tertutup Tarik Sendiri',
                'inggris' => 'Fully Concealed',
                'faan_asli' => '3',
                'faan' => '3',
                'label_hasil' => '門前清自摸 (Fully Concealed)',
                'syarat' => [
                    self::syarat('menang', 'tertutup'),
                    self::syarat('menang', 'tarik_sendiri'),
                ],
                'menggantikan' => ['concealed hand', 'self draw'],
            ],
            'single wait' => [
                'kategori' => 'Cara Menang',
                'nama' => 'Tunggu Satu Ubin',
                'inggris' => 'Single Wait',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '单钓将 (Single Wait)',
                // Kondisi aktif bila ubin menang adalah satu-satunya ubin yang
                // bisa melengkapi tangan, atau menang pasangan pada tangan terbuka.
                'syarat' => [self::syarat('menang', 'single_wait')],
            ],
            'fully exposed' => [
                'kategori' => 'Cara Menang',
                'nama' => 'Semua dari Buangan',
                'inggris' => 'Fully Exposed',
                'faan_asli' => '2',
                'faan' => '2',
                'label_hasil' => '全求人 (Fully Exposed)',
                // Semua set terbuka dan ubin menang menggenapkan pasangan.
                'syarat' => [self::syarat('menang', 'fully_exposed')],
            ],
            'four into one' => [
                'kategori' => 'Pola HK New 18',
                'nama' => 'Empat Jadi Satu',
                'inggris' => 'Four Into One',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '四归一 (Four Into One)',
                // Empat ubin sejenis yang tidak dipakai sebagai kong.
                'syarat' => [self::syarat('ubin', 'empat_jadi_satu')],
                'per_kejadian' => true,
            ],
            'mixed one suit' => [
                'kategori' => 'Combo Tangan',
                'nama' => 'Satu warna campur',
                'inggris' => 'Mixed one suit',
                'faan_asli' => '3',
                'faan' => '3',
                'label_hasil' => '混一色 (Half Flush)',
                'syarat' => [self::syarat('ubin', 'satu_jenis_honor', ['suit' => 'any'])],
                'kelompok_eksklusif' => 'warna',
            ],
            'pure one suit' => [
                'kategori' => 'Combo Tangan',
                'nama' => 'Satu warna',
                'inggris' => 'Pure one suit',
                'faan_asli' => '7',
                'faan' => '7',
                'label_hasil' => '清一色 (Full Flush)',
                'syarat' => [self::syarat('ubin', 'satu_jenis', ['suit' => 'any'])],
                'kelompok_eksklusif' => 'warna',
            ],
            'mixed terminals' => [
                'kategori' => 'Combo Tangan',
                'nama' => 'Semua 1, 9 + Angin/Naga',
                'inggris' => 'Mixed terminals',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '混么九 (Mixed Terminals)',
                'syarat' => [self::syarat('set', 'setiap_set_ujung')],
            ],
            'kong' => [
                'kategori' => 'Combo Tangan',
                'nama' => 'Kong',
                'inggris' => 'Kong',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '槓 (Kong) {ubin}',
                'syarat' => [self::syarat('set', 'ada_kong')],
                'per_kejadian' => true,
            ],
            'red dragon pung' => [
                'kategori' => 'Naga & Angin',
                'nama' => 'Pong Naga Merah',
                'inggris' => 'Red Dragon Pung',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '{ubin}',
                'syarat' => [self::syarat('set', 'pung_dari', ['of' => 'z5', 'op' => 'min', 'n' => 1, 'concealed' => false])],
                'per_kejadian' => true,
            ],
            'green dragon pung' => [
                'kategori' => 'Naga & Angin',
                'nama' => 'Pong Naga Hijau',
                'inggris' => 'Green Dragon Pung',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '{ubin}',
                'syarat' => [self::syarat('set', 'pung_dari', ['of' => 'z6', 'op' => 'min', 'n' => 1, 'concealed' => false])],
                'per_kejadian' => true,
            ],
            'white dragon pung' => [
                'kategori' => 'Naga & Angin',
                'nama' => 'Pong Naga Putih',
                'inggris' => 'White Dragon Pung',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '{ubin}',
                'syarat' => [self::syarat('set', 'pung_dari', ['of' => 'z7', 'op' => 'min', 'n' => 1, 'concealed' => false])],
                'per_kejadian' => true,
            ],
            'seat wind pung' => [
                'kategori' => 'Naga & Angin',
                'nama' => 'Pong angin kursi',
                'inggris' => 'Seat Wind pung',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '{ubin} (angin kursi)',
                'syarat' => [self::syarat('set', 'pung_dari', ['of' => 'seat-wind', 'op' => 'min', 'n' => 1, 'concealed' => false])],
                'per_kejadian' => true,
            ],
            'prevailing wind pung' => [
                'kategori' => 'Naga & Angin',
                'nama' => 'Pong angin putaran',
                'inggris' => 'Prevailing Wind Pung',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '{ubin} (angin putaran)',
                'syarat' => [self::syarat('set', 'pung_dari', ['of' => 'round-wind', 'op' => 'min', 'n' => 1, 'concealed' => false])],
                'per_kejadian' => true,
            ],
            'small three dragons' => [
                'kategori' => 'Naga & Angin',
                'nama' => 'Tiga Naga kecil',
                'inggris' => 'Small Three Dragons',
                'faan_asli' => '5',
                'faan' => '5',
                'label_hasil' => '小三元 (Small Three Dragons)',
                'syarat' => [self::syarat('set', 'bentuk', ['shape' => 'small-three-dragons'])],
                'menggantikan' => ['red dragon pung', 'green dragon pung', 'white dragon pung'],
            ],
            'big three dragons' => [
                'kategori' => 'Naga & Angin',
                'nama' => 'Tiga Naga besar',
                'inggris' => 'Big Three Dragons',
                'faan_asli' => '8',
                'faan' => '8',
                'label_hasil' => '大三元 (Great Three Dragons)',
                'syarat' => [self::syarat('set', 'bentuk', ['shape' => 'great-three-dragons'])],
                'menggantikan' => ['red dragon pung', 'green dragon pung', 'white dragon pung'],
            ],
            'small four winds' => [
                'kategori' => 'Naga & Angin',
                'nama' => 'Empat Angin kecil',
                'inggris' => 'Small Four Winds',
                'faan_asli' => '6',
                'faan' => '6',
                'label_hasil' => '小四喜 (Small Four Winds)',
                'syarat' => [self::syarat('set', 'bentuk', ['shape' => 'small-four-winds'])],
            ],
            'self draw' => [
                'kategori' => 'Cara Menang',
                'nama' => 'Tarik Sendiri',
                'inggris' => 'Self-Draw',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '自摸 (Self-draw)',
                'syarat' => [self::syarat('menang', 'tarik_sendiri')],
            ],
            'robbing the kong' => [
                'kategori' => 'Cara Menang',
                'nama' => 'Rampok kong',
                'inggris' => 'Robbing The Kong',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '搶槓 (Robbing Kong)',
                'syarat' => [self::syarat('menang', 'rebut_kong')],
            ],
            'win on kong replacement' => [
                'kategori' => 'Cara Menang',
                'nama' => 'Menang dari ganti kong',
                'inggris' => 'Win on Kong Replacement',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '槓上開花 (Kong Replacement)',
                'syarat' => [self::syarat('menang', 'ganti_kong')],
            ],
            'win on double kong' => [
                'kategori' => 'Cara Menang',
                'nama' => 'Kong dobel',
                'inggris' => 'Win on Double Kong',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '槓上槓 (Double Kong)',
                'syarat' => [self::syarat('menang', 'kong_ganda')],
            ],
            'win on bonus replacement' => [
                'kategori' => 'Cara Menang',
                'nama' => 'Menang dari ganti bunga',
                'inggris' => 'Win on Bonus Replacement',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '花上開花 (Bonus Replacement)',
                'syarat' => [self::syarat('menang', 'ganti_bunga')],
            ],
            'last tile' => [
                'kategori' => 'Cara Menang',
                'nama' => 'Tiles terakhir dari tengah',
                'inggris' => 'Last tile',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '海底撈月 (Last Tile)',
                // Menang dengan ubin terakhir di tengah (atau buangan terakhir).
                'syarat' => [self::syarat('menang', 'kartu_terakhir')],
            ],
            'no flowers' => [
                'kategori' => 'Bunga & Musim',
                'nama' => 'Tanpa bunga',
                'inggris' => 'No Flowers',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '無花 (No Flowers)',
                'syarat' => [self::syarat('bunga', 'tanpa_bunga')],
            ],
            'own flowers' => [
                'kategori' => 'Bunga & Musim',
                'nama' => 'Bunga sendiri',
                'inggris' => 'Own Flowers',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '正花 (Own Flowers)',
                'syarat' => [self::syarat('bunga', 'bunga_sendiri', ['of' => 'own-flower', 'op' => 'min', 'n' => 1])],
            ],
            'own season' => [
                'kategori' => 'Bunga & Musim',
                'nama' => 'Musim sendiri',
                'inggris' => 'Own Season',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '季節 (Own Season)',
                'syarat' => [self::syarat('bunga', 'bunga_sendiri', ['of' => 'own-season', 'op' => 'min', 'n' => 1])],
            ],
            'all four flowers' => [
                'kategori' => 'Bunga & Musim',
                'nama' => 'Satu set bunga',
                'inggris' => 'All Four Flowers',
                'faan_asli' => '2',
                'faan' => '2',
                'label_hasil' => '四花 (All Four Flowers)',
                'syarat' => [self::syarat('bunga', 'jumlah_bunga', ['of' => 'flower', 'op' => 'min', 'n' => 4])],
            ],
            'all four season' => [
                'kategori' => 'Bunga & Musim',
                'nama' => 'Satu set musim',
                'inggris' => 'All Four Season',
                'faan_asli' => '2',
                'faan' => '2',
                'label_hasil' => '四季 (All Four Season)',
                'syarat' => [self::syarat('bunga', 'jumlah_bunga', ['of' => 'season', 'op' => 'min', 'n' => 4])],
            ],
            'all 8 flowers seasons' => [
                'kategori' => 'Bunga & Musim',
                'nama' => 'Semua 8 Bunga & Musim',
                'inggris' => 'All 8 Flowers & Seasons',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '八花 (All 8 Flowers & Seasons)',
                'syarat' => [self::syarat('bunga', 'jumlah_bunga', ['of' => 'any', 'op' => 'min', 'n' => 8])],
            ],
            'big four winds' => [
                'kategori' => 'Limit hand',
                'nama' => 'Empat Angin besar',
                'inggris' => 'Big Four Winds',
                'faan_asli' => '13',
                'faan' => '13',
                'label_hasil' => '大四喜 (Great Four Winds)',
                'syarat' => [self::syarat('set', 'bentuk', ['shape' => 'great-four-winds'])],
            ],
            'all honours' => [
                'kategori' => 'Limit hand',
                'nama' => 'Semua Angin & Naga',
                'inggris' => 'All Honours',
                'faan_asli' => '13',
                'faan' => '13',
                'label_hasil' => '字一色 (All Honors)',
                'syarat' => [self::syarat('ubin', 'semua_honor')],
            ],
            'all terminals' => [
                'kategori' => 'Limit hand',
                'nama' => 'Semua 1 & 9',
                'inggris' => 'All Terminals',
                'faan_asli' => '13',
                'faan' => '13',
                'label_hasil' => '清么九 (All Terminals)',
                'syarat' => [self::syarat('ubin', 'semua_terminal')],
            ],
            'thirteen orphans' => [
                'kategori' => 'Limit hand',
                'nama' => 'Tiga belas yatim',
                'inggris' => 'Thirteen Orphans',
                'faan_asli' => '13',
                'faan' => '13',
                'label_hasil' => '十三么 (Thirteen Orphans)',
                'syarat' => [self::syarat('set', 'bentuk', ['shape' => 'thirteen-orphans'])],
            ],
            'all kongs' => [
                'kategori' => 'Limit hand',
                'nama' => 'Semua Kong',
                'inggris' => 'All Kongs',
                'faan_asli' => '13',
                'faan' => '13',
                'label_hasil' => '四槓 (All Kongs)',
                'syarat' => [self::syarat('set', 'bentuk', ['shape' => 'all-kongs'])],
            ],
            'four concealed pungs' => [
                'kategori' => 'Limit hand',
                'nama' => 'Empat Pong di tangan',
                'inggris' => 'Four Concealed Pungs',
                'faan_asli' => '13',
                'faan' => '13',
                'label_hasil' => '四暗刻 (Four Concealed Pungs)',
                'syarat' => [self::syarat('set', 'bentuk', ['shape' => 'four-concealed-pungs'])],
                'menggantikan' => ['all pungs'],
            ],
            'nine gates' => [
                'kategori' => 'Limit hand',
                'nama' => 'Sembilan gerbang',
                'inggris' => 'Nine Gates',
                'faan_asli' => '13',
                'faan' => '13',
                'label_hasil' => '九子連環 (Nine Gates)',
                'syarat' => [
                    self::syarat('set', 'bentuk', ['shape' => 'nine-gates']),
                    self::syarat('menang', 'tertutup'),
                ],
            ],
            'heavenly hand' => [
                'kategori' => 'Limit hand',
                'nama' => 'Menang dari tangan awal',
                'inggris' => 'Heavenly Hand',
                'faan_asli' => '13',
                'faan' => '13',
                'label_hasil' => '天和 (Heavenly Hand)',
                'syarat' => [self::syarat('menang', 'menang_surga')],
            ],
            'earthly hand' => [
                'kategori' => 'Limit hand',
                'nama' => 'Menang di giliran pertama',
                'inggris' => 'Earthly Hand',
                'faan_asli' => '13',
                'faan' => '13',
                'label_hasil' => '地和 (Earthly Hand)',
                'syarat' => [self::syarat('menang', 'menang_bumi')],
            ],
            'seven pairs' => [
                'kategori' => 'Aturan Rumah',
                'nama' => 'Tujuh pasang',
                'inggris' => 'Seven Pairs',
                'faan_asli' => '4',
                'faan' => '4',
                'label_hasil' => '七對 (Seven Pairs)',
                'syarat' => [self::syarat('set', 'bentuk', ['shape' => 'seven-pairs'])],
            ],
            'all green' => [
                'kategori' => 'Aturan Rumah',
                'nama' => 'Semua Hijau',
                'inggris' => 'All Green',
                'faan_asli' => '10',
                'faan' => '10',
                'label_hasil' => '綠一色 (All Green)',
                'syarat' => [self::syarat('set', 'bentuk', ['shape' => 'all-green'])],
                'menggantikan' => ['pure one suit', 'mixed one suit', 'jade dragon', 'ruby dragon', 'pearl dragon'],
            ],
            'pong 1 9' => [
                'kategori' => 'Aturan Rumah',
                'nama' => 'Pong 1 & 9',
                'inggris' => 'Pong 1 & 9',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => 'Pong 1 & 9 (Min-Max Pong)',
                'syarat' => [self::syarat('set', 'pong_1_9')],
            ],
            'three concealed pungs' => [
                'kategori' => 'Aturan Rumah',
                'nama' => 'Tiga Pong Tertutup',
                'inggris' => 'Three Concealed Pungs',
                'faan_asli' => '6',
                'faan' => '6',
                'label_hasil' => '三暗刻 (Three Concealed Pungs)',
                // Dicentang manual oleh pemain karena susunan ubin saja tidak
                // bisa membedakan Pong mana yang tertutup dan mana yang terbuka.
                'syarat' => [self::syarat('menang', 'tiga_pong_tertutup')],
            ],
            'each joker' => [
                'kategori' => 'Aturan Rumah',
                'nama' => 'Setiap Joker',
                'inggris' => 'Each Joker',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '百搭 (Setiap Joker)',
                // Joker tidak punya kode ubin fisik. Pemain mengisi jumlah joker
                // dan ubin penggantinya dimasukkan sebagai ubin biasa, sehingga
                // syaratnya cukup "ada joker" tanpa batasan jenis ubin.
                'syarat' => [self::syarat('menang', 'ada_joker')],
                'per_kejadian' => true,
            ],
            'jade dragon' => [
                'kategori' => 'Aturan Rumah',
                'nama' => 'Naga Giok',
                'inggris' => 'Jade Dragon',
                'faan_asli' => '13',
                'faan' => '13',
                'label_hasil' => 'Naga Giok (Jade Dragon)',
                'syarat' => [self::syarat('set', 'bentuk', ['shape' => 'jade-dragon'])],
                'menggantikan' => ['pure one suit', 'mixed one suit'],
            ],
            'ruby dragon' => [
                'kategori' => 'Aturan Rumah',
                'nama' => 'Naga Rubi',
                'inggris' => 'Ruby Dragon',
                'faan_asli' => '13',
                'faan' => '13',
                'label_hasil' => 'Naga Rubi (Ruby Dragon)',
                'syarat' => [self::syarat('set', 'bentuk', ['shape' => 'ruby-dragon'])],
                'menggantikan' => ['pure one suit', 'mixed one suit'],
            ],
            'pearl dragon' => [
                'kategori' => 'Aturan Rumah',
                'nama' => 'Naga Mutiara',
                'inggris' => 'Pearl Dragon',
                'faan_asli' => '13',
                'faan' => '13',
                'label_hasil' => 'Naga Mutiara (Pearl Dragon)',
                'syarat' => [self::syarat('set', 'bentuk', ['shape' => 'pearl-dragon'])],
                'menggantikan' => ['pure one suit', 'mixed one suit'],
            ],
            'blessing of man' => [
                'kategori' => 'Aturan Rumah',
                'nama' => 'Menang buangan putaran pertama',
                'inggris' => 'Blessing Of Man',
                'faan_asli' => '10',
                'faan' => '10',
                'label_hasil' => 'Blessing Of Man',
                'syarat' => [self::syarat('menang', 'menang_buangan_pertama')],
            ],
            '258 pair' => [
                'kategori' => 'Combo Tangan',
                'nama' => 'Pasangan 2/5/8',
                'inggris' => '258 Pair',
                'faan_asli' => '1',
                'faan' => '1',
                'label_hasil' => '二五八將 (258 Pair)',
                'syarat' => [self::syarat('set', 'pasangan_dari', ['of' => 'pair258', 'op' => 'min', 'n' => 1])],
            ],
        ];
    }

    /**
     * Cari definisi berdasarkan nama Inggris atau kode.
     *
     * @return array<string, mixed>|null
     */
    public static function untuk(string $nama): ?array
    {
        return self::untukKode(self::kode($nama));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function untukKode(string $kode): ?array
    {
        $kode = self::kode($kode);

        return self::semua()[$kode] ?? null;
    }

    /**
     * Cari kode kanonik dari nama tampilan (Indonesia), nama Inggris, atau
     * kodenya. Dipakai supaya baris Faan Hand tetap dikenali walaupun kolom
     * kode diisi dengan ejaan yang berbeda.
     */
    public static function kunciDariNama(string $nama): ?string
    {
        $kode = self::kode($nama);
        if ($kode === '') {
            return null;
        }

        $semua = self::semua();
        if (isset($semua[$kode])) {
            return $kode;
        }

        foreach ($semua as $kunci => $definisi) {
            if ($kode === self::kode((string) ($definisi['nama'] ?? ''))) {
                return (string) $kunci;
            }

            if ($kode === self::kode((string) ($definisi['inggris'] ?? ''))) {
                return (string) $kunci;
            }
        }

        return null;
    }

    public static function kode(string $nama): string
    {
        $kode = (string) Str::of($nama)
            ->lower()
            ->ascii()
            ->replaceMatches('/[^a-z0-9]+/', ' ')
            ->trim();

        return self::ALIASES[$kode] ?? $kode;
    }

    /**
     * @param  array<string, mixed>  $opsi
     * @return array{grup: string, kunci: string, opsi: array<string, mixed>}
     */
    private static function syarat(string $grup, string $kunci, array $opsi = []): array
    {
        return ['grup' => $grup, 'kunci' => $kunci, 'opsi' => $opsi];
    }
}
