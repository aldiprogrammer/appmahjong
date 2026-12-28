<?php

namespace App\Services;

use App\Models\Aturandasarfaan;
use App\Models\Aturanmahjong;
use App\Models\Aturanpembayaran;
use App\Models\Faanhand;
use Illuminate\Support\Str;

/**
 * Aturan Poin 108 PB ORAMA (Versi Kejuaraan 2026), 35 kombinasi.
 *
 * Joker adalah kartu di susunan tangan dan dapat menggantikan kartu apa
 * pun. Pembacaan terbaik dipilih dengan poin tertinggi; tie-break memakai
 * jumlah joker lebih sedikit. Nilai kombinasi bisa diubah admin di Faan Hand.
 */
class PbOrmaScoringService
{
    public const MODE = 'pb_orama';

    /** @var array<int, string> */
    private const TILES = [
        '1m', '2m', '3m', '4m', '5m', '6m', '7m', '8m', '9m',
        '1p', '2p', '3p', '4p', '5p', '6p', '7p', '8p', '9p',
        '1s', '2s', '3s', '4s', '5s', '6s', '7s', '8s', '9s',
        'we', 'ws', 'ww', 'wn', 'dr', 'dg', 'dw',
    ];

    /** @var array<int, string> */
    private const FLOWERS = ['fl1', 'fl2', 'fl3', 'fl4', 'se1', 'se2', 'se3', 'se4'];

    /** @var array<int, int> */
    private const ORPHAN_INDICES = [0, 8, 9, 17, 18, 26, 27, 28, 29, 30, 31, 32, 33];

    /** @var array<string, array{nama: string, inggris: string, faan: int}> */
    private const COMBOS = [
        'all-chows' => ['nama' => '4 Deret Urut', 'inggris' => 'All Sequences', 'faan' => 2],
        'all-pungs' => ['nama' => '4 Trio', 'inggris' => 'All Triplets', 'faan' => 3],
        'mixed-one-suit' => ['nama' => 'Setengah Seragam', 'inggris' => 'Mixed Flush', 'faan' => 3],
        'pure-straight' => ['nama' => 'Urutan Lengkap', 'inggris' => 'Pure Sequence', 'faan' => 3],
        'mixed-terminals' => ['nama' => 'Campuran Terminal', 'inggris' => 'Mixed Terminals', 'faan' => 3],
        'small-three-dragons' => ['nama' => 'Tiga Surat Kecil', 'inggris' => 'Small 3 Dragons', 'faan' => 3],
        'seven-pairs' => ['nama' => 'Tujuh Pasangan', 'inggris' => 'Seven Pairs', 'faan' => 20],
        'pure-one-suit' => ['nama' => 'Seragam Lengkap', 'inggris' => 'All Flush', 'faan' => 15],
        'big-three-dragons' => ['nama' => 'Tiga Surat Besar', 'inggris' => 'Big 3 Dragons', 'faan' => 30],
        'all-honours' => ['nama' => 'Semua Angin/Surat', 'inggris' => 'All Honors', 'faan' => 30],
        'all-terminals' => ['nama' => 'Semua Terminal', 'inggris' => 'All Terminals', 'faan' => 30],
        'small-four-winds' => ['nama' => 'Empat Angin Kecil', 'inggris' => 'Small 4 Winds', 'faan' => 35],
        'big-four-winds' => ['nama' => 'Empat Angin Besar', 'inggris' => 'Big 4 Winds', 'faan' => 40],
        'thirteen-orphans' => ['nama' => '13 Pusaka', 'inggris' => '13 Orphans', 'faan' => 40],
        'nine-gates' => ['nama' => '9 Pintu', 'inggris' => '9 Gates', 'faan' => 40],
        'all-kongs' => ['nama' => 'Semua Kuartet', 'inggris' => 'All Quads', 'faan' => 50],
        'self-drawn' => ['nama' => 'Menang Sendiri', 'inggris' => 'Self Drawn / Zi-Mo', 'faan' => 1],
        'concealed-hand' => ['nama' => 'Tangan Tertutup', 'inggris' => 'Closed Hand', 'faan' => 1],
        'j2-fully-concealed' => ['nama' => 'Menang dari Dinding Seluruhnya', 'inggris' => 'Pure Win from Wall', 'faan' => 3],
        'dragon-pung-red' => ['nama' => 'Trio/Kuartet Surat Merah', 'inggris' => 'Red Dragon Triplet/Quad', 'faan' => 2],
        'dragon-pung-green' => ['nama' => 'Trio/Kuartet Surat Hijau', 'inggris' => 'Green Dragon Triplet/Quad', 'faan' => 1],
        'dragon-pung-white' => ['nama' => 'Trio/Kuartet Surat Putih', 'inggris' => 'White Dragon Triplet/Quad', 'faan' => 1],
        'prevailing-wind-pung' => ['nama' => 'Trio/Kuartet Angin Meja', 'inggris' => 'Table Wind Triplet/Quad', 'faan' => 1],
        'seat-wind-pung' => ['nama' => 'Trio/Kuartet Angin Duduk', 'inggris' => 'Seat Wind Triplet/Quad', 'faan' => 1],
        'j2-pair-2-8' => ['nama' => 'Pasangan Angka 2 atau 8', 'inggris' => 'Pair of 2 or 8', 'faan' => 1],
        'j2-joker' => ['nama' => 'Setiap Joker', 'inggris' => 'Each Joker', 'faan' => 1],
        'j2-no-joker' => ['nama' => 'Tanpa Joker', 'inggris' => 'No Joker', 'faan' => 2],
        'j2-joker-pair' => ['nama' => 'Pasangan Joker', 'inggris' => '2 Jokers as a Pair', 'faan' => 10],
        'j2-joker-pung' => ['nama' => 'Trio Joker', 'inggris' => '3 Jokers as a Triplet', 'faan' => 20],
        'j2-joker-instant' => ['nama' => '4 Joker', 'inggris' => '4 Jokers', 'faan' => 10],
        'red-bonus' => ['nama' => 'Bunga Merah', 'inggris' => 'Red Flower', 'faan' => 1],
        'own-bonus' => ['nama' => 'Bunga Nomor Sesuai Tempat Duduk', 'inggris' => 'Flower of Own Seat', 'faan' => 1],
        'j2-black-set' => ['nama' => '4 Bunga Hitam', 'inggris' => '4 Black Flowers', 'faan' => 3],
        'j2-red-set' => ['nama' => '4 Bunga Merah', 'inggris' => '4 Red Flowers', 'faan' => 7],
        'j2-all-bonus' => ['nama' => '8 Bunga Lengkap', 'inggris' => 'All 8 Flowers', 'faan' => 10],
        'j2-no-bonus-no-honours' => ['nama' => 'Tanpa Bunga, Tanpa Surat, Tanpa Angin', 'inggris' => 'No Flowers, No Dragons, No Winds', 'faan' => 2],
    ];

