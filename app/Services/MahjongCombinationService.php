<?php

namespace App\Services;

use App\Models\Aturanmahjong;
use Illuminate\Support\Str;

class MahjongCombinationService
{
    public const MODE_CHICKEN = 'chicken';

    public const MODE_HK = 'hk';

    public const MODE_MCR = 'mcr';

    public const MODE_PB_ORMA = 'pb_orama';

    public const MODE_PB_ORAMA = 'pb_orama';

    public const TILE_JOKER = 'joker';

    public function __construct(
        private readonly AturanFaanService $aturanFaan,
        private readonly PbOrmaScoringService $pbOrma,
    ) {}

    /**
     * Urutan kartu yang dipakai untuk normalisasi dan pencarian meld.
     *
     * @var array<int, string>
     */
    private const URUTAN = [
        'w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7', 'w8', 'w9',
        't1', 't2', 't3', 't4', 't5', 't6', 't7', 't8', 't9',
        'b1', 'b2', 'b3', 'b4', 'b5', 'b6', 'b7', 'b8', 'b9',
        'z1', 'z2', 'z3', 'z4', 'z5', 'z6', 'z7',
        'f1', 'f2', 'f3', 'f4', 'f5', 'f6', 'f7', 'f8',
        'joker',
    ];

    /**
     * @var array<string, string>
     */
    private const LABEL_KARTU = [
        'w1' => '1 Wan', 'w2' => '2 Wan', 'w3' => '3 Wan', 'w4' => '4 Wan', 'w5' => '5 Wan',
        'w6' => '6 Wan', 'w7' => '7 Wan', 'w8' => '8 Wan', 'w9' => '9 Wan',
        't1' => '1 Tong', 't2' => '2 Tong', 't3' => '3 Tong', 't4' => '4 Tong', 't5' => '5 Tong',
        't6' => '6 Tong', 't7' => '7 Tong', 't8' => '8 Tong', 't9' => '9 Tong',
        'b1' => '1 Bambu', 'b2' => '2 Bambu', 'b3' => '3 Bambu', 'b4' => '4 Bambu', 'b5' => '5 Bambu',
        'b6' => '6 Bambu', 'b7' => '7 Bambu', 'b8' => '8 Bambu', 'b9' => '9 Bambu',
        'z1' => 'Angin Timur', 'z2' => 'Angin Selatan', 'z3' => 'Angin Barat', 'z4' => 'Angin Utara',
        'z5' => 'Naga Merah', 'z6' => 'Naga Hijau', 'z7' => 'Naga Putih',
        'f1' => 'Musim Semi (Timur)', 'f2' => 'Musim Panas (Selatan)',
        'f3' => 'Musim Gugur (Barat)', 'f4' => 'Musim Dingin (Utara)',
        'f5' => 'Bunga Plum (Timur)', 'f6' => 'Bunga Anggrek (Selatan)',
        'f7' => 'Bunga Krisan (Barat)', 'f8' => 'Bunga Bambu (Utara)',
        'joker' => 'Joker (百搭)',
    ];

    /**
     * @var array<string, int>
     */
    private const RANK = [
        'w1' => 1, 'w2' => 2, 'w3' => 3, 'w4' => 4, 'w5' => 5, 'w6' => 6, 'w7' => 7, 'w8' => 8, 'w9' => 9,
        't1' => 10, 't2' => 11, 't3' => 12, 't4' => 13, 't5' => 14, 't6' => 15, 't7' => 16, 't8' => 17, 't9' => 18,
        'b1' => 19, 'b2' => 20, 'b3' => 21, 'b4' => 22, 'b5' => 23, 'b6' => 24, 'b7' => 25, 'b8' => 26, 'b9' => 27,
        'z1' => 28, 'z2' => 29, 'z3' => 30, 'z4' => 31, 'z5' => 32, 'z6' => 33, 'z7' => 34,
        'f1' => 35, 'f2' => 36, 'f3' => 37, 'f4' => 38,
        'f5' => 39, 'f6' => 40, 'f7' => 41, 'f8' => 42,
        'joker' => 43,
        'j' => 44,
    ];

    /**
     * Bunga yang cocok untuk setiap angin kursi.
     *
     * @var array<string, array<int, string>>
     */
    private const BUNGA_KURSI = [
        'z1' => ['f1', 'f5'],
        'z2' => ['f2', 'f6'],
        'z3' => ['f3', 'f7'],
        'z4' => ['f4', 'f8'],
    ];

    /**
     * Analisis susunan kartu: validasi winning hand, deteksi kombinasi, dan hitung poin.
     *
     * Mode "chicken" menjumlahkan point per meld memakai nilai faan hand dari
     * admin panel. Bunga yang sesuai posisi duduk memakai faan Own Flowers atau
     * Own Season; pair tidak dihitung. Mode "hk" menjadikan total faan sebagai
     * point dengan batas minimal dan maksimal dari aturan aktif.
     *
     * Opsi manual HK: angin kursi, self-draw (自摸), kartu tertutup (門前清),
     * tanpa bunga (無花), last tile, robbing kong, ganti kong, kong dobel,
     * ganti bunga, menang dari tangan awal, dan menang di giliran pertama.
     * All Chows, Own Flower, dan Dragon Pung dideteksi otomatis dari kartu.
     * Opsi lain diabaikan pada mode chicken.
     *
     * @param  array<int, string>  $tiles
     * @param  array{seat_wind?: string|null, round_wind?: string|null, self_draw?: bool, concealed?: bool, three_concealed_pungs?: bool, winning_tile?: string|null, no_flowers?: bool, last_tile?: bool, robbing_kong?: bool, kong_replacement?: bool, double_kong?: bool, bonus_replacement?: bool, heavenly?: bool, earthly?: bool, blessing?: bool}  $opsi
     * @return array{
     *     tiles: array<int, string>,
     *     flowers: array<int, string>,
     *     is_winning_hand: bool,
     *     points: int,
     *     combinations: array<int, array{type: string, label: string, tiles: array<int, string>}>,
     *     unmatched: array<int, string>,
     *     message: string,
     *     scoring_mode: string,
     *     faan: int|null,
     *     faan_details: array<int, array{label: string, faan: int, nama_faan?: string}>
     * }
     */
    /**
     * Pilih aturan mahjong yang dipakai perhitungan faan untuk sesi ini.
     */
    public function gunakanAturan(?Aturanmahjong $aturan): void
    {
        $this->aturanFaan->gunakanAturan($aturan);
    }

    public function analisa(array $tiles, string $mode = self::MODE_CHICKEN, array $opsi = []): array
    {
        $mode = match ($mode) {
            self::MODE_HK => self::MODE_HK,
            self::MODE_MCR => self::MODE_MCR,
            self::MODE_PB_ORMA => self::MODE_PB_ORMA,
            self::MODE_PB_ORAMA => self::MODE_PB_ORAMA,
            default => self::MODE_CHICKEN,
        };

        if ($mode === self::MODE_PB_ORMA || $mode === self::MODE_PB_ORAMA) {
            if (! $this->aturanFaan->terkonfigurasi()) {
                $hasil = $this->hasil(
                    [],
                    false,
                    [],
                    [],
                    'Aturan Poin 108 PB ORAMA belum dikonfigurasi. Aktifkan aturan dan lengkapi Faan Hand di admin.',
                    $mode,
                );
                $hasil['tiles'] = array_values(array_map(strval(...), $tiles));
                $hasil['flowers'] = [];

                return $hasil;
            }

            return $this->pbOrma->analisa($tiles, $opsi);
        }
        $semua = $this->normalisasi($tiles);
        $flowers = array_values(array_filter($semua, fn (string $tile): bool => $tile[0] === 'f'));
        $hand = array_values(array_filter($semua, fn (string $tile): bool => $tile[0] !== 'f'));

        // Joker hanya dijadikan wildcard untuk PB ORAMA. HK Klasik dan
        // Chicken Hand tetap memakai perhitungan tanpa joker.
        if ($mode !== self::MODE_PB_ORAMA) {
            $hand = array_values(array_filter(
                $hand,
                fn (string $tile): bool => $tile !== self::TILE_JOKER && $tile !== 'j',
            ));
        }

        // Nilai joker hanya berlaku untuk PB ORAMA. Mode lain selalu memakai
        // nilai tanpa joker agar HK dan Chicken tidak berubah.
        $this->aturanFaan->gunakanJoker(
            $mode === self::MODE_PB_ORAMA && (bool) ($opsi['pakai_joker'] ?? false),
        );

        if (! $this->aturanFaan->terkonfigurasi()) {
            $hasil = $this->hasil(
                $semua,
                false,
                [],
                [],
                'Aturan point belum dikonfigurasi. Aktifkan satu aturan mahjong dan lengkapi aturan dasar faan serta faan hand di admin.',
                $mode,
            );
            $hasil['flowers'] = $flowers;

            return $hasil;
        }

        if ($hand === []) {
            $hasil = $this->hasil([], false, [], [], 'Belum ada kartu yang terdeteksi.', $mode);
            $hasil['tiles'] = $semua;
            $hasil['flowers'] = $flowers;

            return $hasil;
        }

        $hasil = match ($mode) {
            self::MODE_HK => $this->analisaHk($hand, $this->normalisasiOpsiHk($opsi), $flowers, self::MODE_HK),
            self::MODE_MCR => $this->analisaMcr($hand, $this->normalisasiOpsiHk($opsi), $flowers),
            self::MODE_PB_ORAMA => $this->analisaHk($hand, $this->normalisasiOpsiHk($opsi), $flowers, self::MODE_PB_ORAMA),
            default => $this->analisaChicken($hand, $flowers, $this->normalisasiOpsiHk($opsi)['seat_wind']),
        };

        // Chicken Hand tetap memakai deteksi susunan sendiri untuk kemenangan
        // dan pembayaran. Namun rincian faan mengikuti pola faan hand (mis.
        // All Chows 1 faan, No Flowers 1 faan), bukan menjumlah nilai per meld.
        // Dengan begitu halaman hasil menampilkan faan yang sama seperti HK
        // tanpa mengubah nominal pembayaran tetap.
        if ($mode === self::MODE_CHICKEN) {
            if ($hasil['is_winning_hand']) {
                $hasilFaan = $this->analisaHk(
                    $hand,
                    $this->normalisasiOpsiHk($opsi),
                    $flowers,
                    self::MODE_CHICKEN,
                );

                // Jangan pakai faan hasil HK karena mode chicken memakai
                // batas_faan 0. Ambil rinciannya lalu jumlahkan langsung.
                $details = $hasilFaan['faan_details'] ?? [];
                $hasil['faan_details'] = $details;
                $hasil['faan'] = (int) array_sum(array_column($details, 'faan'));
            } else {
                $hasil['faan'] = 0;
                $hasil['faan_details'] = [];
            }
        }

        $hasil['tiles'] = $semua;
        $hasil['flowers'] = $flowers;

        return $hasil;
    }

    /**
     * Tangan yang selalu tertutup menurut Tilerank: Seven Pairs dan
     * Thirteen Orphans. Pemain tidak perlu ditanya Concealed/Exposed untuk
     * bentuk ini karena semua ubinnya memang masih di tangan.
     *
     * @param  array<int, string>  $tiles
     */
    public function selaluTertutup(array $tiles): bool
    {
        $semua = $this->normalisasi($tiles);
        $hand = array_values(array_filter($semua, fn (string $tile): bool => $tile[0] !== 'f'));

        if ($hand === []) {
            return false;
        }

        $counts = array_count_values($hand);

        return $this->tujuhPasang($counts, count($hand)) || $this->tigaBelasYatim($counts);
    }

