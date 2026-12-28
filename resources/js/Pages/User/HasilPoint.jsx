import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import PilihAturanModal from '../../Components/PilihAturanModal';
import PilihanJokerOrama, { labelJokerOrama } from '../../Components/PilihanJokerOrama';
import PerayaanMaksimal from '../../Components/PerayaanMaksimal';
import UserLayout from '../../Layouts/UserLayout';

const KUNCI_JAWABAN_BUKAAN = 'mahjong_bukaan_dijawab:';
const KUNCI_JAWABAN_UBIN = 'mahjong_ubin_menang_dijawab:';
const fokus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40 focus-visible:ring-offset-2';

const GRUP_KARTU = [
    { key: 'w', nama: 'Wan', aksen: 'bg-rose-500', glif: 'text-rose-700' },
    { key: 't', nama: 'Tong', aksen: 'bg-sky-500', glif: 'text-sky-700' },
    { key: 'b', nama: 'Bambu', aksen: 'bg-emerald-600', glif: 'text-emerald-700' },
    { key: 'z', nama: 'Honor', aksen: 'bg-violet-600', glif: 'text-violet-700' },
    { key: 'f', nama: 'Bunga', aksen: 'bg-fuchsia-600', glif: 'text-fuchsia-700' },
    { key: 'j', nama: 'Joker', aksen: 'bg-amber-500', glif: 'text-amber-700' },
];

const KATEGORI_KARTU = [
    {
        key: 'angka',
        nama: 'Angka',
        keterangan: 'Wan, Tong, dan Bambu',
        aksen: 'from-rose-500 via-sky-500 to-emerald-500',
        cocok: (code) => ['w', 't', 'b'].includes(code?.[0]),
    },
    {
        key: 'honor',
        nama: 'Angin & Naga',
        keterangan: 'Ubin honor',
        aksen: 'from-violet-500 to-indigo-500',
        cocok: (code) => code?.[0] === 'z',
    },
    {
        key: 'bunga',
        nama: 'Bunga',
        keterangan: 'Bunga dan musim',
        aksen: 'from-fuchsia-500 to-pink-500',
        cocok: (code) => code?.[0] === 'f',
    },
    {
        key: 'joker',
        nama: 'Joker',
        keterangan: 'Ubin pengganti kartu',
        aksen: 'from-amber-400 to-yellow-500',
        cocok: (code) => code === 'j' || code === 'joker',
    },
];

const SUB_KATEGORI_KARTU = {
    angka: [
        { key: 'w', nama: 'Wan', cocok: (code) => code?.[0] === 'w' },
        { key: 't', nama: 'Tong', cocok: (code) => code?.[0] === 't' },
        { key: 'b', nama: 'Bambu', cocok: (code) => code?.[0] === 'b' },
    ],
    honor: [
        { key: 'angin', nama: 'Angin', cocok: (code) => ['z1', 'z2', 'z3', 'z4'].includes(code) },
        { key: 'naga', nama: 'Naga', cocok: (code) => ['z5', 'z6', 'z7'].includes(code) },
    ],
    bunga: [
        { key: 'musim', nama: 'Musim', cocok: (code) => ['f1', 'f2', 'f3', 'f4'].includes(code) },
        { key: 'bunga', nama: 'Bunga', cocok: (code) => ['f5', 'f6', 'f7', 'f8'].includes(code) },
    ],
};

const deretGlif = (awal, jumlah, awalan) => Object.fromEntries(
    Array.from({ length: jumlah }, (_, index) => [
        `${awalan}${index + 1}`,
        String.fromCodePoint(awal + index),
    ]),
);

// Blok Mahjong Tiles (U+1F000): angin, naga,character, bamboo, circle, bunga, musim.
const GLIF_KARTU = {
    ...deretGlif(0x1F000, 4, 'z'),
    z5: String.fromCodePoint(0x1F004),
    z6: String.fromCodePoint(0x1F005),
    z7: String.fromCodePoint(0x1F006),
    ...deretGlif(0x1F007, 9, 'w'),
    ...deretGlif(0x1F010, 9, 'b'),
    ...deretGlif(0x1F019, 9, 't'),
    ...deretGlif(0x1F026, 4, 'f'),
    f5: String.fromCodePoint(0x1F022),
    f6: String.fromCodePoint(0x1F023),
    f7: String.fromCodePoint(0x1F024),
    f8: String.fromCodePoint(0x1F025),
    joker: String.fromCodePoint(0x1F02A),
};

function infoKartu(code) {
    return GRUP_KARTU.find((grup) => grup.key === code?.[0])
        ?? { aksen: 'bg-slate-400', glif: 'text-slate-700' };
}

function glifKartu(code) {
    if (code === 'j') {
        return 'J';
    }

    if (['w', 't', 'b'].includes(code?.[0])) {
        return code.slice(1);
    }

    const glif = GLIF_KARTU[code] ?? String.fromCodePoint(0x1F02B);

    // 🀄 adalah satu-satunya glif yang defaultnya emoji; paksa tampilan teks.
    return code === 'z5' ? `${glif}\uFE0E` : glif;
}

const POSISI_DUDUK = [
    { value: 'z1', label: 'Timur', hanzi: '東' },
    { value: 'z2', label: 'Selatan', hanzi: '南' },
    { value: 'z3', label: 'Barat', hanzi: '西' },
    { value: 'z4', label: 'Utara', hanzi: '北' },
];

const KONDISI_HK = [
    { key: 'selfDraw', label: 'Menang sendiri', hint: 'Self Draw' },
    { key: 'concealed', label: 'Kartu tertutup', hint: 'Concealed Hand' },
    { key: 'noFlowers', label: 'Tanpa bunga', hint: 'No Flowers' },
    { key: 'lastTile', label: 'Kartu terakhir', hint: 'Last Tile' },
    { key: 'robbingKong', label: 'Merebut kong', hint: 'Robbing Kong' },
    { key: 'kongReplacement', label: 'Kartu pengganti kong', hint: 'Kong Replacement' },
    { key: 'doubleKong', label: 'Kong dobel', hint: 'Double Kong — tidak digabung ganti kong' },
    { key: 'bonusReplacement', label: 'Kartu pengganti bunga', hint: 'Bonus Replacement' },
    { key: 'heavenly', label: 'Menang dari tangan awal', hint: 'Heavenly Hand · dealer Timur' },
    { key: 'earthly', label: 'Menang giliran pertama', hint: 'Earthly Hand · tarik sendiri · bukan dealer' },
    { key: 'blessing', label: 'Menang buangan putaran pertama', hint: 'Blessing Of Man · buangan non-dealer' },
    { key: 'singleWait', label: 'Tunggu satu ubin', hint: 'Single Wait · hanya satu ubin yang melengkapi tangan' },
    { key: 'fullyExposed', label: 'Semua dari buangan', hint: 'Fully Exposed · tangan terbuka, menang ubin pasangan' },
];

const kondisiDiizinkan = (key, kondisi, seatWind) => {
    const selfDraw = Boolean(kondisi.selfDraw);
    const dealer = seatWind === 'z1';

    if (key === 'robbingKong' || key === 'fullyExposed') {
        return ! selfDraw;
    }

    if (key === 'kongReplacement' || key === 'doubleKong' || key === 'bonusReplacement') {
        return selfDraw;
    }

    if (key === 'heavenly') {
        return selfDraw && dealer;
    }

    if (key === 'earthly') {
        return selfDraw && ! dealer;
    }

    if (key === 'blessing') {
        return ! selfDraw && ! dealer;
    }

    return true;
};

const normalisasiKondisi = (kondisi) => {
    const hasil = { ...kondisi };

    if (hasil.doubleKong) {
        hasil.kongReplacement = false;
    }

    // Kejadian putaran pertama berdiri sendiri: tidak bisa digabung dengan
    // ganti kartu. Earthly (tarik sendiri) dan Blessing (buangan) eksklusif.
    if (hasil.heavenly || hasil.earthly || hasil.blessing) {
        hasil.kongReplacement = false;
        hasil.doubleKong = false;
        hasil.bonusReplacement = false;
        hasil.earthly = hasil.earthly && ! hasil.blessing;
        hasil.heavenly = hasil.heavenly && ! hasil.earthly && ! hasil.blessing;
    }

    if (hasil.kongReplacement || hasil.doubleKong || hasil.bonusReplacement || hasil.heavenly || hasil.earthly) {
        hasil.selfDraw = true;
    }

    if (hasil.blessing) {
        hasil.selfDraw = false;
    }

    return hasil;
};

function angkaAman(nilai, fallback = 0) {
    const angka = Number(nilai);

    return Number.isFinite(angka) ? angka : fallback;
}

function formatAngka(nilai) {
    const angka = angkaAman(nilai, 0);

    return Number.isInteger(angka) ? String(angka) : String(Number(angka.toFixed(2)));
}

function ringkasanAturan(item) {
    if (item?.sistem_penilaian === 'pb_orama') {
        const minimalPoint = Math.max(0, angkaAman(item?.minimal_point, 0));
        const maksimalPoint = item?.maksimal_point === null || item?.maksimal_point === undefined
            ? null
            : Math.max(minimalPoint, angkaAman(item?.maksimal_point, minimalPoint));
        const baris = [
            `Batas point: minimal ${formatAngka(minimalPoint)}`,
            maksimalPoint === null
                ? 'Maksimal point: tanpa batas'
                : `Maksimal point: ${formatAngka(maksimalPoint)}`,
            'Hitungan point: dijumlahkan dari kondisi tangan, tanpa faan',
        ];

        return baris.join('\n');
    }

    if (item?.sistem_penilaian === 'mcr') {
        const minimalFaan = Math.max(0, angkaAman(item?.minimal_faan, 8));

        return [
            `Minimal fan: ${formatAngka(minimalFaan)}`,
            'Bunga tidak dihitung untuk syarat minimal',
            'Tanpa batas fan maksimal',
            'Pembayaran: fan + 8',
        ].join('\n');
    }

    const minimalFaan = Math.max(0, angkaAman(item?.minimal_faan, 0));
    const batasFaan = Math.max(minimalFaan, angkaAman(item?.batas_faan, minimalFaan));
    const baris = [`Batas faan: ${formatAngka(minimalFaan)} sampai ${formatAngka(batasFaan)}`];

    if (item?.sistem_penilaian === 'chicken') {
        baris.push('Hitungan point: per meld, bukan faan');
    } else if (item?.hitung_kelipatan) {
        const poinDasar = Math.max(1, angkaAman(item?.poin_dasar, 1));
        const pangkat = Math.max(1, angkaAman(item?.pangkat, 2));
        const faanDasar = Math.max(0, angkaAman(item?.faan_dasar, 0));
        const contoh3Faan = Math.max(0, angkaAman(item?.contoh_3_faan, poinDasar * (pangkat ** Math.max(0, 3 - faanDasar))));

        baris.push(`Hitungan point: pangkat · ${formatAngka(poinDasar)} × ${formatAngka(pangkat)}^(faan − ${formatAngka(faanDasar)})`);
        baris.push(`Contoh: 3 faan = ${formatAngka(Math.round(contoh3Faan))} point`);
    } else {
        baris.push('Hitungan point: mengikuti jumlah faan');
    }

    return baris.join('\n');
}

const normalisasiAngin = (kondisi, angin) => {
    if (kondisi.heavenly) {
        return 'z1';
    }

    if ((kondisi.earthly || kondisi.blessing) && (!angin || angin === 'z1')) {
        return 'z2';
    }

    return angin;
};

const WARNA_TIPE = {
    chow: 'bg-sky-50 text-sky-700 ring-sky-200',
    pung: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    kong: 'bg-amber-50 text-amber-700 ring-amber-200',
    pair: 'bg-violet-50 text-violet-700 ring-violet-200',
    special: 'bg-fuchsia-50 text-fuchsia-700 ring-fuchsia-200',
};

const WARNA_KARTU = {
    emerald: 'bg-emerald-50 text-emerald-600',
    fuchsia: 'bg-fuchsia-50 text-fuchsia-600',
};

function ambilXsrfToken() {
    const cookie = document.cookie
        .split('; ')
        .find((baris) => baris.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.split('=').slice(1).join('=')) : '';
}

function ChevronLeftIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
        </svg>
    );
}

function ChevronDownIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </svg>
    );
}

function StarIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.563.563 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
        </svg>
    );
}

function ScanIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
            <path strokeLinecap="round" strokeLinejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
        </svg>
    );
}

function LayersIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m12 2.25-9 5.25 9 5.25 9-5.25-9-5.25ZM3 12l9 5.25 9-5.25M3 16.5l9 5.25 9-5.25" />
        </svg>
    );
}

function SlidersIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M10.5 6h9M10.5 12h9M10.5 18h9M4.5 6h.008M4.5 12h.008M4.5 18h.008" />
        </svg>
    );
}

function CheckIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={2.5} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m5 12.75 4.5 4.5L19 7.5" />
        </svg>
    );
}

function CheckCircleIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
    );
}

function AlertIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M12 9v4.5m0 3h.008M10.29 3.75 1.82 18a2.25 2.25 0 0 0 1.93 3.375h16.5A2.25 2.25 0 0 0 22.18 18L13.71 3.75a2.25 2.25 0 0 0-3.42 0Z" />
        </svg>
    );
}

function RefreshIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M16.023 9.348h4.992V4.356M20.644 9.348A8.25 8.25 0 1 0 19.06 17.4M2.985 14.652h4.992v4.992M3.356 14.652a8.25 8.25 0 0 0 1.584 2.748" />
        </svg>
    );
}

function CloseIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
        </svg>
    );
}

function TrashIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
        </svg>
    );
}

function SearchIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m21 21-4.35-4.35m1.35-5.4a6.75 6.75 0 1 1-13.5 0 6.75 6.75 0 0 1 13.5 0Z" />
        </svg>
    );
}

function ImageIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M18 3.75h.008M21 3.75a2.25 2.25 0 0 1 2.25 2.25v12A2.25 2.25 0 0 1 21 20.25H3A2.25 2.25 0 0 1 .75 18V6A2.25 2.25 0 0 1 3 3.75h18Z" />
        </svg>
    );
}