    /** @var array<string, array<int, string>> */
    private const EXCLUDES = [
        'seven-pairs' => ['j2-no-joker', 'j2-pair-2-8'],
        'big-three-dragons' => ['dragon-pung-red', 'dragon-pung-green', 'dragon-pung-white'],
        'all-honours' => ['all-pungs', 'dragon-pung-red', 'dragon-pung-green', 'dragon-pung-white', 'prevailing-wind-pung', 'seat-wind-pung'],
        'small-four-winds' => ['prevailing-wind-pung', 'seat-wind-pung'],
        'big-four-winds' => ['all-pungs', 'prevailing-wind-pung', 'seat-wind-pung'],
        'nine-gates' => ['pure-one-suit'],
        'thirteen-orphans' => ['mixed-terminals'],
        'all-kongs' => ['all-pungs'],
        'j2-fully-concealed' => ['concealed-hand', 'self-drawn'],
        'j2-joker-pair' => ['j2-pair-2-8', 'j2-joker'],
        'j2-joker-instant' => ['j2-joker'],
    ];

    /** @var array<string, array{with: int, without: int}> */
    private const JOKER_VALUES = [
        'seven-pairs' => ['with' => 10, 'without' => 20],
        'pure-one-suit' => ['with' => 15, 'without' => 25],
        'big-three-dragons' => ['with' => 20, 'without' => 30],
        'all-honours' => ['with' => 20, 'without' => 30],
        'all-terminals' => ['with' => 20, 'without' => 30],
        'small-four-winds' => ['with' => 25, 'without' => 35],
        'big-four-winds' => ['with' => 30, 'without' => 40],
        'thirteen-orphans' => ['with' => 30, 'without' => 40],
        'nine-gates' => ['with' => 30, 'without' => 40],
        'all-kongs' => ['with' => 40, 'without' => 50],
    ];

    /** @var array<string, array<string, mixed>> */
    private array $sumberFaan = [];

    private int $minimalPoin = 5;

    private ?int $maksimalPoin = null;

    /** @param  array<int, mixed>  $tiles @param  array<string, mixed>  $opsi @return array<string, mixed> */
    public function analisa(array $tiles, array $opsi = []): array
    {
        $jokers = 0;
        $bonus = [];
        $normalTiles = [];

        // Tilerank ORAMA: pilih jenis ubin penanda per hand; kartu yang cocok
        // otomatis dianggap JOKER. Kartu JOKER printed tetap selalu dihitung.
        $tiles = array_values(array_map(strval(...), $tiles));
        $tilesAsli = array_map(
            fn (string $tile): string => $this->aliasUbin($tile) === 'jk' ? 'j' : $tile,
            $tiles,
        );
        $kind = (string) ($opsi['joker_kind'] ?? $opsi['joker_type'] ?? 'none');
        $tiles = $this->tandaiJokerUntukKind($tiles, $kind);

        foreach ($tiles as $tile) {
            $kode = $this->aliasUbin((string) $tile);

            if ($kode === 'jk') {
                $jokers++;

                continue;
            }

            if (in_array($kode, self::FLOWERS, true)) {
                $bonus[] = $kode;

                continue;
            }

            $normal = $this->kodeUbinOrma($kode);

            if ($normal !== null) {
                $normalTiles[] = $normal;
            }
        }

        return $this->nilai([
            'tiles' => $normalTiles,
            'jokers' => $jokers,
            'bonus' => $bonus,
            'declaredMelds' => [],
            'seatWind' => $this->angin((string) ($opsi['seat_wind'] ?? 'z1'), 'east'),
            'roundWind' => $this->angin((string) ($opsi['round_wind'] ?? 'z1'), 'east'),
            'selfDrawn' => (bool) ($opsi['self_draw'] ?? false),
            'winningTile' => $normalTiles[0] ?? '1m',
            'originalTiles' => $tilesAsli,
            'flags' => [],
        ], $opsi);
    }

    /** @param  array<int, string>  $tiles @return array<int, string> */
    private function tandaiJokerUntukKind(array $tiles, string $kind): array
    {
        $kind = strtolower(trim($kind));
        $tiles = array_map(fn (string $tile): string => $this->aliasUbin($tile) === 'jk' ? 'j' : $tile, $tiles);

        if (in_array($kind, ['', 'none', 'tanpa', 'no', 'false', '0'], true)) {
            return $tiles;
        }

        $kindAlias = in_array($kind, ['fl-set', 'se-set', 'flower-set', 'season-set'], true) ? null : $this->aliasUbin($kind);
        $kindOrma = null;

        if ($kindAlias !== null) {
            if (in_array($kindAlias, self::FLOWERS, true)) {
                $kindOrma = $kindAlias;
            } else {
                $kindOrma = $this->kodeUbinOrma($kindAlias);
            }
        }

        // `flower-set` diterima alias `fl-set`; `season-set` untuk `se-set`.
        $setPrefix = match ($kind) {
            'fl-set', 'flower-set' => 'fl',
            'se-set', 'season-set' => 'se',
            default => null,
        };

        return array_map(function (string $tile) use ($kindOrma, $setPrefix): string {
            $kode = $this->aliasUbin($tile);

            if ($kode === 'jk') {
                return 'j';
            }

            if ($setPrefix !== null) {
                if (in_array($kode, self::FLOWERS, true) && str_starts_with($kode, $setPrefix)) {
                    return 'j';
                }

                return $tile;
            }

            if ($kindOrma !== null) {
                if (in_array($kindOrma, self::FLOWERS, true)) {
                    return in_array($kode, [$kindOrma], true) ? 'j' : $tile;
                }

                $kodeOrma = in_array($kode, self::FLOWERS, true) ? null : $this->kodeUbinOrma($kode);

                return $kodeOrma === $kindOrma ? 'j' : $tile;
            }

            return $tile;
        }, $tiles);
    }

