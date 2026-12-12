<?php

namespace App\Services;

/**
 * Katalog 81 fan MCR (Mahjong Competition Rules / Chinese Official).
 *
 * Definisi ini dipakai oleh seeder aturan MCR dan oleh mesin hitung MCR.
 * Nilai fan mengikuti Tilerank/Kawan Mahjong: minimal 8 fan, tanpa batas
 * maksimal, dan bunga tidak dihitung untuk syarat minimal.
 */
class McrRuleDefinition
{
    /**
     * @return array<string, array{nama: string, inggris: string, label: string, faan: int, kategori: string, menggantikan: array<int, string>, per_kejadian: bool}>
     */
    public static function semua(): array
    {
        return [
            'big four winds' => self::baris('Empat Angin Besar', 'Big Four Winds', '大四喜 (Big Four Winds)', 88, 'Limit hand', [
                'little four winds', 'big three winds', 'all pongs', 'prevalent wind', 'seat wind', 'pong of terminals or honors',
            ]),
            'big three dragons' => self::baris('Tiga Naga Besar', 'Big Three Dragons', '大三元 (Big Three Dragons)', 88, 'Limit hand', [
                'little three dragons', 'two dragon pongs', 'dragon pong',
            ]),
            'all green' => self::baris('Serba Hijau', 'All Green', '绿一色 (All Green)', 88, 'Limit hand'),
            'nine gates' => self::baris('Sembilan Gerbang', 'Nine Gates', '九莲宝灯 (Nine Gates)', 88, 'Limit hand', [
                'full flush', 'concealed hand', 'pong of terminals or honors',
            ]),
            'four kongs' => self::baris('Empat Kong', 'Four Kongs', '四杠 (Four Kongs)', 88, 'Limit hand', [
                'three kongs', 'two concealed kongs', 'all pongs', 'two melded kongs', 'concealed kong', 'melded kong', 'single wait',
            ]),
            'seven shifted pairs' => self::baris('Tujuh Pasang Berurutan', 'Seven Shifted Pairs', '连七对 (Seven Shifted Pairs)', 88, 'Limit hand', [
                'seven pairs', 'full flush', 'concealed hand', 'single wait',
            ]),
            'thirteen orphans' => self::baris('Tiga Belas Yatim', 'Thirteen Orphans', '十三幺 (Thirteen Orphans)', 88, 'Limit hand', [
                'all types', 'concealed hand', 'single wait',
            ]),

            'all terminals' => self::baris('Semua Terminal (1 & 9)', 'All Terminals', '清幺九 (All Terminals)', 64, 'Limit hand', [
                'all terminals and honors', 'all pongs', 'outside hand', 'pong of terminals or honors', 'no honors',
            ]),
            'little four winds' => self::baris('Empat Angin Kecil', 'Little Four Winds', '小四喜 (Little Four Winds)', 64, 'Limit hand', [
                'big three winds', 'pong of terminals or honors',
            ]),
            'little three dragons' => self::baris('Tiga Naga Kecil', 'Little Three Dragons', '小三元 (Little Three Dragons)', 64, 'Limit hand', [
                'two dragon pongs', 'dragon pong',
            ]),
            'all honors' => self::baris('Semua Huruf', 'All Honors', '字一色 (All Honors)', 64, 'Limit hand', [
                'all terminals and honors', 'all pongs', 'outside hand', 'pong of terminals or honors', 'one voided suit',
            ]),
            'four concealed pongs' => self::baris('Empat Pong Tertutup', 'Four Concealed Pongs', '四暗刻 (Four Concealed Pongs)', 64, 'Limit hand', [
                'three concealed pongs', 'all pongs', 'concealed hand', 'two concealed pongs',
            ]),
            'pure terminal chi' => self::baris('Dua Naga Sejenis', 'Pure Terminal Chi', '一色双龙会 (Pure Terminal Chi)', 64, 'Limit hand', [
                'seven pairs', 'full flush', 'all chi', 'pure double chi', 'two terminal chi', 'no honors',
            ]),

            'quadruple chi' => self::baris('Empat Chi Kembar', 'Quadruple Chi', '一色四同顺 (Quadruple Chi)', 48, 'Limit hand', [
                'pure triple chi', 'pure shifted pongs', 'tile hog', 'pure double chi',
            ]),
            'four pure shifted pongs' => self::baris('Empat Pong Naik Sejenis', 'Four Pure Shifted Pongs', '一色四节高 (Four Pure Shifted Pongs)', 48, 'Limit hand', [
                'pure triple chi', 'pure shifted pongs', 'all pongs',
            ]),

            'four pure shifted chi' => self::baris('Empat Chi Bertingkat Sejenis', 'Four Pure Shifted Chi', '一色四步高 (Four Pure Shifted Chi)', 32, 'Limit hand', [
                'pure shifted chi', 'short straight', 'two terminal chi',
            ]),
            'three kongs' => self::baris('Tiga Kong', 'Three Kongs', '三杠 (Three Kongs)', 32, 'Limit hand', [
                'two concealed kongs', 'two melded kongs', 'concealed kong', 'melded kong',
            ]),
            'all terminals and honors' => self::baris('Terminal & Huruf', 'All Terminals and Honors', '混幺九 (All Terminals and Honors)', 32, 'Limit hand', [
                'all pongs', 'outside hand', 'pong of terminals or honors',
            ]),

            'seven pairs' => self::baris('Tujuh Pasang', 'Seven Pairs', '七对 (Seven Pairs)', 24, 'Combo Tangan', [
                'concealed hand', 'single wait',
            ]),
            'greater honors and knitted tiles' => self::baris('Tujuh Huruf & Ubin Rajut', 'Greater Honors and Knitted Tiles', '七星不靠 (Greater Honors and Knitted Tiles)', 24, 'Combo Tangan', [
                'lesser honors and knitted tiles', 'all types', 'concealed hand', 'single wait',
            ]),
            'all even pongs' => self::baris('Semua Pong Genap', 'All Even Pongs', '全双刻 (All Even Pongs)', 24, 'Combo Tangan', [
                'all pongs', 'all simples', 'no honors',
            ]),
            'full flush' => self::baris('Satu Jenis Murni', 'Full Flush', '清一色 (Full Flush)', 24, 'Combo Tangan', [
                'one voided suit', 'no honors',
            ]),
            'pure triple chi' => self::baris('Tiga Chi Kembar Sejenis', 'Pure Triple Chi', '一色三同顺 (Pure Triple Chi)', 24, 'Combo Tangan', [
                'pure shifted pongs', 'pure double chi',
            ]),
            'pure shifted pongs' => self::baris('Tiga Pong Naik Sejenis', 'Pure Shifted Pongs', '一色三节高 (Pure Shifted Pongs)', 24, 'Combo Tangan', [
                'pure triple chi',
            ]),
            'upper tiles' => self::baris('Semua Besar (7-9)', 'Upper Tiles', '全大 (Upper Tiles)', 24, 'Combo Tangan', [
                'upper four', 'no honors',
            ]),
            'middle tiles' => self::baris('Semua Tengah (4-6)', 'Middle Tiles', '全中 (Middle Tiles)', 24, 'Combo Tangan', [
                'all simples', 'no honors',
            ]),
            'lower tiles' => self::baris('Semua Kecil (1-3)', 'Lower Tiles', '全小 (Lower Tiles)', 24, 'Combo Tangan', [
                'lower four', 'no honors',
            ]),

            'pure straight' => self::baris('Naga Murni (1-9)', 'Pure Straight', '清龙 (Pure Straight)', 16, 'Combo Tangan', [
                'short straight', 'two terminal chi',
            ]),
            'three-suited terminal chi' => self::baris('Dua Naga Tiga Jenis', 'Three-Suited Terminal Chi', '三色双龙会 (Three-Suited Terminal Chi)', 16, 'Combo Tangan', [
                'all chi', 'mixed double chi', 'two terminal chi', 'no honors',
            ]),
            'pure shifted chi' => self::baris('Tiga Chi Bertingkat Sejenis', 'Pure Shifted Chi', '一色三步高 (Pure Shifted Chi)', 16, 'Combo Tangan'),
            'all fives' => self::baris('Semua Ada Lima', 'All Fives', '全带五 (All Fives)', 16, 'Combo Tangan', [
                'all simples', 'no honors',
            ]),
            'triple pong' => self::baris('Tiga Pong Angka Sama', 'Triple Pong', '三同刻 (Triple Pong)', 16, 'Combo Tangan', [
                'double pong',
            ]),
            'three concealed pongs' => self::baris('Tiga Pong Tertutup', 'Three Concealed Pongs', '三暗刻 (Three Concealed Pongs)', 16, 'Combo Tangan', [
                'two concealed pongs',
            ]),

            'lesser honors and knitted tiles' => self::baris('Huruf & Ubin Rajut', 'Lesser Honors and Knitted Tiles', '全不靠 (Lesser Honors and Knitted Tiles)', 12, 'Combo Tangan', [
                'all types', 'concealed hand', 'single wait',
            ]),
            'knitted straight' => self::baris('Naga Rajut', 'Knitted Straight', '组合龙 (Knitted Straight)', 12, 'Combo Tangan'),
            'upper four' => self::baris('Di Atas Lima (6-9)', 'Upper Four', '大于五 (Upper Four)', 12, 'Combo Tangan', [
                'no honors',
            ]),
            'lower four' => self::baris('Di Bawah Lima (1-4)', 'Lower Four', '小于五 (Lower Four)', 12, 'Combo Tangan', [
                'no honors',
            ]),
            'big three winds' => self::baris('Tiga Angin Besar', 'Big Three Winds', '三风刻 (Big Three Winds)', 12, 'Naga & Angin', [
                'pong of terminals or honors',
            ]),

            'mixed straight' => self::baris('Naga Campur', 'Mixed Straight', '花龙 (Mixed Straight)', 8, 'Combo Tangan'),
            'reversible tiles' => self::baris('Ubin Simetris', 'Reversible Tiles', '推不倒 (Reversible Tiles)', 8, 'Aturan Rumah', [
                'one voided suit',
            ]),
            'mixed triple chi' => self::baris('Tiga Chi Sama Tiga Jenis', 'Mixed Triple Chi', '三色三同顺 (Mixed Triple Chi)', 8, 'Combo Tangan', [
                'mixed double chi',
            ]),
            'mixed shifted pongs' => self::baris('Tiga Pong Naik Tiga Jenis', 'Mixed Shifted Pongs', '三色三节高 (Mixed Shifted Pongs)', 8, 'Combo Tangan'),
            'chicken hand' => self::baris('Tanpa Fan (Ayam)', 'Chicken Hand', '无番和 (Chicken Hand)', 8, 'Aturan Rumah'),
            'last tile draw' => self::baris('Tarik Ubin Terakhir Dinding', 'Last Tile Draw', '妙手回春 (Last Tile Draw)', 8, 'Cara Menang', [
                'self-drawn',
            ]),
            'last tile claim' => self::baris('Ambil Buangan Terakhir', 'Last Tile Claim', '海底捞月 (Last Tile Claim)', 8, 'Cara Menang'),
            'out with replacement tile' => self::baris('Menang dari Ganti Kong', 'Out with Replacement Tile', '杠上开花 (Out with Replacement Tile)', 8, 'Cara Menang', [
                'self-drawn',
            ]),
            'robbing the kong' => self::baris('Rebut Kong', 'Robbing the Kong', '抢杠和 (Robbing the Kong)', 8, 'Cara Menang', [
                'last tile',
            ]),

            'two concealed kongs' => self::baris('Dua Kong Tertutup', 'Two Concealed Kongs', '双暗杠 (Two Concealed Kongs)', 6, 'Combo Tangan', [
                'two concealed pongs', 'concealed kong',
            ]),
            'all pongs' => self::baris('Semua Pong', 'All Pongs', '碰碰和 (All Pongs)', 6, 'Combo Tangan'),
            'half flush' => self::baris('Satu Jenis Campur', 'Half Flush', '混一色 (Half Flush)', 6, 'Combo Tangan', [
                'one voided suit',
            ]),
            'mixed shifted chi' => self::baris('Tiga Chi Bertingkat Tiga Jenis', 'Mixed Shifted Chi', '三色三步高 (Mixed Shifted Chi)', 6, 'Combo Tangan'),
            'all types' => self::baris('Lima Jenis Lengkap', 'All Types', '五门齐 (All Types)', 6, 'Combo Tangan'),
            'melded hand' => self::baris('Semua Dari Buangan', 'Melded Hand', '全求人 (Melded Hand)', 6, 'Combo Tangan', [
                'single wait',
            ]),
            'two dragon pongs' => self::baris('Dua Pong Naga', 'Two Dragon Pongs', '双箭刻 (Two Dragon Pongs)', 6, 'Naga & Angin', [
                'dragon pong',
            ]),
            'concealed and melded kong' => self::baris('Kong Tertutup + Kong Terbuka', 'Concealed and Melded Kong', '明暗杠 (Concealed and Melded Kong)', 6, 'Combo Tangan', [
                'concealed kong', 'melded kong',
            ]),

            'outside hand' => self::baris('Semua Ada Ujung', 'Outside Hand', '全带幺 (Outside Hand)', 4, 'Combo Tangan'),
            'fully concealed hand' => self::baris('Tertutup & Tarik Sendiri', 'Fully Concealed Hand', '不求人 (Fully Concealed Hand)', 4, 'Cara Menang', [
                'concealed hand', 'self-drawn',
            ]),
            'two melded kongs' => self::baris('Dua Kong Terbuka', 'Two Melded Kongs', '双明杠 (Two Melded Kongs)', 4, 'Combo Tangan', [
                'melded kong',
            ]),
            'last tile' => self::baris('Ubin Terakhir Sejenis', 'Last Tile', '和绝张 (Last Tile)', 4, 'Cara Menang'),

            'dragon pong' => self::baris('Pong Naga', 'Dragon Pong', '箭刻 (Dragon Pong)', 2, 'Naga & Angin', [], true),
            'prevalent wind' => self::baris('Pong Angin Ronde', 'Prevalent Wind', '圈风刻 (Prevalent Wind)', 2, 'Naga & Angin'),
            'seat wind' => self::baris('Pong Angin Kursi', 'Seat Wind', '门风刻 (Seat Wind)', 2, 'Naga & Angin'),
            'concealed hand' => self::baris('Tangan Tertutup', 'Concealed Hand', '门前清 (Concealed Hand)', 2, 'Cara Menang'),
            'all chi' => self::baris('Semua Chi', 'All Chi', '平和 (All Chi)', 2, 'Combo Tangan', [
                'no honors',
            ]),
            'tile hog' => self::baris('Empat Ubin Tanpa Kong', 'Tile Hog', '四归一 (Tile Hog)', 2, 'Combo Tangan', [], true),
            'double pong' => self::baris('Dua Pong Angka Sama', 'Double Pong', '双同刻 (Double Pong)', 2, 'Combo Tangan', [], true),
            'two concealed pongs' => self::baris('Dua Pong Tertutup', 'Two Concealed Pongs', '双暗刻 (Two Concealed Pongs)', 2, 'Combo Tangan'),
            'concealed kong' => self::baris('Kong Tertutup', 'Concealed Kong', '暗杠 (Concealed Kong)', 2, 'Combo Tangan'),
            'all simples' => self::baris('Tanpa Ujung & Huruf', 'All Simples', '断幺 (All Simples)', 2, 'Combo Tangan', [
                'no honors',
            ]),

            'pure double chi' => self::baris('Dua Chi Kembar', 'Pure Double Chi', '一般高 (Pure Double Chi)', 1, 'Combo Tangan', [], true),
            'mixed double chi' => self::baris('Dua Chi Sama Beda Jenis', 'Mixed Double Chi', '喜相逢 (Mixed Double Chi)', 1, 'Combo Tangan', [], true),
            'short straight' => self::baris('Enam Berurutan', 'Short Straight', '连六 (Short Straight)', 1, 'Combo Tangan', [], true),
            'two terminal chi' => self::baris('Chi 123 + 789', 'Two Terminal Chi', '老少副 (Two Terminal Chi)', 1, 'Combo Tangan', [], true),
            'pong of terminals or honors' => self::baris('Pong Ujung / Angin', 'Pong of Terminals or Honors', '幺九刻 (Pong of Terminals or Honors)', 1, 'Naga & Angin', [], true),
            'melded kong' => self::baris('Kong Terbuka', 'Melded Kong', '明杠 (Melded Kong)', 1, 'Combo Tangan'),
            'one voided suit' => self::baris('Kurang Satu Jenis', 'One Voided Suit', '缺一门 (One Voided Suit)', 1, 'Combo Tangan'),
            'no honors' => self::baris('Tanpa Huruf', 'No Honors', '无字 (No Honors)', 1, 'Combo Tangan'),
            'edge wait' => self::baris('Tunggu Pinggir', 'Edge Wait', '边张 (Edge Wait)', 1, 'Cara Menang'),
            'closed wait' => self::baris('Tunggu Tengah', 'Closed Wait', '嵌张 (Closed Wait)', 1, 'Cara Menang'),
            'single wait' => self::baris('Tunggu Pasangan', 'Single Wait', '单钓将 (Single Wait)', 1, 'Cara Menang'),
            'self-drawn' => self::baris('Tarik Sendiri', 'Self-Drawn', '自摸 (Self-Drawn)', 1, 'Cara Menang'),
        ];
    }

    /**
     * Kode aturan yang dipakai sebagai penanda mesin MCR.
     */
    public const KODE_MARKER = 'mcr';

    /**
     * @param  array<int, string>  $menggantikan
     * @return array{nama: string, inggris: string, label: string, faan: int, kategori: string, menggantikan: array<int, string>, per_kejadian: bool}
     */
    private static function baris(
        string $nama,
        string $inggris,
        string $label,
        int $faan,
        string $kategori,
        array $menggantikan = [],
        bool $perKejadian = false,
    ): array {
        return [
            'nama' => $nama,
            'inggris' => $inggris,
            'label' => $label,
            'faan' => $faan,
            'kategori' => $kategori,
            'menggantikan' => $menggantikan,
            'per_kejadian' => $perKejadian,
        ];
    }
}