    /**
     * Jumlah pong/kong yang dapat dibentuk dari susunan ubin (tiga atau empat
     * ubin sejenis). Bunga dan joker tidak dihitung sebagai pong.
     *
     * @param  array<int, string>  $tiles
     */
    public function jumlahPongTersusun(array $tiles): int
    {
        return $this->jumlahPongDariCounts(array_count_values($this->normalisasi($tiles)));
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function jumlahPongDariCounts(array $counts): int
    {
        $jumlah = 0;

        foreach ($counts as $tile => $banyak) {
            $kode = (string) $tile;

            if ($kode === self::TILE_JOKER || $kode === 'j' || str_starts_with($kode, 'f')) {
                continue;
            }

            if ($banyak >= 3) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /**
     * @param  array<string, mixed>  $opsi
     * @return array{seat_wind: string|null, round_wind: string|null, self_draw: bool, concealed: bool, three_concealed_pungs: bool, single_wait: bool, fully_exposed: bool, winning_tile: string|null, no_flowers: bool, last_tile: bool, robbing_kong: bool, kong_replacement: bool, double_kong: bool, bonus_replacement: bool, heavenly: bool, earthly: bool, blessing: bool, joker_count: int}
     */
    private function normalisasiOpsiHk(array $opsi): array
    {
        $angin = ['z1', 'z2', 'z3', 'z4'];
        $seat = $opsi['seat_wind'] ?? null;
        $round = $opsi['round_wind'] ?? null;
        $doubleKong = (bool) ($opsi['double_kong'] ?? false);
        $bonusReplacement = (bool) ($opsi['bonus_replacement'] ?? false);
        $kongReplacement = (bool) ($opsi['kong_replacement'] ?? false);
        $heavenly = (bool) ($opsi['heavenly'] ?? false);
        $earthly = (bool) ($opsi['earthly'] ?? false);
        $blessing = (bool) ($opsi['blessing'] ?? false);

        // Kong dobel dan ganti kong adalah satu kejadian yang sama, jadi tidak
        // boleh dihitung dua kali. Ubin ganti selalu diambil dari dinding.
        if ($doubleKong) {
            $kongReplacement = false;
        }

        // Kejadian putaran pertama berdiri sendiri dan tidak digabung dengan
        // ganti kartu. Blessing of Man (menang buangan) tidak sama dengan
        // Earthly Hand (menang tarik sendiri), jadi keduanya saling eksklusif.
        if ($heavenly || $earthly || $blessing) {
            $kongReplacement = false;
            $doubleKong = false;
            $bonusReplacement = false;
            $earthly = $earthly && ! $blessing;
            $heavenly = $heavenly && ! $earthly && ! $blessing;
        }

        $selfDraw = (bool) ($opsi['self_draw'] ?? false)
            || $kongReplacement
            || $doubleKong
            || $bonusReplacement
            || $heavenly
            || $earthly;

        if ($blessing) {
            $selfDraw = false;
        }

        // Heavenly untuk dealer Timur; Earthly dan Blessing untuk bukan dealer.
        if ($heavenly) {
            $seat = 'z1';
        } elseif (($earthly || $blessing) && (! in_array($seat, $angin, true) || $seat === 'z1')) {
            $seat = 'z2';
        }

        return [
            'seat_wind' => in_array($seat, $angin, true) ? $seat : null,
            'round_wind' => in_array($round, $angin, true) ? $round : null,
            'self_draw' => $selfDraw,
            'concealed' => (bool) ($opsi['concealed'] ?? false),
            'three_concealed_pungs' => (bool) ($opsi['three_concealed_pungs'] ?? false),
            'single_wait' => (bool) ($opsi['single_wait'] ?? false),
            'fully_exposed' => (bool) ($opsi['fully_exposed'] ?? false),
            'winning_tile' => $this->normalisasiKode((string) ($opsi['winning_tile'] ?? '')),
            'no_flowers' => (bool) ($opsi['no_flowers'] ?? false),
            'last_tile' => (bool) ($opsi['last_tile'] ?? false),
            'robbing_kong' => (bool) ($opsi['robbing_kong'] ?? false),
            'kong_replacement' => $kongReplacement,
            'double_kong' => $doubleKong,
            'bonus_replacement' => $bonusReplacement,
            'heavenly' => $heavenly,
            'earthly' => $earthly,
            'blessing' => $blessing,
            'joker_count' => max(0, min(8, (int) ($opsi['joker_count'] ?? 0))),
        ];
    }

    /**
     * @param  array<int, string>  $tiles
     * @param  array<int, string>  $flowers
     * @return array<string, mixed>
     */
    private function analisaChicken(array $tiles, array $flowers = [], ?string $seatWind = null): array
    {
        $counts = array_count_values($tiles);

        // Bunga dan musim yang sesuai posisi duduk memakai faan dari admin.
        $bagianBunga = $this->kategoriBungaSendiri($seatWind, $flowers);
        $bungaSendiri = [...$bagianBunga['bunga'], ...$bagianBunga['musim']];
        $bonusBunga = ($bagianBunga['bunga'] !== []
            ? $this->aturanFaan->faan(AturanFaanService::KUNCI_OWN_FLOWERS)
            : 0)
            + ($bagianBunga['musim'] !== []
                ? $this->aturanFaan->faan(AturanFaanService::KUNCI_OWN_SEASON)
                : 0);
        $kombinasiBunga = [
            'type' => 'special',
            'label' => 'Set bunga kursi '.self::LABEL_KARTU[$seatWind ?? 'z1'],
            'tiles' => $bungaSendiri,
        ];

        // Chicken Hand tetap mengenali bentuk khusus yang sama seperti HK
        // Klasik supaya susunan yang sah tidak ditolak hanya karena faan tidak
        // dipakai.
        if ($this->tigaBelasYatim($counts)) {
            $combinations = [$this->kombinasiKhusus('十三么 (Thirteen Orphans)', $tiles)];
            $pesan = 'Winning hand: tiga belas yatim (Thirteen Orphans).';

            if ($bonusBunga > 0) {
                $combinations[] = $kombinasiBunga;
                $pesan .= ' Set bunga kursi +'.$bonusBunga.' point.';
            }

            return $this->hasil($tiles, true, $combinations, [], $pesan, self::MODE_CHICKEN, null, [], $bonusBunga);
        }

        if ($this->sembilanGerbang($counts)) {
            $combinations = [$this->kombinasiKhusus('九子連環 (Nine Gates)', $tiles)];
            $pesan = 'Winning hand: sembilan gerbang (Nine Gates).';

            if ($bonusBunga > 0) {
                $combinations[] = $kombinasiBunga;
                $pesan .= ' Set bunga kursi +'.$bonusBunga.' point.';
            }

            return $this->hasil($tiles, true, $combinations, [], $pesan, self::MODE_CHICKEN, null, [], $bonusBunga);
        }

        if ($this->tujuhPasang($counts, count($tiles))) {
            $combinations = [];

            foreach ($this->urutanKartu($counts) as $tile) {
                $combinations[] = $this->kombinasi('pair', [$tile, $tile]);
            }

            $pesan = 'Winning hand: tujuh pasang (7 pairs).';

            if ($bonusBunga > 0) {
                $combinations[] = $kombinasiBunga;
                $pesan .= ' Set bunga kursi +'.$bonusBunga.' point.';
            }

            return $this->hasil($tiles, true, $combinations, [], $pesan, self::MODE_CHICKEN, null, [], $bonusBunga);
        }

        $dekomposisi = $this->uraikan($counts);

        if ($dekomposisi !== null) {
            $combinations = [];

            foreach ($dekomposisi['melds'] as $meld) {
                $combinations[] = $this->kombinasi($meld['type'], $meld['tiles']);
            }

            $combinations[] = $this->kombinasi('pair', [$dekomposisi['pair'], $dekomposisi['pair']]);

            $pesan = 'Chicken hand terdeteksi (4 meld + 1 pair).';

            if ($bonusBunga > 0) {
                $combinations[] = $kombinasiBunga;
                $pesan .= ' Set bunga kursi +'.$bonusBunga.' point.';
            }

            return $this->hasil($tiles, true, $combinations, [], $pesan, self::MODE_CHICKEN, null, [], $bonusBunga);
        }

        [$combinations, $unmatched] = $this->deteksiKombinasi($counts);

        return $this->hasil(
            $tiles,
            false,
            $combinations,
            $unmatched,
            'Susunan ini belum membentuk winning hand (butuh 4 meld + 1 pair).',
        );
    }

    /**
     * Penilaian HK klasik memakai batas faan dari aturan aktif di admin panel.
     * Faan yang dihitung menjadi point. Mode PB ORAMA memakai deteksi kondisi
     * yang sama, tetapi nilai kondisi dibaca sebagai point dan dibatasi oleh
     * minimal/maksimal point (maksimal opsional).
     *
     * @param  array<int, string>  $tiles
     * @param  array{seat_wind: string|null, round_wind: string|null, self_draw: bool, concealed: bool, three_concealed_pungs: bool, single_wait: bool, fully_exposed: bool, winning_tile: string|null, no_flowers: bool, last_tile: bool, robbing_kong: bool, kong_replacement: bool, double_kong: bool, bonus_replacement: bool, heavenly: bool, earthly: bool, blessing: bool, joker_count: int}  $opsi
     * @param  array<int, string>  $flowers
     * @return array<string, mixed>
     */
    private function analisaHk(array $tiles, array $opsi, array $flowers = [], string $mode = self::MODE_HK): array
    {
        $counts = array_count_values($tiles);
        $jumlah = count($tiles);
        $jumlahJoker = (int) ($counts[MahjongCombinationService::TILE_JOKER] ?? 0);

        if ($mode === self::MODE_PB_ORAMA && $jumlahJoker > 0 && $jumlah >= 14 && $jumlah <= 18) {
            return $this->analisaHkDenganJoker($tiles, $counts, $opsi, $flowers, $mode, $jumlahJoker);
        }

        // Kong memakai empat kartu fisik tetapi tetap satu meld, sehingga total
        // kartu fisik hand menang bisa 14 sampai 18 (14 + jumlah kong).
        if ($jumlah < 14 || $jumlah > 18) {
            [$combinations, $unmatched] = $this->deteksiKombinasi($counts);

            return $this->hasil(
                $tiles,
                false,
                $combinations,
                $unmatched,
                $this->labelMode($mode).' membutuhkan 14 kartu (4 meld + 1 pair), ditambah satu kartu untuk setiap kong.',
                $mode,
            );
        }

        if (
            $this->tigaBelasYatim($counts)
            && $this->aturanFaan->punyaFaan(AturanFaanService::KUNCI_THIRTEEN_ORPHANS)
        ) {
            $detailUtama = $this->detailDariAturan(
                AturanFaanService::KUNCI_THIRTEEN_ORPHANS,
                ['shape' => 'thirteen-orphans', 'pair' => null, 'melds' => [], 'pair_melds' => []],
                $opsi,
            );
            if ($this->aturanFaan->adalahLimitHand(AturanFaanService::KUNCI_THIRTEEN_ORPHANS)) {
                $details = $detailUtama;
            } else {
                $items = [];
                foreach ($detailUtama as $detail) {
                    $items[] = [
                        'kode' => AturanFaanService::KUNCI_THIRTEEN_ORPHANS,
                        'detail' => $this->bersihDetail($detail),
                    ];
                }
                $items = array_merge($items, $this->aturanKondisiTambahan($counts, $opsi, $flowers));
                $details = $this->detailBentukKhusus($items);
            }

            $faan = array_sum(array_column($details, 'faan'));
            $kombinasi = [$this->kombinasiKhusus('十三么 (Thirteen Orphans)', $tiles)];

            if ($this->belumMemenuhiMinimal($faan, $mode)) {
                return $this->hasil(
                    $tiles,
                    false,
                    $kombinasi,
                    [],
                    $this->pesanMinimalNilai($faan, $mode),
                    $mode,
                    $faan,
                    $details,
                );
            }

            $faan = $this->batasiNilai($faan, $mode);

            return $this->hasil(
                $tiles,
                true,
                $kombinasi,
                [],
                $this->labelMode($mode).': 十三么 ('.$faan.' '.$this->satuanNilai($mode).').',
                $mode,
                $faan,
                $details,
            );
        }

        $dekomposisiNineGates = [
            'shape' => 'nine-gates',
            'pair' => null,
            'melds' => [],
            'pair_melds' => [],
        ];
        $aturanNineGates = $this->aturanFaan->aturan(AturanFaanService::KUNCI_NINE_GATES);

        if (
            $this->sembilanGerbang($counts)
            && $aturanNineGates !== null
            && $this->cocokSyaratCustom(
                is_array($aturanNineGates['syarat'] ?? null) ? $aturanNineGates['syarat'] : [],
                $counts,
                $dekomposisiNineGates,
                $opsi,
                $flowers,
            )
        ) {
            $detailUtama = $this->detailDariAturan(
                AturanFaanService::KUNCI_NINE_GATES,
                $dekomposisiNineGates,
                $opsi,
            );
            $details = $this->detailNineGates($detailUtama, $counts, $opsi, $flowers);
            $faan = array_sum(array_column($details, 'faan'));
            $kombinasi = [$this->kombinasiKhusus('九子連環 (Nine Gates)', $tiles)];

            if ($this->belumMemenuhiMinimal($faan, $mode)) {
                return $this->hasil(
                    $tiles,
                    false,
                    $kombinasi,
                    [],
                    $this->pesanMinimalNilai($faan, $mode),
                    $mode,
                    $faan,
                    $details,
                );
            }

            $faan = $this->batasiNilai($faan, $mode);

            return $this->hasil(
                $tiles,
                true,
                $kombinasi,
                [],
                $this->labelMode($mode).': 九子連環 ('.$faan.' '.$this->satuanNilai($mode).').',
                $mode,
                $faan,
                $details,
            );
        }

        if (
            $this->tujuhPasang($counts, $jumlah)
            && $this->aturanFaan->punyaFaan(AturanFaanService::KUNCI_SEVEN_PAIRS)
        ) {
            $combinations = [];

            foreach ($this->urutanKartu($counts) as $tile) {
                $combinations[] = $this->kombinasi('pair', [$tile, $tile]);
            }

            $detailTujuhPasang = $this->detailDariAturan(
                AturanFaanService::KUNCI_SEVEN_PAIRS,
                ['shape' => 'seven-pairs', 'pair' => null, 'melds' => [], 'pair_melds' => []],
                $opsi,
            );

            $itemTujuhPasang = [];
            foreach ($detailTujuhPasang as $detail) {
                $itemTujuhPasang[] = [
                    'kode' => AturanFaanService::KUNCI_SEVEN_PAIRS,
                    'detail' => $this->bersihDetail($detail),
                ];
            }

            $details = $this->detailBentukKhusus(array_merge(
                $itemTujuhPasang,
                $this->aturanKondisiTambahan($counts, $opsi, $flowers),
            ));
            $faan = array_sum(array_column($details, 'faan'));
            $pakaiStandar = false;

            // Sebagian pola seperti Double Double Chi selalu berbentuk tujuh
            // pasang (dua pasang chi kembar). Nilai juga dekomposisi standar,
            // lalu pakai yang faannya lebih tinggi seperti Tilerank.
            $terbaikStandar = null;

            foreach ($this->uraikanSemua($counts) as $kandidat) {
                // Penilaian dekomposisi standar memakai bentuk 'standard' agar
                // aturan bentuk khusus (mis. Seven Pairs) tidak ikut terhitung dua kali.
                $kandidat['shape'] = 'standard';
                $skor = $this->skorHk($counts, $kandidat, $opsi, $flowers);

                if ($terbaikStandar === null || $skor['faan'] > $terbaikStandar['faan']) {
                    $terbaikStandar = $skor + ['dekomposisi' => $kandidat];
                }
            }

            if ($terbaikStandar !== null && $terbaikStandar['faan'] > $faan) {
                $faan = (int) $terbaikStandar['faan'];
                $details = $terbaikStandar['details'];
                $pakaiStandar = true;
                $combinations = [];

                foreach ($terbaikStandar['dekomposisi']['melds'] as $meld) {
                    $combinations[] = $this->kombinasi($meld['type'], $meld['tiles']);
                }

                $pair = $terbaikStandar['dekomposisi']['pair'];
                $combinations[] = $this->kombinasi('pair', [$pair, $pair]);
            }

            if ($this->belumMemenuhiMinimal($faan, $mode)) {
                return $this->hasil(
                    $tiles,
                    false,
                    $combinations,
                    [],
                    $this->pesanMinimalNilai($faan, $mode),
                    $mode,
                    $faan,
                    $details,
                );
            }

            $faan = $this->batasiNilai($faan, $mode);

            $pesan = $pakaiStandar
                ? $this->labelMode($mode).': '.$faan.' '.$this->satuanNilai($mode).'.'
                : $this->labelMode($mode).': tujuh pasang ('.$faan.' '.$this->satuanNilai($mode).').';

            return $this->hasil(
                $tiles,
                true,
                $combinations,
                [],
                $pesan,
                $mode,
                $faan,
                $details,
            );
        }

        $dekomposisi = $this->uraikanSemua($counts);

        if ($dekomposisi === []) {
            [$combinations, $unmatched] = $this->deteksiKombinasi($counts);

            return $this->hasil(
                $tiles,
                false,
                $combinations,
                $unmatched,
                'Susunan ini belum membentuk winning hand '.$this->labelMode($mode).' (4 meld + 1 pair, 7 pasang, atau 十三么).',
                $mode,
            );
        }

        $terbaik = null;

        foreach ($dekomposisi as $kandidat) {
            $skor = $this->skorHk($counts, $kandidat, $opsi, $flowers);

            if ($terbaik === null || $skor['faan'] > $terbaik['faan']) {
                $terbaik = $skor + ['dekomposisi' => $kandidat];
            }
        }

        $faan = (int) $terbaik['faan'];
        $details = $terbaik['details'];

        $combinations = [];

        foreach ($terbaik['dekomposisi']['melds'] as $meld) {
            $combinations[] = $this->kombinasi($meld['type'], $meld['tiles']);
        }

        $pair = $terbaik['dekomposisi']['pair'];
        $combinations[] = $this->kombinasi('pair', [$pair, $pair]);

        if ($this->belumMemenuhiMinimal($faan, $mode)) {
            return $this->hasil(
                $tiles,
                false,
                $combinations,
                [],
                $this->pesanMinimalNilai($faan, $mode),
                $mode,
                $faan,
                $details,
            );
        }

        $faan = $this->batasiNilai($faan, $mode);

        return $this->hasil(
            $tiles,
            true,
            $combinations,
            [],
            $this->labelMode($mode).': '.$faan.' '.$this->satuanNilai($mode).'.',
            $mode,
            $faan,
            $details,
        );
    }

    /**
     * Penilaian MCR (Chinese Official) minimal 8 fan.
     *
     * Seluruh 81 fan dihitung dari susunan ubin dan kondisi menang. Bunga
     * ditambahkan setelah syarat minimal, sehingga 7 fan + 1 bunga tetap
     * bukan kemenangan.
     *
     * @param  array<int, string>  $tiles
     * @param  array<string, mixed>  $opsi
     * @param  array<int, string>  $flowers
     * @return array<string, mixed>
     */
    private function analisaMcr(array $tiles, array $opsi, array $flowers = []): array
    {
        $counts = array_count_values($tiles);
        $jumlah = count($tiles);

        if ($jumlah < 14 || $jumlah > 18) {
            [$combinations, $unmatched] = $this->deteksiKombinasi($counts);

            return $this->hasil(
                $tiles,
                false,
                $combinations,
                $unmatched,
                'MCR membutuhkan 14 kartu (4 set + 1 pasangan), ditambah satu kartu untuk setiap kong.',
                self::MODE_MCR,
            );
        }

        $kandidat = $this->mcrKandidat($counts, $tiles, $opsi);

        if ($kandidat === []) {
            [$combinations, $unmatched] = $this->deteksiKombinasi($counts);

            return $this->hasil(
                $tiles,
                false,
                $combinations,
                $unmatched,
                'Susunan ini belum membentuk winning hand MCR (4 set + 1 pair, 7 pasang, 13 yatim, atau pola khusus MCR).',
                self::MODE_MCR,
            );
        }

        $terbaik = null;

        foreach ($kandidat as $item) {
            $skor = $this->mcrSkor($item['fans']);

            if ($terbaik === null || $skor['faan'] > $terbaik['faan']) {
                $terbaik = $skor + [
                    'kombinasi' => $item['kombinasi'],
                    'tiles' => $item['tiles'],
                ];
            }
        }

        $faanInti = (int) $terbaik['faan'];
        $jumlahBunga = count($flowers);
        $faanTotal = $faanInti + $jumlahBunga;
        $minimal = $this->aturanFaan->minimalFaan();
        $details = $terbaik['details'];

        if ($jumlahBunga > 0) {
            for ($i = 0; $i < $jumlahBunga; $i++) {
                $details[] = [
                    'label' => '花牌 (Flower Tiles)',
                    'faan' => 1,
                    'nama_faan' => 'Bunga',
                ];
            }
        }

        if ($faanInti < $minimal) {
            return $this->hasil(
                $tiles,
                false,
                $terbaik['kombinasi'],
                [],
                'Belum bisa menang: total '.$faanInti.' fan, minimal '.$minimal.' fan (bunga tidak dihitung).',
                self::MODE_MCR,
                $faanTotal,
                $details,
            );
        }

        $faanTotal = $this->batasiNilai($faanTotal, self::MODE_MCR);

        return $this->hasil(
            $tiles,
            true,
            $terbaik['kombinasi'],
            [],
            'MCR: '.$faanTotal.' fan.',
            self::MODE_MCR,
            $faanTotal,
            $details,
        );
    }

    /**
     * @param  array<string, int>  $counts
     * @param  array<int, string>  $tiles
     * @param  array<string, mixed>  $opsi
     * @return array<int, array{fans: array<string, int>, kombinasi: array<int, array<string, mixed>>, tiles: array<int, string>}>
     */
    private function mcrKandidat(array $counts, array $tiles, array $opsi): array
    {
        $kandidat = $this->mcrKandidatKhusus($counts, $tiles, $opsi);

        foreach ($this->uraikanSemua($counts) as $dekomposisi) {
            $kombinasi = [];

            foreach ($dekomposisi['melds'] as $meld) {
                $kombinasi[] = $this->kombinasi($meld['type'], $meld['tiles']);
            }

            $pair = $dekomposisi['pair'];
            if ($pair !== null) {
                $kombinasi[] = $this->kombinasi('pair', [$pair, $pair]);
            }

            $kandidat[] = [
                'fans' => $this->mcrFanStandar($counts, $dekomposisi, $opsi),
                'kombinasi' => $kombinasi,
                'tiles' => $tiles,
            ];
        }

        return $kandidat;
    }

    /**
     * Bentuk tangan khusus MCR yang tidak selalu bisa diuraikan menjadi
     * 4 set + 1 pair.
     *
     * @param  array<string, int>  $counts
     * @param  array<int, string>  $tiles
     * @param  array<string, mixed>  $opsi
     * @return array<int, array{fans: array<string, int>, kombinasi: array<int, array<string, mixed>>, tiles: array<int, string>}>
     */
    private function mcrKandidatKhusus(array $counts, array $tiles, array $opsi): array
    {
        $hasil = [];

        if ($this->tigaBelasYatim($counts)) {
            $hasil[] = [
                'fans' => ['thirteen orphans' => 1],
                'kombinasi' => [$this->kombinasiKhusus('十三幺 (Thirteen Orphans)', $tiles)],
                'tiles' => $tiles,
            ];
        }

        if ($this->sembilanGerbang($counts)) {
            $fans = ['nine gates' => 1] + $this->mcrFanDariCounts($counts, $opsi);
            $hasil[] = [
                'fans' => $fans,
                'kombinasi' => [$this->kombinasiKhusus('九莲宝灯 (Nine Gates)', $tiles)],
                'tiles' => $tiles,
            ];
        }

        if ($this->tujuhPasang($counts, array_sum($counts))) {
            $kombinasi = [];
            foreach ($this->urutanKartu($counts) as $tile) {
                $kombinasi[] = $this->kombinasi('pair', [$tile, $tile]);
            }

            $fans = $this->mcrFanDariCounts($counts, $opsi);

            if ($this->mcrTujuhPasangBerurutan($counts)) {
                $fans['seven shifted pairs'] = 1;
            } else {
                $fans['seven pairs'] = 1;
            }

            $hasil[] = [
                'fans' => $fans,
                'kombinasi' => $kombinasi,
                'tiles' => $tiles,
            ];
        }

        foreach ($this->mcrKnitted($counts) as $kode) {
            $fans = [$kode => 1] + $this->mcrFanDariCounts($counts, $opsi);
            $hasil[] = [
                'fans' => $fans,
                'kombinasi' => [$this->kombinasiKhusus($this->mcrLabelKhusus($kode), $tiles)],
                'tiles' => $tiles,
            ];
        }

        return $hasil;
    }

    /**
     * @param  array<string, int>  $counts
     * @param  array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     * @param  array<string, mixed>  $opsi
     * @return array<string, int>
     */
    private function mcrFanStandar(array $counts, array $dekomposisi, array $opsi): array
    {
        $fans = $this->mcrFanDariCounts($counts, $opsi);
        $melds = is_array($dekomposisi['melds'] ?? null) ? $dekomposisi['melds'] : [];
        $pungs = array_values(array_filter($melds, fn (array $meld): bool => in_array($meld['type'], ['pung', 'kong'], true)));
        $chows = array_values(array_filter($melds, fn (array $meld): bool => $meld['type'] === 'chow'));
        $pungTiles = array_map(fn (array $meld): string => (string) $meld['tiles'][0], $pungs);
        $kongCount = count(array_filter($melds, fn (array $meld): bool => $meld['type'] === 'kong'));
        $pungCount = count($pungs);
        $pungTersembunyi = $this->jumlahPungTersembunyi($dekomposisi, $opsi);
        // Pung yang dibentuk dari buangan membuat tangan tidak lagi tertutup,
        // sehingga Concealed Hand tidak berlaku pada kemenangan begitu.
        $concealedEfektif = ($opsi['concealed'] ?? false) && $pungTersembunyi === $pungCount;
        $chiCount = count($chows);
        $dragonPungs = count(array_filter($pungTiles, fn (string $tile): bool => in_array($tile, ['z5', 'z6', 'z7'], true)));
        $windPungs = count(array_filter($pungTiles, fn (string $tile): bool => in_array($tile, ['z1', 'z2', 'z3', 'z4'], true)));

        if ($this->empatAnginBesar($dekomposisi)) {
            $fans['big four winds'] = 1;
        }
        if ($this->tigaNagaBesar($dekomposisi)) {
            $fans['big three dragons'] = 1;
        }
        if ($this->semuaHijau($counts)) {
            $fans['all green'] = 1;
        }
        if ($kongCount === 4) {
            $fans['four kongs'] = 1;
        }
        if ($this->semuaTerminal($counts)) {
            $fans['all terminals'] = 1;
        }
        if ($this->empatAnginKecil($dekomposisi)) {
            $fans['little four winds'] = 1;
        }
        if ($this->tigaNagaKecil($dekomposisi)) {
            $fans['little three dragons'] = 1;
        }
        if ($this->semuaHonor($counts)) {
            $fans['all honors'] = 1;
        }
        if ($this->empatPungTersembunyi($dekomposisi, $opsi)) {
            $fans['four concealed pongs'] = 1;
        }
        if ($this->mcrPureTerminalChi($counts)) {
            $fans['pure terminal chi'] = 1;
        }

        $chiIdentik = $this->mcrChiIdentikMax($chows);
        if ($chiIdentik >= 4) {
            $fans['quadruple chi'] = 1;
        } elseif ($chiIdentik >= 3) {
            $fans['pure triple chi'] = 1;
        }

        if ($this->pungBerurutan($melds, 'consecutive', 4)) {
            $fans['four pure shifted pongs'] = 1;
        }
        if ($this->mcrChiBerurutanSama($chows, 4)) {
            $fans['four pure shifted chi'] = 1;
        }
        if ($kongCount >= 3) {
            $fans['three kongs'] = 1;
        }
        if ($this->ujungAtauHonor($counts)) {
            $fans['all terminals and honors'] = 1;
        }
        if ($this->mcrAllEvenPongs($melds, $dekomposisi['pair'])) {
            $fans['all even pongs'] = 1;
        }
        if ($this->pungBerurutan($melds, 'consecutive', 3)) {
            $fans['pure shifted pongs'] = 1;
        }
        if ($this->mcrChiBerurutanSama($chows, 3)) {
            $fans['pure shifted chi'] = 1;
        }
        if ($this->adaStraight($chows, 'same')) {
            $fans['pure straight'] = 1;
        }
        if ($this->mcrThreeSuitedTerminalChi($counts)) {
            $fans['three-suited terminal chi'] = 1;
        }
        if ($this->mcrSemuaAdaLima($melds, $dekomposisi['pair'])) {
            $fans['all fives'] = 1;
        }
        if ($this->mcrPungSamaAngka($melds, 3)) {
            $fans['triple pong'] = 1;
        }
        if (($opsi['three_concealed_pungs'] ?? false) || $pungTersembunyi >= 3) {
            $fans['three concealed pongs'] = 1;
        }
        if ($windPungs >= 3) {
            $fans['big three winds'] = 1;
        }
        if ($this->adaStraight($chows, 'mixed')) {
            $fans['mixed straight'] = 1;
        }
        if ($this->mcrChiTigaJenis($chows)) {
            $fans['mixed triple chi'] = 1;
        }
        if ($this->mcrPungBerurutanCampur($melds, 3)) {
            $fans['mixed shifted pongs'] = 1;
        }
        if ($this->mcrChiBerurutanCampur($chows, 3)) {
            $fans['mixed shifted chi'] = 1;
        }

        if ($this->limaJenis($counts)) {
            $fans['all types'] = 1;
        }
        if ($chiCount === 0 && $pungCount === 4) {
            $fans['all pongs'] = 1;
        }
        if ($chiCount === 4) {
            $fans['all chi'] = 1;
        }
        if ($dragonPungs >= 2) {
            $fans['two dragon pongs'] = 1;
        }
        if ($dragonPungs >= 1) {
            $fans['dragon pong'] = $dragonPungs;
        }
        if (($opsi['round_wind'] ?? null) !== null && in_array($opsi['round_wind'], $pungTiles, true)) {
            $fans['prevalent wind'] = 1;
        }
        if (($opsi['seat_wind'] ?? null) !== null && in_array($opsi['seat_wind'], $pungTiles, true)) {
            $fans['seat wind'] = 1;
        }
        if ($this->setiapGrupAdaTerminal($dekomposisi)) {
            $fans['outside hand'] = 1;
        }
        if ($concealedEfektif && ($opsi['self_draw'] ?? false)) {
            $fans['fully concealed hand'] = 1;
        }
        if ($concealedEfektif && ! ($opsi['self_draw'] ?? false)) {
            $fans['concealed hand'] = 1;
        }
        if (($opsi['concealed'] ?? false) && $kongCount >= 2) {
            $fans['two concealed kongs'] = 1;
        }
        if (($opsi['concealed'] ?? false) && $kongCount >= 1) {
            $fans['concealed kong'] = 1;
        }
        if (! ($opsi['concealed'] ?? false) && $kongCount >= 2) {
            $fans['two melded kongs'] = 1;
        }
        if (! ($opsi['concealed'] ?? false) && $kongCount >= 1) {
            $fans['melded kong'] = 1;
        }
        if ($pungTersembunyi >= 2) {
            $fans['two concealed pongs'] = 1;
        }

        $tileHog = $this->mcrTileHog($counts, $melds);
        if ($tileHog > 0) {
            $fans['tile hog'] = $tileHog;
        }

        $doublePong = $this->mcrPungSamaAngkaCount($melds);
        if ($doublePong > 0) {
            $fans['double pong'] = $doublePong;
        }

        $pureDoubleChi = $this->hitungChiKembar($chows);
        if ($pureDoubleChi > 0) {
            $fans['pure double chi'] = $pureDoubleChi;
        }

        $mixedDoubleChi = $this->mcrChiSamaLintas($chows);
        if ($mixedDoubleChi > 0) {
            $fans['mixed double chi'] = $mixedDoubleChi;
        }

        $shortStraight = $this->mcrShortStraight($chows);
        if ($shortStraight > 0) {
            $fans['short straight'] = $shortStraight;
        }

        $twoTerminalChi = $this->hitungChiUjung($chows);
        if ($twoTerminalChi > 0) {
            $fans['two terminal chi'] = $twoTerminalChi;
        }

        $pongUjung = count(array_filter($pungTiles, fn (string $tile): bool => $this->mcrTileUjungAtauAngin($tile)));
        if ($pongUjung > 0) {
            $fans['pong of terminals or honors'] = $pongUjung;
        }

        if (($opsi['last_tile'] ?? false) && ($opsi['self_draw'] ?? false)) {
            $fans['last tile draw'] = 1;
        }
        if (($opsi['last_tile'] ?? false) && ! ($opsi['self_draw'] ?? false)) {
            $fans['last tile claim'] = 1;
        }
        if (($opsi['kong_replacement'] ?? false) && ($opsi['self_draw'] ?? false)) {
            $fans['out with replacement tile'] = 1;
        }
        if ($opsi['robbing_kong'] ?? false) {
            $fans['robbing the kong'] = 1;
        }
        if (($opsi['self_draw'] ?? false)) {
            $fans['self-drawn'] = 1;
        }
        if (! ($opsi['concealed'] ?? false) && ! ($opsi['self_draw'] ?? false) && $this->tungguSatuUbin($dekomposisi, $opsi)) {
            $fans['melded hand'] = 1;
        }

        $winningTile = $opsi['winning_tile'] ?? null;
        if ($winningTile !== null) {
            $jenisTunggu = $this->mcrJenisTunggu($dekomposisi, $chows, (string) $winningTile);

            if ($jenisTunggu !== null) {
                $fans[$jenisTunggu] = 1;
            }
        }

        return $fans;
    }

    /**
     * Fan yang hanya bergantung pada kumpulan ubin (tanpa set/pung/chi).
     *
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $opsi
     * @return array<string, int>
     */
    private function mcrFanDariCounts(array $counts, array $opsi): array
    {
        $fans = [];

        if ($this->semuaHijau($counts)) {
            $fans['all green'] = 1;
        }
        if ($this->semuaHonor($counts)) {
            $fans['all honors'] = 1;
        }
        if ($this->semuaTerminal($counts)) {
            $fans['all terminals'] = 1;
        }
        if ($this->ujungAtauHonor($counts)) {
            $fans['all terminals and honors'] = 1;
        }
        if ($this->satuSuit($counts) !== null) {
            $fans['full flush'] = 1;
        }
        if ($this->satuSuitDenganHonor($counts) !== null) {
            $fans['half flush'] = 1;
        }
        if ($this->limaJenis($counts)) {
            $fans['all types'] = 1;
        }
        if ($this->mcrSatuJenisHilang($counts)) {
            $fans['one voided suit'] = 1;
        }
        if ($this->tanpaHonor($counts)) {
            $fans['no honors'] = 1;
        }
        if ($this->mcrTanpaUjung($counts)) {
            $fans['all simples'] = 1;
        }
        if ($this->mcrAngkaRentang($counts, 7, 9)) {
            $fans['upper tiles'] = 1;
        }
        if ($this->mcrAngkaRentang($counts, 4, 6)) {
            $fans['middle tiles'] = 1;
        }
        if ($this->mcrAngkaRentang($counts, 1, 3)) {
            $fans['lower tiles'] = 1;
        }
        if ($this->mcrAngkaRentang($counts, 6, 9)) {
            $fans['upper four'] = 1;
        }
        if ($this->mcrAngkaRentang($counts, 1, 4)) {
            $fans['lower four'] = 1;
        }
        if ($this->mcrUbinSimetris($counts)) {
            $fans['reversible tiles'] = 1;
        }
        if ($this->mcrPureStraightDariCounts($counts)) {
            $fans['pure straight'] = 1;
        }

        $tileHog = $this->mcrTileHog($counts, []);
        if ($tileHog > 0) {
            $fans['tile hog'] = $tileHog;
        }

        return $fans;
    }

    /**
     * @param  array<string, int>  $fans
     * @return array{faan: int, details: array<int, array{label: string, faan: int, nama_faan?: string}>}
     */
    private function mcrSkor(array $fans): array
    {
        $kanonik = [];

        foreach ($fans as $kode => $jumlah) {
            $kanonik[$this->aturanFaan->kunci((string) $kode)] = $jumlah;
        }

        $fans = $kanonik;
        $digantikan = [];

        foreach (array_keys($fans) as $kode) {
            $aturan = $this->aturanFaan->aturan((string) $kode);

            foreach ((array) ($aturan['menggantikan'] ?? []) as $kodeDiganti) {
                $digantikan[(string) $kodeDiganti] = true;
            }
        }

        foreach (array_keys($fans) as $kode) {
            if (isset($digantikan[(string) $kode])) {
                unset($fans[$kode]);
            }
        }

        if ($fans === []) {
            $fans['chicken hand'] = 1;
        }

        $details = [];
        $total = 0;

        foreach ($fans as $kode => $jumlah) {
            $aturan = $this->aturanFaan->aturan((string) $kode);

            if ($aturan === null) {
                continue;
            }

            $faanPer = (int) ($aturan['faan'] ?? 0);

            if ($faanPer <= 0) {
                continue;
            }

            $perKejadian = (bool) ($aturan['per_kejadian'] ?? false);
            $banyak = $perKejadian ? max(1, (int) $jumlah) : 1;
            $label = (string) ($aturan['label_hasil'] ?? $aturan['nama'] ?? $kode);
            $nama = (string) ($aturan['nama'] ?? $kode);

            for ($i = 0; $i < $banyak; $i++) {
                $details[] = [
                    'label' => $label,
                    'faan' => $faanPer,
                    'nama_faan' => $nama,
                ];
                $total += $faanPer;
            }
        }

        return ['faan' => $total, 'details' => $details];
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function mcrTujuhPasangBerurutan(array $counts): bool
    {
        if (! $this->tujuhPasang($counts, array_sum($counts))) {
            return false;
        }

        $angka = [];

        foreach ($counts as $tile => $n) {
            if ($n !== 2 || ! in_array($tile[0], ['w', 't', 'b'], true)) {
                return false;
            }

            $angka[] = (int) substr($tile, 1);
        }

        sort($angka);

        if (count($angka) !== 7) {
            return false;
        }

        for ($i = 1; $i < 7; $i++) {
            if ($angka[$i] !== $angka[$i - 1] + 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, int>  $counts
     * @return array<int, string>
     */
    private function mcrKnitted(array $counts): array
    {
        $hasil = [];
        $jumlahHonor = 0;
        $perSuit = ['w' => [], 't' => [], 'b' => []];

        foreach ($counts as $tile => $n) {
            if ($tile[0] === 'z') {
                $jumlahHonor += $n;

                continue;
            }

            if (! in_array($tile[0], ['w', 't', 'b'], true)) {
                return [];
            }

            $perSuit[$tile[0]][] = (int) substr($tile, 1);
        }

        $semuaTunggal = ! in_array(true, array_map(fn (int $n): bool => $n !== 1, $counts), true);

        if ($semuaTunggal) {
            $grup = $this->mcrGrupRajutTiapSuit($perSuit);

            if ($grup !== null) {
                $jumlahSuit = array_map('count', $perSuit);

                if ($jumlahHonor === 5 && $jumlahSuit === ['w' => 3, 't' => 3, 'b' => 3]) {
                    $hasil[] = 'lesser honors and knitted tiles';
                }

                if ($jumlahHonor === 7 && array_sum($jumlahSuit) === 7
                    && ! in_array(false, array_map(fn (int $n): bool => $n === 2 || $n === 3, $jumlahSuit), true)) {
                    $hasil[] = 'greater honors and knitted tiles';
                }
            }
        }

        if ($this->mcrKnittedStraight($counts)) {
            $hasil[] = 'knitted straight';
        }

        return array_values(array_unique($hasil));
    }

    /**
     * @param  array{w: array<int, int>, t: array<int, int>, b: array<int, int>}  $perSuit
     * @return array<string, int>|null
     */
    private function mcrGrupRajutTiapSuit(array $perSuit): ?array
    {
        $grupTersedia = [
            '147' => [1, 4, 7],
            '258' => [2, 5, 8],
            '369' => [3, 6, 9],
        ];
        $dipakai = [];
        $hasil = [];

        foreach ($perSuit as $suit => $angka) {
            $cocok = null;

            foreach ($grupTersedia as $nama => $grup) {
                if (isset($dipakai[$nama])) {
                    continue;
                }

                if (array_diff($angka, $grup) === [] && array_diff($grup, $angka) === []) {
                    $cocok = $nama;

                    break;
                }
            }

            if ($cocok === null) {
                return null;
            }

            $dipakai[$cocok] = true;
            $hasil[$suit] = $cocok;
        }

        return $hasil;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function mcrKnittedStraight(array $counts): bool
    {
        $tiles = array_keys($counts);

        foreach ($tiles as $pairTile) {
            if (($counts[$pairTile] ?? 0) < 2) {
                continue;
            }

            $sisa = $counts;
            $this->kurangi($sisa, $pairTile, 2);

            foreach ($this->mcrKemungkinanSet($sisa) as $set) {
                $sisa2 = $sisa;

                foreach ($set as $tile) {
                    $this->kurangi($sisa2, $tile, 1);
                }

                if ($this->mcrSembilanRajut($sisa2)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<string, int>  $counts
     * @return array<int, array<int, string>>
     */
    private function mcrKemungkinanSet(array $counts): array
    {
        $hasil = [];

        foreach ($counts as $tile => $n) {
            if ($n >= 4 && in_array($tile[0], ['w', 't', 'b'], true)) {
                $hasil[] = [$tile, $tile, $tile, $tile];
            }
            if ($n >= 3 && in_array($tile[0], ['w', 't', 'b'], true)) {
                $hasil[] = [$tile, $tile, $tile];
            }
        }

        foreach (['w', 't', 'b'] as $suit) {
            for ($start = 1; $start <= 7; $start++) {
                $a = $suit.$start;
                $b = $suit.($start + 1);
                $c = $suit.($start + 2);

                if (($counts[$a] ?? 0) >= 1 && ($counts[$b] ?? 0) >= 1 && ($counts[$c] ?? 0) >= 1) {
                    $hasil[] = [$a, $b, $c];
                }
            }
        }

        return $hasil;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function mcrSembilanRajut(array $counts): bool
    {
        $perSuit = ['w' => [], 't' => [], 'b' => []];

        foreach ($counts as $tile => $n) {
            if ($tile[0] === 'z' || $n !== 1) {
                return false;
            }

            if (! in_array($tile[0], ['w', 't', 'b'], true)) {
                return false;
            }

            $perSuit[$tile[0]][] = (int) substr($tile, 1);
        }

        if (array_map('count', $perSuit) !== ['w' => 3, 't' => 3, 'b' => 3]) {
            return false;
        }

        return $this->mcrGrupRajutTiapSuit($perSuit) !== null;
    }

    private function mcrLabelKhusus(string $kode): string
    {
        return match ($kode) {
            'lesser honors and knitted tiles' => '全不靠 (Lesser Honors and Knitted Tiles)',
            'greater honors and knitted tiles' => '七星不靠 (Greater Honors and Knitted Tiles)',
            'knitted straight' => '组合龙 (Knitted Straight)',
            default => 'MCR',
        };
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $chows
     */
    private function mcrChiIdentikMax(array $chows): int
    {
        $jumlah = [];

        foreach ($chows as $chow) {
            $kunci = (string) $chow['tiles'][0];
            $jumlah[$kunci] = ($jumlah[$kunci] ?? 0) + 1;
        }

        return $jumlah === [] ? 0 : max($jumlah);
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $chows
     */
    private function mcrChiBerurutanSama(array $chows, int $jumlah): bool
    {
        $perSuit = [];

        foreach ($chows as $chow) {
            $tile = (string) $chow['tiles'][0];
            $perSuit[$tile[0]][(int) substr($tile, 1)] = true;
        }

        foreach ($perSuit as $angka) {
            foreach ([1, 2] as $langkah) {
                for ($start = 1; $start + ($jumlah - 1) * $langkah <= 9; $start++) {
                    $lengkap = true;

                    for ($i = 0; $i < $jumlah; $i++) {
                        if (! isset($angka[$start + $i * $langkah])) {
                            $lengkap = false;

                            break;
                        }
                    }

                    if ($lengkap) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $chows
     */
    private function mcrChiBerurutanCampur(array $chows, int $jumlah): bool
    {
        $perSuit = ['w' => [], 't' => [], 'b' => []];

        foreach ($chows as $chow) {
            $tile = (string) $chow['tiles'][0];
            $perSuit[$tile[0]][(int) substr($tile, 1)] = true;
        }

        for ($start = 1; $start <= 9; $start++) {
            for ($permutasi = 0; $permutasi < 9; $permutasi++) {
                $urutan = [
                    ['w', 't', 'b'][$permutasi % 3],
                    ['w', 't', 'b'][intdiv($permutasi, 3) % 3],
                    ['w', 't', 'b'][intdiv($permutasi, 6) % 3],
                ];

                if (count(array_unique($urutan)) !== 3) {
                    continue;
                }

                $lengkap = true;

                for ($i = 0; $i < $jumlah; $i++) {
                    if (! isset($perSuit[$urutan[$i]][$start + $i])) {
                        $lengkap = false;

                        break;
                    }
                }

                if ($lengkap) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $melds
     */
    private function mcrPungBerurutanCampur(array $melds, int $jumlah): bool
    {
        $perSuit = ['w' => [], 't' => [], 'b' => []];

        foreach ($melds as $meld) {
            if (! in_array($meld['type'], ['pung', 'kong'], true)) {
                continue;
            }

            $tile = (string) $meld['tiles'][0];
            if (in_array($tile[0], ['w', 't', 'b'], true)) {
                $perSuit[$tile[0]][(int) substr($tile, 1)] = true;
            }
        }

        for ($start = 1; $start + $jumlah - 1 <= 9; $start++) {
            foreach (['w', 't', 'b'] as $pertama) {
                foreach (['w', 't', 'b'] as $kedua) {
                    foreach (['w', 't', 'b'] as $ketiga) {
                        if (count(array_unique([$pertama, $kedua, $ketiga])) !== 3) {
                            continue;
                        }

                        $aturan = [$pertama, $kedua, $ketiga];
                        $lengkap = true;

                        for ($i = 0; $i < $jumlah; $i++) {
                            if (! isset($perSuit[$aturan[$i]][$start + $i])) {
                                $lengkap = false;

                                break;
                            }
                        }

                        if ($lengkap) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $chows
     */
    private function mcrChiTigaJenis(array $chows): bool
    {
        $perSuit = [];

        foreach ($chows as $chow) {
            $tile = (string) $chow['tiles'][0];
            $perSuit[(int) substr($tile, 1)][$tile[0]] = true;
        }

        foreach ($perSuit as $suit) {
            if (isset($suit['w'], $suit['t'], $suit['b'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $chows
     */
    private function mcrChiSamaLintas(array $chows): int
    {
        $perAngka = [];

        foreach ($chows as $chow) {
            $tile = (string) $chow['tiles'][0];
            $perAngka[(int) substr($tile, 1)][$tile[0]] = true;
        }

        $jumlah = 0;

        foreach ($perAngka as $suit) {
            $banyak = count($suit);
            $jumlah += intdiv($banyak * ($banyak - 1), 2);
        }

        return $jumlah;
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $chows
     */
    private function mcrShortStraight(array $chows): int
    {
        $perSuit = [];

        foreach ($chows as $chow) {
            $tile = (string) $chow['tiles'][0];
            $perSuit[$tile[0]][(int) substr($tile, 1)] = true;
        }

        $jumlah = 0;

        foreach ($perSuit as $angka) {
            for ($start = 1; $start <= 4; $start++) {
                if (isset($angka[$start], $angka[$start + 3])) {
                    $jumlah++;
                }
            }
        }

        return $jumlah;
    }

    /**
     * @param  array<string, int>  $counts
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $melds
     */
    private function mcrTileHog(array $counts, array $melds): int
    {
        $kongTiles = [];

        foreach ($melds as $meld) {
            if ($meld['type'] === 'kong') {
                $kongTiles[(string) $meld['tiles'][0]] = true;
            }
        }

        $jumlah = 0;

        foreach ($counts as $tile => $n) {
            if ($n === 4 && ! isset($kongTiles[$tile])) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $melds
     */
    private function mcrPungSamaAngkaCount(array $melds): int
    {
        $perAngka = [];

        foreach ($melds as $meld) {
            if (! in_array($meld['type'], ['pung', 'kong'], true)) {
                continue;
            }

            $tile = (string) $meld['tiles'][0];
            if (in_array($tile[0], ['w', 't', 'b'], true)) {
                $perAngka[(int) substr($tile, 1)][$tile[0]] = true;
            }
        }

        $jumlah = 0;

        foreach ($perAngka as $suit) {
            $banyak = count($suit);
            $jumlah += intdiv($banyak * ($banyak - 1), 2);
        }

        return $jumlah;
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $melds
     */
    private function mcrPungSamaAngka(array $melds, int $jumlah): bool
    {
        $perAngka = [];

        foreach ($melds as $meld) {
            if (! in_array($meld['type'], ['pung', 'kong'], true)) {
                continue;
            }

            $tile = (string) $meld['tiles'][0];
            if (in_array($tile[0], ['w', 't', 'b'], true)) {
                $perAngka[(int) substr($tile, 1)][$tile[0]] = true;
            }
        }

        foreach ($perAngka as $suit) {
            if (count($suit) >= $jumlah) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function mcrPureTerminalChi(array $counts): bool
    {
        $suit = $this->satuSuit($counts);

        if ($suit === null) {
            return false;
        }

        $harus = [
            $suit.'1' => 2, $suit.'2' => 2, $suit.'3' => 2,
            $suit.'5' => 2,
            $suit.'7' => 2, $suit.'8' => 2, $suit.'9' => 2,
        ];

        return $counts == $harus;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function mcrThreeSuitedTerminalChi(array $counts): bool
    {
        $perSuit = ['w' => [], 't' => [], 'b' => []];

        foreach ($counts as $tile => $n) {
            if ($tile[0] === 'z') {
                return false;
            }

            $perSuit[$tile[0]][(int) substr($tile, 1)] = $n;
        }

        $pola = [1 => 1, 2 => 1, 3 => 1, 7 => 1, 8 => 1, 9 => 1];
        $lengkap = 0;
        $pasanganLima = 0;

        foreach ($perSuit as $angka) {
            if ($angka === $pola) {
                $lengkap++;

                continue;
            }

            if ($angka === [5 => 2]) {
                $pasanganLima++;

                continue;
            }

            return false;
        }

        return $lengkap === 2 && $pasanganLima === 1;
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $melds
     */
    private function mcrSemuaAdaLima(array $melds, ?string $pair): bool
    {
        if ($pair === null || substr($pair, 1) !== '5') {
            return false;
        }

        foreach ($melds as $meld) {
            $ada = false;

            foreach ($meld['tiles'] as $tile) {
                if (substr($tile, 1) === '5') {
                    $ada = true;

                    break;
                }
            }

            if (! $ada) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $melds
     */
    private function mcrAllEvenPongs(array $melds, ?string $pair): bool
    {
        if ($pair === null || $pair[0] === 'z') {
            return false;
        }

        if (! in_array((int) substr($pair, 1) % 2, [0], true)) {
            return false;
        }

        foreach ($melds as $meld) {
            if (! in_array($meld['type'], ['pung', 'kong'], true)) {
                return false;
            }

            $tile = (string) $meld['tiles'][0];

            if ($tile[0] === 'z' || (int) substr($tile, 1) % 2 !== 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function mcrSatuJenisHilang(array $counts): bool
    {
        $suit = [];

        foreach (array_keys($counts) as $tile) {
            if (in_array($tile[0], ['w', 't', 'b'], true)) {
                $suit[$tile[0]] = true;
            }
        }

        return count($suit) === 2;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function mcrTanpaUjung(array $counts): bool
    {
        foreach (array_keys($counts) as $tile) {
            if ($tile[0] === 'z' || in_array(substr($tile, 1), ['1', '9'], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function mcrAngkaRentang(array $counts, int $min, int $max): bool
    {
        foreach (array_keys($counts) as $tile) {
            if ($tile[0] === 'z') {
                return false;
            }

            $angka = (int) substr($tile, 1);

            if ($angka < $min || $angka > $max) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function mcrUbinSimetris(array $counts): bool
    {
        $boleh = [
            't1', 't2', 't3', 't4', 't5', 't8', 't9',
            'b2', 'b4', 'b5', 'b6', 'b8', 'b9',
            'z7',
        ];

        foreach (array_keys($counts) as $tile) {
            if (! in_array($tile, $boleh, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function mcrPureStraightDariCounts(array $counts): bool
    {
        foreach (['w', 't', 'b'] as $suit) {
            $lengkap = true;

            for ($n = 1; $n <= 9; $n++) {
                if (($counts[$suit.$n] ?? 0) < 1) {
                    $lengkap = false;

                    break;
                }
            }

            if ($lengkap) {
                return true;
            }
        }

        return false;
    }

    /**
     * MCR hanya memberi satu fan tunggu: Edge, Closed, atau Single. Satu ubin
     * menang tidak boleh dihitung sebagai beberapa jenis tunggu sekaligus.
     * Single wait (melengkapi pair) diprioritaskan, lalu Closed, lalu Edge.
     *
     * @param  array<string, mixed>  $dekomposisi
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $chows
     */
    private function mcrJenisTunggu(array $dekomposisi, array $chows, string $winningTile): ?string
    {
        if ($this->tungguSatuUbin($dekomposisi, ['winning_tile' => $winningTile])) {
            return 'single wait';
        }

        if ($this->mcrTungguTengah($chows, $winningTile)) {
            return 'closed wait';
        }

        if ($this->mcrTungguPinggir($chows, $winningTile)) {
            return 'edge wait';
        }

        return null;
    }

    /**
     * Edge wait: menunggu 3 untuk melengkapi 1-2 (chow 1-2-3), atau menunggu 7
     * untuk melengkapi 8-9 (chow 7-8-9).
     *
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $chows
     */
    private function mcrTungguPinggir(array $chows, string $winningTile): bool
    {
        foreach ($chows as $chow) {
            $tiles = $chow['tiles'] ?? [];

            if (count($tiles) !== 3) {
                continue;
            }

            $awal = (int) substr($tiles[0], 1);

            if ($awal === 1 && $tiles[2] === $winningTile) {
                return true;
            }

            if ($awal === 7 && $tiles[0] === $winningTile) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $chows
     */
    private function mcrTungguTengah(array $chows, string $winningTile): bool
    {
        foreach ($chows as $chow) {
            if ($chow['tiles'][1] === $winningTile) {
                return true;
            }
        }

        return false;
    }

    private function mcrTileUjungAtauAngin(string $tile): bool
    {
        if (in_array($tile, ['z1', 'z2', 'z3', 'z4'], true)) {
            return true;
        }

        return ! str_starts_with($tile, 'z') && in_array(substr($tile, 1), ['1', '9'], true);
    }

    /**
     * PB ORAMA dengan joker: setiap joker sementara dianggap satu ubin agar
     * mencari penyusunan menang, lalu kondisi dihitung pada penyusunan terbaik.
     * Joker fisik tetap dihitung terpisah oleh kondisi `setiap_joker`.
     *
     * @param  array<int, string>  $tiles
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $opsi
     * @param  array<int, string>  $flowers
     * @return array<string, mixed>
     */
    private function analisaHkDenganJoker(array $tiles, array $counts, array $opsi, array $flowers, string $mode, int $jumlahJoker): array
    {
        $kandidatJoker = $this->uraikanSemuaDenganJoker($counts);

        if ($kandidatJoker === []) {
            return $this->hasil(
                $tiles,
                false,
                [],
                $tiles,
                'Susunan ini belum membentuk winning hand '.$this->labelMode($mode).' (4 meld + 1 pair) meskipun memakai joker.',
                $mode,
            );
        }

        $terbaik = null;

        foreach ($kandidatJoker as $item) {
            $kandidat = $item['kandidat'];
            $kandidat['jumlah_joker'] = $jumlahJoker;
            $kandidat['shape'] = 'standard';
            $skor = $this->skorHk($item['counts'], $kandidat, $opsi, $flowers);

            if ($terbaik === null || $skor['faan'] > $terbaik['faan']) {
                $terbaik = $skor + ['dekomposisi' => $kandidat];
            }
        }

        $faan = (int) $terbaik['faan'];
        $details = $terbaik['details'];
        $combinations = [];

        foreach ($terbaik['dekomposisi']['melds'] as $meld) {
            $combinations[] = $this->kombinasi($meld['type'], $meld['tiles']);
        }

        $pair = (string) $terbaik['dekomposisi']['pair'];
        $combinations[] = $this->kombinasi('pair', [$pair, $pair]);

        if ($this->belumMemenuhiMinimal($faan, $mode)) {
            return $this->hasil(
                $tiles,
                false,
                $combinations,
                [],
                $this->pesanMinimalNilai($faan, $mode),
                $mode,
                $faan,
                $details,
            );
        }

        $faan = $this->batasiNilai($faan, $mode);

        return $this->hasil(
            $tiles,
            true,
            $combinations,
            [],
            $this->labelMode($mode).': '.$faan.' '.$this->satuanNilai($mode).'.',
            $mode,
            $faan,
            $details,
        );
    }

    /**
     * Cari penyusunan menang dengan mencoba ubin pengganti joker. Setiap joker
     * dibagi ke ubin nyata; pilihan yang menghasilkan faan/point tertinggi
     * dipilih lagi oleh `analisaHkDenganJoker`.
     *
     * @param  array<string, int>  $counts
     * @return array<int, array{counts: array<string, int>, kandidat: array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}}>
     */
    private function uraikanSemuaDenganJoker(array $counts): array
    {
        $jumlahJoker = (int) ($counts[self::TILE_JOKER] ?? 0);

        if ($jumlahJoker === 0) {
            $hasil = [];
            foreach ($this->uraikanSemua($counts) as $kandidat) {
                $hasil[] = ['counts' => $counts, 'kandidat' => $kandidat];
            }

            return $hasil;
        }

        $this->kurangi($counts, self::TILE_JOKER, $jumlahJoker);

        $pool = [];
        foreach (array_keys(self::RANK) as $tile) {
            if ($tile === self::TILE_JOKER || $tile[0] === 'f') {
                continue;
            }
            $pool[$tile] = true;
        }
        foreach (array_keys($counts) as $tile) {
            if ($tile !== self::TILE_JOKER && ! str_starts_with($tile, 'f')) {
                $pool[$tile] = true;
            }
        }
        $pool = array_keys($pool);
        usort($pool, fn (string $a, string $b): int => self::RANK[$a] <=> self::RANK[$b]);

        $hasil = [];
        $this->sebarJokerSemua($counts, $jumlahJoker, $pool, 0, $hasil);

        return $hasil;
    }

    /**
     * @param  array<string, int>  $counts
     * @param  array<int, string>  $pool
     * @param  array<int, array{counts: array<string, int>, kandidat: array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}}>  $hasil
     */
    private function sebarJokerSemua(array $counts, int $sisaJoker, array $pool, int $mulaiPool, array &$hasil): void
    {
        if ($sisaJoker === 0) {
            foreach ($this->uraikanSemua($counts) as $kandidat) {
                $hasil[] = ['counts' => $counts, 'kandidat' => $kandidat];
            }

            return;
        }

        for ($indeks = $mulaiPool; $indeks < count($pool); $indeks++) {
            $tile = $pool[$indeks];
            $counts[$tile] = ($counts[$tile] ?? 0) + 1;
            $this->sebarJokerSemua($counts, $sisaJoker - 1, $pool, $indeks, $hasil);
            $this->kurangi($counts, $tile, 1);
        }
    }

    /**
     * Nine Gates tetap bisa diuraikan menjadi 4 meld + 1 pair, sehingga faan
     * tambahan seperti Pong 1 & 9 dan Pasangan 2/5/8 ikut terhitung. Pilih
     * dekomposisi dengan faan terbaik; bila tidak ada, pakai detail Nine Gates.
     *
     * @param  array<int, array{label: string, faan: int, nama_faan?: string}>  $detailUtama
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $opsi
     * @param  array<int, string>  $flowers
     * @return array<int, array{label: string, faan: int, nama_faan?: string}>
     */
    private function detailNineGates(array $detailUtama, array $counts, array $opsi, array $flowers): array
    {
        if ($this->aturanFaan->adalahLimitHand(AturanFaanService::KUNCI_NINE_GATES)) {
            return $detailUtama;
        }

        $details = $detailUtama;
        $faanTerbaik = array_sum(array_column($detailUtama, 'faan'));

        foreach ($this->uraikanSemua($counts) as $kandidat) {
            $skor = $this->skorHk($counts, $kandidat, $opsi, $flowers);

            if ($skor['faan'] > $faanTerbaik) {
                $faanTerbaik = $skor['faan'];
                $details = $skor['details'];
            }
        }

        return $details;
    }

    /**
     * Cocokkan pola buatan admin dengan satu dekomposisi 4 meld + 1 pair.
     * Urutan token tidak penting, tetapi setiap token butuh grup yang berbeda.
     *
     * @param  array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     */
    private function cocokPolaKartu(string $pola, array $dekomposisi): bool
    {
        $tokens = array_values(array_filter(
            explode(',', $pola),
            fn (string $token): bool => $token !== '',
        ));

        if ($tokens === []) {
            return false;
        }

        $tandaTangan = [];

        foreach ($dekomposisi['melds'] as $meld) {
            if (in_array($meld['type'], ['chow', 'pung', 'kong'], true)) {
                $tandaTangan[] = $meld['type'].':'.$meld['tiles'][0];
            }
        }

        $tandaTangan[] = 'pair:'.$dekomposisi['pair'];
        $terpakai = [];

        foreach ($tokens as $token) {
            $ketemu = false;

            foreach ($tandaTangan as $indeks => $tanda) {
                if (in_array($indeks, $terpakai, true) || ! $this->tokenPolaCocok($token, $tanda)) {
                    continue;
                }

                $terpakai[] = $indeks;
                $ketemu = true;

                break;
            }

            if (! $ketemu) {
                return false;
            }
        }

        return true;
    }

    private function tokenPolaCocok(string $token, string $tandaTangan): bool
    {
        $bagian = explode(':', $token, 2);
        $prefiks = $bagian[0].':';

        if (! str_starts_with($tandaTangan, $prefiks)) {
            return false;
        }

        if (! isset($bagian[1])) {
            return true;
        }

        return substr($tandaTangan, strlen($prefiks)) === $bagian[1];
    }

    /**
     * Syarat combo buatan admin. Semua syarat harus terpenuhi.
     *
     * @param  array<int, array{grup: string, kunci: string, opsi: array<string, mixed>}>  $syarat
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $dekomposisi
     * @param  array<string, mixed>  $opsi
     * @param  array<int, string>  $flowers
     */
    public function cocokSyaratCustom(array $syarat, array $counts, array $dekomposisi, array $opsi, array $flowers = []): bool
    {
        foreach ($syarat as $syaratSatu) {
            if (! $this->evaluasiSyaratCustom($syaratSatu, $counts, $dekomposisi, $opsi, $flowers)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Coba satu calon combo tanpa perlu menyimpannya ke aturan aktif.
     *
     * @param  array<int, mixed>  $tiles
     * @param  array<int, array{grup: string, kunci: string, opsi: array<string, mixed>}>  $syarat
     * @param  array<string, mixed>  $opsi
     * @return array{cocok: bool, winning_hand: bool, message: string}
     */
    public function ujiKombinasi(array $tiles, string $pola, array $syarat, array $opsi = []): array
    {
        if ($pola === '' && $syarat === []) {
            return [
                'cocok' => false,
                'winning_hand' => false,
                'message' => 'Tambah minimal satu syarat atau susunan ubin dulu.',
            ];
        }

        $semua = $this->normalisasi($tiles);
        $flowers = array_values(array_filter($semua, fn (string $tile): bool => $tile[0] === 'f'));
        $hand = array_values(array_filter($semua, fn (string $tile): bool => $tile[0] !== 'f'));
        $counts = array_count_values($hand);
        $opsiHk = $this->normalisasiOpsiHk($opsi);

        if (count($hand) < 14 || count($hand) > 18) {
            return [
                'cocok' => false,
                'winning_hand' => false,
                'message' => 'Susun 14 ubin dulu (ditambah satu ubin untuk tiap kong).',
            ];
        }

        $bentukKhusus = $this->susunanBentukKhusus($counts);

        if ($bentukKhusus !== null) {
            $cocok = $pola === ''
                && ($syarat === [] || $this->cocokSyaratCustom($syarat, $counts, $bentukKhusus, $opsiHk, $flowers));

            return [
                'cocok' => $cocok,
                'winning_hand' => true,
                'message' => $cocok
                    ? 'Combo kena dengan susunan ini.'
                    : 'Tangan ini menang, tapi syarat combo belum terpenuhi.',
            ];
        }

        $dekomposisi = $this->uraikanSemua($counts);

        if ($dekomposisi === []) {
            return [
                'cocok' => false,
                'winning_hand' => false,
                'message' => 'Ini belum tangan menang 4 set + pasangan.',
            ];
        }

        foreach ($dekomposisi as $kandidat) {
            $polaCocok = $pola === '' || $this->cocokPolaKartu($pola, $kandidat);
            $syaratCocok = $syarat === []
                || $this->cocokSyaratCustom($syarat, $counts, $kandidat, $opsiHk, $flowers);

            if ($polaCocok && $syaratCocok) {
                return [
                    'cocok' => true,
                    'winning_hand' => true,
                    'message' => 'Combo kena dengan susunan ini.',
                ];
            }
        }

        return [
            'cocok' => false,
            'winning_hand' => true,
            'message' => 'Tangan ini menang, tapi syarat combo belum terpenuhi.',
        ];
    }

    /**
     * Susunan untuk tangan yang tidak berbentuk 4 set + pasangan.
     *
     * @param  array<string, int>  $counts
     * @return array{shape: string, pair: string|null, melds: array<int, array{type: string, tiles: array<int, string>}>, pair_melds: array<int, array{type: string, tiles: array<int, string>}>}|null
     */
    private function susunanBentukKhusus(array $counts): ?array
    {
        if ($this->tigaBelasYatim($counts)) {
            return [
                'shape' => 'thirteen-orphans',
                'pair' => null,
                'melds' => [],
                'pair_melds' => [],
            ];
        }

        if ($this->tujuhPasang($counts, array_sum($counts))) {
            $pairMelds = [];

            foreach ($this->urutanKartu($counts) as $tile) {
                $pairMelds[] = ['type' => 'pair', 'tiles' => [$tile, $tile]];
            }

            return [
                'shape' => 'seven-pairs',
                'pair' => null,
                'melds' => [],
                'pair_melds' => $pairMelds,
            ];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $syarat
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $dekomposisi
     * @param  array<string, mixed>  $opsi
     * @param  array<int, string>  $flowers
     */
    private function evaluasiSyaratCustom(array $syarat, array $counts, array $dekomposisi, array $opsi, array $flowers): bool
    {
        $kunci = (string) ($syarat['kunci'] ?? '');
        $opsiSyarat = is_array($syarat['opsi'] ?? null) ? $syarat['opsi'] : [];
        $tile = $this->normalisasiKode((string) ($opsiSyarat['tile'] ?? ''));
        $melds = is_array($dekomposisi['melds'] ?? null) ? $dekomposisi['melds'] : [];
        $pairMelds = is_array($dekomposisi['pair_melds'] ?? null)
            ? $dekomposisi['pair_melds']
            : (isset($dekomposisi['pair'])
                ? [['type' => 'pair', 'tiles' => [$dekomposisi['pair'], $dekomposisi['pair']]]]
                : []);
        $chows = array_values(array_filter($melds, fn (array $meld): bool => $meld['type'] === 'chow'));
        $bentuk = (string) ($dekomposisi['shape'] ?? $this->bentukDariCounts($counts));
        $dari = (string) ($opsiSyarat['of'] ?? 'any');
        $set = (string) ($opsiSyarat['set'] ?? $opsiSyarat['kind'] ?? 'pung');
        $concealedHanya = (bool) ($opsiSyarat['concealed'] ?? false);

        return match ($kunci) {
            'satu_jenis' => $this->satuSuitSyarat($counts, (string) ($opsiSyarat['suit'] ?? 'any')),
            'satu_jenis_honor' => $this->satuSuitDenganHonorSyarat($counts, (string) ($opsiSyarat['suit'] ?? 'any')),
            'semua_honor' => $this->semuaHonor($counts),
            'semua_terminal' => $this->semuaTerminal($counts),
            'tanpa_honor' => $this->tanpaHonor($counts),
            'semua_tengah' => $this->semuaTengah($counts),
            'ujung_honor' => $this->ujungAtauHonor($counts),
            'jumlah_jenis' => $this->hitungSyarat($this->jumlahJenis($counts), $opsiSyarat),
            'lima_jenis' => $this->limaJenis($counts),
            'ada_ubin' => $tile !== null
                && $this->hitungSyarat($this->jumlahUbin($tile, $counts, $dekomposisi), $opsiSyarat),
            'tanpa_ubin' => $tile !== null
                && $this->hitungSyarat($this->jumlahUbin($tile, $counts, $dekomposisi), $opsiSyarat),
            'setiap_joker' => ((int) ($counts[MahjongCombinationService::TILE_JOKER] ?? 0)
                + (int) ($dekomposisi['jumlah_joker'] ?? 0)) > 0,
            'pung_dari' => $this->hitungSetSyarat($melds, $pairMelds, 'pung', $dari, $concealedHanya, $opsiSyarat, $opsi),
            'semua_pung' => count($melds) === 4 && count(array_filter(
                $melds,
                fn (array $meld): bool => $meld['type'] === 'pung',
            )) === 4,
            'semua_chow' => count($chows) === 4,
            'ada_kong' => count(array_filter($melds, fn (array $meld): bool => $meld['type'] === 'kong')) > 0,
            'pong_1_9' => $this->pong1Dan9($dekomposisi),
            'setiap_set_ujung' => $this->setiapGrupAdaTerminal($dekomposisi),
            'pasangan_dari' => $this->hitungSetSyarat($melds, $pairMelds, 'pair', $dari, false, $opsiSyarat, $opsi),
            'jenis_set' => $this->hitungSetSyarat($melds, $pairMelds, $set, $dari, $concealedHanya, $opsiSyarat, $opsi),
            'chi_tertentu' => $this->adaChowRentang(
                $chows,
                $opsiSyarat['start'] ?? 'any',
                (string) ($opsiSyarat['suit'] ?? 'any'),
            ),
            'chi_kembar' => $this->hitungSyarat($this->hitungChiKembar($chows), $opsiSyarat),
            'chi_ujung' => $this->hitungSyarat($this->hitungChiUjung($chows), $opsiSyarat),
            'straight' => $this->adaStraight($chows, (string) ($opsiSyarat['suit'] ?? 'same')),
            'pung_berurutan' => $this->pungBerurutan(
                $melds,
                (string) ($opsiSyarat['shape'] ?? 'same-number'),
                (int) ($opsiSyarat['n'] ?? 3),
            ),
            'bentuk' => $this->cocokBentuk((string) ($opsiSyarat['shape'] ?? 'standard'), $counts, $dekomposisi, $opsi),
            'tarik_sendiri' => $opsi['self_draw'],
            'buangan' => ! $opsi['self_draw'],
            'tertutup' => $opsi['concealed'],
            'terbuka' => ! $opsi['concealed'],
            'tiga_pong_tertutup' => $this->cocokTigaPongTertutup($counts, $dekomposisi, $opsi),
            'single_wait' => $this->cocokSingleWait($counts, $dekomposisi, $opsi),
            'fully_exposed' => $this->cocokFullyExposed($dekomposisi, $opsi),
            'empat_jadi_satu' => ! $this->tigaBelasYatim($counts)
                && $this->jumlahEmpatJadiSatu($counts, $dekomposisi) > 0,
            'ada_joker' => ((int) ($opsi['joker_count'] ?? 0)) > 0,
            'jumlah_joker' => $this->hitungSyarat((int) ($opsi['joker_count'] ?? 0), $opsiSyarat),
            'rebut_kong' => $opsi['robbing_kong'],
            'ganti_kong' => $opsi['kong_replacement'],
            'kong_ganda' => $opsi['double_kong'],
            'ganti_bunga' => $opsi['bonus_replacement'],
            'kartu_terakhir' => $opsi['last_tile'],
            'menang_surga' => $opsi['heavenly'] && $opsi['seat_wind'] === 'z1' && $opsi['self_draw'],
            'menang_bumi' => $opsi['earthly'] && $opsi['self_draw'] && $opsi['seat_wind'] !== null && $opsi['seat_wind'] !== 'z1',
            'menang_buangan_pertama' => ($opsi['blessing'] ?? false) && ! $opsi['self_draw'] && $opsi['seat_wind'] !== null && $opsi['seat_wind'] !== 'z1',
            'ubin_menang' => $opsi['winning_tile'] !== null
                && $this->cocokGrupUbin($opsi['winning_tile'], $dari, $opsi),
            'tunggu_satu' => $this->tungguSatuUbin($dekomposisi, $opsi),
            'jumlah_bunga' => $this->hitungSyarat($this->hitungBonus($flowers, $dari, $opsi), $opsiSyarat),
            'bunga_sendiri' => $this->hitungSyarat($this->hitungBonus($flowers, $dari, $opsi), $opsiSyarat),
            'tanpa_bunga' => ($opsi['no_flowers'] ?? false) && $flowers === [],
            'salah_satu' => $this->cocokSalahSatu($opsiSyarat, $counts, $dekomposisi, $opsi, $flowers),
            'semua' => $this->cocokSemuaSyarat($opsiSyarat, $counts, $dekomposisi, $opsi, $flowers),
            default => false,
        };
    }

    /**
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $dekomposisi
     */
    private function jumlahUbin(string $tile, array $counts, array $dekomposisi): int
    {
        if ($tile !== self::TILE_JOKER) {
            return (int) ($counts[$tile] ?? 0);
        }

        return (int) ($dekomposisi['jumlah_joker'] ?? $counts[self::TILE_JOKER] ?? 0);
    }

    /**
     * Hitungan dengan operator min/eq/max. Data lama yang memakai min/max
     * tetap didukung bila belum memiliki operator baru.
     *
     * @param  array<string, mixed>  $opsi
     */
    private function hitungSyarat(int $nilai, array $opsi): bool
    {
        if (array_key_exists('min', $opsi) || array_key_exists('max', $opsi)) {
            $min = (int) ($opsi['min'] ?? 0);
            $max = (int) ($opsi['max'] ?? 20);

            if ($nilai < $min || $nilai > max($min, $max)) {
                return false;
            }
        }

        if (array_key_exists('op', $opsi)) {
            $target = (int) ($opsi['n'] ?? 0);

            return match ($opsi['op']) {
                'min' => $nilai >= $target,
                'max' => $nilai <= $target,
                'eq' => $nilai === $target,
                default => false,
            };
        }

        return true;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function satuSuitSyarat(array $counts, string $suit): bool
    {
        $hasil = $this->satuSuit($counts);

        if ($hasil === null) {
            return false;
        }

        return in_array($suit, ['any', 'each'], true) || $hasil === $suit;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function satuSuitDenganHonorSyarat(array $counts, string $suit): bool
    {
        $hasil = $this->satuSuitDenganHonor($counts);

        if ($hasil === null) {
            return false;
        }

        return in_array($suit, ['any', 'each'], true) || $hasil === $suit;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function bentukDariCounts(array $counts): string
    {
        if ($this->tigaBelasYatim($counts)) {
            return 'thirteen-orphans';
        }

        if ($this->tujuhPasang($counts, array_sum($counts))) {
            return 'seven-pairs';
        }

        return 'standard';
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function tanpaHonor(array $counts): bool
    {
        foreach (array_keys($counts) as $tile) {
            if ($tile[0] === 'z') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function semuaTengah(array $counts): bool
    {
        foreach (array_keys($counts) as $tile) {
            if ($tile[0] === 'z' || in_array($tile[1], ['1', '9'], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function ujungAtauHonor(array $counts): bool
    {
        foreach (array_keys($counts) as $tile) {
            if ($tile[0] !== 'z' && ! in_array($tile[1], ['1', '9'], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function jumlahJenis(array $counts): int
    {
        $suits = [];

        foreach (array_keys($counts) as $tile) {
            if (in_array($tile[0], ['w', 't', 'b'], true)) {
                $suits[$tile[0]] = true;
            }
        }

        return count($suits);
    }

    /**
     * @param  array<string, mixed>  $opsi
     */
    private function cocokGrupUbin(string $tile, string $grup, array $opsi): bool
    {
        return match ($grup) {
            'any' => true,
            'dragon' => in_array($tile, ['z5', 'z6', 'z7'], true),
            'wind' => in_array($tile, ['z1', 'z2', 'z3', 'z4'], true),
            'seat-wind' => $opsi['seat_wind'] !== null && $tile === $opsi['seat_wind'],
            'round-wind' => $opsi['round_wind'] !== null && $tile === $opsi['round_wind'],
            'honour', 'honor' => $tile[0] === 'z',
            'terminal' => $tile[0] !== 'z' && in_array(substr($tile, 1), ['1', '9'], true),
            'simple' => $tile[0] !== 'z' && ! in_array(substr($tile, 1), ['1', '9'], true),
            'suited' => in_array($tile[0], ['w', 't', 'b'], true),
            'pair258' => $this->adalahPasangan258($tile),
            'w', 't', 'b' => $tile[0] === $grup,
            default => $tile === $grup,
        };
    }

    /**
     * Lima jenis lengkap ada: karakter, bambu, bulat, angin, dan naga.
     *
     * @param  array<string, int>  $counts
     */
    private function limaJenis(array $counts): bool
    {
        $ada = ['w' => false, 't' => false, 'b' => false, 'wind' => false, 'dragon' => false];

        foreach (array_keys($counts) as $tile) {
            if (in_array($tile[0], ['w', 't', 'b'], true)) {
                $ada[$tile[0]] = true;
            } elseif (in_array($tile, ['z1', 'z2', 'z3', 'z4'], true)) {
                $ada['wind'] = true;
            } elseif (in_array($tile, ['z5', 'z6', 'z7'], true)) {
                $ada['dragon'] = true;
            }
        }

        return ! in_array(false, $ada, true);
    }

    /**
     * @param  array{type: string, tiles: array<int, string>}  $meld
     * @param  array<string, mixed>  $opsi
     */
    private function kelompokSetCocok(array $meld, string $grup, array $opsi): bool
    {
        $tiles = $meld['tiles'];

        if ($meld['type'] === 'chow') {
            if ($grup === 'terminal') {
                return count(array_filter($tiles, fn (string $tile): bool => $this->cocokGrupUbin($tile, 'terminal', $opsi))) > 0;
            }

            if ($grup === 'simple') {
                return count(array_filter($tiles, fn (string $tile): bool => ! $this->cocokGrupUbin($tile, 'terminal', $opsi))) === count($tiles);
            }

            if (in_array($grup, ['any', 'dragon', 'wind', 'seat-wind', 'round-wind', 'honour', 'honor'], true)) {
                return count(array_filter($tiles, fn (string $tile): bool => $this->cocokGrupUbin($tile, $grup, $opsi))) === count($tiles);
            }

            return in_array($grup, $tiles, true);
        }

        return $this->cocokGrupUbin($tiles[0], $grup, $opsi);
    }

    /**
     * @param  array{type: string, tiles: array<int, string>}  $meld
     * @param  array<string, mixed>  $opsi
     */
    private function meldTertutup(array $meld, array $opsi): bool
    {
        if ($meld['type'] === 'pair') {
            return true;
        }

        if (! $opsi['concealed']) {
            return false;
        }

        return ! ($meld['type'] === 'pung'
            && $opsi['winning_tile'] !== null
            && in_array($opsi['winning_tile'], $meld['tiles'], true));
    }

    /**
     * Tunggu satu ubin (tanki): ubin menang menggenapkan pasangan.
     *
     * @param  array<string, mixed>  $dekomposisi
     * @param  array<string, mixed>  $opsi
     */
    private function tungguSatuUbin(array $dekomposisi, array $opsi): bool
    {
        $winningTile = $opsi['winning_tile'] ?? null;
        $pair = $dekomposisi['pair'] ?? null;

        return ($dekomposisi['shape'] ?? 'standard') === 'standard'
            && $winningTile !== null
            && $pair !== null
            && $pair === $winningTile;
    }

    /**
     * Tiga pong tertutup dengan koreksi buangan: jika ubin menang membentuk
     * pong dari buangan dan bukan pasangan/chi, pung tersebut dianggap terbuka.
     *
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $dekomposisi
     * @param  array<string, mixed>  $opsi
     */
    private function cocokTigaPongTertutup(array $counts, array $dekomposisi, array $opsi): bool
    {
        if (! ($opsi['three_concealed_pungs'] ?? false)) {
            return false;
        }

        $jumlah = $this->jumlahPongDariCounts($counts);
        $winningTile = $opsi['winning_tile'] ?? null;
        $selfDraw = (bool) ($opsi['self_draw'] ?? false);
        $pair = $dekomposisi['pair'] ?? null;
        $melds = is_array($dekomposisi['melds'] ?? null) ? $dekomposisi['melds'] : [];
        $chowMengandungUbinMenang = false;

        if ($winningTile !== null) {
            foreach ($melds as $meld) {
                if (($meld['type'] ?? '') === 'chow' && in_array($winningTile, $meld['tiles'] ?? [], true)) {
                    $chowMengandungUbinMenang = true;

                    break;
                }
            }
        }

        if (
            $winningTile !== null
            && ! $selfDraw
            && $pair !== $winningTile
            && ! $chowMengandungUbinMenang
            && (int) ($counts[$winningTile] ?? 0) >= 3
        ) {
            $jumlah--;
        }

        return $jumlah >= 3;
    }

    /**
     * Fully Exposed: tangan terbuka, menang dari buangan, dan ubin menang
     * menggenapkan pasangan (tanpa kong tertutup).
     *
     * @param  array<string, mixed>  $dekomposisi
     * @param  array<string, mixed>  $opsi
     */
    private function cocokFullyExposed(array $dekomposisi, array $opsi): bool
    {
        if (! ($opsi['fully_exposed'] ?? false)) {
            return false;
        }

        $winningTile = $opsi['winning_tile'] ?? null;

        return ($dekomposisi['shape'] ?? 'standard') === 'standard'
            && ! ($opsi['self_draw'] ?? false)
            && ! ($opsi['concealed'] ?? false)
            && $winningTile !== null
            && ($dekomposisi['pair'] ?? null) === $winningTile;
    }

    /**
     * Single Wait: ubin menang adalah satu-satunya ubin yang melengkapi tangan,
     * atau menang pasangan pada tangan terbuka saat aturan Fully Exposed ada.
     *
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $dekomposisi
     * @param  array<string, mixed>  $opsi
     */
    private function cocokSingleWait(array $counts, array $dekomposisi, array $opsi): bool
    {
        if (! ($opsi['single_wait'] ?? false) || $this->tigaBelasYatim($counts)) {
            return false;
        }

        if (
            $this->aturanFaan->punyaFaan(AturanFaanService::KUNCI_FULLY_EXPOSED)
            && $this->cocokFullyExposed($dekomposisi, $opsi)
        ) {
            return true;
        }

        return $this->jumlahTungguUnik($counts, $opsi['winning_tile'] ?? null) === 1;
    }

    /**
     * Jumlah jenis ubin yang bisa melengkapi tangan setelah ubin menang dibuang.
     *
     * @param  array<string, int>  $counts
     */
    private function jumlahTungguUnik(array $counts, ?string $winningTile): ?int
    {
        if ($winningTile === null || ($counts[$winningTile] ?? 0) < 1) {
            return null;
        }

        $sisa = $counts;
        $sisa[$winningTile]--;

        if ($sisa[$winningTile] <= 0) {
            unset($sisa[$winningTile]);
        }

        $jumlah = 0;

        foreach (array_slice(self::URUTAN, 0, 34) as $kandidat) {
            if ((int) ($sisa[$kandidat] ?? 0) >= 4) {
                continue;
            }

            $coba = $sisa;
            $coba[$kandidat] = (int) ($coba[$kandidat] ?? 0) + 1;

            if ($this->adalahTanganMenang($coba)) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function adalahTanganMenang(array $counts): bool
    {
        return $this->tigaBelasYatim($counts)
            || $this->tujuhPasang($counts, array_sum($counts))
            || $this->uraikanSemua($counts) !== [];
    }

    /**
     * Empat ubin sejenis yang tidak dipakai sebagai kong (Four Into One).
     *
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $dekomposisi
     */
    private function jumlahEmpatJadiSatu(array $counts, array $dekomposisi): int
    {
        $kongs = [];
        $melds = is_array($dekomposisi['melds'] ?? null) ? $dekomposisi['melds'] : [];

        foreach ($melds as $meld) {
            if (($meld['type'] ?? '') === 'kong') {
                $tile = (string) ($meld['tiles'][0] ?? '');
                if ($tile !== '') {
                    $kongs[$tile] = true;
                }
            }
        }

        $jumlah = 0;

        foreach ($counts as $tile => $banyak) {
            $kode = (string) $tile;

            if (in_array($kode[0] ?? '', ['f'], true) || $kode === self::TILE_JOKER || $kode === 'j') {
                continue;
            }

            if ((int) $banyak === 4 && ! isset($kongs[$kode])) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $melds
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $pairMelds
     * @param  array<string, mixed>  $opsiSyarat
     * @param  array<string, mixed>  $opsi
     */
    private function hitungSetSyarat(array $melds, array $pairMelds, string $set, string $grup, bool $concealedHanya, array $opsiSyarat, array $opsi): bool
    {
        $kandidat = $set === 'pair' ? $pairMelds : $melds;
        $jumlah = count(array_filter($kandidat, function (array $meld) use ($set, $grup, $concealedHanya, $opsi): bool {
            $jenisCocok = $set === 'pung'
                ? in_array($meld['type'], ['pung', 'kong'], true)
                : $meld['type'] === $set;

            if (! $jenisCocok || ($concealedHanya && ! $this->meldTertutup($meld, $opsi))) {
                return false;
            }

            return $this->kelompokSetCocok($meld, $grup, $opsi);
        }));

        return $this->hitungSyarat($jumlah, $opsiSyarat);
    }

    /**
     * Jumlah pasangan chi yang sama jenis dan sama susunannya.
     *
     * Ubin pertama chi menentukan jenis sekaligus angkanya, sehingga dua chi
     * dianggap kembar bila ubin pertamanya sama.
     *
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $chows
     */
    private function hitungChiKembar(array $chows): int
    {
        $jumlah = [];

        foreach ($chows as $chow) {
            $kunci = $chow['tiles'][0];
            $jumlah[$kunci] = ($jumlah[$kunci] ?? 0) + 1;
        }

        $pasangan = 0;

        foreach ($jumlah as $banyak) {
            $pasangan += intdiv($banyak, 2);
        }

        return $pasangan;
    }

    /**
     * Jumlah jenis yang punya chi 123 sekaligus chi 789.
     *
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $chows
     */
    private function hitungChiUjung(array $chows): int
    {
        $mulai = [];

        foreach ($chows as $chow) {
            $tile = $chow['tiles'][0];
            $mulai[$tile[0]][(int) substr($tile, 1)] = true;
        }

        $jumlah = 0;

        foreach ($mulai as $angka) {
            if (isset($angka[1], $angka[7])) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $chows
     */
    private function adaChowRentang(array $chows, mixed $start, string $suit): bool
    {
        $awk = [];

        foreach ($chows as $chow) {
            $tile = $chow['tiles'][0];
            $angka = (int) substr($tile, 1);
            $jenis = $tile[0];
            $awk[$jenis][$angka] = true;
        }

        $cocokSatuJenis = function (string $jenis) use ($awk, $start): bool {
            if ($start === 'any') {
                return isset($awk[$jenis]);
            }

            return isset($awk[$jenis][(int) $start]);
        };

        if ($start === 'same') {
            for ($angka = 1; $angka <= 7; $angka++) {
                if (isset($awk['w'][$angka], $awk['t'][$angka], $awk['b'][$angka])) {
                    return true;
                }
            }

            return false;
        }

        if ($suit === 'each') {
            return $cocokSatuJenis('w') && $cocokSatuJenis('t') && $cocokSatuJenis('b');
        }

        if (in_array($suit, ['w', 't', 'b'], true)) {
            return $cocokSatuJenis($suit);
        }

        foreach (['w', 't', 'b'] as $jenis) {
            if ($cocokSatuJenis($jenis)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $chows
     */
    private function adaStraight(array $chows, string $suit): bool
    {
        $ada = function (int $start, string $jenis) use ($chows): bool {
            foreach ($chows as $chow) {
                $tile = $chow['tiles'][0];

                if ($tile[0] === $jenis && (int) substr($tile, 1) === $start) {
                    return true;
                }
            }

            return false;
        };
        $jenis = ['w', 't', 'b'];

        if ($suit === 'mixed') {
            foreach ($jenis as $pertama) {
                foreach ($jenis as $kedua) {
                    foreach ($jenis as $ketiga) {
                        if ($pertama === $kedua || $pertama === $ketiga || $kedua === $ketiga) {
                            continue;
                        }

                        if ($ada(1, $pertama) && $ada(4, $kedua) && $ada(7, $ketiga)) {
                            return true;
                        }
                    }
                }
            }

            return false;
        }

        foreach ($jenis as $satuJenis) {
            if ($ada(1, $satuJenis) && $ada(4, $satuJenis) && $ada(7, $satuJenis)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $melds
     */
    private function pungBerurutan(array $melds, string $shape, int $jumlah): bool
    {
        $pungs = array_values(array_filter(
            $melds,
            fn (array $meld): bool => in_array($meld['type'], ['pung', 'kong'], true)
                && in_array($meld['tiles'][0][0], ['w', 't', 'b'], true),
        ));
        $ada = function (int $angka, string $jenis) use ($pungs): bool {
            foreach ($pungs as $pung) {
                $tile = $pung['tiles'][0];

                if ($tile[0] === $jenis && (int) substr($tile, 1) === $angka) {
                    return true;
                }
            }

            return false;
        };

        if ($shape === 'consecutive') {
            foreach (['w', 't', 'b'] as $jenis) {
                for ($mulai = 1; $mulai + $jumlah - 1 <= 9; $mulai++) {
                    $lengkap = true;

                    for ($angka = $mulai; $angka < $mulai + $jumlah; $angka++) {
                        if (! $ada($angka, $jenis)) {
                            $lengkap = false;

                            break;
                        }
                    }

                    if ($lengkap) {
                        return true;
                    }
                }
            }

            return false;
        }

        for ($angka = 1; $angka <= 9; $angka++) {
            $jenisBerbeda = 0;

            foreach (['w', 't', 'b'] as $jenis) {
                if ($ada($angka, $jenis)) {
                    $jenisBerbeda++;
                }
            }

            if ($jenisBerbeda >= $jumlah) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $flowers
     * @param  array<string, mixed>  $opsi
     */
    private function hitungBonus(array $flowers, string $grup, array $opsi): int
    {
        $sendiri = $this->bungaSendiri($opsi['seat_wind'] ?? null, $flowers);

        return count(array_filter($flowers, function (string $tile) use ($grup, $sendiri): bool {
            $adalahBunga = in_array($tile, ['f5', 'f6', 'f7', 'f8'], true);
            $adalahMusim = in_array($tile, ['f1', 'f2', 'f3', 'f4'], true);

            return match ($grup) {
                'any' => true,
                'flower' => $adalahBunga,
                'season' => $adalahMusim,
                'own' => in_array($tile, $sendiri, true),
                'own-flower' => $adalahBunga && in_array($tile, $sendiri, true),
                'own-season' => $adalahMusim && in_array($tile, $sendiri, true),
                default => false,
            };
        }));
    }

    /**
     * @param  array<string, mixed>  $opsi
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $dekomposisi
     * @param  array<string, mixed>  $opsiHk
     * @param  array<int, string>  $flowers
     */
    private function cocokSalahSatu(array $opsi, array $counts, array $dekomposisi, array $opsiHk, array $flowers): bool
    {
        $anak = is_array($opsi['syarat'] ?? null) ? $opsi['syarat'] : [];

        foreach ($anak as $syarat) {
            if (is_array($syarat) && $this->evaluasiSyaratCustom($syarat, $counts, $dekomposisi, $opsiHk, $flowers)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $opsi
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $dekomposisi
     * @param  array<string, mixed>  $opsiHk
     * @param  array<int, string>  $flowers
     */
    private function cocokSemuaSyarat(array $opsi, array $counts, array $dekomposisi, array $opsiHk, array $flowers): bool
    {
        $anak = is_array($opsi['syarat'] ?? null) ? $opsi['syarat'] : [];

        if ($anak === []) {
            return false;
        }

        foreach ($anak as $syarat) {
            if (! is_array($syarat) || ! $this->evaluasiSyaratCustom($syarat, $counts, $dekomposisi, $opsiHk, $flowers)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $dekomposisi
     * @param  array<string, mixed>  $opsi
     */
    private function cocokBentuk(string $shape, array $counts, array $dekomposisi, array $opsi): bool
    {
        $bentuk = (string) ($dekomposisi['shape'] ?? $this->bentukDariCounts($counts));

        return match ($shape) {
            'standard' => $bentuk === 'standard',
            'seven-pairs' => $bentuk === 'seven-pairs',
            'thirteen-orphans' => $bentuk === 'thirteen-orphans',
            'nine-gates' => $this->sembilanGerbang($counts),
            'all-kongs' => $bentuk === 'standard'
                && count($dekomposisi['melds'] ?? []) === 4
                && count(array_filter(
                    $dekomposisi['melds'] ?? [],
                    fn (array $meld): bool => $meld['type'] === 'kong',
                )) === 4,
            'four-concealed-pungs' => $this->empatPungTersembunyi($dekomposisi, $opsi),
            'jade-dragon' => $this->nagaGiok($dekomposisi),
            'ruby-dragon' => $this->nagaRubi($dekomposisi),
            'pearl-dragon' => $this->nagaMutiara($dekomposisi),
            'great-three-dragons' => $this->tigaNagaBesar($dekomposisi),
            'small-three-dragons' => $this->tigaNagaKecil($dekomposisi),
            'small-four-winds' => $this->empatAnginKecil($dekomposisi),
            'great-four-winds' => $this->empatAnginBesar($dekomposisi),
            'big-four-winds' => $this->empatAnginBesar($dekomposisi),
            'all-green' => $this->semuaHijau($counts),
            default => $bentuk === $shape,
        };
    }

    /**
     * @param  array<string, mixed>  $dekomposisi
     * @param  array<string, mixed>  $opsi
     */
    private function empatPungTersembunyi(array $dekomposisi, array $opsi): bool
    {
        $melds = is_array($dekomposisi['melds'] ?? null) ? $dekomposisi['melds'] : [];
        if (($dekomposisi['shape'] ?? 'standard') !== 'standard' || count($melds) !== 4) {
            return false;
        }

        foreach ($melds as $meld) {
            if (($meld['type'] ?? '') === 'chow') {
                return false;
            }
        }

        return $this->jumlahPungTersembunyi($dekomposisi, $opsi) >= 4;
    }

    /**
     * Jumlah pung/kong yang benar-benar tertutup. Bila menang dari buangan
     * dengan ubin terakhir membentuk pung, pung itu dianggap diklaim sehingga
     * tidak lagi tertutup. Menang tarik sendiri tetap menghitung semua pung
     * sebagai tertutup, termasuk pung yang dibentuk ubin terakhir.
     *
     * @param  array<string, mixed>  $dekomposisi
     * @param  array<string, mixed>  $opsi
     */
    private function jumlahPungTersembunyi(array $dekomposisi, array $opsi): int
    {
        if (! ($opsi['concealed'] ?? false)) {
            return 0;
        }

        $melds = is_array($dekomposisi['melds'] ?? null) ? $dekomposisi['melds'] : [];
        $pungs = array_values(array_filter(
            $melds,
            fn (array $meld): bool => in_array($meld['type'] ?? '', ['pung', 'kong'], true),
        ));

        $jumlah = count($pungs);
        $winningTile = $opsi['winning_tile'] ?? null;

        if ($winningTile !== null && ! ($opsi['self_draw'] ?? false)) {
            foreach ($pungs as $meld) {
                if (in_array($winningTile, $meld['tiles'] ?? [], true)) {
                    $jumlah--;

                    break;
                }
            }
        }

        return max(0, $jumlah);
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function semuaHijau(array $counts): bool
    {
        $hijau = ['b2', 'b3', 'b4', 'b6', 'b8', 'z6'];

        foreach (array_keys($counts) as $tile) {
            if (! in_array($tile, $hijau, true)) {
                return false;
            }
        }

        return $counts !== [];
    }

    /**
     * Empat angin besar (大四喜): empat pung/kong Angin + pasangan apa saja.
     *
     * @param  array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     */
    private function empatAnginBesar(array $dekomposisi): bool
    {
        $melds = is_array($dekomposisi['melds'] ?? null) ? $dekomposisi['melds'] : [];
        $angin = ['z1', 'z2', 'z3', 'z4'];

        if (($dekomposisi['shape'] ?? 'standard') !== 'standard' || count($melds) !== 4) {
            return false;
        }

        $jumlahAnginPung = 0;

        foreach ($melds as $meld) {
            $tile = $meld['tiles'][0] ?? '';

            if (in_array($meld['type'] ?? '', ['pung', 'kong'], true) && in_array($tile, $angin, true)) {
                $jumlahAnginPung++;
            }
        }

        return $jumlahAnginPung === 4;
    }

    /**
     * Empat angin kecil (小四喜): tiga pung/kong Angin + pasangan Angin sisanya.
     *
     * @param  array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     */
    private function empatAnginKecil(array $dekomposisi): bool
    {
        $melds = is_array($dekomposisi['melds'] ?? null) ? $dekomposisi['melds'] : [];
        $pair = (string) ($dekomposisi['pair'] ?? '');
        $angin = ['z1', 'z2', 'z3', 'z4'];

        if (($dekomposisi['shape'] ?? 'standard') !== 'standard' || count($melds) !== 4) {
            return false;
        }

        $jumlahAnginPung = 0;

        foreach ($melds as $meld) {
            $tile = $meld['tiles'][0] ?? '';

            if (in_array($meld['type'] ?? '', ['pung', 'kong'], true) && in_array($tile, $angin, true)) {
                $jumlahAnginPung++;
            }
        }

        return $jumlahAnginPung === 3 && in_array($pair, $angin, true);
    }

    /**
     * Naga besar: tiga set Pong/Kong Naga (Merah, Hijau, Putih).
     *
     * @param  array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     */
    private function tigaNagaBesar(array $dekomposisi): bool
    {
        $melds = is_array($dekomposisi['melds'] ?? null) ? $dekomposisi['melds'] : [];

        if (($dekomposisi['shape'] ?? 'standard') !== 'standard' || count($melds) !== 4) {
            return false;
        }

        $jumlahNaga = 0;

        foreach ($melds as $meld) {
            $tile = $meld['tiles'][0] ?? '';

            if (($meld['type'] ?? '') === 'pung' && in_array($tile, ['z5', 'z6', 'z7'], true)) {
                $jumlahNaga++;
            }
        }

        return $jumlahNaga === 3;
    }

    /**
     * Naga kecil: dua set Pong/Kong Naga plus pasangan Naga.
     *
     * @param  array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     */
    private function tigaNagaKecil(array $dekomposisi): bool
    {
        $melds = is_array($dekomposisi['melds'] ?? null) ? $dekomposisi['melds'] : [];
        $pair = (string) ($dekomposisi['pair'] ?? '');

        if (($dekomposisi['shape'] ?? 'standard') !== 'standard' || count($melds) !== 4) {
            return false;
        }

        $jumlahNaga = 0;

        foreach ($melds as $meld) {
            $tile = $meld['tiles'][0] ?? '';

            if (($meld['type'] ?? '') === 'pung' && in_array($tile, ['z5', 'z6', 'z7'], true)) {
                $jumlahNaga++;
            }
        }

        return $jumlahNaga === 2 && in_array($pair, ['z5', 'z6', 'z7'], true);
    }

    /**
     * Naga Rubi / Ruby Dragon: Pong/Kong Naga Merah + 3 set Pong/Kong
     * Karakter (angka berapa pun) + pasangan Karakter, tanpa Chi.
     *
     * @param  array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     */
    private function nagaRubi(array $dekomposisi): bool
    {
        return $this->nagaWarna($dekomposisi, 'z5', 'w');
    }

    /**
     * Naga Mutiara / Pearl Dragon: Pong/Kong Naga Putih + 3 set Pong/Kong
     * Tong (angka berapa pun) + pasangan Tong, tanpa Chi.
     *
     * @param  array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     */
    private function nagaMutiara(array $dekomposisi): bool
    {
        return $this->nagaWarna($dekomposisi, 'z7', 't');
    }

    /**
     * @param  array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     * @param  array<int, string>|null  $angkaBoleh  null berarti semua angka 1-9 boleh.
     */
    private function nagaWarna(array $dekomposisi, string $naga, string $suit, ?array $angkaBoleh = null): bool
    {
        $melds = $dekomposisi['melds'] ?? [];
        $pair = (string) ($dekomposisi['pair'] ?? '');

        if (($dekomposisi['shape'] ?? 'standard') !== 'standard' || count($melds) !== 4 || $pair === '' || $pair[0] !== $suit) {
            return false;
        }

        $adaNaga = false;

        foreach ($melds as $meld) {
            if (($meld['type'] ?? '') === 'chow') {
                return false;
            }

            $tile = $meld['tiles'][0] ?? '';
            if ($tile === $naga) {
                $adaNaga = true;

                continue;
            }

            if ($tile === '' || $tile[0] !== $suit) {
                return false;
            }

            $angka = substr($tile, 1);

            if (! in_array($angka, ['1', '2', '3', '4', '5', '6', '7', '8', '9'], true)) {
                return false;
            }

            if ($angkaBoleh !== null && ! in_array($angka, $angkaBoleh, true)) {
                return false;
            }
        }

        return $adaNaga;
    }

    /**
     * Hitung faan dari satu dekomposisi 4 meld + 1 pair.
     *
     * @param  array<string, int>  $counts
     * @param  array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     * @param  array{seat_wind: string|null, round_wind: string|null, self_draw: bool, concealed: bool, three_concealed_pungs: bool, single_wait: bool, fully_exposed: bool, winning_tile: string|null, no_flowers: bool, last_tile: bool, robbing_kong: bool, kong_replacement: bool, double_kong: bool, bonus_replacement: bool, heavenly: bool, earthly: bool, blessing: bool, joker_count: int}  $opsi
     * @param  array<int, string>  $flowers
     * @return array{faan: int, details: array<int, array{label: string, faan: int, nama_faan?: string}>}
     */
    private function skorHk(array $counts, array $dekomposisi, array $opsi, array $flowers = []): array
    {
        return $this->hitungAturanDeklaratif($counts, $dekomposisi, $opsi, $flowers);
    }

    /**
     * Hitung faan dari aturan yang dikelola admin, termasuk pola, syarat,
     * nilai, label, prioritas, penggantian, per kejadian, dan limit hand.
     *
     * @param  array<string, int>  $counts
     * @param  array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     * @param  array{seat_wind: string|null, round_wind: string|null, self_draw: bool, concealed: bool, three_concealed_pungs: bool, single_wait: bool, fully_exposed: bool, winning_tile: string|null, no_flowers: bool, last_tile: bool, robbing_kong: bool, kong_replacement: bool, double_kong: bool, bonus_replacement: bool, heavenly: bool, earthly: bool, blessing: bool, joker_count: int}  $opsi
     * @param  array<int, string>  $flowers
     * @return array{faan: int, details: array<int, array{label: string, faan: int, nama_faan?: string}>}
     */
    private function hitungAturanDeklaratif(array $counts, array $dekomposisi, array $opsi, array $flowers = []): array
    {
        $detailBiasa = [];
        $detailLimit = [];

        $cocokAturan = [];
        foreach ($this->aturanFaan->daftarAturan() as $kode => $aturan) {
            if ($aturan['pola'] !== '' && ! $this->cocokPolaKartu((string) $aturan['pola'], $dekomposisi)) {
                continue;
            }
            if ($aturan['syarat'] !== []) {
                if (! $this->cocokSyaratCustom($aturan['syarat'], $counts, $dekomposisi, $opsi, $flowers)) {
                    continue;
                }
            }
            if ($aturan['pola'] === '' && $aturan['syarat'] === []) {
                continue;
            }
            $cocokAturan[$kode] = $aturan;
        }
        // Aturan yang digantikan oleh aturan lain tidak dipakai duplikat.
        // Daftar `menggantikan` milik aturan yang sudah digantikan tidak ikut
        // dipakai, supaya aturan pengganti (mis. Tujuh pasang) bisa
        // mengembalikan faan yang tadinya dicoret oleh aturan tersebut
        // (mis. Tarik sendiri dari Menang Tertutup Tarik Sendiri).
        $diganti = [];
        foreach ($this->kodePrimer(array_keys($cocokAturan)) as $kode) {
            $aturan = $this->aturanFaan->aturan((string) $kode);

            foreach ((array) ($aturan['menggantikan'] ?? []) as $kodeDiganti) {
                $diganti[(string) $kodeDiganti] = true;
            }
        }
        foreach (array_keys($cocokAturan) as $kode) {
            if (isset($diganti[$kode])) {
                unset($cocokAturan[$kode]);
            }
        }
        // Pada kategori grup yang sama, aturan pertama yang cocok yang dipakai.
        $penangKelompok = [];
        foreach ($cocokAturan as $kode => $aturan) {
            $grup = (string) ($aturan['kelompok_eksklusif'] ?? '');

            if ($grup === '') {
                continue;
            }

            if (isset($penangKelompok[$grup])) {
                unset($cocokAturan[$kode]);

                continue;
            }

            $penangKelompok[$grup] = $kode;
        }
        $detailBiasa = [];
        $detailLimit = [];
        foreach ($cocokAturan as $kode => $aturan) {
            foreach ($this->detailDariAturan((string) $kode, $dekomposisi, $opsi, $counts) as $detail) {
                if ($aturan['limit']) {
                    $detailLimit[] = $detail;

                    continue;
                }

                $detailBiasa[] = $detail;
            }
        }

        $details = array_map(fn (array $detail): array => $this->bersihDetail($detail), $detailBiasa);
        $detailLimit = array_map(fn (array $detail): array => $this->bersihDetail($detail), $detailLimit);
        // Limit hand menggantikan semua faan biasa, seperti perilaku HK klasik
        // di Tilerank: daftar faan hanya memuat pola limit dan totalnya batas faan.
        if ($detailLimit !== []) {
            return [
                'faan' => $this->aturanFaan->batasFaan(),
                'details' => $detailLimit,
            ];
        }

        return [
            'faan' => array_sum(array_column($detailBiasa, 'faan')),
            'details' => $details,
        ];
    }

    /**
     * Kondisi manual dan bunga yang berlaku untuk semua bentuk winning hand,
     * dalam bentuk berkode agar bisa dibandingkan dengan `menggantikan`.
     *
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $opsi
     * @param  array<int, string>  $flowers
     * @return array<int, array{kode: string, detail: array{label: string, faan: int, nama_faan?: string}}>
     */
    private function aturanKondisiTambahan(array $counts, array $opsi, array $flowers): array
    {
        $items = [];
        foreach ($this->aturanFaan->daftarAturan() as $kode => $aturan) {
            if ($aturan['limit'] || $aturan['pola'] !== '' || $aturan['syarat'] === []) {
                continue;
            }
            if (! $this->semuaSyaratBolehUntukBentukKhusus($aturan['syarat'])) {
                continue;
            }
            $dekomposisi = ['shape' => 'special', 'melds' => [], 'pair' => null, 'pair_melds' => []];
            if (! $this->cocokSyaratCustom($aturan['syarat'], $counts, $dekomposisi, $opsi, $flowers)) {
                continue;
            }
            foreach ($this->detailDariAturan((string) $kode, $dekomposisi, $opsi, $counts) as $detail) {
                $items[] = [
                    'kode' => (string) $kode,
                    'detail' => $this->bersihDetail($detail),
                ];
            }
        }

        return $items;
    }

    /**
     * Gabungkan detail aturan utama bentuk khusus dengan kondisi tambahan,
     * lalu buang aturan yang digantikan oleh aturan yang cocok.
     *
     * @param  array<int, array{kode: string, detail: array{label: string, faan: int, nama_faan?: string}}>  $items
     * @return array<int, array{label: string, faan: int, nama_faan?: string}>
     */
    private function detailBentukKhusus(array $items): array
    {
        $cocokKode = [];
        foreach ($items as $item) {
            $cocokKode[(string) $item['kode']] = true;
        }

        $diganti = [];
        foreach ($this->kodePrimer(array_keys($cocokKode)) as $kode) {
            $aturan = $this->aturanFaan->aturan((string) $kode);

            foreach ((array) ($aturan['menggantikan'] ?? []) as $kodeDiganti) {
                $diganti[(string) $kodeDiganti] = true;
            }
        }

        $details = [];
        foreach ($items as $item) {
            if (isset($diganti[(string) $item['kode']])) {
                continue;
            }

            $details[] = $item['detail'];
        }

        return $details;
    }

    /**
     * Kode aturan yang tidak digantikan oleh aturan lain di antara kandidat.
     *
     * Hanya aturan primer yang daftar `menggantikan`-nya dipakai, sehingga
     * aturan yang sudah dicoret tidak lagi mencoret aturan lain.
     *
     * @param  array<int, string>  $kodeCocok
     * @return array<int, string>
     */
    private function kodePrimer(array $kodeCocok): array
    {
        $cocok = [];
        foreach ($kodeCocok as $kode) {
            $cocok[(string) $kode] = true;
        }

        $digantikan = [];
        foreach (array_keys($cocok) as $kode) {
            $aturan = $this->aturanFaan->aturan((string) $kode);

            foreach ((array) ($aturan['menggantikan'] ?? []) as $kodeDiganti) {
                $kodeDiganti = (string) $kodeDiganti;

                if ($kodeDiganti !== (string) $kode && isset($cocok[$kodeDiganti])) {
                    $digantikan[$kodeDiganti] = true;
                }
            }
        }

        $primer = array_values(array_filter(
            array_keys($cocok),
            fn (string $kode): bool => ! isset($digantikan[$kode]),
        ));

        return $primer === [] ? array_keys($cocok) : $primer;
    }

    /**
     * Syarat apa pun yang hanya memakai jumlah ubin, angin/naga, menang, atau bunga
     * boleh ditumpuk pada bentuk khusus seperti tujuh pasang. Syarat berbasis set
     * (pong/chi/...) sengaja tidak, karena bentuk khusus tidak punya meld biasa.
     *
     * @param  array<int, array{grup: string, kunci: string, opsi: array<string, mixed>}>  $syarat
     */
    private function semuaSyaratBolehUntukBentukKhusus(array $syarat): bool
    {
        foreach ($syarat as $item) {
            if (! in_array((string) ($item['grup'] ?? ''), ['menang', 'bunga', 'ubin'], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Detail satu aturan dari daftar aturan aktif.
     *
     * @param  array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     * @param  array<string, mixed>  $opsi
     * @param  array<string, int>  $counts
     * @return array<int, array{label: string, faan: int, nama_faan?: string}>
     */
    private function detailDariAturan(string $kode, array $dekomposisi, array $opsi, array $counts = []): array
    {
        $aturan = $this->aturanFaan->aturan($kode);
        if ($aturan === null) {
            return [];
        }
        $label = (string) ($aturan['label_hasil'] ?? $aturan['nama'] ?? '');

        if ($this->aturanMemuatSyarat($aturan, 'setiap_joker')) {
            $jumlahJoker = max(0, (int) ($dekomposisi['jumlah_joker'] ?? $counts[MahjongCombinationService::TILE_JOKER] ?? 0));
            $detail = [];

            for ($indeks = 0; $indeks < $jumlahJoker; $indeks++) {
                $detail[] = $this->buatDetail($label, $aturan);
            }

            return $detail;
        }

        if ($this->aturanMemuatSyarat($aturan, 'empat_jadi_satu')) {
            $jumlah = $this->jumlahEmpatJadiSatu($counts, $dekomposisi);

            if ($jumlah <= 0 || $this->tigaBelasYatim($counts)) {
                return [];
            }

            return $this->detailPerJumlah($label, $aturan, $jumlah);
        }

        if ($aturan['per_kejadian']) {
            $jumlahJoker = $this->jumlahJokerPerKejadian($aturan, $opsi);
            if ($jumlahJoker !== null) {
                return $this->detailPerJoker($label, $aturan, $jumlahJoker);
            }

            $ubin = $this->ubinPerKejadian($aturan, $dekomposisi, $opsi);
            if ($ubin === []) {
                $ubin = [''];
            }
            $pakaiPlaceholder = str_contains($label, '{ubin}');
            $tile = (string) ($ubin[0] ?? '');

            return [
                $this->buatDetail($pakaiPlaceholder ? str_replace('{ubin}', self::LABEL_KARTU[$tile] ?? $tile, $label) : $label, $aturan),
            ];
        }

        return [$this->buatDetail($label, $aturan)];
    }

    /**
     * Jumlah joker bila aturan per kejadian memakai syarat joker.
     *
     * @param  array<string, mixed>  $aturan
     * @param  array<string, mixed>  $opsi
     */
    private function jumlahJokerPerKejadian(array $aturan, array $opsi): ?int
    {
        foreach ((array) ($aturan['syarat'] ?? []) as $syarat) {
            $kunci = is_array($syarat) ? (string) ($syarat['kunci'] ?? '') : '';

            if (in_array($kunci, ['ada_joker', 'jumlah_joker'], true)) {
                return max(1, (int) ($opsi['joker_count'] ?? 0));
            }
        }

        return null;
    }

    /**
     * Satu detail per joker, sehingga total faan = nilai faan × jumlah joker.
     *
     * @param  array<string, mixed>  $aturan
     * @return array<int, array{label: string, faan: int, nama_faan?: string}>
     */
    private function detailPerJoker(string $label, array $aturan, int $jumlah): array
    {
        return $this->detailPerJumlah($label, $aturan, $jumlah);
    }

    /**
     * Beberapa detail untuk aturan per kejadian, total = nilai × jumlah.
     *
     * @param  array<string, mixed>  $aturan
     * @return array<int, array{label: string, faan: int, nama_faan?: string}>
     */
    private function detailPerJumlah(string $label, array $aturan, int $jumlah): array
    {
        $detail = [];

        for ($indeks = 1; $indeks <= $jumlah; $indeks++) {
            $detail[] = $this->buatDetail($jumlah > 1 ? $label.' #'.$indeks : $label, $aturan);
        }

        return $detail;
    }

    /**
     * @param  array<string, mixed>  $aturan
     */
    private function aturanMemuatSyarat(array $aturan, string $kunci): bool
    {
        foreach (is_array($aturan['syarat'] ?? null) ? $aturan['syarat'] : [] as $syaratSatu) {
            if (! is_array($syaratSatu)) {
                continue;
            }
            if (($syaratSatu['kunci'] ?? '') === $kunci) {
                return true;
            }
            if (in_array($syaratSatu['kunci'] ?? '', ['salah_satu', 'semua'], true)) {
                $opsiSyarat = is_array($syaratSatu['opsi'] ?? null) ? $syaratSatu['opsi'] : [];
                $anak = is_array($opsiSyarat['syarat'] ?? null) ? $opsiSyarat['syarat'] : [];
                if ($this->aturanMemuatSyarat(['syarat' => $anak], $kunci)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $aturan
     * @return array{label: string, faan: int, nama_faan?: string}
     */
    private function buatDetail(string $label, array $aturan): array
    {
        $detail = [
            'label' => $label,
            'faan' => (int) ($aturan['faan'] ?? 0),
        ];
        if ($aturan['definisi']) {
            $detail['nama_faan'] = (string) ($aturan['nama'] ?? '');
        }

        return $detail;
    }

    /**
     * @param  array<string, mixed>  $detail
     * @return array{label: string, faan: int, nama_faan?: string}
     */
    private function bersihDetail(array $detail): array
    {
        $hasil = [
            'label' => (string) ($detail['label'] ?? ''),
            'faan' => (int) ($detail['faan'] ?? 0),
        ];
        if (($detail['nama_faan'] ?? null) !== null) {
            $hasil['nama_faan'] = (string) $detail['nama_faan'];
        }

        return $hasil;
    }

    /**
     * @param  array<string, mixed>  $aturan
     * @param  array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     * @param  array<string, mixed>  $opsi
     * @return array<int, string>
     */
    private function ubinPerKejadian(array $aturan, array $dekomposisi, array $opsi): array
    {
        $melds = is_array($dekomposisi['melds'] ?? null) ? $dekomposisi['melds'] : [];
        $tileHasil = [];
        foreach ($aturan['syarat'] as $syarat) {
            $kunci = (string) ($syarat['kunci'] ?? '');
            if ($kunci === 'ada_kong') {
                foreach ($melds as $meld) {
                    if (($meld['type'] ?? '') === 'kong') {
                        $tileHasil[] = (string) ($meld['tiles'][0] ?? '');
                    }
                }

                continue;
            }
            if ($kunci !== 'pung_dari' && $kunci !== 'jenis_set') {
                continue;
            }
            $opsiSyarat = is_array($syarat['opsi'] ?? null) ? $syarat['opsi'] : [];
            $set = (string) ($opsiSyarat['set'] ?? 'pung');
            $grup = (string) ($opsiSyarat['of'] ?? 'any');
            $concealedHanya = (bool) ($opsiSyarat['concealed'] ?? false);
            foreach ($melds as $meld) {
                $jenisCocok = $set === 'pung'
                    ? in_array($meld['type'], ['pung', 'kong'], true)
                    : $meld['type'] === $set;
                if (! $jenisCocok) {
                    continue;
                }
                if ($concealedHanya && ! $this->meldTertutup($meld, $opsi)) {
                    continue;
                }
                if (! $this->kelompokSetCocok($meld, $grup, $opsi)) {
                    continue;
                }
                $tileHasil[] = (string) ($meld['tiles'][0] ?? '');
            }
        }

        return array_values(array_unique(array_filter($tileHasil)));
    }

    /**
     * @param  array<int, string>  $flowers
     * @return array<int, string>
     */
    private function bungaSendiri(?string $seatWind, array $flowers): array
    {
        if ($seatWind === null) {
            return [];
        }

        return array_values(array_intersect(self::BUNGA_KURSI[$seatWind] ?? [], $flowers));
    }

    /**
     * @param  array<int, string>  $flowers
     * @return array{bunga: array<int, string>, musim: array<int, string>}
     */
    private function kategoriBungaSendiri(?string $seatWind, array $flowers): array
    {
        $sendiri = $this->bungaSendiri($seatWind, $flowers);

        return [
            'bunga' => array_values(array_filter(
                $sendiri,
                fn (string $tile): bool => in_array($tile, ['f5', 'f6', 'f7', 'f8'], true),
            )),
            'musim' => array_values(array_filter(
                $sendiri,
                fn (string $tile): bool => in_array($tile, ['f1', 'f2', 'f3', 'f4'], true),
            )),
        ];
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function tigaBelasYatim(array $counts): bool
    {
        $wajib = ['w1', 'w9', 't1', 't9', 'b1', 'b9', 'z1', 'z2', 'z3', 'z4', 'z5', 'z6', 'z7'];

        if (count($counts) !== 13 || array_sum($counts) !== 14) {
            return false;
        }

        foreach ($wajib as $tile) {
            if (($counts[$tile] ?? 0) < 1) {
                return false;
            }
        }

        return max($counts) === 2;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function sembilanGerbang(array $counts): bool
    {
        $suit = null;

        foreach (array_keys($counts) as $tile) {
            if ($tile[0] === 'z') {
                return false;
            }

            $suit ??= $tile[0];

            if ($tile[0] !== $suit) {
                return false;
            }
        }

        if ($suit === null || array_sum($counts) !== 14) {
            return false;
        }

        for ($angka = 1; $angka <= 9; $angka++) {
            if (($counts[$suit.$angka] ?? 0) < 1) {
                return false;
            }
        }

        return ($counts[$suit.'1'] ?? 0) >= 3 && ($counts[$suit.'9'] ?? 0) >= 3;
    }

    /**
     * Naga Giok / Jade Dragon: Pong atau Kong Naga Hijau (z6), tiga set sisanya
     * Pong atau Kong Bambu (b1-b9), pasangan Bambu, tanpa Chi. Tidak ada honor
     * lain. Bentuk ini menggantikan Satu warna dan Satu warna campur.
     *
     * @param  array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     */
    private function nagaGiok(array $dekomposisi): bool
    {
        $melds = $dekomposisi['melds'];
        $pair = $dekomposisi['pair'];

        if (count($melds) !== 4 || $pair === '' || $pair[0] !== 'b') {
            return false;
        }

        $nagaHijau = false;

        foreach ($melds as $meld) {
            if ($meld['type'] === 'chow') {
                return false;
            }

            $tile = $meld['tiles'][0];

            if ($tile === 'z6') {
                $nagaHijau = true;

                continue;
            }

            if ($tile[0] !== 'b') {
                return false;
            }
        }

        return $nagaHijau;
    }

    /**
     * Pong 1 & 9 (Min-Max Pong 么九刻): ada Pong/Kong angka 1 dan Pong/Kong
     * angka 9 dari jenis angka yang sama. Tidak mematikan faan lain.
     *
     * @param  array{melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     */
    private function pong1Dan9(array $dekomposisi): bool
    {
        $pong1 = [];
        $pong9 = [];

        foreach ($dekomposisi['melds'] as $meld) {
            if ($meld['type'] === 'chow') {
                continue;
            }

            $tile = $meld['tiles'][0];
            $suit = $tile[0];
            $angka = substr($tile, 1);

            if (! in_array($suit, ['w', 't', 'b'], true)) {
                continue;
            }

            if ($angka === '1') {
                $pong1[$suit] = true;
            }

            if ($angka === '9') {
                $pong9[$suit] = true;
            }
        }

        foreach ($pong1 as $suit => $_) {
            if (isset($pong9[$suit])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Pasangan 2/5/8 hanya sah dari salah satu suit angka, bukan angin/naga.
     */
    private function adalahPasangan258(string $pair): bool
    {
        return preg_match('/^[wtb][258]$/', $pair) === 1;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function semuaHonor(array $counts): bool
    {
        foreach (array_keys($counts) as $tile) {
            if ($tile[0] !== 'z') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function semuaTerminal(array $counts): bool
    {
        foreach (array_keys($counts) as $tile) {
            if ($tile[0] === 'z' || ! in_array($tile[1], ['1', '9'], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Satu suit angka tanpa honor.
     *
     * @param  array<string, int>  $counts
     */
    private function satuSuit(array $counts): ?string
    {
        $suit = null;

        foreach (array_keys($counts) as $tile) {
            if ($tile[0] === 'z') {
                return null;
            }

            $suit ??= $tile[0];

            if ($tile[0] !== $suit) {
                return null;
            }
        }

        return $suit;
    }

    /**
     * Satu suit angka dicampur honor.
     *
     * @param  array<string, int>  $counts
     */
    private function satuSuitDenganHonor(array $counts): ?string
    {
        $suit = null;
        $adaHonor = false;

        foreach (array_keys($counts) as $tile) {
            if ($tile[0] === 'z') {
                $adaHonor = true;

                continue;
            }

            $suit ??= $tile[0];

            if ($tile[0] !== $suit) {
                return null;
            }
        }

        return $suit !== null && $adaHonor ? $suit : null;
    }

    /**
     * Setiap meld dan pair mengandung terminal (1/9) atau honor.
     *
     * @param  array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}  $dekomposisi
     */
    private function setiapGrupAdaTerminal(array $dekomposisi): bool
    {
        foreach ($dekomposisi['melds'] as $meld) {
            if (! $this->adaTerminalAtauHonor($meld['tiles'])) {
                return false;
            }
        }

        return $this->adaTerminalAtauHonor([$dekomposisi['pair']]);
    }

    /**
     * @param  array<int, string>  $tiles
     */
    private function adaTerminalAtauHonor(array $tiles): bool
    {
        foreach ($tiles as $tile) {
            if ($tile[0] === 'z' || in_array($tile[1], ['1', '9'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, int>  $counts
     * @return array<int, array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}>
     */
    private function uraikanSemua(array $counts): array
    {
        $hasil = [];

        foreach ($counts as $tile => $count) {
            if ($count < 2) {
                continue;
            }

            $sisa = $counts;
            $this->kurangi($sisa, $tile, 2);
            $melds = [];
            $this->cariMeldSemua($sisa, $melds, $hasil, $tile);
        }

        return $hasil;
    }

    /**
     * @param  array<string, int>  $counts
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $melds
     * @param  array<int, array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}>  $hasil
     */
    private function cariMeldSemua(array $counts, array &$melds, array &$hasil, string $pair): void
    {
        if ($counts === []) {
            if (count($melds) === 4) {
                $hasil[] = ['pair' => $pair, 'melds' => $melds];
            }

            return;
        }

        if (count($melds) >= 4) {
            return;
        }

        $tile = $this->tileTerendah($counts);

        if (($counts[$tile] ?? 0) >= 4) {
            $sisa = $counts;
            $this->kurangi($sisa, $tile, 4);
            $melds[] = ['type' => 'kong', 'tiles' => [$tile, $tile, $tile, $tile]];
            $this->cariMeldSemua($sisa, $melds, $hasil, $pair);
            array_pop($melds);
        }

        if (($counts[$tile] ?? 0) >= 3) {
            $sisa = $counts;
            $this->kurangi($sisa, $tile, 3);
            $melds[] = ['type' => 'pung', 'tiles' => [$tile, $tile, $tile]];
            $this->cariMeldSemua($sisa, $melds, $hasil, $pair);
            array_pop($melds);
        }

        $berikut = $this->tileBerikut($tile, 1);
        $berikutDua = $this->tileBerikut($tile, 2);

        if ($berikut !== null && $berikutDua !== null
            && ($counts[$berikut] ?? 0) > 0
            && ($counts[$berikutDua] ?? 0) > 0) {
            $sisa = $counts;
            $this->kurangi($sisa, $tile, 1);
            $this->kurangi($sisa, $berikut, 1);
            $this->kurangi($sisa, $berikutDua, 1);
            $melds[] = ['type' => 'chow', 'tiles' => [$tile, $berikut, $berikutDua]];
            $this->cariMeldSemua($sisa, $melds, $hasil, $pair);
            array_pop($melds);
        }
    }

    /**
     * @param  array<int, string>  $tiles
     * @return array{type: string, label: string, tiles: array<int, string>}
     */
    private function kombinasiKhusus(string $label, array $tiles): array
    {
        return ['type' => 'special', 'label' => $label, 'tiles' => $tiles];
    }

    /**
     * @return array<int, array{code: string, label: string}>
     */
    public function daftarKartu(): array
    {
        return array_map(
            fn (string $tile): array => ['code' => $tile, 'label' => self::LABEL_KARTU[$tile]],
            self::URUTAN,
        );
    }

    /**
     * @param  array<int, mixed>  $tiles
     * @return array<int, string>
     */
    public function normalisasi(array $tiles): array
    {
        $hasil = [];

        foreach ($tiles as $tile) {
            $kode = $this->normalisasiKode((string) $tile);

            if ($kode !== null) {
                $hasil[] = $kode;
            }
        }

        usort($hasil, fn (string $a, string $b): int => self::RANK[$a] <=> self::RANK[$b]);

        return $hasil;
    }

    /**
     * Pastikan nilai yang ditulis admin benar-benar kode ubin yang dikenal mesin.
     */
    public static function validasiKodeUbin(string $tile): ?string
    {
        $tile = Str::lower(trim($tile));

        if (isset(self::RANK[$tile])) {
            return $tile;
        }

        $tile = str_replace(['_', '-', ' '], '', $tile);

        return isset(self::RANK[$tile]) ? $tile : null;
    }

    /**
     * Ubah label deteksi AI menjadi kode kartu internal.
     */
    public function normalisasiKode(string $tile): ?string
    {
        $tile = Str::lower(trim($tile));

        if (in_array(str_replace(['_', '-', ' '], '', $tile), ['j', 'jk', 'joker', '百搭', 'letterj', 'printedj', 'printedjoker', 'jokertile'], true)) {
            return 'j';
        }

        $kodeLangsung = self::validasiKodeUbin($tile);

        if ($kodeLangsung !== null) {
            return $kodeLangsung;
        }

        $tile = str_replace(['_', '-', ' '], '', $tile);

        $alias = [
            'east' => 'z1', 'south' => 'z2', 'west' => 'z3', 'north' => 'z4',
            'red' => 'z5', 'green' => 'z6', 'white' => 'z7',
            'eastwind' => 'z1', 'southwind' => 'z2', 'westwind' => 'z3', 'northwind' => 'z4',
            'reddragon' => 'z5', 'greendragon' => 'z6', 'whitedragon' => 'z7',
            'timur' => 'z1', 'selatan' => 'z2', 'barat' => 'z3', 'utara' => 'z4',
            'merah' => 'z5', 'hijau' => 'z6', 'putih' => 'z7',
            'angintimur' => 'z1', 'anginselatan' => 'z2', 'anginbarat' => 'z3', 'anginutara' => 'z4',
            'nagamerah' => 'z5', 'nagahijau' => 'z6', 'nagaputih' => 'z7',
            'spring' => 'f1', 'summer' => 'f2', 'autumn' => 'f3', 'winter' => 'f4',
            'plum' => 'f5', 'orchid' => 'f6', 'chrysanthemum' => 'f7', 'bambooflower' => 'f8',
            'musimsemi' => 'f1', 'musimpanas' => 'f2', 'musimgugur' => 'f3', 'musimdingin' => 'f4',
            'bungaplum' => 'f5', 'bungaanggrek' => 'f6', 'bungakrisan' => 'f7', 'bungabambu' => 'f8',
            'flower1' => 'f5', 'flower2' => 'f6', 'flower3' => 'f7', 'flower4' => 'f8',
            'season1' => 'f1', 'season2' => 'f2', 'season3' => 'f3', 'season4' => 'f4',
        ];

        if (isset($alias[$tile])) {
            return $alias[$tile];
        }

        // Format label umum dari dataset: 1m/1p/1s, man/pin/sou, 1wan, 1tong, 1bambu.
        if (preg_match('/^([1-9])(?:m|man|wan|char|character|c)$/', $tile, $matches)) {
            return 'w'.$matches[1];
        }

        if (preg_match('/^([1-9])(?:p|pin|dot|dots|circle|tong|t)$/', $tile, $matches)) {
            return 't'.$matches[1];
        }

        if (preg_match('/^([1-9])(?:s|sou|bam|bambu|bamboo|b)$/', $tile, $matches)) {
            return 'b'.$matches[1];
        }

        if (preg_match('/^(?:wan|w|man)([1-9])$/', $tile, $matches)) {
            return 'w'.$matches[1];
        }

        if (preg_match('/^(?:tong|t|pin|dot)([1-9])$/', $tile, $matches)) {
            return 't'.$matches[1];
        }

        if (preg_match('/^(?:bambu|bamboo|b|sou|s)([1-9])$/', $tile, $matches)) {
            return 'b'.$matches[1];
        }

        return null;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function tujuhPasang(array $counts, int $jumlahKartu): bool
    {
        if ($jumlahKartu !== 14 || count($counts) !== 7) {
            return false;
        }

        foreach ($counts as $count) {
            if ($count !== 2) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, int>  $counts
     * @return array{pair: string, melds: array<int, array{type: string, tiles: array<int, string>}>}|null
     */
    private function uraikan(array $counts): ?array
    {
        foreach ($counts as $tile => $count) {
            if ($count < 2) {
                continue;
            }

            $sisa = $counts;
            $this->kurangi($sisa, $tile, 2);
            $melds = [];

            if ($this->cariMeld($sisa, $melds) && count($melds) === 4) {
                return ['pair' => $tile, 'melds' => $melds];
            }
        }

        return null;
    }

    /**
     * @param  array<string, int>  $counts
     * @param  array<int, array{type: string, tiles: array<int, string>}>  $melds
     */
    private function cariMeld(array $counts, array &$melds): bool
    {
        if ($counts === []) {
            return true;
        }

        $tile = $this->tileTerendah($counts);

        if (($counts[$tile] ?? 0) >= 4) {
            $sisa = $counts;
            $this->kurangi($sisa, $tile, 4);
            $melds[] = ['type' => 'kong', 'tiles' => [$tile, $tile, $tile, $tile]];

            if ($this->cariMeld($sisa, $melds)) {
                return true;
            }

            array_pop($melds);
        }

        if (($counts[$tile] ?? 0) >= 3) {
            $sisa = $counts;
            $this->kurangi($sisa, $tile, 3);
            $melds[] = ['type' => 'pung', 'tiles' => [$tile, $tile, $tile]];

            if ($this->cariMeld($sisa, $melds)) {
                return true;
            }

            array_pop($melds);
        }

        $berikut = $this->tileBerikut($tile, 1);
        $berikutDua = $this->tileBerikut($tile, 2);

        if ($berikut !== null && $berikutDua !== null
            && ($counts[$berikut] ?? 0) > 0
            && ($counts[$berikutDua] ?? 0) > 0) {
            $sisa = $counts;
            $this->kurangi($sisa, $tile, 1);
            $this->kurangi($sisa, $berikut, 1);
            $this->kurangi($sisa, $berikutDua, 1);
            $melds[] = ['type' => 'chow', 'tiles' => [$tile, $berikut, $berikutDua]];

            if ($this->cariMeld($sisa, $melds)) {
                return true;
            }

            array_pop($melds);
        }

        return false;
    }

    /**
     * Deteksi kombinasi secara greedy untuk susunan yang belum winning.
     *
     * @param  array<string, int>  $counts
     * @return array{0: array<int, array{type: string, label: string, tiles: array<int, string>}>, 1: array<int, string>}
     */
    private function deteksiKombinasi(array $counts): array
    {
        $sisa = $counts;
        $combinations = [];

        foreach ($this->urutanKartu($sisa) as $tile) {
            while (($sisa[$tile] ?? 0) >= 4) {
                $this->kurangi($sisa, $tile, 4);
                $combinations[] = $this->kombinasi('kong', [$tile, $tile, $tile, $tile]);
            }
        }

        foreach ($this->urutanKartu($sisa) as $tile) {
            while (($sisa[$tile] ?? 0) >= 3) {
                $this->kurangi($sisa, $tile, 3);
                $combinations[] = $this->kombinasi('pung', [$tile, $tile, $tile]);
            }
        }

        foreach ($this->urutanKartu($sisa) as $tile) {
            while (($sisa[$tile] ?? 0) > 0) {
                $berikut = $this->tileBerikut($tile, 1);
                $berikutDua = $this->tileBerikut($tile, 2);

                if ($berikut === null || $berikutDua === null
                    || ($sisa[$berikut] ?? 0) <= 0
                    || ($sisa[$berikutDua] ?? 0) <= 0) {
                    break;
                }

                $this->kurangi($sisa, $tile, 1);
                $this->kurangi($sisa, $berikut, 1);
                $this->kurangi($sisa, $berikutDua, 1);
                $combinations[] = $this->kombinasi('chow', [$tile, $berikut, $berikutDua]);
            }
        }

        foreach ($this->urutanKartu($sisa) as $tile) {
            while (($sisa[$tile] ?? 0) >= 2) {
                $this->kurangi($sisa, $tile, 2);
                $combinations[] = $this->kombinasi('pair', [$tile, $tile]);
            }
        }

        $unmatched = [];

        foreach ($this->urutanKartu($sisa) as $tile) {
            for ($i = 0; $i < ($sisa[$tile] ?? 0); $i++) {
                $unmatched[] = $tile;
            }
        }

        return [$combinations, $unmatched];
    }

    private function belumMemenuhiMinimal(int $nilai, string $mode = self::MODE_HK): bool
    {
        return $nilai < $this->nilaiMinimal($mode);
    }

    private function pesanMinimalNilai(int $nilai, string $mode = self::MODE_HK): string
    {
        $satuan = $this->satuanNilai($mode);

        return 'Belum bisa menang: total '.$nilai.' '.$satuan.', minimal '.$this->nilaiMinimal($mode).' '.$satuan.'.';
    }

    /**
     * Ambang batas bawah nilai akhir. HK memakai faan, PB ORAMA memakai point.
     */
    private function nilaiMinimal(string $mode): int
    {
        return $mode === self::MODE_PB_ORAMA
            ? $this->aturanFaan->minimalPoint()
            : $this->aturanFaan->minimalFaan();
    }

    /**
     * Batas atas nilai akhir. Null berarti tanpa batas maksimal (PB ORAMA).
     */
    private function nilaiMaksimal(string $mode): ?int
    {
        return $mode === self::MODE_PB_ORAMA
            ? $this->aturanFaan->maksimalPoint()
            : $this->aturanFaan->batasFaan();
    }

    private function batasiNilai(int $nilai, string $mode): int
    {
        $maksimal = $this->nilaiMaksimal($mode);

        return $maksimal === null ? $nilai : min($maksimal, $nilai);
    }

    private function labelMode(string $mode): string
    {
        return match ($mode) {
            self::MODE_PB_ORAMA => 'PB ORAMA',
            self::MODE_MCR => 'MCR',
            default => 'HK klasik',
        };
    }

    private function satuanNilai(string $mode): string
    {
        return $mode === self::MODE_PB_ORAMA ? 'point' : 'faan';
    }

    /**
     * @param  array<int, string>  $tiles
     * @param  array<int, array{type: string, label: string, tiles: array<int, string>}>  $combinations
     * @param  array<int, string>  $unmatched
     * @param  array<int, array{label: string, faan: int, nama_faan?: string}>  $faanDetails
     * @return array{
     *     tiles: array<int, string>,
     *     flowers: array<int, string>,
     *     is_winning_hand: bool,
     *     points: int,
     *     combinations: array<int, array{type: string, label: string, tiles: array<int, string>}>,
     *     unmatched: array<int, string>,
     *     message: string,
     *     scoring_mode: string,
     *     faan: int|null,
     *     faan_details: array<int, array{label: string, faan: int, nama_faan?: string}>
     * }
     */
    private function hasil(
        array $tiles,
        bool $winning,
        array $combinations,
        array $unmatched,
        string $message,
        string $mode = self::MODE_CHICKEN,
        ?int $faan = null,
        array $faanDetails = [],
        int $bonusChicken = 0,
    ): array {
        $points = 0;
        $faanDibatasi = 0;

        if ($winning) {
            $faanDibatasi = $this->batasiNilai((int) $faan, $mode);

            $points = match ($mode) {
                self::MODE_HK => $this->aturanFaan->poinFaan($faanDibatasi),
                self::MODE_MCR => $faanDibatasi,
                self::MODE_PB_ORAMA => $faanDibatasi,
                default => $this->poinChicken($combinations) + $bonusChicken,
            };
        }

        // Batas maksimal hanya bermakna untuk HK (batas_faan) dan PB ORAMA
        // (maksimal_point). MCR tanpa batas, sedangkan Chicken memakai batas_faan 0.
        $nilaiMaksimal = in_array($mode, [self::MODE_HK, self::MODE_PB_ORAMA], true)
            ? $this->nilaiMaksimal($mode)
            : null;
        if ($nilaiMaksimal !== null && $nilaiMaksimal <= 0) {
            $nilaiMaksimal = null;
        }

        $nilaiAkhir = $mode === self::MODE_PB_ORAMA ? $points : $faanDibatasi;
        $maksimalTercapai = $winning
            && $nilaiMaksimal !== null
            && $nilaiAkhir >= $nilaiMaksimal;

        return [
            'tiles' => $tiles,
            'flowers' => [],
            'is_winning_hand' => $winning,
            'points' => $points,
            'combinations' => $combinations,
            'unmatched' => $unmatched,
            'message' => $message,
            'scoring_mode' => $mode,
            'faan' => $faan ?? (int) array_sum(array_column($faanDetails, 'faan')),
            'faan_details' => $faanDetails,
            'nilai_maksimal' => $nilaiMaksimal,
            'maksimal_tercapai' => $maksimalTercapai,
        ];
    }

    /**
     * Point chicken hand dijumlahkan per meld. Pair dan kombinasi bunga
     * ditambahkan terpisah lewat bonus. Bunga kursi tidak termasuk di sini.
     *
     * @param  array<int, array{type: string, label: string, tiles: array<int, string>}>  $combinations
     */
    private function poinChicken(array $combinations): int
    {
        return array_sum(array_map(
            fn (array $combination): int => match ($combination['type']) {
                'chow' => $this->aturanFaan->faan(AturanFaanService::KUNCI_CHOW),
                'pung' => $this->aturanFaan->faan(AturanFaanService::KUNCI_PUNG),
                'kong' => $this->aturanFaan->faan(AturanFaanService::KUNCI_KONG),
                default => 0,
            },
            $combinations,
        ));
    }

    /**
     * @param  array<int, string>  $tiles
     * @return array{type: string, label: string, tiles: array<int, string>}
     */
    private function kombinasi(string $tipe, array $tiles): array
    {
        $labelTipe = match ($tipe) {
            'chow' => 'Chow',
            'pung' => 'Pung',
            'kong' => 'Kong',
            default => 'Pair',
        };

        $labelKartu = array_map(fn (string $tile): string => self::LABEL_KARTU[$tile], $tiles);

        $label = $tipe === 'chow'
            ? $labelTipe.' '.implode('-', array_map(
                fn (string $tile): string => substr($tile, 1),
                $tiles,
            )).' '.$this->namaSuit($tiles[0])
            : $labelTipe.' '.self::LABEL_KARTU[$tiles[0]];

        return ['type' => $tipe, 'label' => $label, 'tiles' => $tiles];
    }

    private function namaSuit(string $tile): string
    {
        return match ($tile[0]) {
            'w' => 'Wan',
            't' => 'Tong',
            'b' => 'Bambu',
            default => '',
        };
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function kurangi(array &$counts, string $tile, int $jumlah): void
    {
        $counts[$tile] = ($counts[$tile] ?? 0) - $jumlah;

        if ($counts[$tile] <= 0) {
            unset($counts[$tile]);
        }
    }

    private function tileBerikut(string $tile, int $langkah): ?string
    {
        if (! preg_match('/^([wtb])([1-9])$/', $tile, $matches)) {
            return null;
        }

        $angka = (int) $matches[2] + $langkah;

        return $angka <= 9 ? $matches[1].$angka : null;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function tileTerendah(array $counts): string
    {
        $tiles = array_keys($counts);
        usort($tiles, fn (string $a, string $b): int => self::RANK[$a] <=> self::RANK[$b]);

        return $tiles[0];
    }

    /**
     * @param  array<string, int>  $counts
     * @return array<int, string>
     */
    private function urutanKartu(array $counts): array
    {
        $tiles = array_keys($counts);
        usort($tiles, fn (string $a, string $b): int => self::RANK[$a] <=> self::RANK[$b]);

        return $tiles;
    }
}