    /** @param  array<string, mixed>  $input @param  array<string, mixed>  $opsi @return array<string, mixed> */
    public function nilai(array $input, array $opsi = []): array
    {
        $tiles = array_values(array_map(strval(...), (array) ($input['tiles'] ?? [])));
        $jokersAsli = max(0, (int) ($input['jokers'] ?? 0));
        $jokers = min(4, $jokersAsli);
        $bonus = array_values(array_map(strval(...), (array) ($input['bonus'] ?? [])));
        $declaredMelds = (array) ($input['declaredMelds'] ?? []);
        $selfDrawn = (bool) ($input['selfDrawn'] ?? false);
        $handOpen = (bool) ($input['handOpen'] ?? false);

        if (array_key_exists('concealed', $opsi)) {
            $handOpen = ! (bool) $opsi['concealed'];
        }

        $hand = [
            'tiles' => $tiles,
            'jokers' => $jokers,
            'bonus' => $bonus,
            'declaredMelds' => $declaredMelds,
            'seatWind' => $this->angin((string) ($input['seatWind'] ?? 'east'), 'east'),
            'roundWind' => $this->angin((string) ($input['roundWind'] ?? 'east'), 'east'),
            'selfDrawn' => $selfDrawn,
            'winningTile' => (string) ($input['winningTile'] ?? ($tiles[0] ?? '1m')),
            'originalTiles' => array_values(array_map(strval(...), (array) ($input['originalTiles'] ?? []))),
            'flags' => (array) ($input['flags'] ?? []),
            'handOpen' => $handOpen,
        ];

        if ($jokersAsli > 4) {
            return $this->hasilOrma($hand, false, [], 0, sprintf('Joker paling banyak 4 per hand; diterima %d.', $jokersAsli));
        }

        // Menang langsung empat joker, tanpa struktur lain, hanya di giliran sendiri.
        if ($jokers === 4 && $tiles === [] && $bonus === [] && $declaredMelds === [] && $selfDrawn) {
            $details = $this->terapkanKecuali([$this->detail('j2-joker-instant', false)]);
            $poin = array_sum(array_column($details, 'faan'));

            return $this->hasilOrma($hand, true, $details, $poin, 'Menang langsung empat joker.');
        }

        $uniqueBonus = array_values(array_unique($bonus));
        $allBonusOnly = $tiles === [] && $jokers === 0 && $selfDrawn
            && count($uniqueBonus) === 8
            && array_diff(self::FLOWERS, $uniqueBonus) === [];

        if ($allBonusOnly) {
            $details = $this->terapkanKecuali($this->detailsDariPeta(['j2-all-bonus' => 1, 'self-drawn' => 1], false));
            $poin = array_sum(array_column($details, 'faan'));

            return $this->hasilOrma($hand, true, $details, $poin, 'Menang dengan 8 bunga.');
        }

        $counts = array_fill(0, 34, 0);

        foreach ($tiles as $tile) {
            $indeks = array_search($tile, self::TILES, true);

            if ($indeks !== false) {
                $counts[$indeks]++;
            }
        }

        $kongs = count(array_filter($declaredMelds, fn (mixed $meld): bool => is_array($meld) && ($meld['kind'] ?? '') === 'kong'));

        if ($this->sumberFaan === []) {
            $this->muatSumberFaan();
        }

        $jumlahKartu = count($tiles) + $jokers;
        $kongFisik = $kongs === 0 && $jumlahKartu === 18;

        if ($jumlahKartu !== 14 + $kongs && ! $kongFisik) {
            $message = sprintf('Susunan ORAMA harus berisi 14 ubin (+ satu per kong); diterima %d ubin + %d joker.', count($tiles), $jokers);

            return $this->hasilOrma($hand, false, [], 0, $message);
        }

        $readings = $this->cariPembacaan($counts, $jokers, $declaredMelds);

        if ($readings === []) {
            return $this->hasilOrma($hand, false, [], 0, 'Susunan ini belum membentuk winning hand ORAMA.');
        }

        $terbaik = null;

        foreach ($readings as $reading) {
            $hasil = $this->nilaiPembacaan($reading, $hand);
            $totalPoin = $hasil['total'];
            $standIns = $this->jumlahJokerDipakai($reading);

            if ($terbaik === null || $totalPoin > $terbaik['total'] || ($totalPoin === $terbaik['total'] && $standIns < $terbaik['standIns'])) {
                $terbaik = ['total' => $totalPoin, 'standIns' => $standIns, 'details' => $hasil['details']];
            }
        }

        $poinAsli = (int) $terbaik['total'];

        if ($poinAsli < $this->minimalPoin) {
            return $this->hasilOrma(
                $hand,
                false,
                $terbaik['details'],
                0,
                sprintf('Kombinasi terbentuk, tetapi total %d poin; minimal %d poin untuk menang.', $poinAsli, $this->minimalPoin),
            );
        }

        $poinDitampilkan = $this->maksimalPoin === null
            ? $poinAsli
            : min($poinAsli, $this->maksimalPoin);

        if ($poinDitampilkan < $poinAsli) {
            $message = sprintf('Winning hand ORAMA: %d poin; dibatasi maksimal %d poin (poin asli %d).', $poinDitampilkan, $this->maksimalPoin, $poinAsli);
        } else {
            $message = sprintf('Winning hand ORAMA: %d poin.', $poinDitampilkan);
        }

        return $this->hasilOrma($hand, true, $terbaik['details'], $poinDitampilkan, $message);
    }

