<?php

namespace App\Services;

use App\Models\Aturanmahjong;
use App\Models\Faanhand;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;

/**
 * Membaca aturan faan yang dikelola dari admin panel.
 *
 * Sumber nilai faan berasal dari tabel `faanhands`, sedangkan definisi bawaan
 * (`FaanRuleDefinition`) memberi syarat, label, dan metadata default untuk
 * aturan yang dikenal. Scoring memakai `kode` kanonik, bukan teks `inggris`.
 */
class AturanFaanService
{
    /**
     * Metadata checkbox kondisi menang (kejadian spesial) untuk halaman Point
     * dan Meja. Kunci array adalah kunci faan kanonik.
     *
     * @var array<string, array{key: string, label: string, hint: string}>
     */
    public const KONDISI_TANGAN = [
        self::KUNCI_SELF_DRAW => ['key' => 'selfDraw', 'label' => 'Menang sendiri', 'hint' => 'Self Draw'],
        self::KUNCI_CONCEALED_HAND => ['key' => 'concealed', 'label' => 'Kartu tertutup', 'hint' => 'Concealed Hand'],
        self::KUNCI_THREE_CONCEALED_PUNGS => ['key' => 'threeConcealedPungs', 'label' => 'Tiga pong tertutup', 'hint' => 'Three Concealed Pungs'],
        self::KUNCI_NO_FLOWERS => ['key' => 'noFlowers', 'label' => 'Tanpa bunga', 'hint' => 'No Flowers'],
        self::KUNCI_LAST_TILE => ['key' => 'lastTile', 'label' => 'Tiles terakhir dari tengah', 'hint' => 'Tiles terakhir di tengah atau buangan terakhir'],
        self::KUNCI_ROBBING_THE_KONG => ['key' => 'robbingKong', 'label' => 'Merebut kong', 'hint' => 'Robbing Kong'],
        self::KUNCI_WIN_ON_KONG_REPLACEMENT => ['key' => 'kongReplacement', 'label' => 'Kartu pengganti kong', 'hint' => 'Kong Replacement'],
        self::KUNCI_WIN_ON_DOUBLE_KONG => ['key' => 'doubleKong', 'label' => 'Kong dobel', 'hint' => 'Double Kong — tidak digabung ganti kong'],
        self::KUNCI_WIN_ON_BONUS_REPLACEMENT => ['key' => 'bonusReplacement', 'label' => 'Kartu pengganti bunga', 'hint' => 'Bonus Replacement'],
        self::KUNCI_HEAVENLY_HAND => ['key' => 'heavenly', 'label' => 'Menang dari tangan awal', 'hint' => 'Heavenly Hand · dealer Timur'],
        self::KUNCI_EARTHLY_HAND => ['key' => 'earthly', 'label' => 'Menang giliran pertama', 'hint' => 'Earthly Hand · tarik sendiri · bukan dealer'],
        self::KUNCI_BLESSING_OF_MAN => ['key' => 'blessing', 'label' => 'Menang buangan putaran pertama', 'hint' => 'Blessing Of Man · buangan non-dealer · tanpa Chi/Pong/Kong'],
        self::KUNCI_SINGLE_WAIT => ['key' => 'singleWait', 'label' => 'Tunggu satu ubin', 'hint' => 'Single Wait · hanya satu ubin yang melengkapi tangan'],
        self::KUNCI_FULLY_EXPOSED => ['key' => 'fullyExposed', 'label' => 'Semua dari buangan', 'hint' => 'Fully Exposed · tangan terbuka, menang ubin pasangan'],
    ];

    public const KUNCI_CHOW = 'all chow';

    public const KUNCI_PUNG = 'all pungs';

    public const KUNCI_KONG = 'kong';

    public const KUNCI_ALL_KONGS = 'all kongs';

    public const KUNCI_CONCEALED_HAND = 'concealed hand';

    public const KUNCI_FULLY_CONCEALED = 'fully concealed self draw';

    public const KUNCI_MIXED_ONE_SUIT = 'mixed one suit';

    public const KUNCI_PURE_ONE_SUIT = 'pure one suit';

    public const KUNCI_MIXED_TERMINALS = 'mixed terminals';

    public const KUNCI_ALL_HONOURS = 'all honours';

    public const KUNCI_ALL_TERMINALS = 'all terminals';

    public const KUNCI_SEAT_WIND_PUNG = 'seat wind pung';

    public const KUNCI_PREVAILING_WIND_PUNG = 'prevailing wind pung';

    public const KUNCI_RED_DRAGON_PUNG = 'red dragon pung';

    public const KUNCI_GREEN_DRAGON_PUNG = 'green dragon pung';

    public const KUNCI_WHITE_DRAGON_PUNG = 'white dragon pung';

    public const KUNCI_SMALL_THREE_DRAGONS = 'small three dragons';

    public const KUNCI_BIG_THREE_DRAGONS = 'big three dragons';

    public const KUNCI_SMALL_FOUR_WINDS = 'small four winds';

    public const KUNCI_BIG_FOUR_WINDS = 'big four winds';

    public const KUNCI_JADE_DRAGON = 'jade dragon';

    public const KUNCI_PONG_1_9 = 'pong 1 9';

    public const KUNCI_THREE_CONCEALED_PUNGS = 'three concealed pungs';

    public const KUNCI_SINGLE_WAIT = 'single wait';

    public const KUNCI_FULLY_EXPOSED = 'fully exposed';

    public const KUNCI_FOUR_INTO_ONE = 'four into one';

    public const KUNCI_EACH_JOKER = 'each joker';

    public const KUNCI_FOUR_CONCEALED_PUNGS = 'four concealed pungs';

    public const KUNCI_SEVEN_PAIRS = 'seven pairs';

    public const KUNCI_THIRTEEN_ORPHANS = 'thirteen orphans';

    public const KUNCI_NINE_GATES = 'nine gates';

    public const KUNCI_PAIR_258 = '258 pair';

    public const KUNCI_SELF_DRAW = 'self draw';

    public const KUNCI_NO_FLOWERS = 'no flowers';

    public const KUNCI_OWN_FLOWERS = 'own flowers';

    public const KUNCI_OWN_SEASON = 'own season';

    public const KUNCI_LAST_TILE = 'last tile';

    public const KUNCI_ROBBING_THE_KONG = 'robbing the kong';

    public const KUNCI_WIN_ON_KONG_REPLACEMENT = 'win on kong replacement';

    public const KUNCI_WIN_ON_DOUBLE_KONG = 'win on double kong';

    public const KUNCI_WIN_ON_BONUS_REPLACEMENT = 'win on bonus replacement';

    public const KUNCI_HEAVENLY_HAND = 'heavenly hand';

    public const KUNCI_EARTHLY_HAND = 'earthly hand';

    public const KUNCI_BLESSING_OF_MAN = 'blessing of man';

    /**
     * Ejaan lama di database tetap dikenali supaya aturan yang sudah tersimpan
     * tidak perlu di-seed ulang ketika nama Inggrisnya diperbaiki.
     *
     * @var array<string, string>
     */
    private const ALIAS_KUNCI_FAAN = [
        'wind on double kong' => self::KUNCI_WIN_ON_DOUBLE_KONG,
        'win on flower replacement' => self::KUNCI_WIN_ON_BONUS_REPLACEMENT,
        'pair 2 5 8' => self::KUNCI_PAIR_258,
        'pasangan 2 5 8' => self::KUNCI_PAIR_258,
        'naga giok' => self::KUNCI_JADE_DRAGON,
        'min max pong' => self::KUNCI_PONG_1_9,
        'pong 1 & 9' => self::KUNCI_PONG_1_9,
        'all green hand' => 'all green',
        'big four wind' => self::KUNCI_BIG_FOUR_WINDS,
        'small four wind' => self::KUNCI_SMALL_FOUR_WINDS,
    ];

    private ?Aturanmahjong $aturanAktif = null;

    private ?Aturanmahjong $aturanTerpilih = null;

    private ?Aturanmahjong $konfigurasiAturan = null;

    private ?array $konfigurasi = null;

    private bool $pakaiJoker = false;