function SectionCard({ icon: Icon, title, subtitle, badge, tone = 'emerald', children }) {
    return (
        <section className="overflow-hidden rounded-3xl border border-emerald-100/80 bg-white shadow-[0_12px_32px_-24px_rgba(6,78,59,0.6)]">
            <div className="flex items-start gap-3 px-4 pb-3 pt-4">
                <span className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl ${WARNA_KARTU[tone] ?? WARNA_KARTU.emerald}`}>
                    <Icon className="h-5 w-5" />
                </span>
                <div className="min-w-0 flex-1">
                    <div className="flex items-center justify-between gap-2">
                        <h2 className="text-sm font-bold text-slate-800">{title}</h2>
                        {badge}
                    </div>
                    {subtitle && <p className="mt-1 text-[11px] leading-relaxed text-slate-500">{subtitle}</p>}
                </div>
            </div>
            <div className="px-4 pb-4">{children}</div>
        </section>
    );
}

function StatKecil({ label, nilai, tone = 'emerald' }) {
    return (
        <div className="rounded-2xl border border-slate-100 bg-slate-50/70 px-3 py-2.5">
            <p className="text-[9px] font-black uppercase tracking-wide text-slate-400">{label}</p>
            <p className={`mt-0.5 text-xl font-black leading-none ${tone === 'fuchsia' ? 'text-fuchsia-700' : 'text-emerald-700'}`}>
                {nilai}
            </p>
        </div>
    );
}

function FlashPesan({ children, tone }) {
    const sukses = tone === 'success';
    const Icon = sukses ? CheckCircleIcon : AlertIcon;

    return (
        <div
            role="status"
            className={`flex items-start gap-2.5 rounded-2xl border px-4 py-3 text-xs font-medium leading-relaxed ${sukses
                ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                : 'border-rose-200 bg-rose-50 text-rose-700'
                }`}
        >
            <Icon className="mt-0.5 h-4 w-4 shrink-0" />
            <p>{children}</p>
        </div>
    );
}

function ModalShell({ label, children }) {
    return (
        <div className="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/55 p-3 backdrop-blur-sm sm:items-center">
            <div
                role="dialog"
                aria-modal="true"
                aria-label={label}
                className="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl"
            >
                <div className="mx-auto mt-2 h-1.5 w-10 rounded-full bg-slate-200 sm:hidden" />
                <div className="px-5 pb-5 pt-4">{children}</div>
            </div>
        </div>
    );
}

function KartuMahjong({ code, label, onClick, aktif = false, ringkas = false, terpilih = false, jumlahTerpilih = 0 }) {
    const gaya = infoKartu(code);
    const Elemen = onClick ? 'button' : 'span';

    return (
        <Elemen
            type={onClick ? 'button' : undefined}
            onClick={onClick}
            title={label}
            aria-label={onClick ? `Tambah ${label}` : undefined}
            aria-pressed={aktif ? true : undefined}
            className={`group relative flex select-none flex-col items-center justify-center overflow-hidden rounded-[7px] border border-[#d8cfb6] bg-gradient-to-b from-[#fffef8] via-[#f7f1de] to-[#e4d9bd] shadow-[inset_0_1px_0_rgba(255,255,255,0.95),0_3px_0_#bfb395,0_6px_12px_-6px_rgba(15,23,42,0.55)] transition duration-150 ${ringkas ? 'h-12 w-9 px-0.5 py-1' : 'aspect-[2/3] w-full px-1 py-1.5'} ${onClick
                ? `cursor-pointer hover:-translate-y-0.5 hover:shadow-[inset_0_1px_0_rgba(255,255,255,0.95),0_4px_0_#bfb395,0_10px_16px_-6px_rgba(15,23,42,0.6)] active:translate-y-0 active:shadow-[inset_0_1px_0_rgba(255,255,255,0.95),0_2px_0_#bfb395,0_4px_8px_-6px_rgba(15,23,42,0.5)] ${fokus}`
                : ''
                } ${terpilih ? 'ring-2 ring-emerald-500 ring-offset-1' : ''} ${aktif ? 'ring-2 ring-fuchsia-500 ring-offset-2' : ''}`}
        >
            <span className={`pointer-events-none absolute inset-x-1 top-1 h-1 rounded-full ${gaya.aksen} opacity-80`} />
            <span className="pointer-events-none absolute inset-[3px] rounded-[4px] border border-white/70 ring-1 ring-[#d8cfb6]/70" />
            <span className={`pointer-events-none relative mt-1.5 font-sans leading-none ${gaya.glif} ${ringkas ? 'text-xl' : 'text-[28px]'} ${['w', 't', 'b'].includes(code?.[0]) ? 'font-black tracking-tight' : ''}`}>
                {glifKartu(code)}
            </span>
            {!ringkas && (
                <span className="relative mt-auto w-full truncate text-center text-[8px] font-bold leading-tight text-slate-500">
                    {label}
                </span>
            )}
            {jumlahTerpilih > 0 && (
                <span className="pointer-events-none absolute right-0.5 top-0.5 z-10 flex h-4 min-w-4 items-center justify-center rounded-full bg-emerald-600 px-1 text-[8px] font-black text-white shadow-sm ring-1 ring-white">
                    {jumlahTerpilih}
                </span>
            )}
        </Elemen>
    );
}

function RincianPembayaranMeja({
    anggota = [],
    pemenang = null,
    scan = {},
    pembayaranPratinjau = null,
    kapasitasMeja = 4,
    totalPemenang = 0,
}) {
    const members = Array.isArray(anggota) ? anggota : [];
    const idPemenang = String(scan?.id_pemenang ?? pemenang?.id ?? '');
    const idPembuang = String(scan?.id_pembuang ?? '');
    const makanBuangan = scan?.sumber_kemenangan === 'makan_buangan';
    const tanpaMinus = pembayaranPratinjau?.tanpa_minus === true;

    const pembayaranPerPemain = {};

    if (pembayaranPratinjau) {
        if (pembayaranPratinjau.jenis === 'makan_buangan') {
            const pembuangBayar = pembayaranPratinjau.pembuang ?? 0;
            const lainnyaBayar = pembayaranPratinjau.lainnya ?? 0;

            members.forEach((anggotaMeja) => {
                const id = String(anggotaMeja.id_pengguna ?? anggotaMeja.id ?? '');

                if (!id || id === idPemenang) {
                    return;
                }

                pembayaranPerPemain[id] = id === idPembuang ? pembuangBayar : lainnyaBayar;
            });
        } else {
            const perLawan = pembayaranPratinjau.per_lawan ?? 0;

            members.forEach((anggotaMeja) => {
                const id = String(anggotaMeja.id_pengguna ?? anggotaMeja.id ?? '');

                if (!id || id === idPemenang) {
                    return;
                }

                pembayaranPerPemain[id] = perLawan;
            });
        }
    }

    const totalDibayar = Object.values(pembayaranPerPemain).reduce((jumlah, nilai) => jumlah + Number(nilai ?? 0), 0);

    const inisial = (nama) => String(nama ?? '?')
        .trim()
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((bagian) => bagian[0]?.toUpperCase() ?? '')
        .join('') || '?';

    const memberRows = members.map((anggotaMeja, index) => {
        const id = String(anggotaMeja.id_pengguna ?? anggotaMeja.id ?? `kursi-${index}`);
        const isPemenang = id === idPemenang;
        const isPembuang = makanBuangan && id === idPembuang;
        const pembayaran = isPemenang ? 0 : Number(pembayaranPerPemain[id] ?? 0);
        const perubahan = isPemenang ? totalPemenang : -pembayaran;
        const pointSekarang = Number(anggotaMeja.points ?? 0);
        const pointAkhir = pointSekarang + perubahan;
        const peran = [
            isPemenang ? 'Pemenang' : null,
            isPembuang ? 'Pembuang' : null,
            anggotaMeja.kamu ? 'Kamu' : null,
            !isPemenang && !isPembuang ? 'Pemain lain' : null,
        ].filter(Boolean).join(' · ');
        const nama = anggotaMeja.nama ?? anggotaMeja.kode_user ?? `Kursi ${index + 1}`;

        return {
            id,
            nama,
            kode_user: anggotaMeja.kode_user || 'Anggota meja',
            kamu: Boolean(anggotaMeja.kamu),
            arah_duduk: anggotaMeja.arah_duduk ?? anggotaMeja.seat_wind ?? null,
            isPemenang,
            isPembuang,
            pembayaran,
            perubahan,
            pointSekarang,
            pointAkhir,
            peran: peran || 'Pemain lain',
        };
    });

    const ARAH_DUDUK = [
        { key: 'z1', label: 'Timur', hanzi: '東' },
        { key: 'z2', label: 'Selatan', hanzi: '南' },
        { key: 'z3', label: 'Barat', hanzi: '西' },
        { key: 'z4', label: 'Utara', hanzi: '北' },
    ];

    const jumlahSlot = Math.max(4, kapasitasMeja ?? 4);
    const slots = Array.from({ length: jumlahSlot }, () => null);
    const sudahDitempatkan = new Set();

    memberRows.forEach((member) => {
        const indeks = ARAH_DUDUK.findIndex((arah) => arah.key === member.arah_duduk);

        if (indeks >= 0 && indeks < slots.length && !slots[indeks]) {
            slots[indeks] = member;
            sudahDitempatkan.add(member.id);
        }
    });

    const kamu = memberRows.find((member) => member.kamu);
    if (kamu && !sudahDitempatkan.has(kamu.id)) {
        const indeksSendiri = Math.max(0, ARAH_DUDUK.findIndex((arah) => arah.key === (scan?.seat_wind ?? 'z1')));
        const indeksKosong = slots.findIndex((slot, index) => !slot && index === indeksSendiri) >= 0
            ? indeksSendiri
            : slots.findIndex((slot) => !slot);

        if (indeksKosong >= 0 && !slots[indeksKosong]) {
            slots[indeksKosong] = kamu;
            sudahDitempatkan.add(kamu.id);
        }
    }

    const sisaPemain = memberRows.filter((member) => !sudahDitempatkan.has(member.id));
    let indeksSisa = 0;
    slots.forEach((slot, index) => {
        if (slot || indeksSisa >= sisaPemain.length) {
            return;
        }

        slots[index] = sisaPemain[indeksSisa];
        indeksSisa++;
    });

    const jumlahKosong = slots.filter((slot) => !slot).length;

    return (
        <div className="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3">
                <div>
                    <h3 className="text-sm font-bold text-slate-900">Susunan meja</h3>
                    <p className="mt-0.5 text-[11px] text-slate-500">
                        {members.length}/{kapasitasMeja ?? 4} pemain
                        {makanBuangan ? ' · HU' : ' · Zimo'}
                    </p>
                </div>
                <span className="rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-black text-emerald-700">
                    +{totalPemenang}
                </span>
            </div>

            {members.length === 0 ? (
                <div className="px-4 py-8 text-center text-xs font-semibold text-slate-500">
                    Belum ada daftar main. Tambahkan pemain sebelum konfirmasi.
                </div>
            ) : (
                <>
                    <div className="grid grid-cols-2 gap-2 p-3 sm:grid-cols-4">
                        {slots.slice(0, 4).map((member, index) => {
                            const arah = ARAH_DUDUK[index] ?? { label: `Kursi ${index + 1}`, hanzi: '' };
                            const key = member?.id ?? `kosong-${index}`;
                            const warna = [
                                { border: 'border-emerald-300', bg: 'bg-emerald-50', text: 'text-emerald-700', chip: 'bg-emerald-600 text-white' },
                                { border: 'border-sky-300', bg: 'bg-sky-50', text: 'text-sky-700', chip: 'bg-sky-600 text-white' },
                                { border: 'border-violet-300', bg: 'bg-violet-50', text: 'text-violet-700', chip: 'bg-violet-600 text-white' },
                                { border: 'border-amber-300', bg: 'bg-amber-50', text: 'text-amber-700', chip: 'bg-amber-600 text-white' },
                            ][index] ?? { border: 'border-slate-200', bg: 'bg-white', text: 'text-slate-600', chip: 'bg-slate-500 text-white' };

                            if (!member) {
                                return (
                                    <article key={key} className="min-w-0 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3 text-slate-400">
                                        <div className="flex items-center justify-between gap-1 text-[9px] font-black uppercase tracking-wide">
                                            <span>{arah.hanzi} {arah.label}</span>
                                            <span>Kosong</span>
                                        </div>
                                        <p className="mt-3 text-[11px] font-semibold">Kursi kosong</p>
                                    </article>
                                );
                            }

                            const peranSingkat = member.isPemenang
                                ? 'Pemenang'
                                : member.isPembuang
                                    ? 'Pembuang'
                                    : member.kamu
                                        ? 'Kamu'
                                        : 'Pemain';
                            const peranWarna = member.isPemenang
                                ? 'bg-emerald-600 text-white'
                                : member.isPembuang
                                    ? 'bg-rose-500 text-white'
                                    : member.kamu
                                        ? 'bg-violet-500 text-white'
                                        : warna.chip;

                            return (
                                <article key={key} className={`min-w-0 rounded-xl border p-3 shadow-sm ${warna.border} ${warna.bg}`}>
                                    <div className="flex items-center justify-between gap-1">
                                        <span className={`truncate text-[9px] font-black uppercase tracking-wide ${warna.text}`}>
                                            {arah.hanzi} {arah.label}
                                        </span>
                                        <span className={`shrink-0 rounded-full px-2 py-0.5 text-[9px] font-bold ${peranWarna}`}>{peranSingkat}</span>
                                    </div>

                                    <div className="mt-2 flex min-w-0 items-center gap-2">
                                        <span className={`flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[9px] font-black ${warna.chip}`}>
                                            {inisial(member.nama)}
                                        </span>
                                        <p className="truncate text-[11px] font-bold text-slate-900">{member.nama}</p>
                                    </div>

                                    <div className="mt-2 flex items-center justify-between gap-1 rounded-lg bg-white/80 px-2 py-1.5 text-[10px]">
                                        <span className="tabular-nums text-slate-500">{member.pointSekarang}→{member.pointAkhir}</span>
                                        <strong className={`tabular-nums ${
                                            member.perubahan > 0 ? 'text-emerald-700' : member.perubahan < 0 ? 'text-rose-600' : 'text-slate-400'
                                        }`}
                                        >
                                            {member.perubahan > 0 ? `+${member.perubahan}` : member.perubahan}
                                        </strong>
                                    </div>
                                </article>
                            );
                        })}
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-1 border-t border-slate-200 bg-emerald-50/50 px-3 py-2 text-[10px]">
                        <span className="font-semibold text-slate-600">{members.length} aktif · {jumlahKosong} kosong</span>
                        <span className="font-bold text-emerald-700">{tanpaMinus ? `Pemenang +${totalPemenang} · Tanpa pengurangan` : `Pemenang +${totalPemenang} · Keluar -${totalDibayar}`}</span>
                    </div>
                </>
            )}
        </div>
    );
}

export default function HasilPoint({
    scan,
    pemenang = null,
    kartu = [],
    chickenScoring = '',
    hkMinFaan = 3,
    hkMaxFaan = 13,
    pbMinPoint = 0,
    pbMaxPoint = null,
    hkKelipatan = false,
    hkPoinDasar = 1,
    hkPangkat = 2,
    hkFaanDasar = 0,
    faanValues = {},
    faanJoker = 0,
    isUsingJoker = false,
    kondisiTangan = null,
    aturanPoint = { tersedia: true, nama: null, mode: 'hk' },
    pembayaranPoint = null,
    pengaliOrma = null,
    pembayaranPratinjau = null,
    daftarMain = [],
    kapasitasMeja = 4,
    daftarAturan = [],
    aturanId = null,
    aturanTerkunci = false,
}) {
    const { flash } = usePage().props;
    const [idAturanDipilih, setIdAturanDipilih] = useState(null);
    const aturanIdAktif = idAturanDipilih ?? aturanId ?? null;
    const aturanDipilih = (daftarAturan ?? []).find((item) => String(item.id) === String(aturanIdAktif ?? '')) ?? null;
    const modeServer = ['chicken', 'pb_orama', 'mcr'].includes(aturanPoint?.mode) ? aturanPoint.mode : 'hk';
    const modeTerpilih = ['chicken', 'hk', 'pb_orama', 'mcr'].includes(aturanDipilih?.sistem_penilaian)
        ? aturanDipilih.sistem_penilaian
        : null;
    const modePenilaian = modeTerpilih ?? modeServer;
    const modeFaan = modePenilaian === 'hk' || modePenilaian === 'pb_orama' || modePenilaian === 'mcr';
    const satuanNilai = modePenilaian === 'pb_orama' ? 'point' : 'faan';
    const labelMode =
        modePenilaian === 'hk'
            ? 'HK Klasik'
            : modePenilaian === 'pb_orama'
                ? 'PB ORAMA'
                : modePenilaian === 'mcr'
                    ? 'MCR (Chinese Official)'
                    : 'Chicken Hand';
    const minimalNilai = modePenilaian === 'pb_orama' ? pbMinPoint : hkMinFaan;
    const maksimalNilai = modePenilaian === 'pb_orama' ? pbMaxPoint : hkMaxFaan;
    const daftarKondisiDasar = Array.isArray(kondisiTangan)
        ? kondisiTangan
        : KONDISI_HK.filter((item) => (faanValues[item.key] ?? 0) > 0);
    const namaAturanAktif = aturanDipilih?.nama || aturanPoint?.nama || 'aturan aktif';

    const [tiles, setTiles] = useState(scan.tiles ?? []);
    const [seatWind, setSeatWind] = useState(scan.seat_wind ?? '');
    const [roundWind, setRoundWind] = useState(scan.round_wind ?? 'z1');
    const [kondisi, setKondisi] = useState({
        selfDraw: Boolean(scan.is_self_draw),
        concealed: Boolean(scan.is_concealed),
        threeConcealedPungs: Boolean(scan.is_three_concealed_pungs),
        singleWait: Boolean(scan.is_single_wait),
        fullyExposed: Boolean(scan.is_fully_exposed),
        noFlowers: Boolean(scan.is_no_flowers),
        lastTile: Boolean(scan.is_last_tile),
        robbingKong: Boolean(scan.is_robbing_kong),
        kongReplacement: Boolean(scan.is_kong_replacement),
        doubleKong: Boolean(scan.is_double_kong),
        bonusReplacement: Boolean(scan.is_bonus_replacement),
        heavenly: Boolean(scan.is_heavenly),
        earthly: Boolean(scan.is_earthly),
        blessing: Boolean(scan.is_blessing),
        pakaiJoker: Boolean(scan.is_using_joker ?? isUsingJoker),
    });
    const [winningTile, setWinningTile] = useState(scan.winning_tile ?? null);
    const [jokerCount, setJokerCount] = useState(Number(scan.joker_count ?? 0));
    const [jokerKind, setJokerKind] = useState(scan.joker_kind ?? 'none');
    const [jenisBukaan, setJenisBukaan] = useState(null);
    const [pertanyaanTerbuka, setPertanyaanTerbuka] = useState(false);
    const [pertanyaanUbinTerbuka, setPertanyaanUbinTerbuka] = useState(false);
    const [hasilTerbuka, setHasilTerbuka] = useState(false);
    const [konfirmasiTerbuka, setKonfirmasiTerbuka] = useState(false);
    const [modalAturanTerbuka, setModalAturanTerbuka] = useState(false);
    const [modalJokerTerbuka, setModalJokerTerbuka] = useState(false);
    const [bantuanBukaan, setBantuanBukaan] = useState('Foto tidak bisa membedakan, dan jawabannya mengubah skor.');
    const [bukaanCheckCount, setBukaanCheckCount] = useState(0);
    const [panelKartu, setPanelKartu] = useState('susunan');
    const [cariKartu, setCariKartu] = useState('');
    const [kategoriAktif, setKategoriAktif] = useState('angka');
    const [tabFaan, setTabFaan] = useState('rincian');
    const [memprosesPesan, setMemprosesPesan] = useState(null);
    const [adaPerubahanBelumDihitung, setAdaPerubahanBelumDihitung] = useState(false);
    const bukaanDicekRef = useRef(null);

    const labelKartu = useMemo(
        () => Object.fromEntries(kartu.map((item) => [item.code, item.label])),
        [kartu],
    );

    const jumlahKartu = useMemo(
        () => tiles.reduce((hasil, code) => {
            hasil[code] = (hasil[code] ?? 0) + 1;

            return hasil;
        }, {}),
        [tiles],
    );

    const jumlahPong = useMemo(
        () => Object.entries(jumlahKartu).filter(([code, jumlah]) => (
            code !== 'j'
            && code?.[0] !== 'f'
            && jumlah >= 3
        )).length,
        [jumlahKartu],
    );

    const kategoriKartu = useMemo(
        () => KATEGORI_KARTU.map((kategori) => ({
            ...kategori,
            items: kartu.filter((item) => kategori.cocok(item.code)),
        })).filter((kategori) => kategori.items.length > 0),
        [kartu],
    );

    const kategoriKartuTersaring = useMemo(() => {
        const kataKunci = cariKartu.trim().toLowerCase();

        if (!kataKunci) {
            return kategoriKartu;
        }

        return kategoriKartu
            .map((kategori) => ({
                ...kategori,
                items: kategori.items.filter((item) => (
                    item.label?.toLowerCase().includes(kataKunci) || item.code.toLowerCase().includes(kataKunci)
                )),
            }))
            .filter((kategori) => kategori.items.length > 0);
    }, [cariKartu, kategoriKartu]);

    const kategoriAktifAman = kategoriKartuTersaring.some((item) => item.key === kategoriAktif)
        ? kategoriAktif
        : (kategoriKartuTersaring[0]?.key ?? kategoriAktif);

    const indeksKemenangan = winningTile ? tiles.findIndex((code) => code === winningTile) : -1;
    const daftarKombinasi = scan.combinations ?? [];
    const sudahDihitung = Boolean(scan.sudah_dihitung);
    const daftarFaan = scan.faan_details ?? [];
    const detailPunyaMetaJoker = daftarFaan.some((detail) => typeof detail?.memakai_joker === 'boolean');
    const memakaiJokerOrama = modePenilaian === 'pb_orama' && (
        detailPunyaMetaJoker
            ? daftarFaan.some((detail) => detail?.memakai_joker === true)
            : Boolean(scan.is_using_joker) || (jokerKind && jokerKind !== 'none')
    );
    const totalPakaiJokerOrama = daftarFaan.reduce(
        (total, detail) => total + Number(detail?.faan_pakai_joker ?? detail?.faan ?? 0),
        0,
    );
    const totalTanpaJokerOrama = daftarFaan.reduce(
        (total, detail) => total + Number(detail?.faan_tanpa_joker ?? detail?.faan ?? 0),
        0,
    );
    const tampilkanJokerOrama = modePenilaian === 'pb_orama' && daftarFaan.length > 0;
    const adaBunga = tiles.some((code) => code?.[0] === 'f');
    const tanpaBungaOtomatis = modePenilaian === 'hk' && !adaBunga;
    const kondisiDihitung = modePenilaian === 'hk' ? { ...kondisi, noFlowers: !adaBunga } : kondisi;
    const daftarKondisi = daftarKondisiDasar
        .filter((item) => kondisiDiizinkan(item.key, kondisiDihitung, seatWind));
    const jumlahKondisiAktif = daftarKondisi.filter((item) => kondisiDihitung[item.key]).length;
    const targetFaanTercapai = modePenilaian === 'pb_orama'
        ? Boolean(scan.is_winning_hand)
        : (scan.faan ?? 0) >= hkMinFaan;
    const maksimalTercapai = Boolean(scan.is_winning_hand)
        && ['hk', 'pb_orama'].includes(modePenilaian)
        && maksimalNilai !== null
        && maksimalNilai !== undefined
        && Number(maksimalNilai) > 0
        && Number(scan.faan ?? 0) >= Number(maksimalNilai);
    const totalPembayaran = pembayaranPratinjau?.total ?? 0;
    const makanBuangan = scan?.sumber_kemenangan === 'makan_buangan';
    const namaPemenangKonfirmasi = pemenang?.kamu ? 'akunmu' : (pemenang?.nama ?? 'pemenang yang dipilih');
    const nilaiDitambahkanPemenang = modePenilaian === 'pb_orama'
        ? (scan?.points ?? 0)
        : (pembayaranPratinjau?.total ?? scan?.points ?? 0);
    const pengaliOrmaAktif = {
        zimo: Number(pengaliOrma?.zimo ?? 8),
        makan_buangan: Number(pengaliOrma?.makan_buangan ?? 6),
        lainnya: Number(pengaliOrma?.lainnya ?? 1),
    };
    const poinDasarOrma = Number(scan?.faan ?? 0);
    const pengaliPemenangOrma = makanBuangan ? pengaliOrmaAktif.makan_buangan : pengaliOrmaAktif.zimo;
    const poinPemainLainOrma = poinDasarOrma * pengaliOrmaAktif.lainnya;
    const ringkasanPembayaranChicken = pembayaranPratinjau
        ? pembayaranPratinjau.tanpa_minus
            ? `${pembayaranPratinjau.jenis === 'makan_buangan' ? 'HU' : 'Zimo'}: pemenang +${pembayaranPratinjau.total} · tanpa pengurangan`
            : pembayaranPratinjau.jenis === 'makan_buangan'
                ? `HU: pembuang ${pembayaranPratinjau.pembuang} + ${pembayaranPratinjau.jumlah_lainnya ?? 2} pemain lain ${pembayaranPratinjau.lainnya} → pemenang +${pembayaranPratinjau.total}`
                : `Zimo: ${pembayaranPratinjau.jumlah_lawan ?? 3} lawan × ${pembayaranPratinjau.per_lawan} → pemenang +${pembayaranPratinjau.total}`
        : 'Pembayaran mengikuti aturan Chicken Hand yang aktif';

    const opsiDariScan = (sumber) => ({
        seatWind: sumber?.seat_wind ?? '',
        jokerCount: Number(sumber?.joker_count ?? 0),
        jokerKind: sumber?.joker_kind ?? 'none',
        kondisi: {
            selfDraw: Boolean(sumber?.is_self_draw),
            concealed: Boolean(sumber?.is_concealed),
            threeConcealedPungs: Boolean(sumber?.is_three_concealed_pungs),
            singleWait: Boolean(sumber?.is_single_wait),
            fullyExposed: Boolean(sumber?.is_fully_exposed),
            noFlowers: Boolean(sumber?.is_no_flowers),
            lastTile: Boolean(sumber?.is_last_tile),
            robbingKong: Boolean(sumber?.is_robbing_kong),
            kongReplacement: Boolean(sumber?.is_kong_replacement),
            doubleKong: Boolean(sumber?.is_double_kong),
            bonusReplacement: Boolean(sumber?.is_bonus_replacement),
            heavenly: Boolean(sumber?.is_heavenly),
            earthly: Boolean(sumber?.is_earthly),
            blessing: Boolean(sumber?.is_blessing),
            pakaiJoker: Boolean(sumber?.is_using_joker),
        },
    });

    const dataOpsi = (override = {}) => {
        const flags = { ...kondisiDihitung, ...(override.kondisi ?? {}) };

        return {
            seat_wind: override.seatWind ?? seatWind ?? '',
            round_wind: override.roundWind ?? roundWind ?? 'z1',
            joker_count: override.jokerCount ?? jokerCount ?? 0,
            joker_kind: override.jokerKind ?? jokerKind ?? 'none',
            self_draw: flags.selfDraw ? 1 : 0,
            concealed: flags.concealed ? 1 : 0,
            three_concealed_pungs: flags.threeConcealedPungs && jumlahPong >= 3 ? 1 : 0,
            single_wait: flags.singleWait ? 1 : 0,
            fully_exposed: flags.fullyExposed ? 1 : 0,
            no_flowers: (modePenilaian === 'hk' ? !adaBunga : flags.noFlowers) ? 1 : 0,
            last_tile: flags.lastTile ? 1 : 0,
            robbing_kong: flags.robbingKong ? 1 : 0,
            kong_replacement: flags.kongReplacement ? 1 : 0,
            double_kong: flags.doubleKong ? 1 : 0,
            bonus_replacement: flags.bonusReplacement ? 1 : 0,
            heavenly: flags.heavenly ? 1 : 0,
            earthly: flags.earthly ? 1 : 0,
            blessing: flags.blessing ? 1 : 0,
            pakai_joker: flags.pakaiJoker ? 1 : 0,
        };
    };

    const tambahKartu = (code) => {
        setTiles((sebelumnya) => [...sebelumnya, code]);
        setAdaPerubahanBelumDihitung(true);
    };
    const hapusKartu = (index) => {
        setTiles((sebelumnya) => sebelumnya.filter((_, i) => i !== index));
        setAdaPerubahanBelumDihitung(true);
    };
    const hapusSemuaUbin = () => {
        setTiles([]);
        setWinningTile(null);
        setAdaPerubahanBelumDihitung(true);
    };

    const kirimHitungUlang = () => {
        setMemprosesPesan('Menghitung ulang poin...');

        router.post(`/point/scan/${scan.id}/kartu`, { tiles, ...dataOpsi() }, {
            preserveScroll: true,
            onSuccess: () => {
                setAdaPerubahanBelumDihitung(false);
                setBukaanCheckCount((sebelumnya) => sebelumnya + 1);
            },
            onFinish: () => setMemprosesPesan(null),
        });
    };

    const hitungUlang = () => {
        if (!aturanPoint?.tersedia) {
            setMemprosesPesan(null);

            return;
        }

        const aturanBerubah = idAturanDipilih !== null
            && String(idAturanDipilih) !== String(aturanId ?? '');

        if (!aturanBerubah) {
            kirimHitungUlang();

            return;
        }

        setMemprosesPesan('Memilih aturan & menghitung ulang...');

        router.post(`/point/scan/${scan.id}/aturan`, { aturan_id: idAturanDipilih }, {
            preserveScroll: true,
            onSuccess: () => kirimHitungUlang(),
            onError: () => setMemprosesPesan(null),
        });
    };

    const ubahOpsi = (override) => {
        const kondisiDipilih = {
            ...kondisi,
            ...(override.kondisi ?? {}),
        };

        if (override.kondisi?.threeConcealedPungs && jumlahPong < 3) {
            kondisiDipilih.threeConcealedPungs = false;
        }

        const anginCalon = 'seatWind' in override ? override.seatWind : seatWind;
        if (override.kondisi?.selfDraw) {
            kondisiDipilih.robbingKong = false;
            kondisiDipilih.fullyExposed = false;
            kondisiDipilih.blessing = false;
        }
        if (override.kondisi?.selfDraw === false) {
            kondisiDipilih.kongReplacement = false;
            kondisiDipilih.doubleKong = false;
            kondisiDipilih.bonusReplacement = false;
            kondisiDipilih.heavenly = false;
            kondisiDipilih.earthly = false;
        }
        if (override.kondisi?.heavenly || anginCalon === 'z1') {
            kondisiDipilih.earthly = false;
            kondisiDipilih.blessing = false;
        }
        if (override.kondisi?.earthly || override.kondisi?.blessing) {
            kondisiDipilih.heavenly = false;
        }

        // Earthly (tarik sendiri) dan Blessing (buangan) saling eksklusif;
        // memilih satu membatalkan pilihan kondisi lainnya.
        if (override.kondisi?.earthly) {
            kondisiDipilih.blessing = false;
        }

        if (override.kondisi?.blessing) {
            kondisiDipilih.earthly = false;
        }

        const kondisiBaru = normalisasiKondisi(kondisiDipilih);
        const anginBaru = normalisasiAngin(
            kondisiBaru,
            'seatWind' in override ? override.seatWind : seatWind,
        );

        setKondisi(kondisiBaru);
        setSeatWind(anginBaru);
        setRoundWind('roundWind' in override ? override.roundWind : roundWind);
        setAdaPerubahanBelumDihitung(true);
    };

    const ubahJoker = (nilai) => {
        const jumlah = Math.max(0, Math.min(8, Number(nilai) || 0));
        setJokerCount(jumlah);
        setAdaPerubahanBelumDihitung(true);
    };

    const pilihJokerKind = (nilai) => {
        const kind = String(nilai || 'none');

        setJokerKind(kind);
        setKondisi((sebelumnya) => ({ ...sebelumnya, pakaiJoker: kind !== 'none' }));
        setModalJokerTerbuka(false);
        setAdaPerubahanBelumDihitung(true);
    };

    const klaimPoint = () => {
        setMemprosesPesan('Mengajukan klaim point...');

        router.post(`/point/scan/${scan.id}/konfirmasi`, {}, {
            preserveScroll: true,
            onSuccess: () => setKonfirmasiTerbuka(false),
            onFinish: () => setMemprosesPesan(null),
        });
    };

    const pilihAturan = (id) => {
        if (!id) {
            return;
        }

        setIdAturanDipilih(id);
        setAdaPerubahanBelumDihitung(true);
    };

    const batalkanScan = () => {
        setMemprosesPesan('Membatalkan scan...');

        router.delete(`/point/scan/${scan.id}`, {
            preserveScroll: true,
            onFinish: () => setMemprosesPesan(null),
        });
    };

    const pilihJenisBukaan = (jenis) => {
        setJenisBukaan(jenis);

        if (jenis === 'exposed' && !winningTile) {
            setWinningTile([...tiles].reverse().find((code) => code?.[0] !== 'f') ?? null);
        }
    };

    const lewatiPertanyaan = () => {
        setPertanyaanTerbuka(false);
        setPertanyaanUbinTerbuka(false);
        setHasilTerbuka(true);
    };

    /**
     * Pertanyaan Concealed/Exposed hanya muncul bila jawabannya mengubah skor.
     * Khusus MCR, ubin terakhir yang bikin menang selalu ditanya lebih dulu
     * karena menentukan fan tunggu (Edge / Closed / Single Wait).
     */
    const periksaKebutuhanBukaan = async (sumber) => {
        if (!aturanPoint?.tersedia) {
            setHasilTerbuka(true);

            return;
        }

        const opsiScan = opsiDariScan(sumber);
        const ubinCadangan = [...(sumber.tiles ?? [])]
            .reverse()
            .find((code) => code?.[0] !== 'f') ?? null;
        let hasil = null;

        try {
            const response = await fetch(`/point/scan/${sumber.id}/bandingkan`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': ambilXsrfToken(),
                },
                body: JSON.stringify({
                    tiles: sumber.tiles ?? [],
                    ...dataOpsi(opsiScan),
                }),
            });

            if (response.ok) {
                hasil = await response.json();
            }
        } catch {
            hasil = null;
        }

        if (!hasil) {
            setHasilTerbuka(true);

            return;
        }

        setBantuanBukaan(hasil.bantuan || 'Jawabannya mengubah skor hand ini.');

        const kunciUbin = `${KUNCI_JAWABAN_UBIN}${sumber.id}`;
        const ubinSudahDijawab = typeof window !== 'undefined'
            && Boolean(window.localStorage.getItem(kunciUbin));

        if (hasil.tanya_ubin && !sumber.winning_tile && !ubinSudahDijawab) {
            setWinningTile(sumber.winning_tile ?? ubinCadangan);
            setHasilTerbuka(false);
            setPertanyaanUbinTerbuka(true);

            return;
        }

        const kunciJawaban = `${KUNCI_JAWABAN_BUKAAN}${sumber.id}`;

        if (typeof window !== 'undefined' && window.localStorage.getItem(kunciJawaban)) {
            setHasilTerbuka(true);

            return;
        }

        if (hasil.paksa_tertutup) {
            // Seven Pairs / Thirteen Orphans defaultnya tertutup, tetapi
            // centang Concealed Hand tetap dikendalikan pemain.
            setHasilTerbuka(true);

            return;
        }

        if (hasil.perlu_ditanya) {
            setHasilTerbuka(false);
            setJenisBukaan(null);
            setWinningTile(sumber.winning_tile ?? ubinCadangan);
            setPertanyaanTerbuka(true);

            return;
        }

        setHasilTerbuka(true);
    };

    useEffect(() => {
        setTiles(scan.tiles ?? []);
        setSeatWind(scan.seat_wind ?? '');
        setRoundWind(scan.round_wind ?? 'z1');
        setKondisi({
            selfDraw: Boolean(scan.is_self_draw),
            concealed: Boolean(scan.is_concealed),
            threeConcealedPungs: Boolean(scan.is_three_concealed_pungs),
            singleWait: Boolean(scan.is_single_wait),
            fullyExposed: Boolean(scan.is_fully_exposed),
            noFlowers: Boolean(scan.is_no_flowers),
            lastTile: Boolean(scan.is_last_tile),
            robbingKong: Boolean(scan.is_robbing_kong),
            kongReplacement: Boolean(scan.is_kong_replacement),
            doubleKong: Boolean(scan.is_double_kong),
            bonusReplacement: Boolean(scan.is_bonus_replacement),
            heavenly: Boolean(scan.is_heavenly),
            earthly: Boolean(scan.is_earthly),
            blessing: Boolean(scan.is_blessing),
            pakaiJoker: Boolean(scan.is_using_joker ?? isUsingJoker),
        });
        setWinningTile(scan.winning_tile ?? null);
        setJokerCount(Number(scan.joker_count ?? 0));
        setJokerKind(scan.joker_kind ?? 'none');
    }, [
        scan.id,
        scan.tiles,
        scan.seat_wind,
        scan.round_wind,
        scan.winning_tile,
        scan.is_three_concealed_pungs,
        scan.is_single_wait,
        scan.is_fully_exposed,
        scan.is_double_kong,
        scan.is_bonus_replacement,
        scan.is_heavenly,
        scan.is_earthly,
        scan.is_blessing,
        scan.is_using_joker,
        isUsingJoker,
        scan.joker_count,
        scan.joker_kind,
    ]);

    useEffect(() => {
        if (jumlahPong >= 3) {
            return;
        }

        setKondisi((sebelumnya) => (
            sebelumnya.threeConcealedPungs
                ? { ...sebelumnya, threeConcealedPungs: false }
                : sebelumnya
        ));
    }, [jumlahPong]);

    useEffect(() => {
        const kunciPemeriksaan = `${scan.id}:${bukaanCheckCount}`;

        if (bukaanDicekRef.current === kunciPemeriksaan) {
            return;
        }

        bukaanDicekRef.current = kunciPemeriksaan;
        setHasilTerbuka(false);
        periksaKebutuhanBukaan(scan);
    }, [bukaanCheckCount, scan.id]);

    const lanjutDariPertanyaanUbin = () => {
        if (!winningTile) {
            setPertanyaanUbinTerbuka(false);
            setHasilTerbuka(true);

            return;
        }

        if (typeof window !== 'undefined') {
            window.localStorage.setItem(`${KUNCI_JAWABAN_UBIN}${scan.id}`, winningTile);
        }

        setMemprosesPesan('Menyimpan ubin menang & menghitung ulang...');

        router.post(
            `/point/scan/${scan.id}/kartu`,
            {
                tiles,
                ...dataOpsi(),
                winning_tile: winningTile,
            },
            {
                preserveScroll: true,
                onSuccess: () => setBukaanCheckCount((sebelumnya) => sebelumnya + 1),
                onFinish: () => {
                    setMemprosesPesan(null);
                    setPertanyaanUbinTerbuka(false);
                },
            },
        );
    };

    const pilihUbinMenang = (code) => {
        setWinningTile(code);

        if (modePenilaian !== 'mcr' || !aturanPoint?.tersedia) {
            return;
        }

        if (typeof window !== 'undefined') {
            window.localStorage.setItem(`${KUNCI_JAWABAN_UBIN}${scan.id}`, code);
        }

        setMemprosesPesan('Menghitung ulang fan...');

        router.post(
            `/point/scan/${scan.id}/kartu`,
            {
                tiles,
                ...dataOpsi(),
                winning_tile: code,
            },
            {
                preserveScroll: true,
                onSuccess: () => setBukaanCheckCount((sebelumnya) => sebelumnya + 1),
                onFinish: () => setMemprosesPesan(null),
            },
        );
    };

    const lanjutDariPertanyaan = () => {
        if (!jenisBukaan) {
            lewatiPertanyaan();

            return;
        }

        const concealed = jenisBukaan === 'concealed';

        setKondisi((sebelumnya) => ({ ...sebelumnya, concealed }));

        if (typeof window !== 'undefined') {
            window.localStorage.setItem(`${KUNCI_JAWABAN_BUKAAN}${scan.id}`, jenisBukaan);
        }

        setMemprosesPesan('Menghitung ulang poin...');

        router.post(
            `/point/scan/${scan.id}/kartu`,
            {
                tiles,
                ...dataOpsi({ kondisi: { concealed } }),
                winning_tile: concealed ? null : winningTile,
            },
            {
                preserveScroll: true,
                onSuccess: () => setBukaanCheckCount((sebelumnya) => sebelumnya + 1),
                onFinish: () => {
                    setMemprosesPesan(null);
                    lewatiPertanyaan();
                },
            },
        );
    };

    return (
        <>
            <Head title="Hasil Point Mahjong" />

            <header className="relative overflow-hidden rounded-b-[2rem] bg-gradient-to-br from-emerald-600 via-emerald-700 to-emerald-900 px-5 pb-14 pt-5 text-white">
                <div className="pointer-events-none absolute -right-12 -top-14 h-44 w-44 rounded-full bg-white/10" />
                <div className="pointer-events-none absolute -bottom-20 -left-10 h-44 w-44 rounded-full bg-white/5" />
                <div className="relative">
                    <div className="flex items-center justify-between gap-3">
                        <Link href="/point" className={`inline-flex items-center gap-1.5 rounded-xl px-2 py-1 text-[11px] font-bold text-emerald-100 transition hover:bg-white/10 hover:text-white ${fokus}`}>
                            <ChevronLeftIcon className="h-4 w-4" />
                            Kembali ke Point
                        </Link>
                        <span className="rounded-full bg-white/10 px-3 py-1 text-[9px] font-black uppercase tracking-wider ring-1 ring-white/20">
                            Hasil Scan
                        </span>
                    </div>

                    <div className="mt-5 flex items-end justify-between gap-3">
                        <div className="min-w-0">
                            <p className="text-[10px] font-black uppercase tracking-[0.18em] text-emerald-100/80">
                                {namaAturanAktif || (modePenilaian === 'chicken' ? 'Chicken Hand' : labelMode)}
                            </p>
                            <h1 className="mt-1.5 text-4xl font-black leading-none tracking-tight" aria-live="polite">
                                {modePenilaian === 'pb_orama'
                                    ? `${scan.faan ?? 0} poin ORAMA · +${scan.points ?? 0} match`
                                    : modePenilaian === 'hk'
                                        ? `${scan.faan ?? 0} faan`
                                        : modePenilaian === 'mcr'
                                            ? `${scan.faan ?? 0} fan · +${totalPembayaran} point`
                                            : `${scan.faan ?? 0} faan · +${totalPembayaran} point`}
                            </h1>
                            <p className="mt-2 text-[11px] font-medium text-emerald-100/90">
                                {modePenilaian === 'pb_orama'
                                    ? `35 kombinasi · minimal ${pbMinPoint} poin · semua poin dijumlah · konversi ORAMA${pbMaxPoint === null ? ' · tanpa maksimal' : ` · maksimal ${pbMaxPoint} poin`}`
                                    : modePenilaian === 'hk'
                                        ? `${scan.points ?? 0} point · ${hkKelipatan ? `point dengan pangkat ${hkPoinDasar} × ${hkPangkat}^(faan−${hkFaanDasar})` : 'point sesuai faan'} · rentang ${hkMinFaan}-${hkMaxFaan} faan`
                                        : modePenilaian === 'mcr'
                                            ? `Minimal ${hkMinFaan} fan · bunga tidak dihitung ke minimal · pembayaran fan + 8${pembayaranPratinjau ? ` → +${totalPembayaran} point` : ''}`
                                            : ringkasanPembayaranChicken}
                            </p>
                        </div>
                        <span className={`shrink-0 rounded-2xl px-3 py-2 text-center text-[10px] font-black ring-1 ${scan.is_winning_hand
                            ? 'bg-emerald-400/20 text-white ring-emerald-300/40'
                            : 'bg-amber-400/20 text-amber-50 ring-amber-300/40'
                            }`}
                        >
                            {scan.is_winning_hand ? 'Winning Hand' : 'Belum Winning'}
                        </span>
                    </div>

                    <div className="mt-4 flex flex-wrap gap-2">
                        <span className="rounded-full bg-white/10 px-3 py-1 text-[10px] font-bold text-emerald-50 ring-1 ring-white/15">
                            {namaAturanAktif || 'Aturan aktif'}
                        </span>
                        {pembayaranPoint?.nama && (
                            <span className="rounded-full bg-white/10 px-3 py-1 text-[10px] font-bold text-emerald-50 ring-1 ring-white/15">
                                Bayar: {pembayaranPoint.nama}
                            </span>
                        )}
                        <span className="rounded-full bg-white/10 px-3 py-1 text-[10px] font-bold text-emerald-50 ring-1 ring-white/15">
                            {tiles.length} ubin terbaca
                        </span>
                        {pemenang?.nama && (
                            <span className="rounded-full bg-white/10 px-3 py-1 text-[10px] font-bold text-emerald-50 ring-1 ring-white/15">
                                Pemenang: {pemenang.kamu ? 'Kamu' : pemenang.nama}
                            </span>
                        )}
                    </div>
                </div>
            </header>

            <div className="relative -mt-8 space-y-4 px-5 pb-28">
                {flash?.success && <FlashPesan tone="success">{flash.success}</FlashPesan>}
                {flash?.error && <FlashPesan tone="error">{flash.error}</FlashPesan>}

                {!hasilTerbuka ? (
                    <div className="space-y-4" aria-label="Memeriksa hasil scan" aria-busy="true">
                        <div
                            className="flex items-center justify-center gap-2 rounded-2xl border border-emerald-100 bg-white/90 px-4 py-3 text-[11px] font-bold text-emerald-700 shadow-sm backdrop-blur"
                            role="status"
                            aria-live="polite"
                        >
                            <span className="h-4 w-4 animate-spin rounded-full border-2 border-emerald-200 border-t-emerald-600" />
                            Memeriksa hasil scan...
                        </div>
                        <div className="rounded-3xl border border-emerald-100/80 bg-white p-4 shadow-sm">
                            <div className="flex items-center gap-3">
                                <div className="h-10 w-10 animate-pulse rounded-2xl bg-emerald-100" />
                                <div className="flex-1 space-y-2">
                                    <div className="h-3 w-1/3 animate-pulse rounded-full bg-slate-200" />
                                    <div className="h-2.5 w-2/3 animate-pulse rounded-full bg-slate-100" />
                                </div>
                            </div>
                            <div className="mt-4 h-20 animate-pulse rounded-2xl bg-slate-100" />
                        </div>
                        <div className="h-32 animate-pulse rounded-3xl bg-white/80" />
                        <div className="h-40 animate-pulse rounded-3xl bg-white/60" />
                    </div>
                ) : (
                    <>
                        <div className="space-y-4">
                            <SectionCard
                                icon={StarIcon}
                                title="Ringkasan Hasil"
                                subtitle="Periksa kesimpulan scan sebelum mengklaim point."
                                badge={
                                    <span className="max-w-[11rem] truncate rounded-full bg-emerald-50 px-2.5 py-1 text-[9px] font-bold text-emerald-700 ring-1 ring-emerald-100">
                                        {namaAturanAktif || (modePenilaian === 'chicken' ? 'Chicken Hand' : labelMode)}
                                    </span>
                                }
                            >
                                {/* <div className="relative overflow-hidden rounded-2xl border border-emerald-200/70 bg-gradient-to-br from-emerald-500 via-teal-500 to-cyan-600 px-4 py-3.5 text-white shadow-[0_14px_30px_-18px_rgba(16,185,129,0.8)]">
                                    <div className="pointer-events-none absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/15 blur-sm" />
                                    <div className="pointer-events-none absolute -bottom-8 left-10 h-20 w-20 rounded-full bg-cyan-200/20 blur-xl" />
                                    <div className="relative">
                                     {aturanPoint?.nama || (modePenilaian === 'chicken' ? 'Chicken Hand' : 'Aturan aktif')}
                                    
                                    </div>
                                </div> */}

                                <div className="mt-3 grid grid-cols-2 gap-2.5">
                                    <div className="rounded-2xl border border-fuchsia-100 bg-gradient-to-br from-fuchsia-50 to-white px-3 py-2.5">
                                        <p className="text-[9px] font-black uppercase tracking-wide text-fuchsia-500/80">
                                            {modePenilaian === 'pb_orama' ? 'Poin ORAMA' : modePenilaian === 'mcr' ? 'Fan MCR' : 'Faan'}
                                        </p>
                                        <p className="mt-0.5 text-xl font-black leading-none text-fuchsia-700">{scan.faan ?? 0}</p>
                                    </div>
                                    <div className="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white px-3 py-2.5">
                                        <p className="text-[9px] font-black uppercase tracking-wide text-emerald-600/80">
                                            {modePenilaian === 'pb_orama' ? 'Match' : ['chicken', 'mcr'].includes(modePenilaian) ? 'Pembayaran' : 'Point'}
                                        </p>
                                        <p className="mt-0.5 text-xl font-black leading-none text-emerald-700">
                                            {['chicken', 'mcr'].includes(modePenilaian) ? `+${totalPembayaran}` : (scan.points ?? 0)}
                                        </p>
                                    </div>
                                </div>

                                {['chicken', 'mcr'].includes(modePenilaian) && pembayaranPratinjau && (
                                    <div className="mt-3 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-3">
                                        <p className="text-[10px] font-black uppercase tracking-wide text-emerald-700">
                                            Hitungan pembayaran {modePenilaian === 'mcr' ? 'MCR' : 'Chicken Hand'}
                                        </p>
                                        <p className="mt-1 text-xs font-bold text-slate-700">{pembayaranPratinjau.label}</p>
                                        {pembayaranPratinjau.tanpa_minus ? (
                                            <div className="mt-1.5 space-y-1 text-xs leading-relaxed text-slate-600">
                                                <p className="font-bold text-emerald-700">
                                                    Pemenang menerima +{pembayaranPratinjau.total} point
                                                </p>
                                                <p>Pembuang / pemain lain tidak mendapat pengurangan.</p>
                                                <p className="text-slate-500">Sumber menang: {pembayaranPratinjau.jenis === 'makan_buangan' ? 'Makan buangan (HU)' : 'Zimo'}</p>
                                            </div>
                                        ) : pembayaranPratinjau.jenis === 'makan_buangan' ? (
                                            <div className="mt-1.5 space-y-1 text-xs leading-relaxed text-slate-600">
                                                <p>Pembuang membayar <span className="font-bold text-slate-800">{pembayaranPratinjau.pembuang}</span></p>
                                                <p>{pembayaranPratinjau.jumlah_lainnya ?? 2} pemain lain masing-masing membayar <span className="font-bold text-slate-800">{pembayaranPratinjau.lainnya}</span></p>
                                                <p className="font-bold text-emerald-700">
                                                    Pemenang menerima +{pembayaranPratinjau.total} point
                                                </p>
                                            </div>
                                        ) : (
                                            <div className="mt-1.5 space-y-1 text-xs leading-relaxed text-slate-600">
                                                <p>Tiap lawan membayar <span className="font-bold text-slate-800">{pembayaranPratinjau.per_lawan}</span></p>
                                                <p>{pembayaranPratinjau.jumlah_lawan ?? 3} lawan × {pembayaranPratinjau.per_lawan}</p>
                                                <p className="font-bold text-emerald-700">
                                                    Pemenang menerima +{pembayaranPratinjau.total} point
                                                </p>
                                            </div>
                                        )}
                                    </div>
                                )}

                                {!aturanTerkunci && aturanPoint?.tersedia && daftarAturan?.length > 1 && (
                                    <div className="mt-3 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-3">
                                        <div className="flex items-center justify-between gap-2">
                                            <p className="block text-[10px] font-black uppercase tracking-wide text-emerald-700">
                                                Aturan point
                                            </p>
                                            {aturanDipilih?.kode && (
                                                <span className="rounded bg-emerald-100 px-1.5 py-0.5 text-[8px] font-bold uppercase tracking-wide text-emerald-700">
                                                    {aturanDipilih.kode}
                                                </span>
                                            )}
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => setModalAturanTerbuka(true)}
                                            className={`mt-2 flex w-full items-center gap-3 rounded-xl border border-emerald-200 bg-white px-3 py-2.5 text-left shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50/50 ${fokus}`}
                                        >
                                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                                <SlidersIcon className="h-4 w-4" />
                                            </span>
                                            <span className="min-w-0 flex-1">
                                                <span className="block truncate text-xs font-bold text-slate-700">
                                                    {aturanDipilih?.nama || 'Pilih aturan main...'}
                                                </span>
                                                <span className="mt-0.5 block truncate text-[10px] font-medium text-slate-400">
                                                    Pilih aturan main aktif, lalu tekan Hitung Ulang untuk menerapkan.
                                                </span>
                                            </span>
                                            <span className="shrink-0 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[10px] font-bold text-white transition hover:bg-emerald-700">
                                                Ubah
                                            </span>
                                        </button>
                                    </div>
                                )}

                                {modePenilaian === 'pb_orama' && (
                                    <div className="mt-3 rounded-2xl border border-amber-200 bg-amber-50/60 p-3">
                                        <div className="flex items-center justify-between gap-2">
                                            <p className="text-[10px] font-black uppercase tracking-wide text-amber-800">
                                                Joker ORAMA
                                            </p>
                                            <span className="rounded bg-amber-100 px-1.5 py-0.5 text-[8px] font-bold uppercase tracking-wide text-amber-800">
                                                {jokerKind === 'none' ? 'Tanpa joker' : 'Pakai joker'}
                                            </span>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => setModalJokerTerbuka(true)}
                                            disabled={Boolean(memprosesPesan)}
                                            className={`mt-2 flex w-full items-center gap-3 rounded-xl border border-amber-200 bg-white px-3 py-2.5 text-left shadow-sm transition hover:border-amber-300 hover:bg-amber-50/50 disabled:cursor-not-allowed disabled:opacity-60 ${fokus}`}
                                        >
                                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#d8cfb6] bg-[#fffef8] text-sm font-black text-amber-600">
                                                J
                                            </span>
                                            <span className="min-w-0 flex-1">
                                                <span className="block truncate text-xs font-bold text-slate-700">
                                                    {labelJokerOrama(jokerKind)}
                                                </span>
                                                <span className="mt-0.5 block truncate text-[10px] font-medium text-slate-400">
                                                    Pilih tanpa joker tipe tambahan atau jenis ubin joker.
                                                </span>
                                            </span>
                                            <span className="shrink-0 rounded-lg bg-amber-600 px-2.5 py-1.5 text-[10px] font-bold text-white transition hover:bg-amber-700">
                                                Ubah
                                            </span>
                                        </button>
                                        <p className="mt-2 text-[10px] leading-relaxed text-amber-800/80">
                                            Kartu printed <strong>JOKER</strong> / huruf <strong>J</strong> tetap dihitung. Tekan Hitung Ulang untuk menerapkan pilihan joker.
                                        </p>
                                    </div>
                                )}

                                {scan.image_url && (
                                    <details className="group mt-3 overflow-hidden rounded-2xl border border-slate-200 bg-slate-50/60">
                                        <summary className={`flex cursor-pointer list-none items-center justify-between px-3 py-2.5 text-[11px] font-bold text-slate-600 [&::-webkit-details-marker]:hidden ${fokus}`}>
                                            <span className="flex items-center gap-2">
                                                <ImageIcon className="h-4 w-4 text-slate-400" />
                                                Lihat foto scan
                                            </span>
                                            <ChevronDownIcon className="h-4 w-4 text-slate-400 transition-transform duration-200 group-open:rotate-180" />
                                        </summary>
                                        <img
                                            src={scan.image_url}
                                            alt="Foto susunan mahjong"
                                            className="max-h-64 w-full border-t border-slate-200 object-contain"
                                        />
                                    </details>
                                )}
                            </SectionCard>

                            <SectionCard
                                icon={LayersIcon}
                                title="Susunan Ubin"
                                subtitle="Ubin dikelompokkan per Angka, Angin & Naga, dan Bunga. Ketuk untuk menghapus atau menambah."
                                badge={
                                    <span className="rounded-full bg-slate-100 px-2.5 py-1 text-[9px] font-black text-slate-600">
                                        {tiles.length} ubin
                                    </span>
                                }
                            >
                                <div className="grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1">
                                    <button
                                        type="button"
                                        onClick={() => setPanelKartu('susunan')}
                                        aria-pressed={panelKartu === 'susunan'}
                                        className={`rounded-xl px-3 py-2 text-[11px] font-bold transition ${fokus} ${panelKartu === 'susunan'
                                            ? 'bg-white text-emerald-700 shadow-sm'
                                            : 'text-slate-500 hover:text-slate-700'
                                            }`}
                                    >
                                        Tersusun
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setPanelKartu('tambah')}
                                        aria-pressed={panelKartu === 'tambah'}
                                        className={`rounded-xl px-3 py-2 text-[11px] font-bold transition ${fokus} ${panelKartu === 'tambah'
                                            ? 'bg-white text-emerald-700 shadow-sm'
                                            : 'text-slate-500 hover:text-slate-700'
                                            }`}
                                    >
                                        Tambah ubin
                                    </button>
                                </div>

                                {panelKartu === 'susunan' ? (
                                    tiles.length > 0 ? (
                                        <>
                                            <div className="mt-3 flex items-center justify-between gap-2">
                                                <p className="text-[10px] font-semibold text-slate-500">
                                                    Ketuk ubin untuk menghapus satu per satu.
                                                </p>
                                                <button
                                                    type="button"
                                                    onClick={hapusSemuaUbin}
                                                    className={`inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-rose-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 ${fokus}`}
                                                >
                                                    <TrashIcon className="h-3.5 w-3.5" />
                                                    Hapus semua ubin
                                                </button>
                                            </div>
                                            <div className="mt-3 flex flex-wrap gap-2.5">
                                                {tiles.map((code, index) => (
                                                    <span key={`${code}-${index}`} className="relative">
                                                        <KartuMahjong code={code} label={labelKartu[code] ?? code} ringkas terpilih />
                                                        {index === indeksKemenangan && (
                                                            <span className="absolute -top-2 left-1/2 z-10 -translate-x-1/2 rounded-full bg-fuchsia-600 px-1.5 py-0.5 text-[8px] font-black uppercase tracking-wide text-white shadow-sm">
                                                                Win
                                                            </span>
                                                        )}
                                                        <button
                                                            type="button"
                                                            onClick={() => hapusKartu(index)}
                                                            className={`absolute -right-1.5 -top-1.5 z-10 flex h-5 w-5 items-center justify-center rounded-full border border-rose-200 bg-white text-rose-500 shadow-sm transition hover:bg-rose-500 hover:text-white ${fokus}`}
                                                            aria-label={`Hapus ${labelKartu[code] ?? code}`}
                                                        >
                                                            <CloseIcon className="h-3 w-3" />
                                                        </button>
                                                    </span>
                                                ))}
                                            </div>

                                            {modePenilaian === 'mcr' && (
                                                <div className="mt-4 rounded-2xl border border-fuchsia-100 bg-fuchsia-50/50 p-3">
                                                    <p className="text-[10px] font-black uppercase tracking-wide text-fuchsia-700">
                                                        Ubin terakhir yang bikin menang
                                                    </p>
                                                    <p className="mt-1 text-[10px] text-slate-500">
                                                        Pilih ubin yang terakhir masuk agar fan tunggu dihitung tepat.
                                                    </p>
                                                    <div className="mt-3 flex flex-wrap gap-2.5">
                                                        {tiles.filter((code) => code?.[0] !== 'f').map((code, index) => (
                                                            <button
                                                                key={`${code}-pilih-win-${index}`}
                                                                type="button"
                                                                onClick={() => pilihUbinMenang(code)}
                                                                aria-pressed={winningTile === code}
                                                                className={`rounded-xl transition ${fokus} ${winningTile === code
                                                                    ? 'ring-2 ring-fuchsia-500 ring-offset-2'
                                                                    : 'opacity-70 hover:opacity-100'
                                                                    }`}
                                                            >
                                                                <KartuMahjong code={code} label={labelKartu[code] ?? code} ringkas />
                                                            </button>
                                                        ))}
                                                    </div>
                                                </div>
                                            )}
                                        </>
                                    ) : (
                                        <div className="mt-3 rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center">
                                            <LayersIcon className="mx-auto h-6 w-6 text-slate-300" />
                                            <p className="mt-2 text-xs font-semibold text-slate-500">Belum ada ubin.</p>
                                            <button
                                                type="button"
                                                onClick={() => setPanelKartu('tambah')}
                                                className={`mt-3 rounded-xl bg-emerald-600 px-4 py-2 text-[11px] font-bold text-white transition hover:bg-emerald-700 ${fokus}`}
                                            >
                                                Tambah ubin sekarang
                                            </button>
                                        </div>
                                    )
                                ) : (
                                    <div className="mt-3 rounded-2xl border border-dashed border-emerald-200 bg-emerald-50/40 p-3">
                                        <label className="flex items-center gap-2 rounded-xl border border-emerald-100 bg-white px-3 py-2 shadow-sm">
                                            <SearchIcon className="h-4 w-4 shrink-0 text-slate-400" />
                                            <input
                                                type="text"
                                                value={cariKartu}
                                                onChange={(event) => setCariKartu(event.target.value)}
                                                placeholder="Cari ubin, misal 1 Wan atau Angin Timur"
                                                className="w-full bg-transparent text-xs font-medium text-slate-700 placeholder:text-slate-400 focus:outline-none"
                                            />
                                            {cariKartu && (
                                                <button
                                                    type="button"
                                                    onClick={() => setCariKartu('')}
                                                    className={`rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 ${fokus}`}
                                                    aria-label="Hapus pencarian"
                                                >
                                                    <CloseIcon className="h-3.5 w-3.5" />
                                                </button>
                                            )}
                                        </label>

                                        <p className="mt-2 px-1 text-[10px] font-medium leading-relaxed text-slate-500">
                                            Ubin yang sudah dipilih ditandai hijau dengan jumlahnya. Ketuk lagi untuk menambah salinan.
                                        </p>

                                        <div className="mt-3">
                                            {kategoriKartuTersaring.length > 0 ? (
                                                <>
                                                    <div className="grid grid-cols-3 gap-1 rounded-2xl bg-slate-100 p-1">
                                                        {kategoriKartuTersaring.map((kategori) => {
                                                            const aktif = kategoriAktifAman === kategori.key;

                                                            return (
                                                                <button
                                                                    key={kategori.key}
                                                                    type="button"
                                                                    onClick={() => setKategoriAktif(kategori.key)}
                                                                    aria-pressed={aktif}
                                                                    className={`rounded-xl px-2 py-2 text-[10px] font-bold transition ${fokus} ${aktif
                                                                        ? 'bg-white text-emerald-700 shadow-sm ring-1 ring-emerald-100'
                                                                        : 'text-slate-500 hover:text-slate-700'
                                                                        }`}
                                                                >
                                                                    <span className="block truncate">{kategori.nama}</span>
                                                                    <span className={`mt-0.5 block text-[9px] font-semibold ${aktif ? 'text-emerald-600/70' : 'text-slate-400'}`}>
                                                                        {kategori.items.length} ubin
                                                                    </span>
                                                                </button>
                                                            );
                                                        })}
                                                    </div>

                                                    {(() => {
                                                        const kategori = kategoriKartuTersaring.find((item) => item.key === kategoriAktifAman) ?? kategoriKartuTersaring[0];
                                                        const subKategori = (SUB_KATEGORI_KARTU[kategori.key] ?? [{ key: kategori.key, nama: kategori.nama, cocok: () => true }])
                                                            .map((sub) => ({
                                                                ...sub,
                                                                items: kategori.items.filter((item) => sub.cocok(item.code)),
                                                            }))
                                                            .filter((sub) => sub.items.length > 0);

                                                        return (
                                                            <div className="mt-3 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                                                                <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-3 py-2.5">
                                                                    <div className="flex items-center gap-2.5">
                                                                        <span className={`h-2.5 w-2.5 rounded-full bg-gradient-to-r ${kategori.aksen}`} />
                                                                        <div>
                                                                            <p className="text-[10px] font-black uppercase tracking-wide text-slate-700">{kategori.nama}</p>
                                                                            <p className="text-[9px] font-medium text-slate-400">{kategori.keterangan}</p>
                                                                        </div>
                                                                    </div>
                                                                    <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-bold text-slate-500">
                                                                        {kategori.items.length} ubin
                                                                    </span>
                                                                </div>

                                                                <div className="max-h-72 space-y-3 overflow-y-auto p-3 pr-2">
                                                                    {subKategori.map((sub) => (
                                                                        <div key={`${kategori.key}-${sub.key}`}>
                                                                            <div className="mb-2 flex items-center gap-2">
                                                                                <p className="text-[9px] font-black uppercase tracking-wide text-slate-500">{sub.nama}</p>
                                                                                <span className="h-px flex-1 bg-slate-100" />
                                                                                <span className="text-[9px] font-bold text-slate-400">{sub.items.length}</span>
                                                                            </div>
                                                                            <div className="grid grid-cols-5 gap-2 sm:grid-cols-6">
                                                                                {sub.items.map((item) => (
                                                                                    <KartuMahjong
                                                                                        key={item.code}
                                                                                        code={item.code}
                                                                                        label={item.label}
                                                                                        onClick={() => tambahKartu(item.code)}
                                                                                        terpilih={(jumlahKartu[item.code] ?? 0) > 0}
                                                                                        jumlahTerpilih={jumlahKartu[item.code] ?? 0}
                                                                                    />
                                                                                ))}
                                                                            </div>
                                                                        </div>
                                                                    ))}
                                                                </div>
                                                            </div>
                                                        );
                                                    })()}
                                                </>
                                            ) : (
                                                <p className="rounded-xl bg-white px-3 py-4 text-center text-xs text-slate-500">
                                                    Tidak ada ubin yang cocok dengan “{cariKartu}”.
                                                </p>
                                            )}
                                        </div>
                                    </div>
                                )}
                            </SectionCard>

                            <SectionCard
                                icon={CheckCircleIcon}
                                title="Kombinasi Terbentuk"
                                subtitle="Hasil pengelompokan ubin setelah perhitungan terakhir."
                                badge={
                                    <span className="rounded-full bg-slate-100 px-2.5 py-1 text-[9px] font-black text-slate-600">
                                        {daftarKombinasi.length} set
                                    </span>
                                }
                            >
                                {daftarKombinasi.length > 0 ? (
                                    <div className="space-y-1.5">
                                        {daftarKombinasi.map((kombinasi, index) => (
                                            <div
                                                key={`${kombinasi.type}-${index}`}
                                                className="flex items-center justify-between gap-2 rounded-xl bg-slate-50/70 px-3 py-2"
                                            >
                                                <span className={`rounded-full px-2 py-0.5 text-[9px] font-black uppercase tracking-wide ring-1 ${WARNA_TIPE[kombinasi.type] ?? 'bg-slate-100 text-slate-600 ring-slate-200'}`}>
                                                    {kombinasi.type}
                                                </span>
                                                <span className="text-right text-[11px] font-semibold text-slate-700">{kombinasi.label}</span>
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <p className="rounded-xl bg-slate-50 px-3 py-3 text-xs text-slate-500">
                                        Belum ada kombinasi yang terbentuk. Periksa susunan ubin, lalu {sudahDihitung ? 'hitung ulang' : 'hitung point'}.
                                    </p>
                                )}

                                {scan.unmatched?.length > 0 && (
                                    <div className="mt-3 rounded-2xl border border-amber-200 bg-amber-50 px-3 py-2.5">
                                        <p className="text-[9px] font-black uppercase tracking-wide text-amber-700">Ubin belum cocok</p>
                                        <div className="mt-2 flex flex-wrap gap-2">
                                            {scan.unmatched.map((code, index) => (
                                                <KartuMahjong
                                                    key={`${code}-u-${index}`}
                                                    code={code}
                                                    label={labelKartu[code] ?? code}
                                                    ringkas
                                                />
                                            ))}
                                        </div>
                                    </div>
                                )}
                            </SectionCard>

                            <SectionCard
                                icon={SlidersIcon}
                                title={modePenilaian === 'pb_orama' ? 'Rincian Poin ORAMA' : 'Rincian Faan'}
                                subtitle={modePenilaian === 'pb_orama'
                                    ? '35 kombinasi ORAMA; kombinasi saling memangkas; joker bisa menggantikan kartu apa pun.'
                                    : modePenilaian === 'hk'
                                        ? 'Ubah posisi duduk atau kondisi tangan, lalu tekan Hitung Ulang untuk menerapkan.'
                                        : 'Rincian faan per meld tetap ditampilkan. Pembayaran memakai nilai tetap aturan Chicken Hand.'}
                                badge={
                                    <span className="rounded-full bg-fuchsia-50 px-2.5 py-1 text-[9px] font-black text-fuchsia-700">
                                        {scan.faan ?? 0} {modePenilaian === 'pb_orama' ? 'poin' : 'faan'}
                                    </span>
                                }
                                tone="fuchsia"
                            >
                                {modeFaan ? (
                                    <div className="space-y-4">
                                        {maksimalTercapai && (
                                            <PerayaanMaksimal key={`${scan.id ?? ''}-${scan.dihitung_at ?? ''}-${scan.faan ?? 0}-${modePenilaian}`} />
                                        )}
                                        <div className={`relative overflow-hidden rounded-2xl border p-4 text-white ${maksimalTercapai
                                            ? 'border-amber-300/40 bg-gradient-to-br from-amber-500 via-orange-500 to-rose-500 shadow-[0_16px_36px_-20px_rgba(245,158,11,0.85)]'
                                            : 'border-emerald-400/20 bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-700 shadow-[0_16px_36px_-20px_rgba(5,150,105,0.75)]'
                                            }`}>
                                            <div className="pointer-events-none absolute -right-8 -top-8 h-32 w-32 rounded-full bg-white/10 blur-sm" />
                                            <div className="pointer-events-none absolute -bottom-10 left-8 h-28 w-28 rounded-full bg-amber-200/25 blur-2xl" />
                                            <div className="pointer-events-none absolute inset-x-0 top-0 h-px bg-white/30" />
                                            <div className="relative flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                                                <div>
                                                    <p className="text-[10px] font-semibold uppercase tracking-[0.14em] text-white/85">{modePenilaian === 'pb_orama' ? 'Total Poin ORAMA' : 'Total Faan'}</p>
                                                    <div className="mt-2 flex items-end gap-2">
                                                        <span className="text-4xl font-black leading-none tracking-tight text-white">{scan.faan ?? 0}</span>
                                                        <span className="mb-1 text-sm font-semibold text-white/90">{modePenilaian === 'pb_orama' ? 'poin' : 'faan'}</span>
                                                    </div>
                                                    <p className="mt-2 max-w-xs text-[11px] leading-relaxed text-white/85">
                                                        {modePenilaian === 'pb_orama'
                                                            ? `Minimum ${minimalNilai} poin${maksimalNilai === null ? ' · tanpa maksimal poin' : ` · maksimal ${maksimalNilai} poin`} untuk dinyatakan memenuhi aturan.`
                                                            : `Minimum ${hkMinFaan} faan untuk dinyatakan memenuhi aturan.`}
                                                    </p>
                                                    {maksimalTercapai && (
                                                        <p className="mt-1.5 inline-flex items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-bold text-white ring-1 ring-white/25">
                                                            <span aria-hidden="true">✦</span>
                                                            Mencapai batas maksimal {maksimalNilai} {satuanNilai}!
                                                        </p>
                                                    )}
                                                </div>

                                                <div className="flex flex-wrap gap-2">
                                                    {maksimalTercapai && (
                                                        <span className="inline-flex animate-bounce items-center rounded-full bg-white px-3 py-1.5 text-[11px] font-black uppercase tracking-wide text-orange-600 shadow-sm ring-1 ring-white/60">
                                                            Maksimal
                                                        </span>
                                                    )}
                                                    <span className={`inline-flex items-center rounded-full px-3 py-1.5 text-[11px] font-semibold ring-1 ring-inset backdrop-blur-sm ${targetFaanTercapai
                                                        ? 'bg-white/15 text-white ring-white/25'
                                                        : 'bg-amber-300/20 text-amber-50 ring-amber-200/30'
                                                        }`}
                                                    >
                                                        {targetFaanTercapai ? 'Memenuhi minimum' : 'Belum memenuhi minimum'}
                                                    </span>
                                                    <span className="inline-flex items-center rounded-full bg-white/12 px-3 py-1.5 text-[11px] font-semibold text-white/95 ring-1 ring-inset ring-white/20 backdrop-blur-sm">
                                                        {daftarFaan.length} {modePenilaian === 'pb_orama' ? 'item poin' : 'item faan'}
                                                    </span>
                                                    <span className="inline-flex items-center rounded-full bg-white/12 px-3 py-1.5 text-[11px] font-semibold text-white/95 ring-1 ring-inset ring-white/20 backdrop-blur-sm">
                                                        {jumlahKondisiAktif} kondisi aktif
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <div className="grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1">
                                            <button
                                                type="button"
                                                onClick={() => setTabFaan('rincian')}
                                                aria-pressed={tabFaan === 'rincian'}
                                                className={`rounded-xl px-3 py-2.5 text-[11px] font-bold transition ${fokus} ${tabFaan === 'rincian'
                                                    ? 'bg-white text-slate-900 shadow-sm'
                                                    : 'text-slate-500 hover:text-slate-700'
                                                    }`}
                                            >
                                                {modePenilaian === 'pb_orama' ? 'Rincian Poin' : 'Rincian Faan'}
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => setTabFaan('pengaturan')}
                                                aria-pressed={tabFaan === 'pengaturan'}
                                                className={`rounded-xl px-3 py-2.5 text-[11px] font-bold transition ${fokus} ${tabFaan === 'pengaturan'
                                                    ? 'bg-white text-slate-900 shadow-sm'
                                                    : 'text-slate-500 hover:text-slate-700'
                                                    }`}
                                            >
                                                Pengaturan
                                            </button>
                                        </div>

                                        {tabFaan === 'rincian' ? (
                                            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                                                <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3.5">
                                                    <div>
                                                        <h3 className="text-sm font-semibold text-slate-900">{modePenilaian === 'pb_orama' ? 'Item poin terhitung' : 'Item faan terhitung'}</h3>
                                                        <p className="mt-0.5 text-[11px] text-slate-500">Daftar ini mengikuti susunan dan kondisi yang dipilih.{modePenilaian === 'pb_orama' ? ' Nilai + poin menunjukkan kontribusi tiap kombinasi ORAMA.' : ''}</p>
                                                    </div>
                                                    <div className="flex shrink-0 flex-wrap items-center justify-end gap-1.5">
                                                        {tampilkanJokerOrama && (
                                                            <span className={`rounded-lg px-2.5 py-1 text-[10px] font-bold ring-1 ${memakaiJokerOrama
                                                                ? 'bg-amber-50 text-amber-700 ring-amber-200'
                                                                : 'bg-slate-100 text-slate-600 ring-slate-200'
                                                                }`}>
                                                                {memakaiJokerOrama ? 'Pakai joker' : 'Tanpa joker'}
                                                            </span>
                                                        )}
                                                        <span className="rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-600">
                                                            {modePenilaian === 'pb_orama' ? 'Total poin' : 'Total'} {scan.faan ?? 0}
                                                        </span>
                                                    </div>
                                                </div>

                                                {daftarFaan.length > 0 ? (
                                                    <div className="max-h-[340px] overflow-y-auto">
                                                        <div className="divide-y divide-slate-100">
                                                            {daftarFaan.map((detail, index) => {
                                                                const pakaiJoker = Number(detail.faan_pakai_joker ?? detail.faan ?? 0);
                                                                const tanpaJoker = Number(detail.faan_tanpa_joker ?? detail.faan ?? 0);
                                                                const nilaiBerbedaJoker = modePenilaian === 'pb_orama' && pakaiJoker !== tanpaJoker;
                                                                const detailPakaiJoker = modePenilaian === 'pb_orama'
                                                                    && (typeof detail.memakai_joker === 'boolean'
                                                                        ? detail.memakai_joker
                                                                        : memakaiJokerOrama);

                                                                return (
                                                                    <div key={`${detail.label}-${index}`} className="flex items-start justify-between gap-4 px-4 py-3.5">
                                                                        <div className="flex min-w-0 items-start gap-3">
                                                                            <span className="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-500">
                                                                                {index + 1}
                                                                            </span>
                                                                            <div className="min-w-0">
                                                                                <p className="text-[13px] font-semibold leading-5 text-slate-800">
                                                                                    {detail.nama_faan ?? detail.label}
                                                                                </p>
                                                                                {nilaiBerbedaJoker && (
                                                                                    <div className="mt-1 flex flex-wrap items-center gap-1.5">
                                                                                        <span className={`rounded px-1.5 py-0.5 text-[10px] font-bold ring-1 ${detailPakaiJoker
                                                                                            ? 'bg-amber-50 text-amber-700 ring-amber-200'
                                                                                            : 'bg-slate-100 text-slate-600 ring-slate-200'
                                                                                            }`}>
                                                                                            {detailPakaiJoker ? 'Pakai joker' : 'Tanpa joker'}
                                                                                        </span>
                                                                                        <span className="text-[10px] font-medium text-slate-500">
                                                                                            Pakai joker +{pakaiJoker} · Tanpa joker +{tanpaJoker}
                                                                                        </span>
                                                                                    </div>
                                                                                )}
                                                                                <p className="mt-0.5 text-[11px] leading-5 text-slate-500">
                                                                                    {detail.nama_faan && detail.nama_faan !== detail.label ? detail.label : 'Dihitung dari susunan saat ini'}
                                                                                </p>
                                                                            </div>
                                                                        </div>
                                                                        <div className="shrink-0 text-right">
                                                                            <p className="text-[13px] font-bold tabular-nums text-slate-900">+{detail.faan}</p>
                                                                            <p className="mt-0.5 text-[10px] font-medium text-slate-400">{modePenilaian === 'pb_orama' ? 'poin' : 'faan'}</p>
                                                                        </div>
                                                                    </div>
                                                                );
                                                            })}
                                                        </div>
                                                        <div className="space-y-2 border-t border-slate-200 bg-slate-50 px-4 py-3">
                                                            <div className="flex items-center justify-between gap-3">
                                                                <span className="text-[12px] font-semibold text-slate-700">{modePenilaian === 'pb_orama' ? 'Total poin ORAMA' : 'Total faan'}</span>
                                                                <span className="text-sm font-black tabular-nums text-slate-900">{scan.faan ?? 0}</span>
                                                            </div>
                                                            {tampilkanJokerOrama && (
                                                                <div className="grid grid-cols-2 gap-2">
                                                                    <div className={`rounded-xl px-2.5 py-2 ring-1 ${memakaiJokerOrama
                                                                        ? 'bg-amber-50 text-amber-800 ring-amber-200'
                                                                        : 'bg-white text-slate-600 ring-slate-200'
                                                                        }`}>
                                                                        <p className="text-[9px] font-bold uppercase tracking-wide">Pakai joker</p>
                                                                        <p className="mt-0.5 text-sm font-black tabular-nums">+{totalPakaiJokerOrama}</p>
                                                                    </div>
                                                                    <div className={`rounded-xl px-2.5 py-2 ring-1 ${!memakaiJokerOrama
                                                                        ? 'bg-emerald-50 text-emerald-800 ring-emerald-200'
                                                                        : 'bg-white text-slate-600 ring-slate-200'
                                                                        }`}>
                                                                        <p className="text-[9px] font-bold uppercase tracking-wide">Tanpa joker</p>
                                                                        <p className="mt-0.5 text-sm font-black tabular-nums">+{totalTanpaJokerOrama}</p>
                                                                    </div>
                                                                </div>
                                                            )}
                                                        </div>
                                                    </div>
                                                ) : (
                                                    <div className="px-4 py-10 text-center">
                                                        <div className="mx-auto flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                                            <SlidersIcon className="h-5 w-5" />
                                                        </div>
                                                        <p className="mt-3 text-sm font-semibold text-slate-700">{modePenilaian === 'pb_orama' ? 'Belum ada poin ORAMA terhitung' : 'Belum ada faan terhitung'}</p>
                                                        <p className="mx-auto mt-1 max-w-xs text-[11px] leading-5 text-slate-500">
                                                            Coba lengkapi susunan ubin atau buka tab Pengaturan untuk memilih kondisi yang sesuai.
                                                        </p>
                                                        <button
                                                            type="button"
                                                            onClick={() => setTabFaan('pengaturan')}
                                                            className={`mt-4 inline-flex items-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 ${fokus}`}
                                                        >
                                                            Buka Pengaturan
                                                        </button>
                                                    </div>
                                                )}
                                            </section>
                                        ) : (
                                            <div className="space-y-4">
                                                <section className="rounded-2xl border border-slate-200 bg-white p-4">
                                                    <div className="flex items-start justify-between gap-3">
                                                        <div>
                                                            <h3 className="text-sm font-semibold text-slate-900">Posisi duduk</h3>
                                                            <p className="mt-0.5 text-[11px] leading-relaxed text-slate-500">
                                                                {modePenilaian === 'pb_orama'
                                                                    ? 'Pilih angin duduk; angin meja ditambahkan di bawah untuk kombinasi ORAMA.'
                                                                    : 'Pilih angin duduk untuk perhitungan faan posisi.'}
                                                            </p>
                                                        </div>
                                                        <span className="rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-600">
                                                            {POSISI_DUDUK.find((item) => item.value === seatWind)?.label ?? 'Belum dipilih'}
                                                        </span>
                                                    </div>

                                                    <div className="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
                                                        {POSISI_DUDUK.map((item) => {
                                                            const aktif = seatWind === item.value;

                                                            return (
                                                                <button
                                                                    key={item.value}
                                                                    type="button"
                                                                    onClick={() => ubahOpsi({ seatWind: item.value })}
                                                                    aria-pressed={aktif}
                                                                    className={`rounded-2xl border px-3 py-3 text-center transition ${fokus} ${aktif
                                                                        ? 'border-emerald-600 bg-emerald-600 text-white shadow-sm shadow-emerald-600/10'
                                                                        : 'border-slate-200 bg-slate-50/50 text-slate-700 hover:border-slate-300 hover:bg-white'
                                                                        }`}
                                                                >
                                                                    <span className="block text-lg font-bold leading-none">{item.hanzi}</span>
                                                                    <span className={`mt-2 block text-[10px] font-semibold ${aktif ? 'text-emerald-50' : 'text-slate-500'}`}>
                                                                        {item.label}
                                                                    </span>
                                                                </button>
                                                            );
                                                        })}
                                                    </div>
                                                </section>

                                                <section className="rounded-2xl border border-slate-200 bg-white p-4">
                                                    <h3 className="text-sm font-semibold text-slate-900">
                                                        {modePenilaian === 'pb_orama' ? 'Angin meja' : 'Angin putaran (meja)'}
                                                    </h3>
                                                    <p className="mt-0.5 text-[11px] leading-relaxed text-slate-500">
                                                        {modePenilaian === 'pb_orama'
                                                            ? 'Pilih angin ronde; digabung dengan angin duduk untuk kombinasi ORAMA.'
                                                            : 'Pilih angin ronde meja untuk menghitung Pong angin putaran.'}
                                                    </p>
                                                    <select
                                                        value={roundWind}
                                                        onChange={(event) => ubahOpsi({ roundWind: event.target.value })}
                                                        className="mt-3 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                                    >
                                                        {POSISI_DUDUK.map((item) => (
                                                            <option key={item.value} value={item.value}>{item.label}</option>
                                                        ))}
                                                    </select>
                                                </section>

                                                <section className="rounded-2xl border border-slate-200 bg-white">
                                                    <div className="flex items-start justify-between gap-3 border-b border-slate-100 px-4 py-3.5">
                                                        <div>
                                                            <h3 className="text-sm font-semibold text-slate-900">
                                                                {modePenilaian === 'pb_orama' ? 'Cara Kemenangan · Kondisi Tangan ORAMA' : 'Kondisi tangan'}
                                                            </h3>
                                                            <p className="mt-0.5 text-[11px] leading-relaxed text-slate-500">
                                                                {modePenilaian === 'pb_orama'
                                                                    ? 'Centang kondisi yang benar. Kombinasi ORAMA yang memenuhi dijumlahkan; tekan Hitung Ulang untuk menerapkan.'
                                                                    : 'Aktifkan kondisi yang benar, lalu tekan Hitung Ulang untuk menerapkan.'}
                                                            </p>
                                                        </div>
                                                        <span className="rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-600">
                                                            {jumlahKondisiAktif + (jokerCount > 0 && modePenilaian !== 'pb_orama' ? 1 : 0)}/{daftarKondisi.length + (faanJoker > 0 && modePenilaian !== 'pb_orama' ? 1 : 0)}
                                                        </span>
                                                    </div>

                                                    {faanJoker > 0 && modePenilaian !== 'pb_orama' && (
                                                        <div className="mx-2 mt-2 rounded-xl border border-amber-200 bg-amber-50/60 px-3 py-3 sm:mx-3">
                                                            <div className="flex items-start justify-between gap-3">
                                                                <div>
                                                                    <p className="text-[12px] font-semibold text-amber-900">Jumlah joker (百搭)</p>
                                                                    <p className="mt-0.5 text-[10px] leading-4 text-amber-800/80">
                                                                        Masukkan ubin yang digantikan joker seperti biasa, lalu isi berapa joker yang dipakai. Tiap joker +{faanJoker} faan. Tekan Hitung Ulang untuk menerapkan.
                                                                    </p>
                                                                </div>
                                                                <span className="shrink-0 rounded-md bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold tabular-nums text-amber-700">
                                                                    +{jokerCount * faanJoker}
                                                                </span>
                                                            </div>
                                                            <label className="mt-3 flex items-center gap-2">
                                                                <span className="text-[11px] font-semibold text-amber-900">Joker dipakai</span>
                                                                <select
                                                                    value={jokerCount}
                                                                    onChange={(event) => ubahJoker(event.target.value)}
                                                                    className="rounded-lg border border-amber-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800 shadow-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20"
                                                                >
                                                                    {Array.from({ length: 9 }, (_, jumlah) => (
                                                                        <option key={jumlah} value={jumlah}>{jumlah}</option>
                                                                    ))}
                                                                </select>
                                                            </label>
                                                        </div>
                                                    )}

                                                    <div className="max-h-[340px] overflow-y-auto p-2 sm:p-3">
                                                        {daftarKondisi.length === 0 ? (
                                                            <p className="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center text-[12px] text-slate-500">
                                                                Tidak ada kondisi tangan yang dikonfigurasi pada aturan aktif.
                                                            </p>
                                                        ) : (
                                                            <div className="grid gap-2 sm:grid-cols-2">
                                                                {daftarKondisi.map((item) => {
                                                                    const aktif = Boolean(kondisi[item.key]);
                                                                    const otomatis = item.key === 'noFlowers' && !adaBunga;
                                                                    const pongKurang = item.key === 'threeConcealedPungs' && jumlahPong < 3;
                                                                    const dicentang = item.key === 'noFlowers' ? !adaBunga : aktif;

                                                                    return (
                                                                        <label
                                                                            key={item.key}
                                                                            title={pongKurang ? `Kondisi 3 Pong Tertutup membutuhkan minimal 3 pong pada susunan ubin. Saat ini baru ${jumlahPong} pong.` : undefined}
                                                                            className={`flex items-start gap-3 rounded-xl border px-3 py-3 transition ${pongKurang
                                                                                ? 'cursor-not-allowed border-amber-200 bg-amber-50/60 opacity-60'
                                                                                : `cursor-pointer ${dicentang
                                                                                    ? 'border-emerald-200 bg-emerald-50/50'
                                                                                    : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/70'
                                                                                    }`
                                                                                }`}
                                                                        >
                                                                            <input
                                                                                type="checkbox"
                                                                                checked={dicentang}
                                                                                disabled={item.key === 'noFlowers' || pongKurang}
                                                                                onChange={(event) => ubahOpsi({ kondisi: { [item.key]: event.target.checked } })}
                                                                                className="peer sr-only"
                                                                            />
                                                                            <span className={`mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md border transition peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500/40 ${dicentang
                                                                                ? 'border-emerald-600 bg-emerald-600 text-white'
                                                                                : 'border-slate-300 bg-white text-transparent'
                                                                                }`}
                                                                            >
                                                                                <CheckIcon className="h-3 w-3" />
                                                                            </span>
                                                                            <span className="min-w-0 flex-1">
                                                                                <span className="flex items-start justify-between gap-3">
                                                                                    <span className={`block text-[12px] font-semibold leading-5 ${dicentang ? 'text-slate-900' : 'text-slate-700'}`}>
                                                                                        {item.label}
                                                                                    </span>
                                                                                    <span className={`shrink-0 rounded-md px-1.5 py-0.5 text-[10px] font-bold tabular-nums ${dicentang
                                                                                        ? 'bg-emerald-100 text-emerald-700'
                                                                                        : 'bg-slate-100 text-slate-500'
                                                                                        }`}
                                                                                    >
                                                                                        +{item.faan ?? faanValues[item.key] ?? 0}
                                                                                    </span>
                                                                                </span>
                                                                                <span className="mt-1 block text-[10px] leading-4 text-slate-500">
                                                                            {otomatis ? 'Diisi otomatis karena tidak ada Bunga/Musim.' : item.hint}
                                                                        </span>
                                                                                {pongKurang && (
                                                                                    <span className="mt-1 block text-[10px] font-semibold leading-4 text-amber-700">
                                                                                        Tidak bisa dipilih: butuh minimal 3 pong di susunan ubin. Saat ini baru {jumlahPong} pong.
                                                                                    </span>
                                                                                )}
                                                                            </span>
                                                                        </label>
                                                                    );
                                                                })}
                                                            </div>
                                                        )}
                                                    </div>
                                                </section>
                                            </div>
                                        )}
                                    </div>
                                ) : (
                                    <div className="space-y-4">
                                        <div className="relative overflow-hidden rounded-2xl border border-emerald-400/20 bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-700 p-4 text-white shadow-[0_16px_36px_-20px_rgba(5,150,105,0.75)]">
                                            <div className="pointer-events-none absolute -right-8 -top-8 h-32 w-32 rounded-full bg-white/10 blur-sm" />
                                            <div className="relative flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                                                <div>
                                                    <p className="text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-50/85">Total Faan</p>
                                                    <div className="mt-2 flex items-end gap-2">
                                                        <span className="text-4xl font-black leading-none tracking-tight text-white">{scan.faan ?? 0}</span>
                                                        <span className="mb-1 text-sm font-semibold text-emerald-50/90">faan</span>
                                                    </div>
                                                    <p className="mt-2 max-w-xs text-[11px] leading-relaxed text-emerald-50/85">
                                                        Faan ditampilkan sebagai rincian. Kemenangan dan pembayaran mengikuti susunan tangan serta nilai tetap Chicken Hand.
                                                    </p>
                                                </div>
                                                <span className="inline-flex items-center rounded-full bg-white/12 px-3 py-1.5 text-[11px] font-semibold text-white/95 ring-1 ring-inset ring-white/20 backdrop-blur-sm">
                                                    {daftarFaan.length} item faan
                                                </span>
                                            </div>
                                        </div>

                                        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                                            <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3.5">
                                                <div>
                                                    <h3 className="text-sm font-semibold text-slate-900">Item faan terhitung</h3>
                                                    <p className="mt-0.5 text-[11px] text-slate-500">Rincian mengikuti susunan dan nilai faan aturan Chicken Hand yang aktif.</p>
                                                </div>
                                                <span className="rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-600">
                                                    Total {scan.faan ?? 0}
                                                </span>
                                            </div>

                                            {daftarFaan.length > 0 ? (
                                                <div className="max-h-[340px] overflow-y-auto">
                                                    <div className="divide-y divide-slate-100">
                                                        {daftarFaan.map((detail, index) => (
                                                            <div key={`${detail.label}-${index}`} className="flex items-start justify-between gap-4 px-4 py-3.5">
                                                                <div className="flex min-w-0 items-start gap-3">
                                                                    <span className="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-500">
                                                                        {index + 1}
                                                                    </span>
                                                                    <div className="min-w-0">
                                                                        <p className="text-[13px] font-semibold leading-5 text-slate-800">
                                                                            {detail.nama_faan ?? detail.label}
                                                                        </p>
                                                                        <p className="mt-0.5 text-[11px] leading-5 text-slate-500">
                                                                            {detail.nama_faan && detail.nama_faan !== detail.label ? detail.label : 'Dihitung dari susunan saat ini'}
                                                                        </p>
                                                                    </div>
                                                                </div>
                                                                <div className="shrink-0 text-right">
                                                                    <p className="text-[13px] font-bold tabular-nums text-slate-900">+{detail.faan}</p>
                                                                    <p className="mt-0.5 text-[10px] font-medium text-slate-400">faan</p>
                                                                </div>
                                                            </div>
                                                        ))}
                                                    </div>
                                                    <div className="flex items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-4 py-3">
                                                        <span className="text-[12px] font-semibold text-slate-700">Total faan</span>
                                                        <span className="text-sm font-black tabular-nums text-slate-900">{scan.faan ?? 0}</span>
                                                    </div>
                                                </div>
                                            ) : (
                                                <div className="px-4 py-8 text-center">
                                                    <div className="mx-auto flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                                        <SlidersIcon className="h-5 w-5" />
                                                    </div>
                                                    <p className="mt-3 text-sm font-semibold text-slate-700">Belum ada faan terhitung</p>
                                                    <p className="mx-auto mt-1 max-w-xs text-[11px] leading-5 text-slate-500">
                                                        Nilai faan aturan Chicken Hand saat ini 0. Kemenangan tetap sah selama susunan membentuk tangan menang.
                                                    </p>
                                                </div>
                                            )}
                                        </section>
                                    </div>
                                )}
                            </SectionCard>
                        </div>

                        <div className="sticky bottom-[76px] z-30 -mx-5 mt-4 border-t border-slate-200/80 bg-white/95 px-5 py-3 shadow-[0_-12px_28px_-24px_rgba(15,23,42,0.7)] backdrop-blur-md">
                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={batalkanScan}
                                    disabled={Boolean(memprosesPesan)}
                                    className={`flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-white text-slate-500 transition hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-60 ${fokus}`}
                                    aria-label="Batalkan scan"
                                    title="Batalkan scan"
                                >
                                    <CloseIcon className="h-4 w-4" />
                                </button>
                                <button
                                    type="button"
                                    onClick={hitungUlang}
                                    disabled={Boolean(memprosesPesan)}
                                    className={`flex h-11 flex-1 items-center justify-center gap-1.5 rounded-2xl border border-emerald-200 bg-white px-3 text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-60 ${fokus}`}
                                >
                                    {memprosesPesan?.includes('Menghitung') || memprosesPesan?.includes('Memilih aturan') ? (
                                        <span className="h-4 w-4 animate-spin rounded-full border-2 border-emerald-200 border-t-emerald-600" />
                                    ) : sudahDihitung ? (
                                        <RefreshIcon className="h-4 w-4" />
                                    ) : (
                                        <CheckIcon className="h-4 w-4" />
                                    )}
                                    {sudahDihitung ? 'Hitung Ulang' : 'Hitung Point'}
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setKonfirmasiTerbuka(true)}
                                    disabled={!scan.is_winning_hand || Boolean(memprosesPesan) || adaPerubahanBelumDihitung}
                                    className={`flex h-11 flex-[1.15] items-center justify-center gap-1.5 rounded-2xl bg-emerald-600 px-3 text-[11px] font-bold text-white shadow-lg shadow-emerald-500/25 transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none ${fokus}`}
                                >
                                    <StarIcon className="h-4 w-4" />
                                    Konfirmasi Point
                                </button>
                            </div>
                            {adaPerubahanBelumDihitung && (
                                <p className="mb-2 rounded-xl bg-amber-50 px-3 py-2 text-center text-[10px] font-semibold text-amber-800">
                                    Ada perubahan aturan, joker, atau opsi yang belum dihitung. Tekan Hitung Ulang untuk menerapkan.
                                </p>
                            )}
                            {!scan.is_winning_hand && (
                                <p className="mt-2 text-center text-[10px] font-semibold text-rose-500">
                                    Lengkapi susunan sampai menjadi winning hand sebelum mengklaim point.
                                </p>
                            )}
                        </div>
                    </>
                )}
            </div>

            {pertanyaanUbinTerbuka && (
                <ModalShell label="Pertanyaan ubin terakhir">
                    <div className="flex items-start gap-3">
                        <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-fuchsia-50 text-fuchsia-600">
                            <ScanIcon />
                        </span>
                        <div>
                            <h2 className="text-sm font-bold leading-snug text-slate-900">
                                Ubin terakhir yang bikin menang?
                            </h2>
                            <p className="mt-1 text-[11px] leading-relaxed text-slate-500">
                                Pilih ubin yang terakhir masuk. Fan tunggu (Edge, Closed, atau Single Wait) dihitung dari ubin ini.
                            </p>
                        </div>
                    </div>

                    <div className="mt-4 rounded-2xl border border-fuchsia-100 bg-fuchsia-50/50 p-3">
                        <div className="grid grid-cols-6 gap-2">
                            {tiles.filter((code) => code?.[0] !== 'f').map((code, index) => (
                                <KartuMahjong
                                    key={`${code}-ubin-${index}`}
                                    code={code}
                                    label={labelKartu[code] ?? code}
                                    onClick={() => setWinningTile(code)}
                                    aktif={winningTile === code}
                                    ringkas
                                />
                            ))}
                        </div>
                        {!winningTile && (
                            <p className="mt-2 text-[10px] font-semibold text-rose-500">
                                Ketuk satu ubin untuk melanjutkan, atau tekan Nanti.
                            </p>
                        )}
                    </div>

                    <div className="mt-5 flex gap-2">
                        <button
                            type="button"
                            onClick={lewatiPertanyaan}
                            className={`flex-1 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 ${fokus}`}
                        >
                            Nanti
                        </button>
                        <button
                            type="button"
                            onClick={lanjutDariPertanyaanUbin}
                            disabled={!winningTile}
                            className={`flex-[1.2] rounded-2xl bg-emerald-600 px-4 py-3 text-[11px] font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300 ${fokus}`}
                        >
                            Lanjut
                        </button>
                    </div>
                </ModalShell>
            )}

            {pertanyaanTerbuka && (
                <ModalShell label="Pertanyaan kondisi tangan">
                    <div className="flex items-start gap-3">
                        <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-fuchsia-50 text-fuchsia-600">
                            <ScanIcon />
                        </span>
                        <div>
                            <h2 className="text-sm font-bold leading-snug text-slate-900">
                                Ada Pong/Chi/Kong yang sudah dibuka di meja?
                            </h2>
                            <p className="mt-1 text-[11px] leading-relaxed text-slate-500">{bantuanBukaan}</p>
                        </div>
                    </div>

                    <div className="mt-5 grid grid-cols-2 gap-2.5">
                        <button
                            type="button"
                            onClick={() => pilihJenisBukaan('concealed')}
                            aria-pressed={jenisBukaan === 'concealed'}
                            className={`rounded-2xl border px-3 py-3 text-left transition active:scale-[0.98] ${fokus} ${jenisBukaan === 'concealed'
                                ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-200'
                                : 'border-slate-200 bg-white hover:border-emerald-200'
                                }`}
                        >
                            <span className="block text-xs font-bold text-slate-700">Concealed</span>
                            <span className="mt-1 block text-[10px] font-medium text-slate-500">Semua masih di tangan</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => pilihJenisBukaan('exposed')}
                            aria-pressed={jenisBukaan === 'exposed'}
                            className={`rounded-2xl border px-3 py-3 text-left transition active:scale-[0.98] ${fokus} ${jenisBukaan === 'exposed'
                                ? 'border-fuchsia-500 bg-fuchsia-50 ring-2 ring-fuchsia-200'
                                : 'border-slate-200 bg-white hover:border-fuchsia-200'
                                }`}
                        >
                            <span className="block text-xs font-bold text-slate-700">Exposed</span>
                            <span className="mt-1 block text-[10px] font-medium text-slate-500">Ada yang sudah dibuka</span>
                        </button>
                    </div>

                    {jenisBukaan === 'exposed' && (
                        <div className="mt-4 rounded-2xl border border-fuchsia-100 bg-fuchsia-50/50 p-3">
                            <p className="text-[10px] font-black uppercase tracking-wide text-fuchsia-700">
                                Ubin terakhir yang bikin menang
                            </p>
                            <p className="mt-1 text-[10px] text-slate-500">
                                {winningTile ? 'Sudah kami tebak. Ketuk untuk ganti.' : 'Opsional. Ketuk ubin yang bikin menang bila ingin menandainya.'}
                            </p>
                            <div className="mt-3 grid grid-cols-6 gap-2">
                                {tiles.filter((code) => code?.[0] !== 'f').map((code, index) => (
                                    <KartuMahjong
                                        key={`${code}-menang-${index}`}
                                        code={code}
                                        label={labelKartu[code] ?? code}
                                        onClick={() => setWinningTile(code)}
                                        aktif={winningTile === code}
                                        ringkas
                                    />
                                ))}
                            </div>
                        </div>
                    )}

                    <div className="mt-5 flex gap-2">
                        <button
                            type="button"
                            onClick={lewatiPertanyaan}
                            className={`flex-1 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 ${fokus}`}
                        >
                            Nanti
                        </button>
                        <button
                            type="button"
                            onClick={lanjutDariPertanyaan}
                            disabled={!jenisBukaan}
                            className={`flex-[1.2] rounded-2xl bg-emerald-600 px-4 py-3 text-[11px] font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300 ${fokus}`}
                        >
                            Lanjut
                        </button>
                    </div>
                </ModalShell>
            )}

            {konfirmasiTerbuka && (
                <ModalShell label="Konfirmasi hasil scan">
                    <div className="flex items-start gap-3">
                        <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                            <StarIcon />
                        </span>
                        <div className="min-w-0 flex-1">
                            <h2 className="text-sm font-bold text-slate-900">Ajukan klaim point?</h2>
                            {modePenilaian === 'chicken' ? (
                                <p className="mt-1 text-[11px] leading-relaxed text-slate-500">
                                    <span className="font-bold text-slate-800">{namaAturanAktif}</span>{' '}
                                    memakai pembayaran nilai tetap; faan hanya rincian. Total{' '}
                                    <span className="font-bold text-emerald-700">{nilaiDitambahkanPemenang} point</span>{' '}
                                    akan diajukan ke admin untuk disetujui sebelum masuk ke akun{' '}
                                    <span className="font-bold text-slate-800">{namaPemenangKonfirmasi}</span>.
                                </p>
                            ) : modePenilaian === 'pb_orama' ? (
                                <p className="mt-1 text-[11px] leading-relaxed text-slate-500">
                                    <span className="font-bold text-slate-800">{namaAturanAktif}</span>{' '}
                                    menghasilkan{' '}
                                    <span className="font-bold text-emerald-700">{scan.faan ?? 0} poin ORAMA</span>. Match{' '}
                                    <span className="font-bold text-emerald-700">{nilaiDitambahkanPemenang}</span>{' '}
                                    akan diajukan ke admin untuk disetujui sebelum masuk ke akun{' '}
                                    <span className="font-bold text-slate-800">{namaPemenangKonfirmasi}</span>.
                                </p>
                            ) : modePenilaian === 'mcr' ? (
                                <p className="mt-1 text-[11px] leading-relaxed text-slate-500">
                                    <span className="font-bold text-slate-800">{namaAturanAktif}</span>{' '}
                                    menghasilkan{' '}
                                    <span className="font-bold text-emerald-700">{scan.faan ?? 0} fan</span>. Pembayaran MCR
                                    (fan + 8){' '}
                                    <span className="font-bold text-emerald-700">{nilaiDitambahkanPemenang} point</span>{' '}
                                    akan diajukan ke admin untuk disetujui sebelum masuk ke akun{' '}
                                    <span className="font-bold text-slate-800">{namaPemenangKonfirmasi}</span>.
                                </p>
                            ) : (
                                <p className="mt-1 text-[11px] leading-relaxed text-slate-500">
                                    <span className="font-bold text-slate-800">{namaAturanAktif}</span>{' '}
                                    menghasilkan{' '}
                                    <span className="font-bold text-emerald-700">{scan.faan ?? 0} faan</span>. Total pembayaran{' '}
                                    <span className="font-bold text-emerald-700">{nilaiDitambahkanPemenang} point</span>{' '}
                                    akan diajukan ke admin untuk disetujui sebelum masuk ke akun{' '}
                                    <span className="font-bold text-slate-800">{namaPemenangKonfirmasi}</span>.
                                </p>
                            )}
                        </div>
                    </div>

                    {['hk', 'mcr'].includes(modePenilaian) && (
                        pembayaranPratinjau ? (
                            <div className="mt-4 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-3 text-xs leading-relaxed text-slate-600">
                                <p className="text-[10px] font-black uppercase tracking-wide text-emerald-700">
                                    Hitungan pembayaran {modePenilaian === 'mcr' ? 'MCR' : 'HK Klasik'}
                                </p>
                                <p className="mt-1 font-bold text-slate-700">{pembayaranPratinjau.label}</p>
                                {pembayaranPratinjau.jenis === 'makan_buangan' ? (
                                    <div className="mt-1.5 space-y-1">
                                        <p>Pembuang membayar <strong className="text-slate-800">{pembayaranPratinjau.pembuang}</strong></p>
                                        <p>{pembayaranPratinjau.jumlah_lainnya ?? 2} pemain lain masing-masing membayar <strong className="text-slate-800">{pembayaranPratinjau.lainnya}</strong></p>
                                        <p className="font-bold text-emerald-700">
                                            Pemenang menerima +{pembayaranPratinjau.total} point
                                        </p>
                                    </div>
                                ) : (
                                    <div className="mt-1.5 space-y-1">
                                        <p>Tiap lawan membayar <strong className="text-slate-800">{pembayaranPratinjau.per_lawan}</strong></p>
                                        <p>{pembayaranPratinjau.jumlah_lawan ?? 3} lawan × {pembayaranPratinjau.per_lawan}</p>
                                        <p className="font-bold text-emerald-700">
                                            Pemenang menerima +{pembayaranPratinjau.total} point
                                        </p>
                                    </div>
                                )}
                                {pembayaranPoint?.nama && (
                                    <p className="mt-1.5 text-[10px] text-slate-400">Aturan pembayaran: {pembayaranPoint.nama}</p>
                                )}
                            </div>
                        ) : (
                            <div className="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-3 text-xs leading-relaxed text-slate-600">
                                <p className="font-bold text-slate-700">Tidak ada aturan pembayaran terpasang</p>
                                <p className="mt-1">
                                    Pemenang +{scan.points ?? 0} point; tidak ada pemotongan pembayaran.
                                </p>
                            </div>
                        )
                    )}

                    {modePenilaian === 'chicken' && (
                        <RincianPembayaranMeja
                            anggota={daftarMain}
                            pemenang={pemenang}
                            scan={scan}
                            pembayaranPratinjau={pembayaranPratinjau}
                            kapasitasMeja={kapasitasMeja}
                            totalPemenang={nilaiDitambahkanPemenang}
                        />
                    )}

                    {modePenilaian === 'pb_orama' && (
                        <div className="mt-4 rounded-2xl border border-fuchsia-100 bg-fuchsia-50/50 p-3 text-xs leading-relaxed text-slate-600">
                            <p className="text-[10px] font-black uppercase tracking-wide text-fuchsia-700">Ketentuan pembayaran ORAMA</p>
                            {pembayaranPoint?.nama && (
                                <p className="mt-1 font-bold text-slate-700">{pembayaranPoint.nama}</p>
                            )}
                            <div className="mt-1.5 space-y-1">
                                <div className="flex items-center justify-between gap-3 rounded-xl bg-white/70 px-3 py-2">
                                    <span className="font-semibold text-fuchsia-800">
                                        Pemenang ({poinDasarOrma} × {pengaliPemenangOrma})
                                    </span>
                                    <span className="font-black tabular-nums text-fuchsia-700">+{nilaiDitambahkanPemenang} poin</span>
                                </div>
                                {makanBuangan ? (
                                    <>
                                        <div className="flex items-center justify-between gap-3 rounded-xl bg-white/70 px-3 py-2">
                                            <span>Pembuang</span>
                                            <span className="font-bold tabular-nums text-slate-600">0 poin</span>
                                        </div>
                                        <div className="flex items-center justify-between gap-3 rounded-xl bg-white/70 px-3 py-2">
                                            <span>Setiap pemain lain ({poinDasarOrma} × {pengaliOrmaAktif.lainnya})</span>
                                            <span className="font-bold tabular-nums text-emerald-700">+{poinPemainLainOrma} poin</span>
                                        </div>
                                        <p className="text-[10px] text-slate-500">Tidak ada pengurangan poin.</p>
                                    </>
                                ) : (
                                    <p className="text-[10px] text-slate-500">Lawan tidak mendapat atau kehilangan poin.</p>
                                )}
                            </div>
                        </div>
                    )}

                    <div className="mt-4 grid grid-cols-2 gap-2">
                        <StatKecil label={modePenilaian === 'pb_orama' ? 'Poin ORAMA' : modePenilaian === 'mcr' ? 'Fan MCR' : 'Faan'} nilai={scan.faan ?? 0} tone="fuchsia" />
                        <StatKecil
                            label={modePenilaian === 'pb_orama' ? 'Match pemenang' : modePenilaian === 'hk' ? 'Point pemenang' : 'Pembayaran pemenang'}
                            nilai={nilaiDitambahkanPemenang}
                        />
                    </div>

                    <div className="mt-5 flex gap-2">
                        <button
                            type="button"
                            onClick={() => setKonfirmasiTerbuka(false)}
                            disabled={Boolean(memprosesPesan)}
                            className={`flex-1 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60 ${fokus}`}
                        >
                            Periksa Lagi
                        </button>
                        <button
                            type="button"
                            onClick={klaimPoint}
                            disabled={Boolean(memprosesPesan)}
                            className={`flex flex-1 items-center justify-center gap-2 rounded-2xl bg-emerald-600 px-4 py-3 text-[11px] font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-70 ${fokus}`}
                        >
                            {memprosesPesan === 'Mengajukan klaim point...' && (
                                <span className="h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/30 border-t-white" />
                            )}
                            Ya, Ajukan Point
                        </button>
                    </div>
                </ModalShell>
            )}

            {!aturanTerkunci && aturanPoint?.tersedia && daftarAturan?.length > 1 && (
                <PilihAturanModal
                    open={modalAturanTerbuka}
                    onClose={() => setModalAturanTerbuka(false)}
                    title="Pilih aturan main"
                    subtitle="Pilih aturan main aktif, lalu tekan Hitung Ulang untuk menerapkan."
                    options={(daftarAturan ?? []).map((item) => ({
                        value: item.id,
                        label: item.nama,
                        kode: item.kode,
                        sistem: item.sistem_penilaian,
                        keterangan: ringkasanAturan(item),
                    }))}
                    value={aturanIdAktif ?? ''}
                    onSelect={pilihAturan}
                />
            )}

            {modalJokerTerbuka && (
                <ModalShell label="Pilih joker ORAMA">
                    <div className="flex items-start justify-between gap-3">
                        <div>
                            <h2 className="text-sm font-bold text-slate-900">Joker ORAMA</h2>
                            <p className="mt-1 text-[11px] leading-relaxed text-slate-500">
                                Pilih <strong>Tanpa joker tipe tambahan</strong> atau satu jenis ubin yang dianggap joker. Setelah memilih, tekan Hitung Ulang untuk menerapkan.
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={() => setModalJokerTerbuka(false)}
                            className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50 ${fokus}`}
                            aria-label="Tutup pilihan joker"
                        >
                            <CloseIcon className="h-4 w-4" />
                        </button>
                    </div>
                    <div className="mt-4 max-h-[62vh] overflow-y-auto pr-0.5">
                        <PilihanJokerOrama
                            nilai={jokerKind || 'none'}
                            onPilih={pilihJokerKind}
                            disabled={Boolean(memprosesPesan)}
                        />
                    </div>
                </ModalShell>
            )}

            {memprosesPesan && (
                <div
                    className="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm"
                    role="status"
                    aria-live="polite"
                    aria-busy="true"
                >
                    <div className="w-full max-w-[17rem] rounded-3xl bg-white p-5 text-center shadow-2xl">
                        <div className="relative mx-auto flex h-16 w-16 items-center justify-center">
                            <span className="absolute inset-0 animate-spin rounded-full border-4 border-emerald-100 border-t-emerald-600" />
                            <StarIcon className="relative h-6 w-6 animate-pulse text-emerald-600" />
                        </div>
                        <h2 className="mt-4 text-sm font-bold text-slate-900">{memprosesPesan}</h2>
                        <p className="mt-1 text-[11px] leading-relaxed text-slate-500">
                            Mohon tunggu, jangan tutup halaman ini.
                        </p>
                    </div>
                </div>
            )}
        </>
    );
}

HasilPoint.layout = (page) => <UserLayout>{page}</UserLayout>;