    /** @param  array<string, mixed>  $reading @param  array<string, mixed>  $hand @return array{details: array<int, array{id: string, label: string, faan: int, nama_faan?: string}>, total: int} */
    private function nilaiPembacaan(array $reading, array $hand): array
    {
        $m = [];
        $kind = (string) ($reading['kind'] ?? '');
        $seatTile = match ($hand['seatWind']) {
            'south' => 'ws', 'west' => 'ww', 'north' => 'wn', default => 'we',
        };
        $roundTile = match ($hand['roundWind']) {
            'south' => 'ws', 'west' => 'ww', 'north' => 'wn', default => 'we',
        };

        $v = [];
        $pair = (array) ($reading['pair'] ?? []);
        $melds = (array) ($reading['melds'] ?? []);
        $pairs = (array) ($reading['pairs'] ?? []);
        $pairTile = $pair['tile'] ?? null;

        if ($kind === 'thirteen-orphans') {
            $v = array_values((array) ($hand['tiles'] ?? []));
        } elseif ($kind === 'standard') {
            foreach ($melds as $meld) {
                array_push($v, ...array_values((array) ($meld['tiles'] ?? [])));
            }

            if (is_string($pairTile)) {
                $v[] = $pairTile;
                $v[] = $pairTile;
            }
        } elseif ($kind === 'seven-pairs') {
            foreach ($pairs as $pairItem) {
                $tile = $pairItem['tile'] ?? null;

                if (is_string($tile)) {
                    $v[] = $tile;
                    $v[] = $tile;
                }
            }
        }

        $v = $this->urutkanKartu($v);
        $suit = [];

        foreach ($v as $tile) {
            if ($this->isSuited($tile)) {
                $suit[$tile[1]] = true;
            }
        }

        $hasHonour = array_any($v, fn (string $tile): bool => $this->isHonor($tile));
        $suitCount = count($suit);

        if ($v !== []) {
            if ($suitCount === 1) {
                $this->add($m, $hasHonour ? 'mixed-one-suit' : 'pure-one-suit');
            } elseif ($suitCount === 0 && array_all($v, fn (string $tile): bool => $this->isHonor($tile))) {
                $this->add($m, 'all-honours');
            }

            if (array_all($v, fn (string $tile): bool => $this->isTerminal($tile))) {
                $this->add($m, 'all-terminals');
            } elseif ($hasHonour && $suitCount > 0 && array_all($v, fn (string $tile): bool => $this->isTerminalOrHonor($tile))) {
                $this->add($m, 'mixed-terminals');
            }
        }

        if ($kind === 'standard') {
            $nonAllJoker = array_values(array_filter($melds, fn (array $meld): bool => ! ($meld['allJoker'] ?? false)));
            $pung = array_values(array_filter($nonAllJoker, fn (array $meld): bool => ($meld['kind'] ?? '') !== 'chow'));
            $pungHas = fn (string $tile): bool => array_any($pung, fn (array $meld): bool => (($meld['tiles'] ?? [])[0] ?? null) === $tile);

            if (array_all($melds, fn (array $meld): bool => ($meld['kind'] ?? '') === 'chow') && $this->pasanganDiizinkan(is_string($pairTile) ? $pairTile : null, $hand)) {
                $this->add($m, 'all-chows');
            }

            $starts = [];

            foreach ($nonAllJoker as $meld) {
                if (($meld['kind'] ?? '') !== 'chow') {
                    continue;
                }

                $sorted = array_values((array) ($meld['tiles'] ?? []));
                sort($sorted);
                $starts[$sorted[0] ?? ''] = true;
            }

            foreach (['m', 'p', 's'] as $suitCode) {
                if (isset($starts['1'.$suitCode], $starts['4'.$suitCode], $starts['7'.$suitCode])) {
                    $this->add($m, 'pure-straight');
                    break;
                }
            }

            $jokerPungCount = count(array_filter($melds, fn (array $meld): bool => (bool) ($meld['allJoker'] ?? false)));

            if (count($pung) + $jokerPungCount === 4) {
                $this->add($m, 'all-pungs');
            }

            $this->add($m, 'j2-joker-pung', $jokerPungCount);

            if ($melds !== [] && array_all($melds, fn (array $meld): bool => ($meld['kind'] ?? '') === 'kong')) {
                $this->add($m, 'all-kongs');
            }

            $dragons = ['dr', 'dg', 'dw'];
            $presentDragons = array_values(array_filter($dragons, $pungHas));

            if (count($presentDragons) === 3) {
                $this->add($m, 'big-three-dragons');
            } elseif (count($presentDragons) === 2 && is_string($pairTile) && in_array($pairTile, $dragons, true)) {
                $this->add($m, 'small-three-dragons');
            }

            foreach ($presentDragons as $dragon) {
                $this->add($m, match ($dragon) {
                    'dr' => 'dragon-pung-red',
                    'dg' => 'dragon-pung-green',
                    'dw' => 'dragon-pung-white',
                });
            }

            $winds = ['we', 'ws', 'ww', 'wn'];
            $presentWinds = array_values(array_filter($winds, $pungHas));

            if (count($presentWinds) === 4) {
                $this->add($m, 'big-four-winds');
            } elseif (count($presentWinds) === 3 && is_string($pairTile)) {
                $missingWinds = array_values(array_diff($winds, $presentWinds));

                if (count($missingWinds) === 1 && $pairTile === $missingWinds[0]) {
                    $this->add($m, 'small-four-winds');
                }
            }

            if ($pungHas($seatTile)) {
                $this->add($m, 'seat-wind-pung');
            }

            if ($pungHas($roundTile)) {
                $this->add($m, 'prevailing-wind-pung');
            }

            if ($pairTile === null) {
                $this->add($m, 'j2-joker-pair');
            } elseif ($this->isSuited($pairTile)) {
                $number = (int) $pairTile[0];

                if ($number === 2 || $number === 8) {
                    $this->add($m, 'j2-pair-2-8');
                }
            }

            // Nine Gates: 1112345678999 satu jenis + satu ubin ekstra.
            if ((array) ($hand['declaredMelds'] ?? []) === [] && ! $hand['handOpen'] && $suitCount === 1 && ! $hasHonour && count($v) === 14) {
                $keys = array_keys($suit);
                $suitCode = $keys[0] ?? 'm';
                $suitOffset = match ($suitCode) {
                    'p' => 9, 's' => 18, default => 0
                };
                $actualCounts = array_fill(0, 34, 0);

                foreach ($v as $tile) {
                    $indeks = array_search($tile, self::TILES, true);

                    if ($indeks !== false) {
                        $actualCounts[$indeks]++;
                    }
                }

                $local = array_slice($actualCounts, $suitOffset, 9);

                if ($local[0] >= 3 && $local[8] >= 3 && array_all(array_slice($local, 1, 7), fn (int $count): bool => $count >= 1)) {
                    $this->add($m, 'nine-gates');
                }
            }
        } elseif ($kind === 'seven-pairs') {
            $this->add($m, 'seven-pairs');
            $jokerPairCount = count(array_filter($pairs, fn (array $pairItem): bool => ! isset($pairItem['tile']) || $pairItem['tile'] === null));
            $this->add($m, 'j2-joker-pair', $jokerPairCount);
        } elseif ($kind === 'thirteen-orphans') {
            $this->add($m, 'thirteen-orphans');
        }

        $concealed = ! ($hand['handOpen'] ?? false)
            && ! array_any((array) ($hand['declaredMelds'] ?? []), fn (array $meld): bool => ! (bool) ($meld['concealed'] ?? false));

        if ($concealed) {
            $this->add($m, 'concealed-hand');
        }

        if (($hand['selfDrawn'] ?? false)) {
            $this->add($m, 'self-drawn');
        }

        if ($concealed && ($hand['selfDrawn'] ?? false)) {
            $this->add($m, 'j2-fully-concealed');
        }

        $jokerUsed = $this->jumlahJokerDipakai($reading);
        $jokerUntukTrio = 0;

        foreach ($melds as $meld) {
            if (is_array($meld) && (bool) ($meld['allJoker'] ?? false)) {
                $jokerUntukTrio++;
            }
        }

        // Tiga joker yang membentuk Trio Joker tidak dihitung lagi sebagai
        // Setiap Joker; sisa joker (mis. joker ke-4) tetap mendapat poinnya.
        $this->add($m, 'j2-joker', max(0, $jokerUsed - 3 * $jokerUntukTrio));
        $this->add($m, 'j2-no-joker', $jokerUsed === 0 ? 1 : 0);

        // Bunga
        $bonus = array_values((array) ($hand['bonus'] ?? []));
        $uniqueBonus = array_values(array_unique($bonus));
        $seatNumber = match ($hand['seatWind']) {
            'south' => 2, 'west' => 3, 'north' => 4, default => 1,
        };
        $red = array_values(array_filter($bonus, fn (string $tile): bool => str_starts_with($tile, 'se')));
        $black = array_values(array_filter($bonus, fn (string $tile): bool => str_starts_with($tile, 'fl')));
        $allBonus = array_diff(self::FLOWERS, $uniqueBonus) === [] && count($uniqueBonus) === 8;

        if ($allBonus) {
            $this->add($m, 'j2-all-bonus');
        } else {
            $redSet = count($red) === 4;
            $blackSet = count($black) === 4;

            if ($redSet) {
                $this->add($m, 'j2-red-set');
            } else {
                $this->add($m, 'red-bonus', count($red));

                if (in_array('se'.$seatNumber, $red, true)) {
                    $this->add($m, 'own-bonus');
                }
            }

            if ($blackSet) {
                $this->add($m, 'j2-black-set');
            } elseif (in_array('fl'.$seatNumber, $black, true)) {
                $this->add($m, 'own-bonus');
            }
        }

        $x = $bonus !== [];
        $this->add($m, 'j2-no-bonus-no-honours', ! $x && ! $hasHonour ? 1 : 0);

        $details = $this->terapkanKecuali($this->detailsDariPeta($m, $jokerUsed > 0));
        $details = $this->filterJokerStacks($details);
        $total = array_sum(array_column($details, 'faan'));

        return ['details' => $details, 'total' => $total];
    }

    /** @param  array<string, int>  $m */
    private function add(array &$m, string $id, int $n = 1): void
    {
        if ($n > 0) {
            $m[$id] = ($m[$id] ?? 0) + $n;
        }
    }

    /** @return array{id: string, label: string, faan: int, faan_tanpa_joker: int, faan_pakai_joker: int, memakai_joker: bool, nama_faan?: string} */
    private function detail(string $id, bool $hasJoker): array
    {
        $combo = self::COMBOS[$id] ?? ['nama' => $id, 'inggris' => $id, 'faan' => 0];
        $faanTanpaJoker = $this->nilaiKombinasi($id, false, $combo['faan']);
        $faanPakaiJoker = $this->nilaiKombinasi($id, true, $combo['faan']);

        return [
            'id' => $id,
            'label' => $combo['nama'].' ('.$combo['inggris'].')',
            'faan' => $hasJoker ? $faanPakaiJoker : $faanTanpaJoker,
            'faan_tanpa_joker' => $faanTanpaJoker,
            'faan_pakai_joker' => $faanPakaiJoker,
            'memakai_joker' => $hasJoker,
            'nama_faan' => $combo['nama'],
        ];
    }