    /**
     * Aturan mahjong aktif yang dipakai untuk perhitungan faan.
     */
    public function aturanAktif(): ?Aturanmahjong
    {
        if ($this->aturanAktif === null) {
            $this->aturanAktif = Aturanmahjong::query()
                ->with([
                    'aturanDasarFaans' => fn (Relation $query): Relation => $query->orderBy('id'),
                    'faanHands' => fn (Relation $query): Relation => $query->orderBy('id'),
                    'faanHands.kategoriFaan' => fn (Relation $query): Relation => $query->orderBy('id'),
                ])
                ->where('is_active', true)
                ->orderBy('id')
                ->first();
        }

        return $this->aturanAktif;
    }

    public function gunakanAturan(?Aturanmahjong $aturan): void
    {
        $this->aturanTerpilih = $aturan;
    }

    /**
     * Pilih nilai point saat tangan memakai joker. Hanya dipakai PB ORAMA;
     * mode lain selalu memakai nilai tanpa joker.
     */
    public function gunakanJoker(bool $aktif): void
    {
        if ($this->pakaiJoker === $aktif) {
            return;
        }

        $this->pakaiJoker = $aktif;
        $this->konfigurasi = null;
    }

    public function memakaiJoker(): bool
    {
        return $this->pakaiJoker;
    }

    private function konfigurasi(?Aturanmahjong $aturan = null): array
    {
        $target = $aturan ?? $this->aturanTerpilih ?? $this->aturanAktif();

        if ($this->konfigurasi === null || (string) ($this->konfigurasiAturan?->id ?? '') !== $this->konfigurasiKunci($target)) {
            $this->muatKonfigurasi($target);
        }

        return $this->konfigurasi;
    }

    private function konfigurasiKunci(?Aturanmahjong $aturan): string
    {
        if ($aturan !== null) {
            return (string) $aturan->id;
        }

        return '';
    }

    private function muatKonfigurasi(?Aturanmahjong $aturan): void
    {
        $aturan = $aturan ?? $this->aturanAktif();

        $dasar = $aturan?->aturanDasarFaans->first();
        $minimalFaan = max(0, (int) ($dasar?->minimal_faan ?? 0));
        $batasFaan = max($minimalFaan, (int) ($dasar?->batas_faan ?? 0));
        $hitungKelipatan = (bool) ($dasar?->hitung_kelipatan ?? false);
        $poinDasar = max(1, (int) ($dasar?->poin_dasar ?? 1));
        $pangkat = max(1.0, (float) ($dasar?->pangkat ?? 2));
        $faanDasar = max(0, (int) ($dasar?->faan_dasar ?? 0));
        $minimalPoint = max(0, (int) ($dasar?->minimal_point ?? 0));
        $maksimalPoint = $dasar?->maksimal_point !== null
            ? max($minimalPoint, (int) $dasar->maksimal_point)
            : null;
        $sistemPenilaian = match ((string) ($aturan?->sistem_penilaian ?? '')) {
            MahjongCombinationService::MODE_HK => MahjongCombinationService::MODE_HK,
            MahjongCombinationService::MODE_MCR => MahjongCombinationService::MODE_MCR,
            MahjongCombinationService::MODE_PB_ORMA => MahjongCombinationService::MODE_PB_ORMA,
            default => MahjongCombinationService::MODE_CHICKEN,
        };
        $faans = [];
        $limitHands = [];
        $kombinasiCustom = [];
        $namaFaans = [];
        $daftarAturan = [];

        foreach ($aturan?->faanHands ?? [] as $faanHand) {
            if ($faanHand->is_active === false) {
                continue;
            }

            $kode = $this->kunciBaris($faanHand);
            if ($kode === '') {
                continue;
            }

            $definisi = FaanRuleDefinition::untukKode($kode);
            $pola = self::normalisasiPolaKartu((string) $faanHand->pola_kartu) ?? '';
            $syarat = is_array($faanHand->syarat)
                ? (self::normalisasiSyaratKombinasi($faanHand->syarat) ?? [])
                : [];
            if ($syarat === [] && $definisi !== null) {
                $syarat = is_array($definisi['syarat'] ?? null) ? $definisi['syarat'] : [];
            }

            $adalahLimitHand = strtolower((string) $faanHand->kategoriFaan?->nama) === 'limit hand';
            $nama = trim((string) $faanHand->nama_faan);
            $nama = $nama !== '' ? $nama : (string) ($definisi['nama'] ?? 'Faan Hand #'.$faanHand->id);
            $labelHasil = trim((string) ($faanHand->label_hasil ?? ''));
            if ($labelHasil === '' && $definisi !== null) {
                $labelHasil = (string) ($definisi['label_hasil'] ?? $nama);
            }
            $labelHasil = $labelHasil !== '' ? $labelHasil : $nama;
            $menggantikan = is_array($faanHand->menggantikan) ? $faanHand->menggantikan : ($definisi['menggantikan'] ?? []);
            $menggantikan = array_values(array_filter(array_map(fn ($item): string => $this->kunciAturan((string) $item), is_array($menggantikan) ? $menggantikan : [])));
            $kelompokEksklusif = trim((string) ($faanHand->kelompok_eksklusif ?? ''));
            if ($kelompokEksklusif === '' && $definisi !== null) {
                $kelompokEksklusif = (string) ($definisi['kelompok_eksklusif'] ?? '');
            }
            $perKejadian = $faanHand->per_kejadian;
            if ($perKejadian === null && $definisi !== null && array_key_exists('per_kejadian', $definisi)) {
                $perKejadian = (bool) $definisi['per_kejadian'];
            }
            $perKejadian = (bool) $perKejadian;

            $faanTanpaJoker = (int) $faanHand->faan;
            $pointPakaiJoker = $faanHand->point_pakai_joker !== null
                ? (int) $faanHand->point_pakai_joker
                : null;
            $faanEfektif = $this->pakaiJoker && $pointPakaiJoker !== null
                ? $pointPakaiJoker
                : $faanTanpaJoker;

            $aturanRow = [
                'kode' => $kode,
                'nama' => $nama,
                'inggris' => trim((string) $faanHand->inggris),
                'label_hasil' => $labelHasil,
                'pola' => $pola,
                'syarat' => $syarat,
                'faan' => $faanEfektif,
                'faan_tanpa_joker' => $faanTanpaJoker,
                'faan_pakai_joker' => $pointPakaiJoker ?? $faanTanpaJoker,
                'limit' => $adalahLimitHand,
                'kategori' => trim((string) $faanHand->kategoriFaan?->nama),
                'kelompok_eksklusif' => $kelompokEksklusif,
                'menggantikan' => $menggantikan,
                'per_kejadian' => $perKejadian,
                'definisi' => $definisi !== null,
            ];

            $daftarAturan[$kode] = $aturanRow;

            // Semua row aktif punya nilai faan; chicken mode dan UI butuh ini.
            $faans[$kode] = $faanEfektif;
            $limitHands[$kode] = $adalahLimitHand;
            $namaFaans[$kode] = $nama;

            // Custom rule: punya pola/syarat yang bukan definisi bawaan murni?
            // Definisi bawaan dengan syarat/pola juga harus masuk sebagai aturan deklaratif,
            // tetapi untuk kompatibilitas lama, custom/pola rows tetap dipertahankan sebagai kombinasiCustom.
            $adalahCustom = $definisi === null && ($pola !== '' || $syarat !== [] || trim((string) $faanHand->pola_kartu) !== '' || is_array($faanHand->syarat));
            if ($adalahCustom || (($pola !== '' || $syarat !== []) && $definisi === null)) {
                $kombinasiCustom[] = $aturanRow;
            }
        }

        $this->konfigurasi = [
            'minimal_faan' => $minimalFaan,
            'batas_faan' => $batasFaan,
            'hitung_kelipatan' => $hitungKelipatan,
            'poin_dasar' => $poinDasar,
            'pangkat' => $pangkat,
            'faan_dasar' => $faanDasar,
            'minimal_point' => $minimalPoint,
            'maksimal_point' => $maksimalPoint,
            'faans' => $faans,
            'limit_hands' => $limitHands,
            'kombinasi_custom' => $kombinasiCustom,
            'aturan' => $daftarAturan,
            'nama_aturan' => $aturan?->nama_aturan,
            'sistem_penilaian' => $sistemPenilaian,
            'memakai_joker' => $this->pakaiJoker,
            'terkonfigurasi' => $aturan !== null
                && $dasar !== null
                && ($faans !== [] || $kombinasiCustom !== [] || $daftarAturan !== []),
            'nama_faans' => $namaFaans,
        ];
        $this->konfigurasiAturan = $aturan;
    }