    /** @param  array<string, int>  $m @return array<int, array{id: string, label: string, faan: int, nama_faan?: string}> */
    private function detailsDariPeta(array $m, bool $hasJoker): array
    {
        $details = [];

        foreach ($m as $id => $count) {
            for ($i = 0; $i < $count; $i++) {
                $details[] = $this->detail($id, $hasJoker);
            }
        }

        return $details;
    }

    /** @param  array<int, array{id: string, label: string, faan: int, nama_faan?: string}>  $details @return array<int, array{id: string, label: string, faan: int, nama_faan?: string}> */
    private function terapkanKecuali(array $details): array
    {
        $excludes = self::EXCLUDES;
        $w = ['concealed-hand', 'fully-concealed-self-draw', 'j2-fully-concealed'];
        // ORAMA memakai concealedByDefinitionBonus=true.
        $w = array_values(array_filter($w, fn (string $id): bool => ! in_array($id, ['concealed-hand', 'j2-fully-concealed'], true)));

        foreach (['seven-pairs', 'j2-seven-pairs-chows', 'j2-seven-pairs-special', 'thirteen-orphans', 'nine-gates', 'four-concealed-pungs', 'all-concealed-triplets'] as $id) {
            $excludes[$id] = [...($excludes[$id] ?? []), ...$w];
        }

        for ($iteration = 0; $iteration < 8; $iteration++) {
            $tetap = array_values(array_filter($details, function (array $item) use ($details, $excludes): bool {
                $id = (string) $item['id'];

                foreach ($details as $other) {
                    $otherId = (string) $other['id'];

                    if ($otherId === $id) {
                        continue;
                    }

                    if (in_array($id, (array) ($excludes[$otherId] ?? []), true)) {
                        return false;
                    }
                }

                return true;
            }));

            if (count($tetap) === count($details) && $tetap == $details) {
                return array_values($tetap);
            }

            if ($iteration === 7) {
                return count($tetap) < count($details) ? array_values($tetap) : array_values($details);
            }

            $details = array_values($tetap);
        }

        return array_values($details);
    }

    /** @param  array<int, array{id: string, label: string, faan: int, nama_faan?: string}>  $details @return array<int, array{id: string, label: string, faan: int, nama_faan?: string}> */
    private function filterJokerStacks(array $details): array
    {
        $ids = array_column($details, 'id');

        $adaKombinasiJokerValue = array_any(array_keys(self::JOKER_VALUES), fn (string $id): bool => in_array($id, $ids, true));

        if ($adaKombinasiJokerValue) {
            return array_values(array_filter($details, fn (array $item): bool => $item['id'] !== 'j2-no-joker'));
        }

        return array_values($details);
    }

    private function nilaiKombinasi(string $id, bool $hasJoker, int $fallback): int
    {
        if ($this->sumberFaan === []) {
            $this->muatSumberFaan();
        }

        $combo = self::COMBOS[$id] ?? [];
        $keys = array_filter([
            Str::lower($id),
            Str::lower((string) ($combo['nama'] ?? '')),
            Str::lower((string) ($combo['inggris'] ?? '')),
        ]);

        // Alias nama yang sudah dipakai pada ORAMA app lama.
        $aliases = match ($id) {
            'mixed-one-suit' => ['setengah seragam', 'mixed flush', 'mixed one suit'],
            'pure-straight' => ['urutan lengkap', 'pure sequence', 'pure straight'],
            'seven-pairs' => ['tujuh pasang', 'tujuh pasangan', 'seven pairs'],
            'pure-one-suit' => ['seragam lengkap', 'all flush', 'pure one suit'],
            'all-honours' => ['semua angin/surat', 'semua angin / surat', 'all honors', 'all honours'],
            'all-terminals' => ['all terminals'],
            'thirteen-orphans' => ['thirteen orphans', 'thirteen-orphans', 'thirteen orphans'],
            'nine-gates' => ['nine gates', 'nine-gates'],
            'all-kongs' => ['all kongs', 'all-kongs'],
            'self-drawn' => ['self drawn', 'self-drawn'],
            'dragon-pung-red' => ['red dragon pung'],
            'dragon-pung-green' => ['green dragon pung', 'pong naga hijau', 'trio/kuartet surat hijau'],
            'dragon-pung-white' => ['white dragon pung', 'trio/kuartet surat lainnya', 'trio/kuartet surat putih'],
            'j2-no-joker' => ['tanpa joker', 'no joker'],
            'j2-joker' => ['setiap joker', 'each joker'],
            default => [],
        };

        $keys = array_values(array_unique([...$keys, ...$aliases]));

        foreach ($keys as $key) {
            if (! isset($this->sumberFaan[$key])) {
                continue;
            }

            $row = $this->sumberFaan[$key];

            if (isset(self::JOKER_VALUES[$id])) {
                if ($hasJoker) {
                    return (int) ($row['faan'] ?? self::JOKER_VALUES[$id]['with']);
                }

                return (int) (($row['faan_asli'] ?? 0) > 0 ? $row['faan_asli'] : self::JOKER_VALUES[$id]['without']);
            }

            return (int) ($row['faan'] ?? $fallback);
        }

        if (isset(self::JOKER_VALUES[$id])) {
            $key = $hasJoker ? 'with' : 'without';

            return self::JOKER_VALUES[$id][$key];
        }

        return $fallback;
    }

    private function muatSumberFaan(): void
    {
        $aturan = Aturanmahjong::query()
            ->where('is_active', true)
            ->where('sistem_penilaian', self::MODE)
            ->orderBy('id')
            ->with('aturanDasarFaans')
            ->first();

        if ($aturan === null) {
            $this->sumberFaan = ['' => []];

            return;
        }

        /** @var Aturandasarfaan|null $dasar */
        $dasar = $aturan->aturanDasarFaans->first();

        $minimalRaw = $dasar?->minimal_point;
        $this->minimalPoin = $minimalRaw === null || $minimalRaw === '' ? 5 : max(0, (int) $minimalRaw);

        $maksimalRaw = $dasar?->maksimal_point;
        $this->maksimalPoin = $maksimalRaw === null || $maksimalRaw === '' || (int) $maksimalRaw === 0
            ? null
            : max(0, (int) $maksimalRaw);

        if ($this->maksimalPoin !== null && $this->maksimalPoin < $this->minimalPoin) {
            $this->maksimalPoin = $this->minimalPoin;
        }

        $rows = Faanhand::query()
            ->where('id_aturanmahjong', (string) $aturan->id)
            ->where('is_active', true)
            ->get(['kode', 'nama_faan', 'inggris', 'faan', 'faan_asli']);

        foreach ($rows as $row) {
            $data = ['faan' => (int) $row->faan, 'faan_asli' => (int) $row->faan_asli];

            foreach (array_filter([$row->kode, $row->nama_faan, $row->inggris]) as $nama) {
                $this->sumberFaan[Str::lower(trim((string) $nama))] = $data;
            }
        }
    }

    /** @return array{zimo: int, makan_buangan: int, lainnya: int} */
    public function pengaliMatchOrma(): array
    {
        $pembayaran = $this->pembayaranOrma();

        return [
            'zimo' => max(0, (int) ($pembayaran?->orama_kali_zimo ?? 8)),
            'makan_buangan' => max(0, (int) ($pembayaran?->orama_kali_makan_buangan ?? 6)),
            'lainnya' => max(0, (int) ($pembayaran?->orama_kali_lainnya ?? 1)),
        ];
    }

    public function konversiMatchOrma(int $poinTotal, bool $makanBuangan): int
    {
        $pengali = $this->pengaliMatchOrma();
        $kunci = $makanBuangan ? 'makan_buangan' : 'zimo';

        return $poinTotal * $pengali[$kunci];
    }

    private function pembayaranOrma(): ?Aturanpembayaran
    {
        $aturanId = Aturanmahjong::query()
            ->where('is_active', true)
            ->where('sistem_penilaian', self::MODE)
            ->value('id');

        if ($aturanId === null) {
            return null;
        }

        return Aturanpembayaran::query()
            ->where('id_aturanmahjong', (string) $aturanId)
            ->where('is_active', true)
            ->first();
    }

    /** @param  array<string, mixed>  $hand @param  array<int, array{id: string, label: string, faan: int, faan_tanpa_joker?: int, faan_pakai_joker?: int, nama_faan?: string}>  $details @return array<string, mixed> */
    private function hasilOrma(array $hand, bool $menang, array $details, int $poin, string $message): array
    {
        $matchPoints = $menang
            ? $this->konversiMatchOrma($poin, ! ((bool) ($hand['selfDrawn'] ?? false)))
            : 0;
        $outputTiles = $hand['originalTiles'] ?? [
            ...$hand['tiles'],
            ...array_fill(0, (int) $hand['jokers'], 'j'),
            ...$hand['bonus'],
        ];
        $poinPakaiJoker = array_sum(array_map(
            fn (array $detail): int => (int) ($detail['faan_pakai_joker'] ?? $detail['faan'] ?? 0),
            $details,
        ));
        $poinTanpaJoker = array_sum(array_map(
            fn (array $detail): int => (int) ($detail['faan_tanpa_joker'] ?? $detail['faan'] ?? 0),
            $details,
        ));

        if ($this->maksimalPoin !== null) {
            $poinPakaiJoker = min($poinPakaiJoker, $this->maksimalPoin);
            $poinTanpaJoker = min($poinTanpaJoker, $this->maksimalPoin);
        }

        return [
            'tiles' => array_values($outputTiles),
            'flowers' => $hand['bonus'],
            'is_winning_hand' => $menang,
            'points' => $matchPoints,
            'combinations' => [],
            'unmatched' => [],
            'message' => $message,
            'scoring_mode' => self::MODE,
            'faan' => $menang ? $poin : 0,
            'faan_details' => array_values($details),
            'poin_orama' => $menang ? $poin : 0,
            'poin_total' => $menang ? $poin : 0,
            'memakai_joker' => (int) ($hand['jokers'] ?? 0) > 0,
            'poin_pakai_joker' => $menang ? $poinPakaiJoker : 0,
            'poin_tanpa_joker' => $menang ? $poinTanpaJoker : 0,
            'konversi' => $hand['selfDrawn'] ? 'ZM' : 'HU',
        ];
    }

    /** @param  array<int, int>  $counts @param  array<int, array<string, mixed>>  $declaredMelds @return array<int, array<string, mixed>> */
    private function cariPembacaan(array $counts, int $jokers, array $declaredMelds = []): array
    {
        $readings = $this->cariStandard($counts, $jokers, $declaredMelds);

        if ($declaredMelds === []) {
            $readings = array_merge($readings, $this->cariAllKongs($counts, $jokers));
            $readings = array_merge($readings, $this->cariSevenPairs($counts, $jokers));
            $orphan = $this->cariThirteenOrphans($counts, $jokers);

            if ($orphan !== null) {
                $readings[] = $orphan;
            }
        }

        return $readings;
    }

    /** @param  array<int, int>  $counts @return array<int, array<string, mixed>> */
    private function cariAllKongs(array $counts, int $jokers): array
    {
        if (array_sum($counts) + $jokers !== 18) {
            return [];
        }

        $hasil = [];

        // Pasangan dipisahkan lebih dahulu. Kartu pasangan tidak harus selalu
        // berada setelah empat Kuartet dalam urutan kartu yang di-scan.
        for ($indeks = 0; $indeks < 34; $indeks++) {
            if ($counts[$indeks] >= 2) {
                $work = $counts;
                $work[$indeks] -= 2;

                foreach ($this->cariKongsRekursif($work, $jokers, 4, []) as $melds) {
                    $hasil[] = [
                        'kind' => 'standard',
                        'melds' => $melds,
                        'pair' => ['tile' => self::TILES[$indeks], 'jokers' => 0],
                    ];
                }
            }

            if ($counts[$indeks] >= 1 && $jokers >= 1) {
                $work = $counts;
                $work[$indeks] -= 1;

                foreach ($this->cariKongsRekursif($work, $jokers - 1, 4, []) as $melds) {
                    $hasil[] = [
                        'kind' => 'standard',
                        'melds' => $melds,
                        'pair' => ['tile' => self::TILES[$indeks], 'jokers' => 1],
                    ];
                }
            }
        }

        if ($jokers >= 2) {
            foreach ($this->cariKongsRekursif($counts, $jokers - 2, 4, []) as $melds) {
                $hasil[] = [
                    'kind' => 'standard',
                    'melds' => $melds,
                    'pair' => ['tile' => null, 'jokers' => 2],
                ];
            }
        }

        return $hasil;
    }