    /**
     * Tentukan kunci kanonik sebuah baris Faan Hand.
     *
     * Admin tidak perlu hafal kode internal: kode, nama Inggris, lalu nama
     * combo dicoba berurutan. Baris yang kodenya salah ejaan tetapi namanya
     * cocok dengan definisi bawaan tetap dikenali.
     */
    public function kunciBaris(Faanhand $faanHand): string
    {
        $kandidat = [
            (string) $faanHand->kode,
            (string) $faanHand->inggris,
            (string) $faanHand->nama_faan,
        ];

        $kunciPertama = '';

        foreach ($kandidat as $nilai) {
            $kunci = $this->kunci($nilai);
            if ($kunci === '') {
                continue;
            }

            if ($kunciPertama === '') {
                $kunciPertama = $kunci;
            }

            if (FaanRuleDefinition::untukKode($kunci) !== null) {
                return $kunci;
            }

            $kanonik = FaanRuleDefinition::kunciDariNama($nilai);
            if ($kanonik !== null) {
                return $kanonik;
            }
        }

        return $kunciPertama;
    }

    public function terkonfigurasi(?Aturanmahjong $aturan = null): bool
    {
        return $this->konfigurasi($aturan)['terkonfigurasi'];
    }

    public function namaAturan(?Aturanmahjong $aturan = null): ?string
    {
        return $this->konfigurasi($aturan)['nama_aturan'];
    }

    /**
     * Sistem penilaian yang dipakai halaman point berdasarkan aturan aktif.
     */
    public function modePenilaian(?Aturanmahjong $aturan = null): string
    {
        return $this->konfigurasi($aturan)['sistem_penilaian'];
    }

    public function minimalFaan(?Aturanmahjong $aturan = null): int
    {
        return $this->konfigurasi($aturan)['minimal_faan'];
    }

    public function batasFaan(?Aturanmahjong $aturan = null): int
    {
        return $this->konfigurasi($aturan)['batas_faan'];
    }

    /**
     * HK klasik memakai tabel kelipatan ketika pengaturan ini aktif.
     */
    public function hitungKelipatan(?Aturanmahjong $aturan = null): bool
    {
        return $this->konfigurasi($aturan)['hitung_kelipatan'];
    }

    public function poinDasar(?Aturanmahjong $aturan = null): int
    {
        return $this->konfigurasi($aturan)['poin_dasar'];
    }

    public function pangkat(?Aturanmahjong $aturan = null): float
    {
        return $this->konfigurasi($aturan)['pangkat'];
    }

    public function faanDasar(?Aturanmahjong $aturan = null): int
    {
        return $this->konfigurasi($aturan)['faan_dasar'];
    }

    /**
     * Batas minimal point untuk sistem penilaian PB ORAMA.
     */
    public function minimalPoint(?Aturanmahjong $aturan = null): int
    {
        return $this->konfigurasi($aturan)['minimal_point'];
    }

    /**
     * Batas maksimal point PB ORAMA. Null berarti tanpa batas maksimal.
     */
    public function maksimalPoint(?Aturanmahjong $aturan = null): ?int
    {
        return $this->konfigurasi($aturan)['maksimal_point'];
    }

    public function modePbOrama(?Aturanmahjong $aturan = null): bool
    {
        return $this->konfigurasi($aturan)['sistem_penilaian'] === MahjongCombinationService::MODE_PB_ORAMA;
    }

    /**
     * Hitung poin HK dari total faan.
     *
     * Rumus: poin = poin_dasar × pangkat^(faan − faan_dasar).
     * Ketika sistem point tidak aktif, poin sama dengan jumlah faan.
     */
    public function poinFaan(int $faan, ?Aturanmahjong $aturan = null): int
    {
        $konfigurasi = $this->konfigurasi($aturan);

        if (! $konfigurasi['hitung_kelipatan']) {
            return $faan;
        }

        return $this->hitungPoinKelipatan(
            $faan,
            (int) $konfigurasi['poin_dasar'],
            (float) $konfigurasi['pangkat'],
            (int) $konfigurasi['faan_dasar'],
        );
    }

    /**
     * Poin kelipatan: poin = poin_dasar × pangkat^(faan − faan_dasar).
     */
    private function hitungPoinKelipatan(int $faan, int $poinDasar, float $pangkat, int $faanDasar): int
    {
        $selisih = max(0, $faan - $faanDasar);
        $poin = $poinDasar * ($pangkat ** $selisih);

        if (! is_finite($poin) || $poin >= PHP_INT_MAX) {
            return PHP_INT_MAX;
        }

        return (int) round($poin);
    }

    public function faan(string $kunci, ?Aturanmahjong $aturan = null): int
    {
        return $this->konfigurasi($aturan)['faans'][$kunci] ?? 0;
    }

    /**
     * Apakah faan ini dipilih pada aturan aktif. Dipakai supaya pola yang
     * tidak dikonfigurasi tidak tampil dengan nilai 0.
     */
    public function punyaFaan(string $kunci, ?Aturanmahjong $aturan = null): bool
    {
        return array_key_exists($kunci, $this->konfigurasi($aturan)['faans']);
    }

    /**
     * Nama faan yang diatur admin (`nama_faan` di faanhands) untuk kunci ini,
     * supaya hasil perhitungan bisa menampilkan nama dari Faan Hand, bukan
     * label hardcoded.
     */
    public function namaFaan(string $kunci, ?Aturanmahjong $aturan = null): ?string
    {
        $nama = $this->konfigurasi($aturan)['nama_faans'][$kunci] ?? null;

        return $nama !== null && $nama !== '' ? $nama : null;
    }

    /**
     * Daftar kondisi tangan yang benar-benar dikonfigurasi pada aturan aktif.
     * Checkbox tanpa faan sengaja disembunyikan.
     *
     * @return array<int, array{key: string, label: string, hint: string, faan: int}>
     */
    public function kondisiTangan(?Aturanmahjong $aturan = null): array
    {
        $daftar = [];

        if ($this->modePenilaian($aturan) === MahjongCombinationService::MODE_PB_ORMA) {
            // ORAMA tidak memakai faan keys HK; kondisi inti bisa diisi
            // walaupun kombinasi pendukungnya tidak aktif.
            return [
                ['key' => 'selfDraw', 'label' => 'Menang sendiri', 'hint' => 'ZI-MO · +1 + Pure Win; conversion 8x', 'faan' => 1],
                ['key' => 'concealed', 'label' => 'Kartu tertutup', 'hint' => 'Closed Hand; tidak ada set terbuka', 'faan' => 1],
            ];
        }

        foreach (self::KONDISI_TANGAN as $kunciFaan => $metadata) {
            if (! $this->punyaFaan($kunciFaan, $aturan)) {
                continue;
            }

            $faan = $this->faan($kunciFaan, $aturan);
            if ($faan <= 0) {
                continue;
            }

            $daftar[] = [
                ...$metadata,
                'label' => $this->namaFaan($kunciFaan, $aturan) ?? $metadata['label'],
                'faan' => $faan,
            ];
        }

        return $daftar;
    }

    /**
     * Pola yang masuk kategori Limit hand menggantikan faan biasa.
     */
    public function adalahLimitHand(string $kunci, ?Aturanmahjong $aturan = null): bool
    {
        return $this->konfigurasi($aturan)['limit_hands'][$kunci] ?? false;
    }

    /**
     * @return array<string, int>
     */
    public function faanValues(?Aturanmahjong $aturan = null): array
    {
        return $this->konfigurasi($aturan)['faans'];
    }