    /**
     * @param  array<int, int>  $counts
     * @param  array<int, array<string, mixed>>  $terpilih
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function cariKongsRekursif(array $counts, int $jokers, int $kongsRemaining, array $terpilih): array
    {
        if ($kongsRemaining === 0) {
            return array_sum($counts) + $jokers === 0 ? [$terpilih] : [];
        }

        if (array_sum($counts) + $jokers > $kongsRemaining * 4) {
            return [];
        }

        $first = null;

        for ($indeks = 0; $indeks < 34; $indeks++) {
            if ($counts[$indeks] > 0) {
                $first = $indeks;
                break;
            }
        }

        if ($first === null) {
            return [];
        }

        $huruf = self::TILES[$first];
        $hasil = [];

        for ($jokersUsed = 0; $jokersUsed <= min(3, $jokers); $jokersUsed++) {
            $realNeeded = 4 - $jokersUsed;

            if ($counts[$first] < $realNeeded) {
                continue;
            }

            $work = $counts;
            $work[$first] -= $realNeeded;
            $meld = [
                'kind' => 'kong',
                'tiles' => array_fill(0, $realNeeded, $huruf),
                'jokers' => $jokersUsed,
                'allJoker' => false,
                'concealed' => true,
                'declared' => false,
            ];

            $hasil = array_merge(
                $hasil,
                $this->cariKongsRekursif($work, $jokers - $jokersUsed, $kongsRemaining - 1, [...$terpilih, $meld]),
            );
        }

        return $hasil;
    }

    /** @param  array<int, int>  $counts @param  array<int, array<string, mixed>>  $declaredMelds @return array<int, array<string, mixed>> */
    private function cariStandard(array $counts, int $jokers, array $declaredMelds = []): array
    {
        $hasil = [];
        $pairOptions = [];

        // Set yang sudah dibuka atau dideklarasikan mengurangi kartu yang
        // masih harus dibentuk dari kartu sisa + joker. Kartunya sendiri
        // sudah termasuk dalam `$counts` pemanggil.
        foreach ($declaredMelds as $meld) {
            if (! is_array($meld)) {
                return [];
            }

            $kind = (string) ($meld['kind'] ?? '');
            $tilesInMeld = array_values((array) ($meld['tiles'] ?? []));
            $realTiles = match ($kind) {
                'kong' => array_pad(array_slice($tilesInMeld, 0, 1), 4, $tilesInMeld[0] ?? ''),
                'pung' => array_pad(array_slice($tilesInMeld, 0, 1), 3, $tilesInMeld[0] ?? ''),
                default => $tilesInMeld,
            };

            // Kong printed ORAMA memuat empat kartu sungguhan; pung/chow berisi
            // tiga kartu. Kalau pemanggil hanya memuat representasi singkat,
            // rekonstruksi di atas membantu, tetapi jumlah total tetap wajib
            // menyertakan kartu fisiknya.
            $tilesToRemove = $tilesInMeld !== [] ? $tilesInMeld : $realTiles;

            foreach ($tilesToRemove as $tile) {
                $indeks = array_search($tile, self::TILES, true);

                if ($indeks === false || $counts[$indeks] <= 0) {
                    return [];
                }

                $counts[$indeks]--;
            }
        }

        $declaredNormalized = [];

        foreach ($declaredMelds as $meld) {
            $kind = (string) ($meld['kind'] ?? '');

            if (! in_array($kind, ['chow', 'pung', 'kong'], true)) {
                $kind = 'pung';
            }

            $declaredNormalized[] = [
                'kind' => $kind,
                'tiles' => $this->urutkanKartu(array_values(array_map(strval(...), (array) ($meld['tiles'] ?? [])))),
                'jokers' => 0,
                'allJoker' => false,
                'concealed' => (bool) ($meld['concealed'] ?? false),
                'declared' => true,
            ];
        }

        $meldsRemaining = 4 - count($declaredMelds);

        if ($meldsRemaining < 0) {
            return [];
        }

        // Validasi total sesuai matcher referensi sesudah kartu set yang sudah
        // dideklarasikan dipotong dari kartu sisa.
        if (array_sum($counts) + $jokers !== 3 * $meldsRemaining + 2) {
            return [];
        }

        for ($indeks = 0; $indeks < 34; $indeks++) {
            if ($counts[$indeks] >= 2) {
                $pairOptions[] = ['pair' => ['tile' => self::TILES[$indeks], 'jokers' => 0], 'i' => $indeks, 'real' => 2];
            }

            if ($counts[$indeks] >= 1 && $jokers >= 1) {
                $pairOptions[] = ['pair' => ['tile' => self::TILES[$indeks], 'jokers' => 1], 'i' => $indeks, 'real' => 1];
            }
        }

        if ($jokers >= 2) {
            $pairOptions[] = ['pair' => ['tile' => null, 'jokers' => 2], 'i' => -1, 'real' => 0];
        }

        foreach ($pairOptions as $pairOption) {
            $work = $counts;
            $pair = $pairOption['pair'];
            $indeks = (int) $pairOption['i'];
            $real = (int) $pairOption['real'];

            if ($indeks >= 0) {
                $work[$indeks] -= $real;
            }

            $jokersUntukMelds = $jokers - (int) $pair['jokers'];

            for ($allJokerMelds = 0; 3 * $allJokerMelds <= $jokersUntukMelds && $allJokerMelds <= $meldsRemaining; $allJokerMelds++) {
                $meldsNeeded = $meldsRemaining - $allJokerMelds;
                $jokersLeft = $jokersUntukMelds - 3 * $allJokerMelds;
                $melds = $this->cariMelds($work, $jokersLeft, $meldsNeeded);

                foreach ($melds as $meldSet) {
                    $allJoker = [];

                    for ($i = 0; $i < $allJokerMelds; $i++) {
                        $allJoker[] = ['kind' => 'pung', 'tiles' => [], 'jokers' => 3, 'allJoker' => true, 'concealed' => true, 'declared' => false];
                    }

                    $hasil[] = ['kind' => 'standard', 'melds' => array_merge($declaredNormalized, $meldSet, $allJoker), 'pair' => $pair];
                }
            }
        }

        $unik = [];
        $keluar = [];

        foreach ($hasil as $reading) {
            $key = serialize($reading);

            if (! isset($unik[$key])) {
                $unik[$key] = true;
                $keluar[] = $reading;
            }
        }

        return $keluar;
    }

    /** @param  array<int, int>  $counts @return array<int, array<int, array<string, mixed>>> */
    private function cariMelds(array $counts, int $jokers, int $meldsNeeded): array
    {
        return $this->cariMeldsRekursif($counts, $jokers, $meldsNeeded, []);
    }

    /** @param  array<int, int>  $counts @param  array<int, array<string, mixed>>  $terpilih @return array<int, array<int, array<string, mixed>>> */
    private function cariMeldsRekursif(array $counts, int $jokers, int $meldsNeeded, array $terpilih): array
    {
        $first = null;

        for ($indeks = 0; $indeks < 34; $indeks++) {
            if ($counts[$indeks] > 0) {
                $first = $indeks;
                break;
            }
        }

        if ($first === null) {
            return $meldsNeeded === 0 && $jokers === 0 ? [$terpilih] : [];
        }

        if ($meldsNeeded === 0) {
            return [];
        }

        $hasil = [];
        $huruf = self::TILES[$first];

        // Pung
        for ($jokersUsed = 0; $jokersUsed <= min(2, $jokers); $jokersUsed++) {
            $realNeeded = 3 - $jokersUsed;

            if ($counts[$first] < $realNeeded) {
                continue;
            }

            $work = $counts;
            $work[$first] -= $realNeeded;
            $meld = ['kind' => 'pung', 'tiles' => [$huruf, $huruf, $huruf], 'jokers' => $jokersUsed, 'allJoker' => false, 'concealed' => true, 'declared' => false];
            $hasil = array_merge($hasil, $this->cariMeldsRekursif($work, $jokers - $jokersUsed, $meldsNeeded - 1, [...$terpilih, $meld]));
        }

        // Chow
        if ($first < 27) {
            $s = $first % 9;

            foreach ([0, -1, -2] as $o) {
                $start = $first + $o;

                if ($s + $o < 0 || $s + $o > 6) {
                    continue;
                }

                $lainnya = array_values(array_filter([$start, $start + 1, $start + 2], fn (int $tile): bool => $tile !== $first));
                $maskMaks = (1 << count($lainnya)) - 1;

                for ($mask = 0; $mask <= $maskMaks; $mask++) {
                    $jokersUsed = 0;
                    $valid = true;
                    $actualLainnya = [];
                    $jumlahLainnya = count($lainnya);

                    for ($i = 0; $i < $jumlahLainnya; $i++) {
                        if ($mask & (1 << $i)) {
                            $jokersUsed++;
                        } else {
                            $tileLainnya = $lainnya[$i];

                            if ($tileLainnya > $first && $counts[$tileLainnya] > 0) {
                                $actualLainnya[] = $tileLainnya;
                            } else {
                                $valid = false;
                                break;
                            }
                        }
                    }

                    if (! $valid || $jokersUsed > $jokers) {
                        continue;
                    }

                    $work = $counts;
                    $work[$first]--;

                    foreach ($actualLainnya as $tileLainnya) {
                        $work[$tileLainnya]--;
                    }

                    $tiles = array_map(fn (int $tile): string => self::TILES[$tile], [$start, $start + 1, $start + 2]);
                    $meld = ['kind' => 'chow', 'tiles' => $tiles, 'jokers' => $jokersUsed, 'allJoker' => false, 'concealed' => true, 'declared' => false];
                    $hasil = array_merge($hasil, $this->cariMeldsRekursif($work, $jokers - $jokersUsed, $meldsNeeded - 1, [...$terpilih, $meld]));
                }
            }
        }

        return $hasil;
    }