    /**
     * Semua aturan aktif yang sudah dinormalisasi, di-key dengan kode kanonik.
     *
     * @return array<string, array<string, mixed>>
     */
    public function daftarAturan(): array
    {
        return $this->konfigurasi()['aturan'];
    }

    /**
     * Semua aturan mahjong yang aktif, dipakai halaman user untuk memilih
     * aturan mana yang dipakai perhitungan faan.
     *
     * @return array<int, array{id: int, kode: string, nama: string, sistem_penilaian: string, minimal_faan: int, batas_faan: int, hitung_kelipatan: bool, poin_dasar: int, pangkat: float, faan_dasar: int, contoh_3_faan: int, minimal_point: int, maksimal_point: int|null}>
     */
    public function daftarAturanAktif(): array
    {
        return Aturanmahjong::query()
            ->with('aturanDasarFaans')
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'kode', 'nama_aturan', 'sistem_penilaian'])
            ->map(function (Aturanmahjong $aturan): array {
                $dasar = $aturan->aturanDasarFaans->first();
                $minimalFaan = max(0, (int) ($dasar?->minimal_faan ?? 0));
                $batasFaan = max($minimalFaan, (int) ($dasar?->batas_faan ?? 0));
                $hitungKelipatan = (bool) ($dasar?->hitung_kelipatan ?? false);
                $poinDasar = max(1, (int) ($dasar?->poin_dasar ?? 1));
                $pangkat = max(1.0, (float) ($dasar?->pangkat ?? 2));
                $faanDasar = max(0, (int) ($dasar?->faan_dasar ?? 0));
                $minimalPoint = max(0, (int) ($dasar?->minimal_point ?? 0));
                $maksimalPoint = $dasar?->maksimal_point !== null
                    ? max($minimalPoint, (int) $dasar->maksimal_point)
                    : null;

                return [
                    'id' => (int) $aturan->id,
                    'kode' => (string) $aturan->kode,
                    'nama' => (string) ($aturan->nama_aturan ?? ''),
                    'sistem_penilaian' => (string) ($aturan->sistem_penilaian ?? ''),
                    'minimal_faan' => $minimalFaan,
                    'batas_faan' => $batasFaan,
                    'hitung_kelipatan' => $hitungKelipatan,
                    'poin_dasar' => $poinDasar,
                    'pangkat' => $pangkat,
                    'faan_dasar' => $faanDasar,
                    'contoh_3_faan' => $hitungKelipatan
                        ? $this->hitungPoinKelipatan(3, $poinDasar, $pangkat, $faanDasar)
                        : 3,
                    'minimal_point' => $minimalPoint,
                    'maksimal_point' => $maksimalPoint,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Ambil satu aturan aktif berdasarkan kode kanonik atau alias.
     *
     * @return array<string, mixed>|null
     */
    public function aturan(string $kode): ?array
    {
        $kode = $this->kunci($kode);

        return $this->konfigurasi()['aturan'][$kode] ?? null;
    }

    /**
     * Kombinasi susunan kartu yang dibuat sendiri oleh admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public function kombinasiCustom(): array
    {
        return $this->konfigurasi()['kombinasi_custom'];
    }

    /**
     * Normalisasi pola seperti "pung:z1, chow:w3, pair:t2" menjadi token yang
     * diurutkan, sehingga urutan input dari admin tidak memengaruhi pencocokan.
     */
    public static function normalisasiPolaKartu(string $pola): ?string
    {
        $pola = trim($pola);

        if ($pola === '') {
            return null;
        }

        $tokens = preg_split('/\s*[,;|]\s*/', Str::of($pola)->lower()->ascii()->value()) ?: [];
        $tokens = array_values(array_filter(array_map('trim', $tokens), fn (string $token): bool => $token !== ''));

        if ($tokens === [] || count($tokens) > 5) {
            return null;
        }

        $hasil = [];

        foreach ($tokens as $token) {
            $bagian = preg_split('/\s*[:=]\s*|\s+/', $token, 2) ?: [];
            $jenis = self::normalisasiJenisGrup($bagian[0] ?? '');
            $kode = isset($bagian[1]) ? MahjongCombinationService::validasiKodeUbin($bagian[1]) : null;

            if ($jenis === null) {
                return null;
            }

            if (isset($bagian[1]) && $kode === null) {
                return null;
            }

            if ($kode !== null) {
                if ($jenis === 'chow') {
                    if (! preg_match('/^([wtb])([1-9])$/', $kode, $matches) || (int) $matches[2] > 7) {
                        return null;
                    }
                } elseif ($kode[0] === 'f') {
                    return null;
                }

                $hasil[] = $jenis.':'.$kode;

                continue;
            }

            $hasil[] = $jenis;
        }

        sort($hasil);

        return implode(',', $hasil);
    }

    /**
     * Daftar kunci syarat yang dikenal per kategori picker.
     *
     * @var array<string, array<int, string>>
     */
    private const SYARAT_DIPERBOLEHKAN = [
        'ubin' => [
            'satu_jenis', 'satu_jenis_honor', 'semua_honor', 'semua_terminal', 'ujung_honor',
            'tanpa_honor', 'semua_tengah', 'jumlah_jenis', 'lima_jenis', 'ada_ubin', 'tanpa_ubin',
            'setiap_joker', 'empat_jadi_satu',
        ],
        'set' => [
            'pung_dari', 'semua_pung', 'semua_chow', 'ada_kong', 'pasangan_dari',
            'jenis_set', 'chi_tertentu', 'chi_kembar', 'chi_ujung', 'straight', 'pung_berurutan', 'bentuk',
            'pong_1_9', 'setiap_set_ujung',
        ],
        'menang' => [
            'tarik_sendiri', 'buangan', 'ubin_menang', 'tunggu_satu', 'tertutup', 'terbuka',
            'rebut_kong', 'ganti_kong', 'kong_ganda', 'ganti_bunga',
            'kartu_terakhir', 'menang_surga', 'menang_bumi', 'menang_buangan_pertama',
            'tiga_pong_tertutup', 'ada_joker', 'jumlah_joker',
            'single_wait', 'fully_exposed',
        ],
        'bunga' => ['jumlah_bunga', 'bunga_sendiri', 'tanpa_bunga'],
        'gabungan' => ['salah_satu', 'semua'],
    ];

    /**
     * Daftar syarat yang ditampilkan sebagai picker di wizard admin.
     *
     * Field mengikuti syarat di Tilerank: tiap kondisi punya input sendiri,
     * bukan hanya teks label. `tile` menerima kode ubin, `of` menerima kelompok
     * ubin atau satu kode ubin.
     *
     * @return array<int, array{kunci: string, label: string, deskripsi: string, daftar: array<int, array{kunci: string, label: string, deskripsi: string, opsi: array<int, array<string, mixed>>}>}>
     */
    public static function daftarSyaratKombinasi(): array
    {
        $pilihanSuit = [
            ['nilai' => 'any', 'label' => 'Jenis apa saja'],
            ['nilai' => 'w', 'label' => 'Karakter'],
            ['nilai' => 't', 'label' => 'Bulat'],
            ['nilai' => 'b', 'label' => 'Bambu'],
        ];
        $suit = static fn (string $label = 'Jenis angka') => [
            ['kunci' => 'suit', 'label' => $label, 'tipe' => 'select', 'default' => 'any', 'pilihan' => $pilihanSuit],
        ];
        $grupUbin = [
            ['nilai' => 'any', 'label' => 'Apa saja'],
            ['nilai' => 'dragon', 'label' => 'Naga apa saja'],
            ['nilai' => 'wind', 'label' => 'Angin apa saja'],
            ['nilai' => 'seat-wind', 'label' => 'Angin kursi sendiri'],
            ['nilai' => 'round-wind', 'label' => 'Angin putaran'],
            ['nilai' => 'honour', 'label' => 'Angin & naga'],
            ['nilai' => 'terminal', 'label' => 'Ujung (1 atau 9)'],
            ['nilai' => 'simple', 'label' => 'Tengah (2-8)'],
            ['nilai' => 'suited', 'label' => 'Angka'],
            ['nilai' => 'pair258', 'label' => 'Pasangan 2/5/8'],
            ['nilai' => 'w', 'label' => 'Karakter'],
            ['nilai' => 't', 'label' => 'Bulat'],
            ['nilai' => 'b', 'label' => 'Bambu'],
        ];
        $grupUbinTanpaAny = array_values(array_filter(
            $grupUbin,
            fn (array $grup): bool => $grup['nilai'] !== 'any',
        ));
        $grupChow = [
            ['nilai' => 'any', 'label' => 'Apa saja'],
            ['nilai' => 'suited', 'label' => 'Angka'],
            ['nilai' => 'w', 'label' => 'Karakter'],
            ['nilai' => 't', 'label' => 'Bulat'],
            ['nilai' => 'b', 'label' => 'Bambu'],
            ['nilai' => 'terminal', 'label' => 'Ujung (1 atau 9)'],
            ['nilai' => 'simple', 'label' => 'Tengah (2-8)'],
        ];
        $grupBonus = [
            ['nilai' => 'any', 'label' => 'Bunga/musim apa saja'],
            ['nilai' => 'flower', 'label' => 'Bunga'],
            ['nilai' => 'season', 'label' => 'Musim'],
            ['nilai' => 'own', 'label' => 'Sendiri (nomor kursi)'],
            ['nilai' => 'own-flower', 'label' => 'Bunga sendiri'],
            ['nilai' => 'own-season', 'label' => 'Musim sendiri'],
        ];
        $dari = static fn (array $pilihan, string $label = 'Dari ubin', string $default = 'any'): array => [
            ['kunci' => 'of', 'label' => $label, 'tipe' => 'tile', 'default' => $default, 'pilihan' => $pilihan],
        ];
        $tile = static fn (string $label = 'Ubin tertentu', string $default = 'w1'): array => [
            ['kunci' => 'tile', 'label' => $label, 'tipe' => 'tile', 'default' => $default],
        ];
        $hitung = static fn (string $op, int $n, int $maks): array => [
            [
                'kunci' => 'op',
                'label' => 'Operasi',
                'tipe' => 'select',
                'default' => $op,
                'pilihan' => [
                    ['nilai' => 'min', 'label' => 'Minimal'],
                    ['nilai' => 'eq', 'label' => 'Tepat'],
                    ['nilai' => 'max', 'label' => 'Maksimal'],
                ],
            ],
            ['kunci' => 'n', 'label' => 'Jumlah', 'tipe' => 'number', 'default' => $n, 'maks' => $maks],
        ];
        $tertutup = static fn (): array => [[
            'kunci' => 'concealed',
            'label' => 'Hanya yang tertutup',
            'tipe' => 'checkbox',
            'default' => false,
        ]];
        $jenisSet = [
            ['nilai' => 'pung', 'label' => 'Pong/Kong'],
            ['nilai' => 'kong', 'label' => 'Kong saja'],
            ['nilai' => 'chow', 'label' => 'Chi'],
            ['nilai' => 'pair', 'label' => 'Pasangan'],
        ];

        return [
            [
                'kunci' => 'ubin',
                'label' => 'Ubin',
                'deskripsi' => 'Sifat dan jumlah ubin dalam tangan.',
                'daftar' => [
                    ['kunci' => 'satu_jenis', 'label' => 'Semua ubin satu jenis', 'deskripsi' => 'Pilih jenis angkanya, atau biarkan apa saja.', 'opsi' => $suit()],
                    ['kunci' => 'satu_jenis_honor', 'label' => 'Satu jenis + Angin & Naga', 'deskripsi' => 'Satu jenis angka boleh dicampur angin/naga.', 'opsi' => $suit()],
                    ['kunci' => 'semua_honor', 'label' => 'Semua ubin huruf', 'deskripsi' => 'Seluruh ubin adalah angin atau naga.', 'opsi' => []],
                    ['kunci' => 'semua_terminal', 'label' => 'Semua ubin ujung', 'deskripsi' => 'Seluruh ubin adalah 1 atau 9.', 'opsi' => []],
                    ['kunci' => 'ujung_honor', 'label' => 'Hanya ujung & huruf', 'deskripsi' => 'Setiap ubin berupa 1, 9, angin, atau naga.', 'opsi' => []],
                    ['kunci' => 'tanpa_honor', 'label' => 'Tanpa ubin huruf', 'deskripsi' => 'Tidak ada angin atau naga.', 'opsi' => []],
                    ['kunci' => 'semua_tengah', 'label' => 'Semua tengah 2-8', 'deskripsi' => 'Setiap angka berada di antara 2 sampai 8.', 'opsi' => []],
                    ['kunci' => 'jumlah_jenis', 'label' => 'Jumlah jenis angka', 'deskripsi' => 'Tentukan minimal, tepat, atau maksimal suit.', 'opsi' => $hitung('eq', 2, 3)],
                    ['kunci' => 'lima_jenis', 'label' => 'Lima jenis lengkap', 'deskripsi' => 'Ada karakter, bambu, bulat, angin, dan naga. Pasangan dan pong sama-sama boleh.', 'opsi' => []],
                    ['kunci' => 'ada_ubin', 'label' => 'Ada ubin tertentu', 'deskripsi' => 'Tentukan ubinnya dan berapa kali muncul.', 'opsi' => [...$tile(), ...$hitung('min', 1, 4)]],
                    ['kunci' => 'setiap_joker', 'label' => 'Setiap Joker', 'deskripsi' => '+nilai per joker di tangan menang (PB ORAMA).', 'opsi' => []],
                    ['kunci' => 'tanpa_ubin', 'label' => 'Tanpa ubin tertentu', 'deskripsi' => 'Tentukan ubin yang tidak boleh muncul.', 'opsi' => [...$tile(), ...$hitung('max', 0, 4)]],
                    ['kunci' => 'empat_jadi_satu', 'label' => 'Empat ubin sejenis (Four Into One)', 'deskripsi' => 'Ada empat ubin sejenis yang tidak dipakai sebagai kong. Dihitung per jenis ubin.', 'opsi' => []],
                ],
            ],
            [
                'kunci' => 'set',
                'label' => 'Set',
                'deskripsi' => 'Bentuk set yang menyusun tangan.',
                'daftar' => [
                    ['kunci' => 'pung_dari', 'label' => 'Ada Pong/Kong dari...', 'deskripsi' => 'Pilih kelompok atau ubin tertentu untuk pong/kong.', 'opsi' => [...$dari($grupUbin, 'Dari ubin', 'dragon'), ...$hitung('min', 1, 4), ...$tertutup()]],
                    ['kunci' => 'semua_pung', 'label' => 'Semua Pong (4 Pong)', 'deskripsi' => 'Keempat set adalah pung (bukan kong).', 'opsi' => []],
                    ['kunci' => 'semua_chow', 'label' => 'Semua Chi', 'deskripsi' => 'Keempat set adalah chi.', 'opsi' => []],
                    ['kunci' => 'ada_kong', 'label' => 'Ada Kong', 'deskripsi' => 'Minimal satu set berupa kong.', 'opsi' => []],
                    ['kunci' => 'pong_1_9', 'label' => 'Pong 1 & 9', 'deskripsi' => 'Ada pong 1 dan 9 dari jenis yang sama.', 'opsi' => []],
                    ['kunci' => 'setiap_set_ujung', 'label' => 'Setiap set ada ujung/huruf', 'deskripsi' => 'Setiap meld dan pasangan mengandung 1, 9, angin, atau naga.', 'opsi' => []],
                    ['kunci' => 'pasangan_dari', 'label' => 'Pasangan dari...', 'deskripsi' => 'Pilih kelompok atau ubin tertentu untuk pasangan.', 'opsi' => [...$dari($grupUbin), ...$hitung('min', 1, 7)]],
                    [
                        'kunci' => 'jenis_set',
                        'label' => 'Jumlah set',
                        'deskripsi' => 'Batasi jenis set, ubin penyusunnya, dan jumlahnya.',
                        'opsi' => [
                            [
                                'kunci' => 'set',
                                'label' => 'Jenis set',
                                'tipe' => 'select',
                                'default' => 'pung',
                                'pilihan' => $jenisSet,
                            ],
                            ...$dari($grupUbin),
                            ...$hitung('min', 2, 7),
                            ...$tertutup(),
                        ],
                    ],
                    [
                        'kunci' => 'chi_tertentu',
                        'label' => 'Chi angka tertentu',
                        'deskripsi' => 'Misalnya chi 1-2-3, di satu jenis atau ketiga jenis.',
                        'opsi' => [
                            [
                                'kunci' => 'start',
                                'label' => 'Angka',
                                'tipe' => 'select',
                                'default' => 1,
                                'pilihan' => [
                                    ['nilai' => 'any', 'label' => 'Angka mana saja'],
                                    ['nilai' => 'same', 'label' => 'Angka sama (apa saja)'],
                                    ['nilai' => 1, 'label' => '1-2-3'],
                                    ['nilai' => 2, 'label' => '2-3-4'],
                                    ['nilai' => 3, 'label' => '3-4-5'],
                                    ['nilai' => 4, 'label' => '4-5-6'],
                                    ['nilai' => 5, 'label' => '5-6-7'],
                                    ['nilai' => 6, 'label' => '6-7-8'],
                                    ['nilai' => 7, 'label' => '7-8-9'],
                                ],
                            ],
                            [
                                'kunci' => 'suit',
                                'label' => 'Jenis angka',
                                'tipe' => 'select',
                                'default' => 'each',
                                'pilihan' => [
                                    ...$pilihanSuit,
                                    ['nilai' => 'each', 'label' => 'Di ketiga jenis'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'kunci' => 'chi_kembar',
                        'label' => 'Ada Chi Kembar',
                        'deskripsi' => 'Dua chi yang sama jenis dan sama susunannya, misalnya dua chi 567 bambu.',
                        'opsi' => $hitung('min', 1, 2),
                    ],
                    [
                        'kunci' => 'chi_ujung',
                        'label' => 'Chi 1-2-3 & 7-8-9',
                        'deskripsi' => 'Ada chi 123 dan chi 789 dari jenis yang sama.',
                        'opsi' => $hitung('min', 1, 2),
                    ],
                    [
                        'kunci' => 'straight',
                        'label' => 'Chi 1 sampai 9',
                        'deskripsi' => 'Ada chi 1-2-3, 4-5-6, dan 7-8-9.',
                        'opsi' => [[
                            'kunci' => 'suit',
                            'label' => 'Jenis angka',
                            'tipe' => 'select',
                            'default' => 'same',
                            'pilihan' => [
                                ['nilai' => 'same', 'label' => 'Satu jenis'],
                                ['nilai' => 'mixed', 'label' => 'Tiga jenis berbeda'],
                            ],
                        ]],
                    ],
                    [
                        'kunci' => 'pung_berurutan',
                        'label' => 'Pong angka sama / berurutan',
                        'deskripsi' => 'Pong dengan angka sama di beberapa jenis atau berurutan.',
                        'opsi' => [
                            [
                                'kunci' => 'shape',
                                'label' => 'Susunan',
                                'tipe' => 'select',
                                'default' => 'same-number',
                                'pilihan' => [
                                    ['nilai' => 'same-number', 'label' => 'Angka sama di beberapa jenis'],
                                    ['nilai' => 'consecutive', 'label' => 'Angka berurutan satu jenis'],
                                ],
                            ],
                            ['kunci' => 'n', 'label' => 'Jumlah Pong', 'tipe' => 'number', 'default' => 3, 'maks' => 4],
                        ],
                    ],
                    [
                        'kunci' => 'bentuk',
                        'label' => 'Bentuk tangan',
                        'deskripsi' => 'Bentuk tangan khusus atau standar.',
                        'opsi' => [[
                            'kunci' => 'shape',
                            'label' => 'Bentuk',
                            'tipe' => 'select',
                            'default' => 'standard',
                            'pilihan' => [
                                ['nilai' => 'standard', 'label' => 'Bentuk biasa (4 set + pasangan)'],
                                ['nilai' => 'seven-pairs', 'label' => 'Tujuh pasang'],
                                ['nilai' => 'thirteen-orphans', 'label' => 'Tiga belas yatim'],
                                ['nilai' => 'nine-gates', 'label' => 'Sembilan gerbang'],
                                ['nilai' => 'four-concealed-pungs', 'label' => 'Empat pong tertutup'],
                                ['nilai' => 'all-kongs', 'label' => 'Semua Kong (4 Kong)'],
                                ['nilai' => 'jade-dragon', 'label' => 'Naga Giok'],
                                ['nilai' => 'ruby-dragon', 'label' => 'Naga Rubi'],
                                ['nilai' => 'pearl-dragon', 'label' => 'Naga Mutiara'],
                                ['nilai' => 'great-three-dragons', 'label' => 'Tiga Naga Besar'],
                                ['nilai' => 'small-three-dragons', 'label' => 'Tiga Naga Kecil'],
                                ['nilai' => 'small-four-winds', 'label' => 'Empat Angin Kecil'],
                                ['nilai' => 'great-four-winds', 'label' => 'Empat Angin Besar'],
                                ['nilai' => 'all-green', 'label' => 'Semua Hijau'],
                            ],
                        ]],
                    ],
                ],
            ],
            [
                'kunci' => 'menang',
                'label' => 'Cara menang',
                'deskripsi' => 'Kondisi yang dicentang saat mencatat hand.',
                'daftar' => [
                    ['kunci' => 'tarik_sendiri', 'label' => 'Tarik sendiri', 'deskripsi' => 'Pemain menang dari ubin yang ditarik sendiri.', 'opsi' => []],
                    ['kunci' => 'buangan', 'label' => 'Makan buangan', 'deskripsi' => 'Pemain menang dari buangan lawan.', 'opsi' => []],
                    ['kunci' => 'ubin_menang', 'label' => 'Ubin menang adalah...', 'deskripsi' => 'Pilih kelompok atau ubin kemenangannya.', 'opsi' => [$dari($grupUbinTanpaAny, 'Dari ubin', 'terminal')]],
                    ['kunci' => 'tunggu_satu', 'label' => 'Tunggu satu ubin (pasangan)', 'deskripsi' => 'Ubin menang menggenapkan pasangan (tanki/single wait).', 'opsi' => []],
                    ['kunci' => 'tertutup', 'label' => 'Tangan tertutup', 'deskripsi' => 'Tidak ada set yang dibuka.', 'opsi' => []],
                    ['kunci' => 'terbuka', 'label' => 'Ada set terbuka', 'deskripsi' => 'Tangan memiliki set yang dibuka.', 'opsi' => []],
                    ['kunci' => 'rebut_kong', 'label' => 'Rebut Kong', 'deskripsi' => 'Menang dengan mengambil ubin kong.', 'opsi' => []],
                    ['kunci' => 'ganti_kong', 'label' => 'Menang dari ganti Kong', 'deskripsi' => 'Menang dari ubin pengganti kong.', 'opsi' => []],
                    ['kunci' => 'kong_ganda', 'label' => 'Menang dari Kong ganda', 'deskripsi' => 'Menang setelah kong ganda.', 'opsi' => []],
                    ['kunci' => 'ganti_bunga', 'label' => 'Menang dari ganti bunga', 'deskripsi' => 'Menang dari ubin pengganti bunga.', 'opsi' => []],
                    ['kunci' => 'kartu_terakhir', 'label' => 'Kartu terakhir', 'deskripsi' => 'Menang dari kartu terakhir dinding.', 'opsi' => []],
                    ['kunci' => 'menang_surga', 'label' => 'Menang dari tangan awal', 'deskripsi' => 'Menang sebagai Timur dengan tangan awal.', 'opsi' => []],
                    ['kunci' => 'menang_bumi', 'label' => 'Menang di giliran pertama (tarik sendiri)', 'deskripsi' => 'Menang tarik sendiri sebagai bukan Timur di giliran pertama (Earthly Hand).', 'opsi' => []],
                    ['kunci' => 'menang_buangan_pertama', 'label' => 'Menang buangan putaran pertama', 'deskripsi' => 'Menang dari buangan pemain bukan dealer di putaran pertama sebelum ada Chi/Pong/Kong (Blessing of Man).', 'opsi' => []],
                    ['kunci' => 'tiga_pong_tertutup', 'label' => 'Tiga Pong Tertutup', 'deskripsi' => 'Pemain menandai sendiri bahwa tangan memakai tiga pong/kong tertutup.', 'opsi' => []],
                    ['kunci' => 'single_wait', 'label' => 'Tunggu satu ubin (Single Wait)', 'deskripsi' => 'Ubin menang adalah satu-satunya ubin yang melengkapi tangan, atau menang pasangan pada tangan terbuka (Fully Exposed).', 'opsi' => []],
                    ['kunci' => 'fully_exposed', 'label' => 'Semua dari buangan (Fully Exposed)', 'deskripsi' => 'Tangan terbuka, menang dari buangan, dan ubin menang menggenapkan pasangan.', 'opsi' => []],
                    ['kunci' => 'ada_joker', 'label' => 'Ada joker (百搭)', 'deskripsi' => 'Tangan memakai minimal satu joker, jenis ubin bebas.', 'opsi' => []],
                    ['kunci' => 'jumlah_joker', 'label' => 'Jumlah joker', 'deskripsi' => 'Tentukan berapa joker yang dipakai di tangan.', 'opsi' => $hitung('min', 1, 8)],
                ],
            ],
            [
                'kunci' => 'bunga',
                'label' => 'Bunga & musim',
                'deskripsi' => 'Syarat kartu bunga dan musim.',
                'daftar' => [
                    ['kunci' => 'jumlah_bunga', 'label' => 'Jumlah bunga/musim', 'deskripsi' => 'Pilih jenis bunga dan jumlahnya.', 'opsi' => [...$dari($grupBonus, 'Jenis', 'any'), ...$hitung('min', 1, 8)]],
                    ['kunci' => 'bunga_sendiri', 'label' => 'Ada bunga/musim sendiri', 'deskripsi' => 'Pilih bunga sendiri, musim sendiri, atau keduanya.', 'opsi' => [...$dari([
                        ['nilai' => 'own', 'label' => 'Sendiri (nomor kursi)'],
                        ['nilai' => 'own-flower', 'label' => 'Bunga sendiri'],
                        ['nilai' => 'own-season', 'label' => 'Musim sendiri'],
                    ], 'Jenis', 'own'), ...$hitung('min', 1, 2)]],
                    ['kunci' => 'tanpa_bunga', 'label' => 'Tanpa bunga/musim', 'deskripsi' => 'Tidak ada bunga atau musim.', 'opsi' => []],
                ],
            ],
            [
                'kunci' => 'gabungan',
                'label' => 'Gabungan',
                'deskripsi' => 'Gabungkan beberapa syarat menjadi satu aturan.',
                'daftar' => [
                    [
                        'kunci' => 'salah_satu',
                        'label' => 'Salah satu dari... (ATAU)',
                        'deskripsi' => 'Cukup salah satu dari syarat di bawah yang terpenuhi.',
                        'opsi' => [['kunci' => 'syarat', 'label' => 'Syarat anak', 'tipe' => 'syarat']],
                    ],
                    [
                        'kunci' => 'semua',
                        'label' => 'Semua syarat ini (DAN)',
                        'deskripsi' => 'Semua syarat di bawah harus terpenuhi.',
                        'opsi' => [['kunci' => 'syarat', 'label' => 'Syarat anak', 'tipe' => 'syarat']],
                    ],
                ],
            ],
        ];
    }

    /**
     * Syarat combo dipilih dari picker admin, lalu disimpan dalam bentuk yang
     * sudah bersih supaya mesin hitung tidak perlu menekan input mentah.
     *
     * @param  array<int, mixed>  $syarat
     * @return array<int, array{grup: string, kunci: string, opsi: array<string, mixed>}>|null
     */
    public static function normalisasiSyaratKombinasi(array $syarat, int $kedalaman = 0): ?array
    {
        if ($kedalaman > 2 || count($syarat) > 10) {
            return null;
        }

        $hasil = [];

        foreach ($syarat as $item) {
            if (! is_array($item)) {
                return null;
            }

            $grup = (string) ($item['grup'] ?? '');
            $kunci = (string) ($item['kunci'] ?? '');
            $opsi = is_array($item['opsi'] ?? null) ? $item['opsi'] : [];

            if (! in_array($kunci, self::SYARAT_DIPERBOLEHKAN[$grup] ?? [], true)) {
                return null;
            }

            $opsiBersih = self::normalisasiOpsiSyarat($kunci, $opsi, $kedalaman);

            if ($opsiBersih === null || in_array(null, $opsiBersih, true)) {
                return null;
            }

            if (in_array($kunci, ['salah_satu', 'semua'], true) && ! is_array($opsiBersih['syarat'] ?? null)) {
                return null;
            }

            $hasil[] = ['grup' => $grup, 'kunci' => $kunci, 'opsi' => $opsiBersih];
        }

        return $hasil;
    }

    /**
     * @param  array<string, mixed>  $opsi
     * @return array<string, mixed>|null
     */
    private static function normalisasiOpsiSyarat(string $kunci, array $opsi, int $kedalaman): ?array
    {
        $kodeUbin = function (mixed $nilai): ?string {
            $kode = MahjongCombinationService::validasiKodeUbin((string) $nilai);

            return $kode ?? null;
        };
        $grupUbin = function (mixed $nilai) use ($kodeUbin): ?string {
            return self::normalisasiGrupSyarat((string) $nilai) ?? $kodeUbin($nilai);
        };
        $grupBonus = fn (mixed $nilai): ?string => self::normalisasiGrupBonus((string) $nilai);
        $hitung = fn (int $maks, array $default = ['op' => 'min', 'n' => 1]): array => self::normalisasiHitungSyarat($opsi, $maks, $default);
        $tertutup = fn (): bool => (bool) ($opsi['concealed'] ?? false);

        return match ($kunci) {
            'satu_jenis', 'satu_jenis_honor' => [
                'suit' => self::normalisasiSuitSyarat((string) ($opsi['suit'] ?? 'any')) ?? 'any',
            ],
            'semua_honor', 'semua_terminal', 'ujung_honor', 'tanpa_honor', 'semua_tengah', 'lima_jenis',
            'setiap_joker',
            'semua_pung', 'semua_chow', 'ada_kong', 'pong_1_9', 'setiap_set_ujung',
            'tarik_sendiri', 'buangan', 'tunggu_satu', 'tertutup', 'terbuka', 'rebut_kong',
            'ganti_kong', 'kong_ganda', 'ganti_bunga', 'kartu_terakhir',
            'menang_surga', 'menang_bumi', 'menang_buangan_pertama', 'tanpa_bunga',
            'tiga_pong_tertutup', 'ada_joker', 'setiap_joker',
            'empat_jadi_satu', 'single_wait', 'fully_exposed' => [],
            'jumlah_joker' => $hitung(8, ['op' => 'min', 'n' => 1]),
            'jumlah_jenis' => $hitung(3),
            'ada_ubin' => [
                'tile' => $kodeUbin($opsi['tile'] ?? ''),
                ...$hitung(4),
            ],
            'tanpa_ubin' => [
                'tile' => $kodeUbin($opsi['tile'] ?? ''),
                ...$hitung(4, ['op' => 'max', 'n' => 0]),
            ],
            'pung_dari' => [
                'set' => 'pung',
                'of' => $grupUbin($opsi['of'] ?? $opsi['tile'] ?? 'any'),
                'concealed' => $tertutup(),
                ...$hitung(4),
            ],
            'pasangan_dari' => [
                'of' => $grupUbin($opsi['of'] ?? $opsi['tile'] ?? 'any'),
                ...$hitung(7),
            ],
            'jenis_set' => [
                'set' => self::normalisasiJenisGrup((string) ($opsi['set'] ?? $opsi['kind'] ?? 'pung')) ?? 'pung',
                'of' => $grupUbin($opsi['of'] ?? $opsi['tile'] ?? 'any'),
                'concealed' => $tertutup(),
                ...$hitung(7),
            ],
            'chi_tertentu' => self::normalisasiChowSyarat($opsi),
            'chi_kembar' => $hitung(2, ['op' => 'min', 'n' => 1]),
            'chi_ujung' => $hitung(2, ['op' => 'min', 'n' => 1]),
            'straight' => [
                'suit' => match ((string) ($opsi['suit'] ?? 'same')) {
                    'mixed' => 'mixed',
                    'any', 'same', '' => 'same',
                    default => null,
                },
            ],
            'pung_berurutan' => [
                'shape' => in_array($opsi['shape'] ?? '', ['same-number', 'consecutive'], true)
                    ? (string) $opsi['shape']
                    : null,
                'n' => max(2, min(
                    ($opsi['shape'] ?? '') === 'consecutive' ? 4 : 3,
                    (int) ($opsi['n'] ?? 3),
                )),
            ],
            'bentuk' => [
                'shape' => in_array($opsi['shape'] ?? '', [
                    'standard', 'seven-pairs', 'thirteen-orphans', 'nine-gates',
                    'four-concealed-pungs', 'all-kongs', 'jade-dragon', 'ruby-dragon',
                    'pearl-dragon', 'small-three-dragons', 'great-three-dragons',
                    'small-four-winds', 'great-four-winds', 'big-four-winds', 'all-green',
                ], true)
                    ? (string) $opsi['shape']
                    : null,
            ],
            'ubin_menang' => [
                'of' => $grupUbin($opsi['of'] ?? $opsi['tile'] ?? 'terminal'),
            ],
            'jumlah_bunga' => [
                'of' => $grupBonus($opsi['of'] ?? 'any'),
                ...$hitung(8),
            ],
            'bunga_sendiri' => [
                'of' => $grupBonus($opsi['of'] ?? 'own'),
                ...$hitung(2, ['op' => 'min', 'n' => 1]),
            ],
            'salah_satu', 'semua' => [
                'syarat' => self::normalisasiSyaratKombinasi(
                    is_array($opsi['syarat'] ?? null) ? $opsi['syarat'] : [],
                    $kedalaman + 1,
                ),
            ],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $opsi
     * @return array<string, mixed>
     */
    private static function normalisasiChowSyarat(array $opsi): array
    {
        if (! array_key_exists('start', $opsi) && array_key_exists('tile', $opsi)) {
            $kode = MahjongCombinationService::validasiKodeUbin((string) $opsi['tile']);

            if ($kode !== null && preg_match('/^([wtb])([1-9])$/', $kode, $matches) === 1 && (int) $matches[2] <= 7) {
                return ['start' => (int) $matches[2], 'suit' => $matches[1]];
            }
        }

        $start = $opsi['start'] ?? 'any';
        $suit = self::normalisasiSuitSyarat((string) ($opsi['suit'] ?? 'any'));

        if (in_array($suit, ['any', 'each'], true)) {
            $suit = (string) ($opsi['suit'] ?? 'any');
        }

        // "Angka sama" hanya masuk akal bila dibandingkan di ketiga jenis.
        if ($start === 'same') {
            $suit = 'each';
        }

        return [
            'start' => in_array($start, ['any', 'same'], true)
                ? $start
                : ((is_numeric($start) && (int) $start >= 1 && (int) $start <= 7) ? (int) $start : null),
            'suit' => in_array($suit, ['any', 'each', 'w', 't', 'b'], true) ? $suit : null,
        ];
    }

    /**
     * Normalisasi op/n sekaligus mempertahankan bentuk min/max lama.
     *
     * @param  array<string, mixed>  $opsi
     * @param  array{op: string, n: int}  $default
     * @return array<string, mixed>
     */
    private static function normalisasiHitungSyarat(array $opsi, int $maks, array $default): array
    {
        $batas = fn (mixed $nilai): int => max(0, min($maks, (int) $nilai));
        $hasil = [];

        if (array_key_exists('min', $opsi) || array_key_exists('max', $opsi)) {
            $hasil['min'] = $batas($opsi['min'] ?? 0);
            $hasil['max'] = $batas($opsi['max'] ?? $maks);
        }

        $op = in_array($opsi['op'] ?? null, ['min', 'eq', 'max'], true) ? (string) $opsi['op'] : null;
        $n = $op === null ? null : $batas($opsi['n'] ?? $default['n']);

        if ($op === null) {
            $minimum = $hasil['min'] ?? null;
            $maksimum = $hasil['max'] ?? null;

            if ($minimum !== null && $maksimum !== null && $minimum === $maksimum) {
                $op = 'eq';
                $n = $minimum;
            } elseif ($minimum !== null && $maksimum !== null && $minimum > 0 && $maksimum >= $maks) {
                $op = 'min';
                $n = $minimum;
            } elseif ($minimum !== null && $maksimum !== null && $minimum === 0 && $maksimum < $maks) {
                $op = 'max';
                $n = $maksimum;
            } else {
                $op = $default['op'];
                $n = $batas($default['n']);
            }
        }

        return [...$hasil, 'op' => $op, 'n' => $n];
    }

    private static function normalisasiSuitSyarat(string $suit): ?string
    {
        return match (Str::of($suit)->lower()->ascii()->value()) {
            '', 'any' => 'any',
            'w', 'm', 'karakter', 'characters' => 'w',
            't', 'p', 'bulat', 'circles' => 't',
            'b', 's', 'bambu', 'bamboos' => 'b',
            'each' => 'each',
            default => null,
        };
    }

    private static function normalisasiGrupSyarat(string $grup): ?string
    {
        $normal = (string) Str::of($grup)->lower()->ascii()->replaceMatches('/[^a-z0-9]+/', ' ')->trim();

        return match ($normal) {
            'any' => 'any',
            'dragon', 'naga' => 'dragon',
            'wind', 'angin' => 'wind',
            'seat wind' => 'seat-wind',
            'round wind' => 'round-wind',
            'honour', 'honor', 'huruf' => 'honour',
            'terminal', 'ujung' => 'terminal',
            'simple', 'tengah' => 'simple',
            'suited', 'angka' => 'suited',
            'pair258', 'pair 258', '258 pair' => 'pair258',
            'w', 'm', 'karakter' => 'w',
            't', 'p', 'bulat' => 't',
            'b', 's', 'bambu' => 'b',
            default => null,
        };
    }

    private static function normalisasiGrupBonus(string $grup): ?string
    {
        return match (Str::of($grup)->lower()->ascii()->value()) {
            'any' => 'any',
            'flower', 'bunga' => 'flower',
            'season', 'musim' => 'season',
            'own', 'sendiri' => 'own',
            'own-flower', 'bunga-sendiri' => 'own-flower',
            'own-season', 'musim-sendiri' => 'own-season',
            default => null,
        };
    }

    private static function normalisasiJenisGrup(string $jenis): ?string
    {
        return match (Str::of($jenis)->lower()->ascii()->value()) {
            'chow', 'chi', 'sequence', 'chows' => 'chow',
            'pung', 'pungs', 'peng', 'pon' => 'pung',
            'kong', 'kongs', 'gang' => 'kong',
            'pair', 'pairs', 'eye', 'eyes', 'pasangan' => 'pair',
            default => null,
        };
    }

    /**
     * Samakan nama Inggris/kode dari admin dengan kunci kanonik mesin hitung.
     */
    public function kunci(string $nama): string
    {
        $kode = FaanRuleDefinition::kode($nama);

        return self::ALIAS_KUNCI_FAAN[$kode] ?? $kode;
    }

    /**
     * Kode kanonik untuk field `menggantikan`. Menerima kode, nama Inggris,
     * nama tampilan, maupun ejaan lama, lalu memetakannya ke kode kanonik
     * aturan supaya penghapusan aturan yang digantikan benar-benar cocok.
     */
    public function kunciAturan(string $nama): string
    {
        $kunci = $this->kunci($nama);

        if ($kunci === '') {
            return '';
        }

        if (FaanRuleDefinition::untukKode($kunci) !== null) {
            return $kunci;
        }

        return FaanRuleDefinition::kunciDariNama($nama) ?? $kunci;
    }
}