    /** @param  array<int, int>  $counts @return array<int, array<string, mixed>> */
    private function cariSevenPairs(array $counts, int $jokers): array
    {
        if (array_sum($counts) + $jokers !== 14) {
            return [];
        }

        $r = [];

        for ($indeks = 0; $indeks < 34; $indeks++) {
            if ($counts[$indeks] > 0) {
                $r[] = $indeks;
            }
        }

        $hasil = [];
        $this->cariSevenPairsRekursif(0, $jokers, [], $counts, $r, $hasil);

        return $hasil;
    }

    /** @param  array<int, int>  $counts @param  array<int, int>  $r @param  array<int, array{tile: ?string, jokers: int}>  $terpilih @param  array<int, array<string, mixed>>  $hasil */
    private function cariSevenPairsRekursif(int $indeks, int $jokers, array $terpilih, array $counts, array $r, array &$hasil): void
    {
        if ($indeks === count($r)) {
            if ($jokers % 2 !== 0 || count($terpilih) + intdiv($jokers, 2) !== 7) {
                return;
            }

            $tambahan = [];

            for ($i = 0; $i < intdiv($jokers, 2); $i++) {
                $tambahan[] = ['tile' => null, 'jokers' => 2];
            }

            $hasil[] = ['kind' => 'seven-pairs', 'pairs' => array_merge($terpilih, $tambahan)];

            return;
        }

        $u = $r[$indeks];
        $d = $counts[$u];

        for ($l = 1; $l <= min(2, $d); $l++) {
            $jokersNeeded = 2 * $l - $d;

            if ($jokersNeeded < 0 || $jokersNeeded > $jokers) {
                continue;
            }

            $sisaTile = $d - $l;
            $pairs = [];

            for ($i = 0; $i < $l; $i++) {
                $e = 1 + ($sisaTile > 0 ? 1 : 0);

                if ($sisaTile > 0) {
                    $sisaTile--;
                }

                $pairs[] = ['tile' => self::TILES[$u], 'jokers' => 2 - $e];
            }

            $this->cariSevenPairsRekursif($indeks + 1, $jokers - $jokersNeeded, array_merge($terpilih, $pairs), $counts, $r, $hasil);
        }
    }

    /** @param  array<int, int>  $counts @return array<string, mixed>|null */
    private function cariThirteenOrphans(array $counts, int $jokers): ?array
    {
        if (array_sum($counts) + $jokers !== 14) {
            return null;
        }

        $duplicateActual = 0;

        foreach ($counts as $indeks => $jumlah) {
            if ($jumlah <= 0) {
                continue;
            }

            if (! in_array($indeks, self::ORPHAN_INDICES, true)) {
                return null;
            }

            if ($jumlah > 2) {
                return null;
            }

            if ($jumlah === 2) {
                $duplicateActual++;
            }

            if ($duplicateActual > 1) {
                return null;
            }
        }

        return ['kind' => 'thirteen-orphans', 'jokers' => $jokers];
    }

    /** @param  array<string, mixed>  $reading */
    private function jumlahJokerDipakai(array $reading): int
    {
        $kind = (string) ($reading['kind'] ?? '');

        if ($kind === 'thirteen-orphans') {
            return (int) ($reading['jokers'] ?? 0);
        }

        if ($kind === 'seven-pairs') {
            $n = 0;

            foreach ((array) ($reading['pairs'] ?? []) as $pair) {
                $n += (int) ($pair['jokers'] ?? 0);
            }

            return $n;
        }

        $pair = (array) ($reading['pair'] ?? []);
        $n = (int) ($pair['jokers'] ?? 0);

        foreach ((array) ($reading['melds'] ?? []) as $meld) {
            $n += (int) ($meld['jokers'] ?? 0);
        }

        return $n;
    }

    private function kodeUbinOrma(string $tile): ?string
    {
        $tile = $this->aliasUbin($tile);

        if (in_array($tile, self::TILES, true)) {
            return $tile;
        }

        if (preg_match('/^w([1-9])$/', $tile, $matches)) {
            return $matches[1].'m';
        }

        if (preg_match('/^t([1-9])$/', $tile, $matches)) {
            return $matches[1].'p';
        }

        if (preg_match('/^b([1-9])$/', $tile, $matches)) {
            return $matches[1].'s';
        }

        return match ($tile) {
            'z1' => 'we', 'z2' => 'ws', 'z3' => 'ww', 'z4' => 'wn',
            'z5' => 'dr', 'z6' => 'dg', 'z7' => 'dw',
            default => null,
        };
    }

    private function aliasUbin(string $tile): string
    {
        $tile = Str::lower(trim($tile));
        $tile = str_replace(['_', '-', ' '], '', $tile);

        return match ($tile) {
            'j', 'jk', 'joker', '百搭', 'letterj', 'printedj', 'printedjoker', 'jokertile' => 'jk',
            'f1' => 'se1', 'f2' => 'se2', 'f3' => 'se3', 'f4' => 'se4',
            'f5' => 'fl1', 'f6' => 'fl2', 'f7' => 'fl3', 'f8' => 'fl4',
            default => $tile,
        };
    }

    private function angin(string $wind, string $default): string
    {
        return match ($wind) {
            'z1', 'east', 'timur' => 'east',
            'z2', 'south', 'selatan' => 'south',
            'z3', 'west', 'barat' => 'west',
            'z4', 'north', 'utara' => 'north',
            default => $default,
        };
    }

    /** @param  array<string, mixed>  $hand */
    private function pasanganDiizinkan(?string $pair, array $hand): bool
    {
        if ($pair === null || $pair === '') {
            return true;
        }

        if (in_array($pair, ['dr', 'dg', 'dw'], true)) {
            return false;
        }

        $seatTile = match ($hand['seatWind'] ?? 'east') {
            'south' => 'ws', 'west' => 'ww', 'north' => 'wn', default => 'we',
        };
        $roundTile = match ($hand['roundWind'] ?? 'east') {
            'south' => 'ws', 'west' => 'ww', 'north' => 'wn', default => 'we',
        };

        return $pair !== $seatTile && $pair !== $roundTile;
    }

    /** @param  array<int, string>  $tiles @return array<int, string> */
    private function urutkanKartu(array $tiles): array
    {
        $order = array_flip(self::TILES);
        usort($tiles, fn (string $a, string $b): int => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));

        return array_values($tiles);
    }

    private function isSuited(string $tile): bool
    {
        return isset($tile[1]) && in_array($tile[1], ['m', 'p', 's'], true) && $tile[0] >= '1' && $tile[0] <= '9';
    }

    private function isHonor(string $tile): bool
    {
        return in_array($tile, ['we', 'ws', 'ww', 'wn', 'dr', 'dg', 'dw'], true);
    }

    private function isTerminalOrHonor(string $tile): bool
    {
        return $this->isHonor($tile) || in_array($tile, ['1m', '9m', '1p', '9p', '1s', '9s'], true);
    }

    private function isTerminal(string $tile): bool
    {
        return in_array($tile, ['1m', '9m', '1p', '9p', '1s', '9s'], true);
    }
}
