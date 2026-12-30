import { useEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import DaftarHand from './DaftarHand';
import PerayaanMaksimal from './PerayaanMaksimal';
import PilihanJokerOrama, { labelJokerOrama } from './PilihanJokerOrama';

const fokus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40 focus-visible:ring-offset-2';

const ARAH_KURSI = ['Utara', 'Barat', 'Timur', 'Selatan'];

const KONDISI_AWAL = {
    threeConcealedPungs: false,
    singleWait: false,
    fullyExposed: false,
    lastTile: false,
    robbingKong: false,
    kongReplacement: false,
    doubleKong: false,
    bonusReplacement: false,
    heavenly: false,
    earthly: false,
    blessing: false,
};

const KUNCI_KONDISI_SERVER = {
    threeConcealedPungs: 'three_concealed_pungs',
    singleWait: 'single_wait',
    fullyExposed: 'fully_exposed',
    lastTile: 'last_tile',
    robbingKong: 'robbing_kong',
    kongReplacement: 'kong_replacement',
    doubleKong: 'double_kong',
    bonusReplacement: 'bonus_replacement',
    heavenly: 'heavenly',
    earthly: 'earthly',
    blessing: 'blessing',
};

const kondisiDiizinkan = (key, kondisi, { dealer = false } = {}) => {
    const selfDraw = Boolean(kondisi.selfDraw);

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

const KONDISI_DIKECUALIKAN = new Set(['selfDraw', 'concealed', 'noFlowers']);

const hitungJumlahPong = (jumlahKartu) => Object.entries(jumlahKartu).filter(([code, jumlah]) => (
    code !== 'j'
    && code?.[0] !== 'f'
    && jumlah >= 3
)).length;

const normalisasiKondisi = (kondisi) => {
    const hasil = { ...kondisi };

    if (hasil.doubleKong) {
        hasil.kongReplacement = false;
    }

    if (hasil.heavenly || hasil.earthly || hasil.blessing) {
        hasil.kongReplacement = false;
        hasil.doubleKong = false;
        hasil.bonusReplacement = false;
        hasil.earthly = hasil.earthly && ! hasil.blessing;
        hasil.heavenly = hasil.heavenly && ! hasil.earthly && ! hasil.blessing;
    }

    return hasil;
};

const sumberDariKondisi = (kondisi, sumberSekarang) => {
    if (kondisi.blessing) {
        return 'makan_buangan';
    }

    if (kondisi.kongReplacement || kondisi.doubleKong || kondisi.bonusReplacement || kondisi.heavenly || kondisi.earthly) {
        return 'tarik_sendiri';
    }

    return sumberSekarang;
};

const kondisiDariServer = (kondisiServer) => {
    if (! kondisiServer || typeof kondisiServer !== 'object') {
        return { ...KONDISI_AWAL };
    }

    return normalisasiKondisi(Object.fromEntries(
        Object.entries(KUNCI_KONDISI_SERVER).map(([kunciLokal, kunciServer]) => [
            kunciLokal,
            Boolean(kondisiServer[kunciServer]),
        ]),
    ));
};

export const LABEL_KARTU = {
    w1: '1 Wan', w2: '2 Wan', w3: '3 Wan', w4: '4 Wan', w5: '5 Wan', w6: '6 Wan', w7: '7 Wan', w8: '8 Wan', w9: '9 Wan',
    t1: '1 Tong', t2: '2 Tong', t3: '3 Tong', t4: '4 Tong', t5: '5 Tong', t6: '6 Tong', t7: '7 Tong', t8: '8 Tong', t9: '9 Tong',
    b1: '1 Bambu', b2: '2 Bambu', b3: '3 Bambu', b4: '4 Bambu', b5: '5 Bambu', b6: '6 Bambu', b7: '7 Bambu', b8: '8 Bambu', b9: '9 Bambu',
    z1: 'Angin Timur', z2: 'Angin Selatan', z3: 'Angin Barat', z4: 'Angin Utara',
    z5: 'Naga Merah', z6: 'Naga Hijau', z7: 'Naga Putih',
    f1: 'Musim Semi', f2: 'Musim Panas', f3: 'Musim Gugur', f4: 'Musim Dingin',
    f5: 'Bunga Plum', f6: 'Bunga Anggrek', f7: 'Bunga Krisan', f8: 'Bunga Bambu',
    j: 'Joker',
};

const DAFTAR_KARTU = [
    ...['w', 't', 'b'].flatMap((suit) => Array.from({ length: 9 }, (_, index) => `${suit}${index + 1}`)),
    ...Array.from({ length: 7 }, (_, index) => `z${index + 1}`),
    ...Array.from({ length: 8 }, (_, index) => `f${index + 1}`),
    'j',
].map((code) => ({ code, label: LABEL_KARTU[code] ?? code }));

const GRUP_KARTU = [
    { key: 'w', nama: 'Wan', aksen: 'bg-rose-500', glif: 'text-rose-700' },
    { key: 't', nama: 'Tong', aksen: 'bg-sky-500', glif: 'text-sky-700' },
    { key: 'b', nama: 'Bambu', aksen: 'bg-emerald-600', glif: 'text-emerald-700' },
    { key: 'z', nama: 'Honor', aksen: 'bg-violet-600', glif: 'text-violet-700' },
    { key: 'f', nama: 'Bunga', aksen: 'bg-fuchsia-600', glif: 'text-fuchsia-700' },
    { key: 'j', nama: 'Joker', aksen: 'bg-amber-500', glif: 'text-amber-700' },
];

const KATEGORI_KARTU = [
    { key: 'angka', nama: 'Angka', keterangan: 'Wan, Tong, dan Bambu', aksen: 'from-rose-500 via-sky-500 to-emerald-500', cocok: (code) => ['w', 't', 'b'].includes(code?.[0]) },
    { key: 'honor', nama: 'Angin & Naga', keterangan: 'Ubin honor', aksen: 'from-violet-500 to-indigo-500', cocok: (code) => code?.[0] === 'z' },
    { key: 'bunga', nama: 'Bunga', keterangan: 'Bunga dan musim', aksen: 'from-fuchsia-500 to-pink-500', cocok: (code) => code?.[0] === 'f' },
    { key: 'joker', nama: 'Joker', keterangan: 'Ubin pengganti kartu', aksen: 'from-amber-400 to-yellow-500', cocok: (code) => code === 'j' },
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
    Array.from({ length: jumlah }, (_, index) => [`${awalan}${index + 1}`, String.fromCodePoint(awal + index)]),
);

// Blok Mahjong Tiles (U+1F000): angin, naga, character, bamboo, circle, bunga, musim.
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
    j: String.fromCodePoint(0x1F02A),
};

export const WARNA_TIPE = {
    chow: 'bg-sky-50 text-sky-700 ring-sky-200',
    pung: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    kong: 'bg-amber-50 text-amber-700 ring-amber-200',
    pair: 'bg-violet-50 text-violet-700 ring-violet-200',
    special: 'bg-fuchsia-50 text-fuchsia-700 ring-fuchsia-200',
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

    return code === 'z5' ? `${glif}\uFE0E` : glif;
}

export function ambilXsrfToken() {
    const cookie = document.cookie
        .split('; ')
        .find((baris) => baris.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.split('=').slice(1).join('=')) : '';
}

async function bacaJson(response) {
    try {
        return await response.json();
    } catch {
        return {};
    }
}

function pesanKesalahan(data, cadangan) {
    if (data?.message) {
        return data.message;
    }

    const galat = data?.errors ? Object.values(data.errors).flat() : [];

    return galat[0] || cadangan;
}

function CloseIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
        </svg>
    );
}

function TrophyIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0" />
        </svg>
    );
}

function PhotoIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M18 3.75h.008M21 3.75a2.25 2.25 0 0 1 2.25 2.25v12A2.25 2.25 0 0 1 21 20.25H3A2.25 2.25 0 0 1 .75 18V6A2.25 2.25 0 0 1 3 3.75h18Z" />
        </svg>
    );
}

function CameraIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
            <path strokeLinecap="round" strokeLinejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
        </svg>
    );
}

function TrashIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
        </svg>
    );
}

function CheckIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={2.5} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m5 12.75 4.5 4.5L19 7.5" />
        </svg>
    );
}

export function KartuMahjong({ code, label, onClick, ringkas = false, terpilih = false, jumlahTerpilih = 0 }) {
    const gaya = infoKartu(code);
    const Elemen = onClick ? 'button' : 'span';

    return (
        <Elemen
            type={onClick ? 'button' : undefined}
            onClick={onClick}
            title={label}
            aria-label={onClick ? `Tambah ${label}` : undefined}
            className={`group relative flex select-none flex-col items-center justify-center overflow-hidden rounded-[7px] border border-[#d8cfb6] bg-gradient-to-b from-[#fffef8] via-[#f7f1de] to-[#e4d9bd] shadow-[inset_0_1px_0_rgba(255,255,255,0.95),0_3px_0_#bfb395,0_6px_12px_-6px_rgba(15,23,42,0.55)] transition duration-150 ${ringkas ? 'h-12 w-9 px-0.5 py-1' : 'aspect-[2/3] w-full px-1 py-1.5'} ${onClick
                ? `cursor-pointer hover:-translate-y-0.5 hover:shadow-[inset_0_1px_0_rgba(255,255,255,0.95),0_4px_0_#bfb395,0_10px_16px_-6px_rgba(15,23,42,0.6)] active:translate-y-0 ${fokus}`
                : ''
                } ${terpilih ? 'ring-2 ring-emerald-500 ring-offset-1' : ''}`}
        >
            <span className={`pointer-events-none absolute inset-x-1 top-1 h-1 rounded-full ${gaya.aksen} opacity-80`} />
            <span className="pointer-events-none absolute inset-[3px] rounded-[4px] border border-white/70 ring-1 ring-[#d8cfb6]/70" />
            <span className={`pointer-events-none relative mt-1.5 font-sans leading-none ${gaya.glif} ${ringkas ? 'text-xl' : 'text-[26px]'} ${['w', 't', 'b'].includes(code?.[0]) ? 'font-black tracking-tight' : ''}`}>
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

export default function ModalSiapaMenang({ open, onClose, meja, kursi = [], roundWind = 'z1', onSelesai, riwayatHand = [], kondisiTangan = [] }) {
    const [langkah, setLangkah] = useState('pemenang');
    const [kursiDipilih, setKursiDipilih] = useState(null);
    const [sumberKemenangan, setSumberKemenangan] = useState('tarik_sendiri');
    const [kursiPembuang, setKursiPembuang] = useState(null);
    const [kondisi, setKondisi] = useState(() => ({ ...KONDISI_AWAL }));
    const [tiles, setTiles] = useState([]);
    const [modeInput, setModeInput] = useState('manual');
    const [kategoriAktif, setKategoriAktif] = useState('angka');
    const [cariKartu, setCariKartu] = useState('');
    const [previewFoto, setPreviewFoto] = useState(null);
    const [memprosesFoto, setMemprosesFoto] = useState(false);
    const [pesanFoto, setPesanFoto] = useState('');
    const [galat, setGalat] = useState('');
    const [memprosesHitung, setMemprosesHitung] = useState(false);
    const [memprosesSimpan, setMemprosesSimpan] = useState(false);
    const [bantuanBukaan, setBantuanBukaan] = useState('');
    const [jenisBukaan, setJenisBukaan] = useState(null);
    const [jokerKind, setJokerKind] = useState('none');
    const [jokerTerbuka, setJokerTerbuka] = useState(false);
    const [hasil, setHasil] = useState(null);
    const [kameraAktif, setKameraAktif] = useState(false);
    const [kameraMemuat, setKameraMemuat] = useState(false);
    const [kameraGalat, setKameraGalat] = useState('');
    const fileInputRef = useRef(null);
    const previewRef = useRef(null);
    const videoRef = useRef(null);
    const streamRef = useRef(null);
    const kameraAktifRef = useRef(false);
    const onCloseRef = useRef(onClose);

    useEffect(() => {
        onCloseRef.current = onClose;
    });

    useEffect(() => {
        kameraAktifRef.current = kameraAktif;
    }, [kameraAktif]);

    const pemainDuduk = useMemo(() => (Array.isArray(kursi) ? kursi : [])
        .map((item, indeks) => (item ? { ...item, kursi: indeks } : null))
        .filter(Boolean), [kursi]);

    const kategoriTersaring = useMemo(() => {
        const kunci = cariKartu.trim().toLowerCase();

        return KATEGORI_KARTU
            .map((kategori) => ({
                ...kategori,
                items: DAFTAR_KARTU.filter((item) => kategori.cocok(item.code) && (
                    !kunci
                    || item.label.toLowerCase().includes(kunci)
                    || item.code.toLowerCase().includes(kunci)
                )),
            }))
            .filter((kategori) => kategori.items.length > 0);
    }, [cariKartu]);

    const kategoriAktifAman = kategoriTersaring.some((kategori) => kategori.key === kategoriAktif)
        ? kategoriAktif
        : kategoriTersaring[0]?.key ?? 'angka';

    const jumlahKartu = useMemo(() => tiles.reduce((hasilJumlah, code) => {
        hasilJumlah[code] = (hasilJumlah[code] ?? 0) + 1;

        return hasilJumlah;
    }, {}), [tiles]);

    const jumlahPong = useMemo(() => hitungJumlahPong(jumlahKartu), [jumlahKartu]);

    const daftarKondisi = useMemo(() => (Array.isArray(kondisiTangan) ? kondisiTangan : [])
        .filter((item) => item && ! KONDISI_DIKECUALIKAN.has(item.key)), [kondisiTangan]);

    useEffect(() => {
        if (!open) {
            setKameraAktif(false);
            return undefined;
        }

        setLangkah('pemenang');
        setKursiDipilih(null);
        setSumberKemenangan('tarik_sendiri');
        setKursiPembuang(null);
        setKondisi({ ...KONDISI_AWAL });
        setTiles([]);
        setModeInput('manual');
        setKategoriAktif('angka');
        setCariKartu('');
        setPesanFoto('');
        setGalat('');
        setMemprosesFoto(false);
        setKameraAktif(false);
        setKameraMemuat(false);
        setKameraGalat('');
        setMemprosesHitung(false);
        setMemprosesSimpan(false);
        setBantuanBukaan('');
        setJenisBukaan(null);
        setJokerKind('none');
        setJokerTerbuka(false);
        setHasil(null);
        if (previewRef.current) {
            URL.revokeObjectURL(previewRef.current);
            previewRef.current = null;
        }
        setPreviewFoto(null);
        if (fileInputRef.current) {
            fileInputRef.current.value = '';
        }

        const saatTombol = (event) => {
            if (event.key === 'Escape') {
                if (kameraAktifRef.current) {
                    setKameraAktif(false);
                    return;
                }

                onCloseRef.current?.();
            }
        };

        document.addEventListener('keydown', saatTombol);
        const overflowSebelumnya = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        return () => {
            document.removeEventListener('keydown', saatTombol);
            document.body.style.overflow = overflowSebelumnya;
        };
    }, [open]);

    useEffect(() => {
        if (!kameraAktif) {
            return undefined;
        }

        let dibatalkan = false;
        setKameraGalat('');
        setKameraMemuat(true);

        const hentikanStream = () => {
            if (streamRef.current) {
                streamRef.current.getTracks().forEach((track) => track.stop());
                streamRef.current = null;
            }

            if (videoRef.current) {
                videoRef.current.srcObject = null;
            }
        };

        const mulai = async () => {
            if (typeof navigator === 'undefined' || ! navigator.mediaDevices?.getUserMedia) {
                setKameraMemuat(false);
                setKameraGalat('Kamera tidak didukung browser ini. Gunakan tombol Pilih Galeri.');
                return;
            }

            try {
                const stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' } },
                    audio: false,
                });

                if (dibatalkan) {
                    stream.getTracks().forEach((track) => track.stop());
                    return;
                }

                streamRef.current = stream;

                if (videoRef.current) {
                    videoRef.current.srcObject = stream;
                    await videoRef.current.play().catch(() => {});
                }

                if (! dibatalkan) {
                    setKameraMemuat(false);
                }
            } catch {
                if (! dibatalkan) {
                    setKameraMemuat(false);
                    setKameraGalat('Kamera tidak bisa diakses. Izinkan akses kamera atau gunakan tombol Pilih Galeri.');
                }
            }
        };

        mulai();

        return () => {
            dibatalkan = true;
            hentikanStream();
        };
    }, [kameraAktif]);

    useEffect(() => () => {
        if (previewRef.current) {
            URL.revokeObjectURL(previewRef.current);
        }

        if (streamRef.current) {
            streamRef.current.getTracks().forEach((track) => track.stop());
            streamRef.current = null;
        }
    }, []);

    useEffect(() => {
        if (!open || jumlahPong >= 3) {
            return;
        }

        setKondisi((sebelumnya) => (
            sebelumnya.threeConcealedPungs
                ? { ...sebelumnya, threeConcealedPungs: false }
                : sebelumnya
        ));
    }, [open, jumlahPong]);

    if (!open || typeof document === 'undefined') {
        return null;
    }

    const modeOrma = meja?.mode_aturan === 'pb_orama';
    const pemainTerpilih = pemainDuduk.find((item) => item.kursi === kursiDipilih) ?? null;
    const pembuangTerpilih = pemainDuduk.find((item) => item.kursi === kursiPembuang) ?? null;
    const kandidatPembuang = pemainDuduk.filter((item) => item.kursi !== kursiDipilih);
    const idPembuangTerpilih = pembuangTerpilih?.pengguna_id != null
        && String(pembuangTerpilih.pengguna_id).trim() !== ''
        ? String(pembuangTerpilih.pengguna_id)
        : null;
    const payloadSumberKemenangan = () => ({
        self_draw: sumberKemenangan === 'tarik_sendiri',
        ...(sumberKemenangan === 'makan_buangan' && idPembuangTerpilih
            ? { id_pembuang: idPembuangTerpilih }
            : {}),
        ...(sumberKemenangan === 'makan_buangan' && pembuangTerpilih && !idPembuangTerpilih
            ? { pembuang_tamu: true }
            : {}),
        ...(sumberKemenangan === 'makan_buangan' && kursiPembuang !== null
            ? { kursi_pembuang: kursiPembuang }
            : {}),
    });

    const payloadJokerOrama = () => (
        modeOrma ? { joker_kind: jokerKind || 'none' } : {}
    );

    const payloadKondisiKhusus = () => ({
        three_concealed_pungs: Boolean(kondisi.threeConcealedPungs),
        single_wait: Boolean(kondisi.singleWait),
        fully_exposed: Boolean(kondisi.fullyExposed),
        last_tile: Boolean(kondisi.lastTile),
        robbing_kong: Boolean(kondisi.robbingKong),
        kong_replacement: Boolean(kondisi.kongReplacement),
        double_kong: Boolean(kondisi.doubleKong),
        bonus_replacement: Boolean(kondisi.bonusReplacement),
        heavenly: Boolean(kondisi.heavenly),
        earthly: Boolean(kondisi.earthly),
        blessing: Boolean(kondisi.blessing),
    });

    const toggleKondisi = (key) => {
        if (key === 'threeConcealedPungs' && jumlahPong < 3) {
            setGalat(`Kondisi 3 Pong Tertutup membutuhkan minimal 3 pong pada susunan ubin. Saat ini baru ${jumlahPong} pong.`);

            return;
        }

        const kondisiBaru = normalisasiKondisi({ ...kondisi, [key]: ! kondisi[key] });
        const sumberBaru = sumberDariKondisi(kondisiBaru, sumberKemenangan);

        setKondisi(kondisiBaru);

        if (sumberBaru !== sumberKemenangan) {
            setSumberKemenangan(sumberBaru);

            if (sumberBaru === 'tarik_sendiri') {
                setKursiPembuang(null);
            }
        }

        setGalat('');
    };

    const pilihPemenang = (item) => {
        setKursiDipilih(item.kursi);
        setSumberKemenangan('tarik_sendiri');
        setKursiPembuang(null);
        setKondisi({ ...KONDISI_AWAL });
        setJokerKind('none');
        setJokerTerbuka(false);
        setLangkah('sumber');
        setGalat('');
    };

    const pilihSumber = (sumber) => {
        setSumberKemenangan(sumber);

        setKondisi((sebelumnya) => {
            const baru = { ...sebelumnya };

            if (sumber === 'tarik_sendiri') {
                baru.blessing = false;
            } else {
                baru.heavenly = false;
                baru.earthly = false;
                baru.kongReplacement = false;
                baru.doubleKong = false;
                baru.bonusReplacement = false;
            }

            return normalisasiKondisi(baru);
        });

        if (sumber === 'tarik_sendiri') {
            setKursiPembuang(null);
        }

        setGalat('');
    };

    const validasiSumberKemenangan = () => {
        if (sumberKemenangan === 'makan_buangan') {
            if (kursiPembuang === null) {
                setGalat('Pilih pemain yang membuang ubin terlebih dahulu.');

                return false;
            }

            if (! idPembuangTerpilih && !modeOrma) {
                setGalat('Pemain tamu belum memiliki akun. Pilih member terdaftar sebagai pembuang.');

                return false;
            }
        }

        setGalat('');

        return true;
    };

    const lanjutKeUbin = () => {
        if (! validasiSumberKemenangan()) {
            return;
        }

        setLangkah(modeOrma ? 'joker' : 'ubin');
    };

    const tambahKartu = (code) => {
        setTiles((sebelumnya) => [...sebelumnya, code]);
        setGalat('');
    };

    const hapusKartu = (indeks) => {
        setTiles((sebelumnya) => sebelumnya.filter((_, posisi) => posisi !== indeks));
    };

    const hapusSemuaUbin = () => {
        setTiles([]);
        setGalat('');
    };

    const deteksiFoto = async (berkas) => {
        if (!berkas) {
            return;
        }

        if (previewRef.current) {
            URL.revokeObjectURL(previewRef.current);
        }
        const url = URL.createObjectURL(berkas);
        previewRef.current = url;
        setPreviewFoto(url);
        setMemprosesFoto(true);
        setPesanFoto('');
        setGalat('');

        const formData = new FormData();
        formData.append('foto', berkas);

        try {
            const response = await fetch(`/meja/${meja.id}/siapa-menang/foto`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': ambilXsrfToken(),
                },
                body: formData,
            });
            const data = await bacaJson(response);

            if (!response.ok) {
                setPesanFoto(pesanKesalahan(data, 'Gagal mendeteksi ubin dari foto.'));
                return;
            }

            const terdeteksi = Array.isArray(data.tiles) ? data.tiles : [];

            if (terdeteksi.length > 0) {
                setTiles(terdeteksi);
                setPesanFoto(data.pesan || `${terdeteksi.length} ubin terbaca. Periksa dan sesuaikan bila perlu.`);
            } else {
                setPesanFoto(data.pesan || 'Tidak ada ubin yang terbaca. Anda dapat menyusun ubin secara manual.');
            }
        } catch {
            setPesanFoto('Gagal menghubungi server. Periksa koneksi lalu coba lagi.');
        } finally {
            setMemprosesFoto(false);
        }
    };

    const jepretFoto = () => {
        const video = videoRef.current;

        if (! video || ! video.videoWidth || ! video.videoHeight) {
            return;
        }

        const kanvas = document.createElement('canvas');
        kanvas.width = video.videoWidth;
        kanvas.height = video.videoHeight;

        const konteks = kanvas.getContext('2d');

        if (! konteks) {
            return;
        }

        konteks.drawImage(video, 0, 0, kanvas.width, kanvas.height);

        kanvas.toBlob((blob) => {
            if (! blob) {
                setKameraGalat('Gagal mengambil foto. Coba lagi atau gunakan tombol Pilih Galeri.');
                return;
            }

            const berkas = new File([blob], `ubin-${Date.now()}.jpg`, { type: 'image/jpeg' });

            setKameraAktif(false);
            deteksiFoto(berkas);
        }, 'image/jpeg', 0.92);
    };

    const hitungFinal = async (concealed, { tetapDiHasil = false } = {}) => {
        const response = await fetch(`/meja/${meja.id}/siapa-menang/hitung`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': ambilXsrfToken(),
            },
            body: JSON.stringify({
                kursi: kursiDipilih,
                round_wind: roundWind,
                tiles,
                concealed,
                ...payloadSumberKemenangan(),
                ...payloadKondisiKhusus(),
                ...payloadJokerOrama(),
            }),
        });
        const data = await bacaJson(response);

        if (!response.ok) {
            throw new Error(pesanKesalahan(data, modeOrma ? 'Gagal menghitung poin.' : 'Gagal menghitung faan.'));
        }

        if (!data.is_winning_hand) {
            setGalat(data.message || 'Susunan belum membentuk winning hand.');

            if (! tetapDiHasil) {
                setLangkah('ubin');
            }

            return;
        }

        const sumber = data.sumber_kemenangan === 'makan_buangan' ? 'makan_buangan' : 'tarik_sendiri';

        setJenisBukaan(data.concealed ? 'concealed' : 'exposed');
        setSumberKemenangan(sumber);

        if (data.kondisi_khusus) {
            setKondisi(kondisiDariServer(data.kondisi_khusus));
        }

        if (modeOrma && typeof data.joker_kind === 'string') {
            setJokerKind(data.joker_kind || 'none');
        }

        if (sumber === 'makan_buangan' && data.id_pembuang != null) {
            const pembuang = pemainDuduk.find((item) => item.pengguna_id != null
                && String(item.pengguna_id) === String(data.id_pembuang));

            setKursiPembuang(pembuang?.kursi ?? null);
        } else if (sumber === 'makan_buangan' && data.pembuang_tamu) {
            // Pembuang tamu tidak punya id pengguna; pertahankan kursi yang dipilih.
            setKursiPembuang((sebelumnya) => sebelumnya);
        } else {
            setKursiPembuang(null);
        }

        setHasil(data);
        setLangkah('hasil');
    };

    const lanjutKePerhitungan = async () => {
        if (kursiDipilih === null || tiles.length === 0) {
            return;
        }

        if (! validasiSumberKemenangan()) {
            return;
        }

        setMemprosesHitung(true);
        setGalat('');
        setPesanFoto('');

        try {
            const response = await fetch(`/meja/${meja.id}/siapa-menang/hitung`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': ambilXsrfToken(),
                },
                body: JSON.stringify({
                    kursi: kursiDipilih,
                    round_wind: roundWind,
                    tiles,
                    ...payloadSumberKemenangan(),
                    ...payloadKondisiKhusus(),
                    ...payloadJokerOrama(),
                }),
            });
            const data = await bacaJson(response);

            if (!response.ok) {
                throw new Error(pesanKesalahan(data, 'Gagal memeriksa susunan ubin.'));
            }

            if (data.alasan === 'belum_valid') {
                setGalat(data.bantuan || 'Susunan belum membentuk winning hand.');
                return;
            }

            if (data.perlu_ditanya) {
                setBantuanBukaan(data.bantuan || 'Jawabannya mengubah skor hand ini.');
                setJenisBukaan(null);
                setLangkah('bukaan');
                return;
            }

            await hitungFinal(true);
        } catch (error) {
            setGalat(error?.message || (modeOrma ? 'Gagal menghitung poin. Coba lagi.' : 'Gagal menghitung faan. Coba lagi.'));
        } finally {
            setMemprosesHitung(false);
        }
    };

    const selesaikanBukaan = async () => {
        if (!jenisBukaan) {
            return;
        }

        setMemprosesHitung(true);
        setGalat('');

        try {
            await hitungFinal(jenisBukaan === 'concealed');
        } catch (error) {
            setGalat(error?.message || (modeOrma ? 'Gagal menghitung poin. Coba lagi.' : 'Gagal menghitung faan. Coba lagi.'));
        } finally {
            setMemprosesHitung(false);
        }
    };

    const mulaiLagi = () => {
        setLangkah('ubin');
        setHasil(null);
        setGalat('');
        setJenisBukaan(null);
        setBantuanBukaan('');
    };

    const hitungUlangHasil = async () => {
        if (!hasil || memprosesHitung || memprosesSimpan) {
            return;
        }

        if (! validasiSumberKemenangan()) {
            return;
        }

        const concealed = (jenisBukaan ?? (hasil.concealed ? 'concealed' : 'exposed')) === 'concealed';

        setMemprosesHitung(true);
        setGalat('');

        try {
            await hitungFinal(concealed, { tetapDiHasil: true });
        } catch (error) {
            setGalat(error?.message || (modeOrma ? 'Gagal menghitung ulang poin. Coba lagi.' : 'Gagal menghitung ulang faan. Coba lagi.'));
        } finally {
            setMemprosesHitung(false);
        }
    };

    const selesaikanHand = async () => {
        if (!hasil || memprosesSimpan) {
            return;
        }

        setMemprosesSimpan(true);
        setGalat('');

        try {
            const response = await fetch(`/meja/${meja.id}/siapa-menang/simpan`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': ambilXsrfToken(),
                },
                body: JSON.stringify({
                    kursi: hasil.kursi,
                    round_wind: roundWind,
                    tiles: hasil.tiles,
                    concealed: Boolean(hasil.concealed),
                    self_draw: hasil.sumber_kemenangan !== 'makan_buangan',
                    ...(hasil.sumber_kemenangan === 'makan_buangan' && hasil.id_pembuang
                        ? { id_pembuang: String(hasil.id_pembuang) }
                        : {}),
                    ...(hasil.sumber_kemenangan === 'makan_buangan' && ! hasil.id_pembuang
                        && (hasil.pembuang_tamu || modeOrma)
                        ? { pembuang_tamu: true }
                        : {}),
                    ...(hasil.sumber_kemenangan === 'makan_buangan'
                        && (hasil.kursi_pembuang ?? kursiPembuang) != null
                        ? { kursi_pembuang: hasil.kursi_pembuang ?? kursiPembuang }
                        : {}),
                    ...payloadKondisiKhusus(),
                    ...payloadJokerOrama(),
                }),
            });
            const data = await bacaJson(response);

            if (!response.ok) {
                throw new Error(pesanKesalahan(data, 'Gagal menyimpan hand. Coba lagi.'));
            }

            onSelesai?.(data);
            onClose?.();
        } catch (error) {
            setGalat(error?.message || 'Gagal menyimpan hand. Coba lagi.');
        } finally {
            setMemprosesSimpan(false);
        }
    };

    const satuan = hasil?.mode === 'pb_orama' ? 'poin ORAMA' : hasil?.mode === 'mcr' ? 'fan' : 'faan';
    const daftarFaan = Array.isArray(hasil?.faan_details) ? hasil.faan_details : [];
    const daftarKombinasi = Array.isArray(hasil?.combinations) ? hasil.combinations : [];
    const rincianPembayaran = hasil?.pembayaran_rincian ?? hasil?.pembayaran ?? null;
    const totalPembayaran = typeof rincianPembayaran?.total === 'number'
        ? rincianPembayaran.total
        : (typeof hasil?.pembayaran_total === 'number' ? hasil.pembayaran_total : null);
    const totalPointDitampilkan = totalPembayaran ?? Number(hasil?.points ?? 0);
    const bukaanHasil = hasil?.concealed ? 'concealed' : 'exposed';
    const bukaanTampil = jenisBukaan ?? bukaanHasil;
    const sumberHasil = hasil?.sumber_kemenangan === 'makan_buangan' ? 'makan_buangan' : 'tarik_sendiri';
    const idPembuangHasil = sumberHasil === 'makan_buangan' && hasil?.id_pembuang != null
        ? String(hasil.id_pembuang)
        : null;
    const idPembuangDipilih = sumberKemenangan === 'makan_buangan' ? (idPembuangTerpilih ?? null) : null;
    const kondisiHasil = hasil?.kondisi_khusus ?? null;
    const kondisiBerubah = Boolean(hasil) && Object.entries(KUNCI_KONDISI_SERVER).some(
        ([kunciLokal, kunciServer]) => Boolean(kondisi[kunciLokal]) !== Boolean(kondisiHasil?.[kunciServer]),
    );
    const jokerHasil = modeOrma ? (hasil?.joker_kind ?? 'none') : 'none';
    const detailPunyaMetaJoker = daftarFaan.some((detail) => typeof detail?.memakai_joker === 'boolean');
    const memakaiJokerOrama = hasil?.mode === 'pb_orama' && (
        daftarFaan.some((detail) => detail?.memakai_joker === true)
        || hasil?.memakai_joker === true
        || (!detailPunyaMetaJoker && jokerHasil !== 'none')
    );
    const totalPakaiJokerOrama = Number(
        hasil?.poin_pakai_joker ?? daftarFaan.reduce(
            (total, detail) => total + Number(detail?.faan_pakai_joker ?? detail?.faan ?? 0),
            0,
        ),
    );
    const totalTanpaJokerOrama = Number(
        hasil?.poin_tanpa_joker ?? daftarFaan.reduce(
            (total, detail) => total + Number(detail?.faan_tanpa_joker ?? detail?.faan ?? 0),
            0,
        ),
    );
    const tampilkanJokerOrama = hasil?.mode === 'pb_orama' && daftarFaan.length > 0;
    const konversiOrma = hasil?.konversi ?? (sumberHasil === 'makan_buangan' ? 'HU' : 'ZM');
    const pengaliOrma = modeOrma && Number(hasil?.faan) > 0
        ? Math.round(Number(hasil?.points ?? 0) / Number(hasil?.faan))
        : null;
    const pembagianPratinjau = (() => {
        if (!hasil || !modeOrma) {
            return null;
        }

        const peta = {};
        pemainDuduk.forEach((item) => {
            peta[item.kursi] = 0;
        });

        const kursiMenang = Number(kursiDipilih ?? hasil.kursi ?? -1);
        peta[kursiMenang] = Number(hasil.points ?? 0);

        if (sumberHasil === 'makan_buangan') {
            const poinDasar = Number(hasil.faan ?? 0);
            const idPembuang = hasil.id_pembuang != null ? String(hasil.id_pembuang) : null;
            const kursiPembuangHasil = hasil.kursi_pembuang != null
                ? Number(hasil.kursi_pembuang)
                : kursiPembuang;

            pemainDuduk.forEach((item) => {
                if (item.kursi === kursiMenang) {
                    return;
                }

                if (kursiPembuangHasil != null && item.kursi === kursiPembuangHasil) {
                    return;
                }

                if (idPembuang !== null
                    && item.pengguna_id != null
                    && String(item.pengguna_id) === idPembuang) {
                    return;
                }

                peta[item.kursi] = poinDasar;
            });
        }

        return peta;
    })();
    const jokerBerubah = modeOrma && Boolean(hasil) && (jokerKind || 'none') !== jokerHasil;
    const adaPerubahanHasil = Boolean(hasil) && (
        bukaanTampil !== bukaanHasil
        || sumberKemenangan !== sumberHasil
        || idPembuangDipilih !== idPembuangHasil
        || kondisiBerubah
        || jokerBerubah
    );

    const judulLangkah = {
        pemenang: 'Siapa yang Menang?',
        sumber: 'Menang dari Mana?',
        joker: 'Pilih Ubin Joker',
        ubin: 'Susun Ubin Pemenang',
        bukaan: 'Ada Pong/Chi/Kong yang sudah dibuka di meja?',
        hasil: modeOrma ? 'Total Poin' : 'Total Faan',
    }[langkah];

    const renderKondisiSpesial = () => {
        if (daftarKondisi.length === 0) {
            return null;
        }

        return (
            <div className="mt-3">
                <div className="mb-1.5 flex items-center justify-between gap-2">
                    <p className="text-[9px] font-black uppercase tracking-wide text-slate-400">
                        Kejadian Spesial / Kondisi Menang
                    </p>
                    <span className="text-[9px] font-medium text-slate-400">Opsional</span>
                </div>
                <div className="grid gap-1.5 sm:grid-cols-2">
                    {daftarKondisi
                        .filter((item) => kondisiDiizinkan(item.key, {
                            ...kondisi,
                            selfDraw: sumberKemenangan === 'tarik_sendiri',
                        }, { dealer: Boolean(pemainTerpilih?.dealer) }))
                        .map((item) => {
                        const aktif = Boolean(kondisi[item.key]);
                        const pongKurang = item.key === 'threeConcealedPungs' && jumlahPong < 3;
                        const penjelasanPong = `Kondisi 3 Pong Tertutup membutuhkan minimal 3 pong pada susunan ubin. Saat ini baru ${jumlahPong} pong.`;

                        return (
                            <button
                                key={item.key}
                                type="button"
                                onClick={() => toggleKondisi(item.key)}
                                aria-pressed={aktif}
                                disabled={memprosesHitung || memprosesSimpan || pongKurang}
                                title={pongKurang ? penjelasanPong : undefined}
                                className={`flex items-start gap-2 rounded-xl border px-2.5 py-2 text-left transition disabled:cursor-not-allowed disabled:opacity-60 ${fokus} ${pongKurang
                                    ? 'border-amber-200 bg-amber-50/60'
                                    : aktif
                                        ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-200'
                                        : 'border-slate-200 bg-white hover:border-emerald-200'
                                    }`}
                            >
                                <span className={`mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded border ${aktif
                                    ? 'border-emerald-600 bg-emerald-600 text-white'
                                    : 'border-slate-300 bg-white text-transparent'
                                    }`}>
                                    <CheckIcon className="h-3 w-3" />
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="flex items-center justify-between gap-2">
                                        <span className="text-[10px] font-bold leading-snug text-slate-700">{item.label}</span>
                                        {Number(item.faan) > 0 && (
                                            <span className="shrink-0 rounded-full bg-slate-100 px-1.5 py-0.5 text-[9px] font-black tabular-nums text-slate-600">
                                                +{item.faan}
                                            </span>
                                        )}
                                    </span>
                                    {item.hint && (
                                        <span className="mt-0.5 block text-[9px] leading-snug text-slate-500">{item.hint}</span>
                                    )}
                                    {pongKurang && (
                                        <span className="mt-1 block text-[9px] font-semibold leading-snug text-amber-700">
                                            Tidak bisa dipilih: butuh minimal 3 pong di susunan ubin. Saat ini baru {jumlahPong} pong.
                                        </span>
                                    )}
                                </span>
                            </button>
                        );
                    })}
                </div>
            </div>
        );
    };

    return createPortal(
        <div
            className="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/55 p-3 backdrop-blur-sm sm:items-center"
            onClick={() => onClose?.()}
            role="presentation"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-label="Siapa yang Menang"
                onClick={(event) => event.stopPropagation()}
                className="relative flex max-h-[92vh] w-full max-w-lg flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-[0_24px_64px_-24px_rgba(15,23,42,0.45)]"
            >
                <div className="mx-auto mt-2 h-1.5 w-10 shrink-0 rounded-full bg-slate-200 sm:hidden" />

                <div className="flex shrink-0 items-start justify-between gap-3 border-b border-slate-100 px-5 pb-4 pt-4">
                    <div className="flex min-w-0 items-start gap-3">
                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                            <TrophyIcon />
                        </span>
                        <div className="min-w-0">
                            <p className="text-[10px] font-bold uppercase tracking-widest text-emerald-600">
                                Meja {meja?.nama_meja ?? ''}
                            </p>
                            <h2 className="mt-0.5 text-sm font-bold leading-snug text-slate-900">
                                {judulLangkah}
                            </h2>
                            {meja?.aturan_main_terpilih && (
                                <p className="mt-1 text-[10px] font-medium text-slate-500">
                                    Aturan: {meja.aturan_main_terpilih}
                                </p>
                            )}
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={() => onClose?.()}
                        aria-label="Tutup"
                        className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 ${fokus}`}
                    >
                        <CloseIcon />
                    </button>
                </div>

                <div className="min-h-0 flex-1 overflow-y-auto px-5 py-4">
                    {langkah === 'pemenang' && (
                        <div>
                            <p className="text-[11px] leading-relaxed text-slate-500">
                                Pilih nama pemain yang sedang duduk di kursi meja ini.
                            </p>

                            {pemainDuduk.length === 0 ? (
                                <div className="mt-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center text-xs text-slate-500">
                                    Belum ada pemain yang duduk di meja ini.
                                </div>
                            ) : (
                                <div className="mt-3 grid gap-2">
                                    {pemainDuduk.map((item) => (
                                        <button
                                            key={item.kursi}
                                            type="button"
                                            onClick={() => pilihPemenang(item)}
                                            className={`flex items-center gap-3 rounded-2xl border px-3 py-3 text-left transition hover:border-emerald-300 hover:bg-emerald-50/60 active:scale-[0.99] ${fokus} ${kursiDipilih === item.kursi
                                                ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-200'
                                                : 'border-slate-200 bg-white'
                                                }`}
                                        >
                                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-xs font-black text-white">
                                                {String(item.nama ?? '?').trim().charAt(0).toUpperCase() || '?'}
                                            </span>
                                            <span className="min-w-0 flex-1">
                                                <span className="block truncate text-xs font-bold text-slate-800">{item.nama}</span>
                                                <span className="mt-0.5 block text-[10px] font-medium text-slate-500">
                                                    Kursi {ARAH_KURSI[item.kursi] ?? item.kursi + 1}
                                                    {item.dealer ? ' · Dealer' : ''}
                                                    {item.saya ? ' · Kamu' : ''}
                                                </span>
                                            </span>
                                            <CheckIcon className="h-4 w-4 shrink-0 text-transparent" />
                                        </button>
                                    ))}
                                </div>
                            )}
                        </div>
                    )}

                    {langkah === 'sumber' && (
                        <div>
                            <div className="flex items-center justify-between gap-2 rounded-2xl border border-emerald-100 bg-emerald-50/60 px-3 py-2.5">
                                <div className="flex min-w-0 items-center gap-2.5">
                                    <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-xs font-black text-white">
                                        {String(pemainTerpilih?.nama ?? '?').trim().charAt(0).toUpperCase() || '?'}
                                    </span>
                                    <div className="min-w-0">
                                        <p className="text-[9px] font-black uppercase tracking-wide text-emerald-600">Pemenang</p>
                                        <p className="truncate text-xs font-bold text-slate-800">{pemainTerpilih?.nama ?? 'Pemain'}</p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setLangkah('pemenang')}
                                    className={`shrink-0 rounded-lg border border-emerald-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-50 ${fokus}`}
                                >
                                    Ganti
                                </button>
                            </div>

                            <p className="mt-4 text-[11px] leading-relaxed text-slate-500">
                                Tarik sendiri dari dinding, atau makan buangan salah satu pemain.
                            </p>

                            <div className="mt-3 grid grid-cols-2 gap-2.5">
                                <button
                                    type="button"
                                    onClick={() => pilihSumber('tarik_sendiri')}
                                    aria-pressed={sumberKemenangan === 'tarik_sendiri'}
                                    className={`rounded-2xl border px-3 py-3 text-left transition active:scale-[0.98] ${fokus} ${sumberKemenangan === 'tarik_sendiri'
                                        ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-200'
                                        : 'border-slate-200 bg-white hover:border-emerald-200'
                                        }`}
                                >
                                    <span className="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                        </svg>
                                    </span>
                                    <span className="mt-2 block text-xs font-bold text-slate-700">Tarik sendiri</span>
                                    <span className="mt-0.5 block text-[10px] text-slate-500">Ubin diambil dari dinding</span>
                                </button>
                                <button
                                    type="button"
                                    onClick={() => pilihSumber('makan_buangan')}
                                    aria-pressed={sumberKemenangan === 'makan_buangan'}
                                    className={`rounded-2xl border px-3 py-3 text-left transition active:scale-[0.98] ${fokus} ${sumberKemenangan === 'makan_buangan'
                                        ? 'border-fuchsia-500 bg-fuchsia-50 ring-2 ring-fuchsia-200'
                                        : 'border-slate-200 bg-white hover:border-fuchsia-200'
                                        }`}
                                >
                                    <span className="flex h-8 w-8 items-center justify-center rounded-full bg-fuchsia-100 text-fuchsia-700">
                                        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
                                        </svg>
                                    </span>
                                    <span className="mt-2 block text-xs font-bold text-slate-700">Makan buangan</span>
                                    <span className="mt-0.5 block text-[10px] text-slate-500">Ambil buangan pemain lain</span>
                                </button>
                            </div>

                            {sumberKemenangan === 'makan_buangan' && (
                                <div className="mt-4 overflow-hidden rounded-2xl border border-fuchsia-200/80 bg-white shadow-[0_14px_32px_-24px_rgba(162,28,175,0.55)]">
                                    <div className="relative overflow-hidden border-b border-fuchsia-100 bg-gradient-to-r from-fuchsia-50 via-pink-50 to-white px-3.5 py-3">
                                        <div className="pointer-events-none absolute -right-6 -top-8 h-20 w-20 rounded-full bg-fuchsia-200/30 blur-xl" />
                                        <div className="relative flex items-start justify-between gap-3">
                                            <div className="flex min-w-0 items-center gap-2.5">
                                                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-fuchsia-500 to-pink-500 text-white shadow-md shadow-fuchsia-500/25">
                                                    <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
                                                        <path strokeLinecap="round" strokeLinejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                                    </svg>
                                                </span>
                                                <div className="min-w-0">
                                                    <p className="text-[10px] font-black uppercase tracking-[0.12em] text-fuchsia-700">
                                                        Siapa yang membuang?
                                                    </p>
                                                    <p className="mt-0.5 text-[10px] leading-snug text-slate-500">
                                                        Pilih satu pemain selain pemenang.
                                                    </p>
                                                </div>
                                            </div>
                                            <span className="inline-flex shrink-0 items-center rounded-full bg-white/80 px-2 py-0.5 text-[9px] font-black tabular-nums text-fuchsia-700 ring-1 ring-fuchsia-100">
                                                {kandidatPembuang.length} pemain
                                            </span>
                                        </div>
                                    </div>

                                    {kandidatPembuang.length === 0 ? (
                                        <div className="m-3 rounded-xl border border-dashed border-fuchsia-200 bg-fuchsia-50/40 px-3 py-5 text-center">
                                            <p className="text-[11px] font-bold text-slate-600">Belum ada pemain lain</p>
                                            <p className="mt-0.5 text-[10px] text-slate-400">Tambahkan pemain ke kursi lain terlebih dahulu.</p>
                                        </div>
                                    ) : (
                                        <div className="divide-y divide-slate-100">
                                            {kandidatPembuang.map((item, urutan) => {
                                                const dipilih = kursiPembuang === item.kursi;
                                                const bisaDipilih = modeOrma
                                                    || (item.pengguna_id != null
                                                        && String(item.pengguna_id).trim() !== '');
                                                const inisial = String(item.nama ?? '?').trim().charAt(0).toUpperCase() || '?';

                                                return (
                                                    <button
                                                        key={`pembuang-${item.kursi}`}
                                                        type="button"
                                                        disabled={!bisaDipilih}
                                                        onClick={() => {
                                                            setKursiPembuang(item.kursi);
                                                            setGalat('');
                                                        }}
                                                        aria-pressed={dipilih}
                                                        className={`group flex w-full items-center gap-3 px-3.5 py-3 text-left transition duration-150 disabled:cursor-not-allowed disabled:opacity-55 ${fokus} ${dipilih
                                                            ? 'bg-gradient-to-r from-fuchsia-50 via-pink-50/70 to-white'
                                                            : 'bg-white hover:bg-slate-50/80'
                                                            }`}
                                                    >
                                                        <span className={`relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-xs font-black transition ${dipilih
                                                            ? 'bg-gradient-to-br from-fuchsia-500 to-pink-500 text-white shadow-md shadow-fuchsia-500/30 ring-2 ring-fuchsia-200 ring-offset-2 ring-offset-white'
                                                            : 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 group-hover:bg-fuchsia-50 group-hover:text-fuchsia-700 group-hover:ring-fuchsia-200'
                                                            }`}>
                                                            {inisial}
                                                            <span className={`absolute -bottom-0.5 -right-0.5 flex h-4 w-4 items-center justify-center rounded-full text-[8px] font-black ring-2 ring-white ${dipilih
                                                                ? 'bg-fuchsia-600 text-white'
                                                                : 'bg-white text-slate-400 ring-slate-100'
                                                                }`}>
                                                                {urutan + 1}
                                                            </span>
                                                        </span>

                                                        <span className="min-w-0 flex-1">
                                                            <span className="flex items-center gap-1.5">
                                                                <span className={`block truncate text-xs font-bold ${dipilih ? 'text-fuchsia-900' : 'text-slate-800'}`}>
                                                                    {item.nama}
                                                                </span>
                                                                {item.dealer && (
                                                                    <span className="shrink-0 rounded-full bg-amber-50 px-1.5 py-0.5 text-[8px] font-black uppercase tracking-wide text-amber-700 ring-1 ring-amber-200">
                                                                        Dealer
                                                                    </span>
                                                                )}
                                                                {item.saya && (
                                                                    <span className="shrink-0 rounded-full bg-emerald-50 px-1.5 py-0.5 text-[8px] font-black uppercase tracking-wide text-emerald-700 ring-1 ring-emerald-200">
                                                                        Kamu
                                                                    </span>
                                                                )}
                                                            </span>
                                                            <span className="mt-0.5 flex items-center gap-1.5 text-[9px] font-medium text-slate-400">
                                                                <svg xmlns="http://www.w3.org/2000/svg" className="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                                                    <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 11.25h15M4.5 11.25v6.75m15-6.75v6.75M7.5 18h9M6 11.25V8.25A2.25 2.25 0 0 1 8.25 6h7.5A2.25 2.25 0 0 1 18 8.25v3" />
                                                                </svg>
                                                                Kursi {ARAH_KURSI[item.kursi] ?? item.kursi + 1}
                                                                <span className="text-slate-300">&bull;</span>
                                                                {item.tipe === 'tamu' ? 'Tamu' : 'Member'}
                                                                {!bisaDipilih && (
                                                                    <span className="text-slate-300">&bull;</span>
                                                                )}
                                                                {!bisaDipilih && (
                                                                    <span className="text-rose-400">Tidak dapat dipilih</span>
                                                                )}
                                                            </span>
                                                        </span>

                                                        <span className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 transition ${dipilih
                                                            ? 'border-fuchsia-500 bg-fuchsia-500 text-white shadow-sm shadow-fuchsia-500/30'
                                                            : 'border-slate-300 bg-white text-transparent group-hover:border-fuchsia-300'
                                                            }`}>
                                                            <CheckIcon className="h-3 w-3" />
                                                        </span>
                                                    </button>
                                                );
                                            })}
                                        </div>
                                    )}
                                </div>
                            )}

                            {galat && (
                                <p className="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-[11px] font-medium leading-relaxed text-rose-700">
                                    {galat}
                                </p>
                            )}

                            <div className="mt-5 flex gap-2">
                                <button
                                    type="button"
                                    onClick={() => setLangkah('pemenang')}
                                    className={`flex-1 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 ${fokus}`}
                                >
                                    Kembali
                                </button>
                                <button
                                    type="button"
                                    onClick={lanjutKeUbin}
                                    disabled={sumberKemenangan === 'makan_buangan' && kursiPembuang === null}
                                    className={`flex-[1.3] rounded-2xl bg-emerald-600 px-4 py-3 text-[11px] font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300 ${fokus}`}
                                >
                                    {modeOrma ? 'Lanjut Pilih Joker' : 'Lanjut Susun Ubin'}
                                </button>
                            </div>
                        </div>
                    )}

                    {langkah === 'joker' && (
                        <div>
                            <div className="mb-3 flex items-center justify-between gap-2 rounded-2xl border border-emerald-100 bg-emerald-50/60 px-3 py-2">
                                <div className="min-w-0">
                                    <p className="text-[9px] font-black uppercase tracking-wide text-emerald-600">Pemenang</p>
                                    <p className="truncate text-xs font-bold text-slate-800">{pemainTerpilih?.nama ?? 'Pemain'}</p>
                                    <p className="mt-0.5 truncate text-[9px] font-medium text-slate-500">
                                        {sumberKemenangan === 'makan_buangan'
                                            ? `Makan buangan ${pembuangTerpilih?.nama ?? '-'}`
                                            : 'Tarik sendiri'}
                                    </p>
                                </div>
                                <span className="max-w-[45%] shrink-0 truncate rounded-lg border border-amber-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-amber-700">
                                    {labelJokerOrama(jokerKind)}
                                </span>
                            </div>

                            <PilihanJokerOrama
                                nilai={jokerKind || 'none'}
                                onPilih={(nilai) => {
                                    const pilihan = nilai || 'none';

                                    setJokerKind(pilihan);
                                    setGalat('');

                                    if (pilihan === 'none') {
                                        setLangkah('ubin');
                                    }
                                }}
                                disabled={memprosesHitung || memprosesSimpan}
                                judul="Pilih ubin joker untuk hand ini"
                            />

                            {galat && (
                                <p className="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-[11px] font-medium leading-relaxed text-rose-700">
                                    {galat}
                                </p>
                            )}

                            <div className="mt-4 flex gap-2">
                                <button
                                    type="button"
                                    onClick={() => setLangkah('sumber')}
                                    disabled={memprosesHitung || memprosesSimpan}
                                    className={`flex-1 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50 ${fokus}`}
                                >
                                    Kembali
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setLangkah('ubin')}
                                    disabled={memprosesHitung || memprosesSimpan}
                                    className={`flex-[1.3] rounded-2xl bg-emerald-600 px-4 py-3 text-[11px] font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300 ${fokus}`}
                                >
                                    Lanjut Susun Ubin
                                </button>
                            </div>
                        </div>
                    )}

                    {langkah === 'ubin' && (
                        <div>
                            <div className="mb-3 flex items-center justify-between gap-2 rounded-2xl border border-emerald-100 bg-emerald-50/60 px-3 py-2">
                                <div className="min-w-0">
                                    <p className="text-[9px] font-black uppercase tracking-wide text-emerald-600">Pemenang</p>
                                    <p className="truncate text-xs font-bold text-slate-800">{pemainTerpilih?.nama ?? 'Pemain'}</p>
                                    <p className="mt-0.5 truncate text-[9px] font-medium text-slate-500">
                                        {sumberKemenangan === 'makan_buangan'
                                            ? `Makan buangan ${pembuangTerpilih?.nama ?? '-'}`
                                            : 'Tarik sendiri'}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setLangkah('pemenang')}
                                    disabled={memprosesHitung}
                                    className={`shrink-0 rounded-lg border border-emerald-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-50 disabled:opacity-50 ${fokus}`}
                                >
                                    Ganti
                                </button>
                            </div>

                            <div className="grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1">
                                <button
                                    type="button"
                                    onClick={() => setModeInput('manual')}
                                    aria-pressed={modeInput === 'manual'}
                                    className={`rounded-xl px-3 py-2 text-[11px] font-bold transition ${fokus} ${modeInput === 'manual'
                                        ? 'bg-white text-emerald-700 shadow-sm'
                                        : 'text-slate-500 hover:text-slate-700'
                                        }`}
                                >
                                    Susun Manual
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setModeInput('foto')}
                                    aria-pressed={modeInput === 'foto'}
                                    className={`rounded-xl px-3 py-2 text-[11px] font-bold transition ${fokus} ${modeInput === 'foto'
                                        ? 'bg-white text-emerald-700 shadow-sm'
                                        : 'text-slate-500 hover:text-slate-700'
                                        }`}
                                >
                                    Foto Ubin
                                </button>
                            </div>

                            {modeInput === 'foto' && (
                                <div className="mt-3 rounded-2xl border border-dashed border-emerald-200 bg-emerald-50/40 p-3">
                                    <input
                                        id="foto-ubin-galeri"
                                        ref={fileInputRef}
                                        type="file"
                                        accept="image/*"
                                        className="sr-only"
                                        disabled={memprosesFoto || memprosesHitung}
                                        onChange={(event) => {
                                            deteksiFoto(event.target.files?.[0]);
                                            event.target.value = '';
                                        }}
                                    />

                                    <div className="rounded-xl border border-emerald-100 bg-white px-3 py-3 shadow-sm">
                                        <div className="flex items-center gap-3">
                                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                                {memprosesFoto ? (
                                                    <span className="h-4 w-4 animate-spin rounded-full border-2 border-emerald-200 border-t-emerald-600" />
                                                ) : (
                                                    <PhotoIcon className="h-5 w-5" />
                                                )}
                                            </span>
                                            <span className="min-w-0 flex-1">
                                                <span className="block text-xs font-bold text-slate-800">
                                                    {memprosesFoto ? 'Mendeteksi ubin...' : 'Ambil foto susunan ubin'}
                                                </span>
                                                <span className="mt-0.5 block text-[10px] text-slate-500">
                                                    JPG, PNG, atau WEBP. Hasil deteksi bisa dikoreksi di Susun Manual.
                                                </span>
                                            </span>
                                        </div>

                                        <div className="mt-3 grid grid-cols-2 gap-2">
                                            <button
                                                type="button"
                                                onClick={() => setKameraAktif(true)}
                                                disabled={memprosesFoto || memprosesHitung}
                                                className={`flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-3 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300 ${fokus}`}
                                            >
                                                <CameraIcon className="h-4 w-4" />
                                                Ambil Foto
                                            </button>
                                            <label
                                                htmlFor="foto-ubin-galeri"
                                                className={`flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-white px-3 py-2.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-50 ${memprosesFoto || memprosesHitung ? 'cursor-not-allowed opacity-60' : 'cursor-pointer'} ${fokus}`}
                                            >
                                                <PhotoIcon className="h-4 w-4" />
                                                Pilih Galeri
                                            </label>
                                        </div>

                                        <p className="mt-2 text-[10px] leading-relaxed text-slate-500">
                                            Ambil Foto membuka kamera langsung dari perangkat. Pilih Galeri untuk memilih foto yang sudah ada.
                                        </p>
                                    </div>

                                    {previewFoto && (
                                        <img
                                            src={previewFoto}
                                            alt="Pratinjau foto ubin"
                                            className="mt-3 max-h-44 w-full rounded-xl border border-emerald-100 object-contain"
                                        />
                                    )}

                                    {pesanFoto && (
                                        <p className={`mt-2 rounded-xl border px-3 py-2 text-[10px] font-medium leading-relaxed ${tiles.length > 0
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                            : 'border-amber-200 bg-amber-50 text-amber-700'
                                            }`}
                                        >
                                            {pesanFoto}
                                        </p>
                                    )}
                                </div>
                            )}

                            <div className="mt-3">
                                <div className="flex items-center justify-between gap-2">
                                    <p className="text-[10px] font-semibold text-slate-500">
                                        {tiles.length > 0 ? 'Ketuk ubin untuk menghapus satu per satu.' : 'Belum ada ubin.'}
                                    </p>
                                    {tiles.length > 0 && (
                                        <button
                                            type="button"
                                            onClick={hapusSemuaUbin}
                                            disabled={memprosesHitung}
                                            className={`inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-rose-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 disabled:opacity-50 ${fokus}`}
                                        >
                                            <TrashIcon className="h-3.5 w-3.5" />
                                            Hapus semua
                                        </button>
                                    )}
                                </div>

                                {tiles.length > 0 && (
                                    <div className="mt-3 flex flex-wrap gap-2.5">
                                        {tiles.map((code, index) => (
                                            <span key={`${code}-${index}`} className="relative">
                                                <KartuMahjong code={code} label={LABEL_KARTU[code] ?? code} ringkas terpilih />
                                                <button
                                                    type="button"
                                                    onClick={() => hapusKartu(index)}
                                                    disabled={memprosesHitung}
                                                    className={`absolute -right-1.5 -top-1.5 z-10 flex h-5 w-5 items-center justify-center rounded-full border border-rose-200 bg-white text-rose-500 shadow-sm transition hover:bg-rose-500 hover:text-white disabled:opacity-50 ${fokus}`}
                                                    aria-label={`Hapus ${LABEL_KARTU[code] ?? code}`}
                                                >
                                                    <CloseIcon className="h-3 w-3" />
                                                </button>
                                            </span>
                                        ))}
                                    </div>
                                )}
                            </div>

                            {modeInput === 'manual' && (
                                <div className="mt-3 rounded-2xl border border-dashed border-emerald-200 bg-emerald-50/40 p-3">
                                    <label className="flex items-center gap-2 rounded-xl border border-emerald-100 bg-white px-3 py-2 shadow-sm">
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

                                    <div className="mt-3">
                                        {kategoriTersaring.length > 0 ? (
                                            <>
                                                <div className="grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1 sm:grid-cols-4">
                                                    {kategoriTersaring.map((kategori) => {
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
                                                    const kategori = kategoriTersaring.find((item) => item.key === kategoriAktifAman) ?? kategoriTersaring[0];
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

                                                            <div className="max-h-60 space-y-3 overflow-y-auto p-3 pr-2">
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

                            {sumberKemenangan === 'makan_buangan' && (
                                <div className="mt-3 rounded-xl border border-fuchsia-100 bg-fuchsia-50/50 p-2.5">
                                    <label className="block">
                                        <span className="mb-1 block text-[9px] font-black uppercase tracking-wide text-fuchsia-700">
                                            Pemain yang membuang
                                        </span>
                                        <select
                                            value={kursiPembuang ?? ''}
                                            onChange={(event) => {
                                                const nilai = event.target.value;
                                                setKursiPembuang(nilai === '' ? null : Number(nilai));
                                                setGalat('');
                                            }}
                                            disabled={memprosesHitung || memprosesSimpan}
                                            className={`w-full rounded-xl border border-fuchsia-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition focus:border-fuchsia-500 focus:outline-none focus:ring-2 focus:ring-fuchsia-500/20 disabled:cursor-not-allowed disabled:bg-slate-50 ${fokus}`}
                                        >
                                            <option value="">Pilih pembuang...</option>
                                            {kandidatPembuang.map((item) => {
                                                const bisaDipilih = modeOrma
                                                    || (item.pengguna_id != null
                                                        && String(item.pengguna_id).trim() !== '');

                                                return (
                                                    <option key={`pembuang-ubin-${item.kursi}`} value={item.kursi} disabled={!bisaDipilih}>
                                                        {item.nama} · Kursi {ARAH_KURSI[item.kursi] ?? item.kursi + 1} · {item.tipe === 'tamu' ? 'Tamu' : 'Member'}
                                                        {!bisaDipilih ? ' (tidak bisa dipilih)' : ''}
                                                    </option>
                                                );
                                            })}
                                        </select>
                                    </label>
                                </div>
                            )}

                            {renderKondisiSpesial()}

                            {galat && (
                                <p className="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-[11px] font-medium leading-relaxed text-rose-700">
                                    {galat}
                                </p>
                            )}

                            <div className="mt-4 flex gap-2">
                                <button
                                    type="button"
                                    onClick={() => setLangkah('sumber')}
                                    disabled={memprosesHitung || memprosesFoto}
                                    className={`flex-1 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50 ${fokus}`}
                                >
                                    Kembali
                                </button>
                                <button
                                    type="button"
                                    onClick={lanjutKePerhitungan}
                                    disabled={tiles.length === 0 || memprosesHitung || memprosesFoto}
                                    className={`flex-[1.3] items-center justify-center gap-2 rounded-2xl bg-emerald-600 px-4 py-3 text-[11px] font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300 inline-flex ${fokus}`}
                                >
                                    {memprosesHitung && (
                                        <span className="h-4 w-4 animate-spin rounded-full border-2 border-emerald-200 border-t-white" />
                                    )}
                                    {memprosesHitung ? 'Menghitung...' : (modeOrma ? 'Hitung Poin' : 'Hitung Faan')}
                                </button>
                            </div>
                        </div>
                    )}

                    {langkah === 'bukaan' && (
                        <div>
                            <div className="rounded-2xl border border-emerald-100 bg-emerald-50/60 px-3 py-2.5">
                                <p className="text-[10px] leading-relaxed text-slate-600">{bantuanBukaan}</p>
                            </div>

                            <div className="mt-4 grid grid-cols-2 gap-2.5">
                                <button
                                    type="button"
                                    onClick={() => setJenisBukaan('concealed')}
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
                                    onClick={() => setJenisBukaan('exposed')}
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

                            {galat && (
                                <p className="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-[11px] font-medium leading-relaxed text-rose-700">
                                    {galat}
                                </p>
                            )}

                            <div className="mt-5 flex gap-2">
                                <button
                                    type="button"
                                    onClick={() => setLangkah('ubin')}
                                    disabled={memprosesHitung}
                                    className={`flex-1 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50 ${fokus}`}
                                >
                                    Kembali
                                </button>
                                <button
                                    type="button"
                                    onClick={selesaikanBukaan}
                                    disabled={!jenisBukaan || memprosesHitung}
                                    className={`inline-flex flex-[1.2] items-center justify-center gap-2 rounded-2xl bg-emerald-600 px-4 py-3 text-[11px] font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300 ${fokus}`}
                                >
                                    {memprosesHitung && (
                                        <span className="h-4 w-4 animate-spin rounded-full border-2 border-emerald-200 border-t-white" />
                                    )}
                                    {memprosesHitung ? 'Menghitung...' : 'Lanjut'}
                                </button>
                            </div>
                        </div>
                    )}

                    {langkah === 'hasil' && hasil && (
                        <div>
                            {hasil.maksimal_tercapai && (
                                <PerayaanMaksimal key={`${hasil.kursi}-${hasil.faan}-${hasil.points}`} />
                            )}
                            <div className={`relative overflow-hidden rounded-2xl border p-4 text-white ${hasil.maksimal_tercapai
                                ? 'border-amber-300/40 bg-gradient-to-br from-amber-500 via-orange-500 to-rose-500 shadow-[0_16px_36px_-20px_rgba(245,158,11,0.85)]'
                                : 'border-emerald-400/20 bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-700 shadow-[0_16px_36px_-20px_rgba(5,150,105,0.75)]'
                                }`}>
                                <div className="pointer-events-none absolute -right-8 -top-8 h-32 w-32 rounded-full bg-white/10 blur-sm" />
                                <div className="pointer-events-none absolute -bottom-10 left-8 h-28 w-28 rounded-full bg-amber-200/25 blur-2xl" />
                                <div className="relative">
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="text-[10px] font-semibold uppercase tracking-[0.14em] text-white/85">
                                            {hasil.nama_pemenang}
                                        </p>
                                        <div className="flex shrink-0 items-center gap-1.5">
                                            {hasil.maksimal_tercapai && (
                                                <span className="animate-bounce rounded-full bg-white px-2.5 py-1 text-[10px] font-black uppercase tracking-wide text-orange-600 shadow-sm ring-1 ring-white/60">
                                                    Maksimal
                                                </span>
                                            )}
                                            <span className="rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-bold text-white ring-1 ring-white/20">
                                                {hasil.concealed ? 'Concealed' : 'Exposed'}
                                            </span>
                                        </div>
                                    </div>
                                    <div className="mt-3 flex items-end justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="text-[9px] font-bold uppercase tracking-[0.12em] text-white/70">
                                                {modeOrma ? 'Poin ORAMA' : 'Faan'}
                                            </p>
                                            <div className="mt-0.5 flex items-end gap-2">
                                                <span className="text-4xl font-black leading-none tracking-tight text-white">{hasil.faan ?? 0}</span>
                                                <span className="mb-1 text-sm font-semibold text-white/90">{satuan}</span>
                                            </div>
                                        </div>
                                        <div className="shrink-0 rounded-2xl bg-white/15 px-3 py-2 text-right ring-1 ring-white/25 backdrop-blur-sm">
                                            <p className="text-[9px] font-bold uppercase tracking-[0.12em] text-white/75">Total Point</p>
                                            <p className="mt-0.5 text-2xl font-black leading-none tabular-nums text-white">+{totalPointDitampilkan}</p>
                                        </div>
                                    </div>
                                    <p className="mt-2 text-[10px] leading-relaxed text-white/85">
                                        {hasil.nama_aturan}
                                        {modeOrma
                                            ? ` · ${hasil.faan ?? 0} poin dasar × ${pengaliOrma ?? '?'} (${konversiOrma === 'HU' ? 'Makan buangan' : 'Zimo'})`
                                            : ` · ${hasil.points ?? 0} point dasar`}
                                        {modeOrma ? ` · Joker: ${labelJokerOrama(hasil.joker_kind ?? jokerKind)}` : ''}
                                        {rincianPembayaran?.label ? ` · ${rincianPembayaran.label}` : ''}
                                    </p>
                                    {hasil.maksimal_tercapai && (
                                        <p className="mt-1.5 inline-flex items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-bold text-white ring-1 ring-white/25">
                                            <span aria-hidden="true">✦</span>
                                            Mencapai batas maksimal {hasil.nilai_maksimal ?? hasil.faan} {satuan}!
                                        </p>
                                    )}
                                </div>
                            </div>

                            <section className="mt-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
                                <div className="flex items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <h3 className="text-xs font-bold text-slate-800">Ubah Hasil</h3>
                                        <p className="mt-0.5 text-[10px] leading-relaxed text-slate-500">
                                            {modeOrma
                                                ? 'Ganti status bukaan, cara menang, atau ubin joker, lalu tekan Hitung Ulang.'
                                                : 'Ganti status bukaan atau cara menang, lalu tekan Hitung Ulang.'}
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={mulaiLagi}
                                        disabled={memprosesHitung || memprosesSimpan}
                                        className={`shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50 ${fokus}`}
                                    >
                                        Ubah Ubin
                                    </button>
                                </div>

                                <div className="mt-3 grid gap-2 sm:grid-cols-2">
                                    <div>
                                        <p className="mb-1 text-[9px] font-black uppercase tracking-wide text-slate-400">Bukaan</p>
                                        <div className="grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1">
                                            <button
                                                type="button"
                                                onClick={() => setJenisBukaan('concealed')}
                                                aria-pressed={bukaanTampil === 'concealed'}
                                                disabled={memprosesHitung || memprosesSimpan}
                                                className={`rounded-lg px-2 py-2 text-[10px] font-bold transition disabled:opacity-50 ${fokus} ${bukaanTampil === 'concealed'
                                                    ? 'bg-white text-emerald-700 shadow-sm'
                                                    : 'text-slate-500 hover:text-slate-700'
                                                    }`}
                                            >
                                                Concealed
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => setJenisBukaan('exposed')}
                                                aria-pressed={bukaanTampil === 'exposed'}
                                                disabled={memprosesHitung || memprosesSimpan}
                                                className={`rounded-lg px-2 py-2 text-[10px] font-bold transition disabled:opacity-50 ${fokus} ${bukaanTampil === 'exposed'
                                                    ? 'bg-white text-fuchsia-700 shadow-sm'
                                                    : 'text-slate-500 hover:text-slate-700'
                                                    }`}
                                            >
                                                Exposed
                                            </button>
                                        </div>
                                    </div>

                                    <div>
                                        <p className="mb-1 text-[9px] font-black uppercase tracking-wide text-slate-400">Cara Menang</p>
                                        <div className="grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1">
                                            <button
                                                type="button"
                                                onClick={() => pilihSumber('tarik_sendiri')}
                                                aria-pressed={sumberKemenangan === 'tarik_sendiri'}
                                                disabled={memprosesHitung || memprosesSimpan}
                                                className={`rounded-lg px-2 py-2 text-[10px] font-bold transition disabled:opacity-50 ${fokus} ${sumberKemenangan === 'tarik_sendiri'
                                                    ? 'bg-white text-emerald-700 shadow-sm'
                                                    : 'text-slate-500 hover:text-slate-700'
                                                    }`}
                                            >
                                                Tarik sendiri
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => pilihSumber('makan_buangan')}
                                                aria-pressed={sumberKemenangan === 'makan_buangan'}
                                                disabled={memprosesHitung || memprosesSimpan}
                                                className={`rounded-lg px-2 py-2 text-[10px] font-bold transition disabled:opacity-50 ${fokus} ${sumberKemenangan === 'makan_buangan'
                                                    ? 'bg-white text-fuchsia-700 shadow-sm'
                                                    : 'text-slate-500 hover:text-slate-700'
                                                    }`}
                                            >
                                                Makan buangan
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                {sumberKemenangan === 'makan_buangan' && (
                                    <div className="mt-2 rounded-xl border border-fuchsia-100 bg-fuchsia-50/50 p-2.5">
                                        <label className="block">
                                            <span className="mb-1 block text-[9px] font-black uppercase tracking-wide text-fuchsia-700">
                                                Pemain yang membuang
                                            </span>
                                            <select
                                                value={kursiPembuang ?? ''}
                                                onChange={(event) => {
                                                    const nilai = event.target.value;
                                                    setKursiPembuang(nilai === '' ? null : Number(nilai));
                                                    setGalat('');
                                                }}
                                                disabled={memprosesHitung || memprosesSimpan}
                                                className={`w-full rounded-xl border border-fuchsia-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition focus:border-fuchsia-500 focus:outline-none focus:ring-2 focus:ring-fuchsia-500/20 disabled:cursor-not-allowed disabled:bg-slate-50 ${fokus}`}
                                            >
                                                <option value="">Pilih pembuang...</option>
                                                {kandidatPembuang.map((item) => {
                                                    const bisaDipilih = modeOrma
                                                        || (item.pengguna_id != null
                                                            && String(item.pengguna_id).trim() !== '');

                                                    return (
                                                        <option key={`pembuang-hasil-${item.kursi}`} value={item.kursi} disabled={!bisaDipilih}>
                                                            {item.nama} · Kursi {ARAH_KURSI[item.kursi] ?? item.kursi + 1} · {item.tipe === 'tamu' ? 'Tamu' : 'Member'}
                                                            {!bisaDipilih ? ' (tidak bisa dipilih)' : ''}
                                                        </option>
                                                    );
                                                })}
                                            </select>
                                        </label>
                                    </div>
                                )}

                                {modeOrma && (
                                    <div className="mt-3 rounded-xl border border-amber-200 bg-amber-50/60 p-2.5">
                                        <div className="flex items-center justify-between gap-2">
                                            <div className="min-w-0">
                                                <p className="text-[9px] font-black uppercase tracking-wide text-amber-800">Ubin Joker</p>
                                                <p className="truncate text-[11px] font-bold text-slate-700">{labelJokerOrama(jokerKind)}</p>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => setJokerTerbuka((sebelumnya) => ! sebelumnya)}
                                                disabled={memprosesHitung || memprosesSimpan}
                                                aria-expanded={jokerTerbuka}
                                                className={`shrink-0 rounded-lg border border-amber-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-amber-700 transition hover:bg-amber-50 disabled:cursor-not-allowed disabled:opacity-50 ${fokus}`}
                                            >
                                                {jokerTerbuka ? 'Tutup Pilihan' : 'Ubah Joker'}
                                            </button>
                                        </div>

                                        {jokerTerbuka && (
                                            <div className="mt-2 max-h-72 overflow-y-auto pr-0.5">
                                                <PilihanJokerOrama
                                                    nilai={jokerKind || 'none'}
                                                    onPilih={(nilai) => {
                                                        setJokerKind(nilai || 'none');
                                                        setJokerTerbuka(false);
                                                        setGalat('');
                                                    }}
                                                    disabled={memprosesHitung || memprosesSimpan}
                                                    judul="Ubin joker hand ini — pilih dulu"
                                                />
                                            </div>
                                        )}
                                    </div>
                                )}

                                {renderKondisiSpesial()}

                                {adaPerubahanHasil && (
                                    <p className="mt-2 rounded-lg bg-amber-50 px-2.5 py-2 text-[10px] font-semibold leading-relaxed text-amber-700 ring-1 ring-amber-100">
                                        Pilihan berubah. Tekan <span className="font-black">Hitung Ulang</span> agar total {modeOrma ? 'poin' : 'faan'} dan pembayaran diperbarui.
                                    </p>
                                )}
                            </section>

                            <section className="mt-3 overflow-hidden rounded-2xl border border-emerald-200/80 bg-white shadow-[0_14px_32px_-24px_rgba(5,150,105,0.5)]">
                                <div className="flex items-center justify-between gap-3 border-b border-emerald-100 bg-gradient-to-r from-emerald-50 via-teal-50 to-white px-4 py-3">
                                    <div className="flex min-w-0 items-center gap-2.5">
                                        <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-500 text-white shadow-md shadow-emerald-500/25">
                                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
                                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                            </svg>
                                        </span>
                                        <div className="min-w-0">
                                            <h3 className="text-xs font-bold text-slate-800">Pembayaran Point</h3>
                                            <p className="mt-0.5 truncate text-[10px] text-slate-500">
                                                {rincianPembayaran?.label ?? 'Mengikuti aturan pembayaran aktif'}
                                            </p>
                                        </div>
                                    </div>
                                    <span className="shrink-0 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black tabular-nums text-emerald-700">
                                        +{totalPointDitampilkan}
                                    </span>
                                </div>

                                <div className="px-4 py-3">
                                    {modeOrma ? (
                                        <div className="space-y-1.5 text-[11px]">
                                            <div className="flex items-center justify-between gap-3 rounded-xl bg-slate-50/80 px-3 py-2">
                                                <span className="text-slate-600">Poin dasar tangan</span>
                                                <span className="font-bold tabular-nums text-slate-700">{hasil.faan ?? 0}</span>
                                            </div>
                                            <div className="flex items-center justify-between gap-3 rounded-xl bg-slate-50/80 px-3 py-2">
                                                <span className="text-slate-600">
                                                    {konversiOrma === 'HU' ? 'Makan buangan (HU)' : 'Zimo (tarik sendiri)'}
                                                </span>
                                                <span className="font-bold tabular-nums text-slate-700">× {pengaliOrma ?? '?'}</span>
                                            </div>
                                            <div className="flex items-center justify-between gap-3 rounded-xl bg-emerald-50/80 px-3 py-2">
                                                <span className="font-semibold text-emerald-800">Total diterima pemenang</span>
                                                <span className="font-black tabular-nums text-emerald-700">+{totalPointDitampilkan}</span>
                                            </div>
                                            {konversiOrma === 'HU' && (
                                                <div className="space-y-1.5 rounded-xl bg-slate-50 px-3 py-2 text-[10px] leading-relaxed text-slate-500">
                                                    <div className="flex items-center justify-between gap-3">
                                                        <span>Pembuang</span>
                                                        <span className="font-bold tabular-nums text-slate-600">0 poin</span>
                                                    </div>
                                                    <div className="flex items-center justify-between gap-3">
                                                        <span>Setiap pemain lain (1× poin dasar)</span>
                                                        <span className="font-bold tabular-nums text-emerald-700">+{hasil.faan ?? 0} poin</span>
                                                    </div>
                                                    <p>Tidak ada pengurangan poin.</p>
                                                </div>
                                            )}
                                        </div>
                                    ) : rincianPembayaran ? (
                                        <div className="space-y-1.5 text-[11px]">
                                            {rincianPembayaran.tanpa_minus ? (
                                                <div className="flex items-center justify-between gap-3 rounded-xl bg-emerald-50/60 px-3 py-2">
                                                    <span className="text-slate-600">Nilai tetap pemenang</span>
                                                    <span className="font-bold tabular-nums text-emerald-700">+{rincianPembayaran.total ?? 0}</span>
                                                </div>
                                            ) : rincianPembayaran.jenis === 'makan_buangan' ? (
                                                <>
                                                    <div className="flex items-center justify-between gap-3 rounded-xl bg-slate-50/80 px-3 py-2">
                                                        <span className="text-slate-600">Pembuang ({pembuangTerpilih?.nama ?? 'terpilih'})</span>
                                                        <span className="font-bold tabular-nums text-rose-600">-{rincianPembayaran.pembuang ?? 0}</span>
                                                    </div>
                                                    <div className="flex items-center justify-between gap-3 rounded-xl bg-slate-50/80 px-3 py-2">
                                                        <span className="text-slate-600">
                                                            Pemain lain ({rincianPembayaran.jumlah_lainnya ?? 0} orang)
                                                            <span className="ml-1 text-slate-400">× {(rincianPembayaran.lainnya ?? 0)} point</span>
                                                        </span>
                                                        <span className="font-bold tabular-nums text-rose-600">
                                                            -{(rincianPembayaran.lainnya ?? 0) * (rincianPembayaran.jumlah_lainnya ?? 0)}
                                                        </span>
                                                    </div>
                                                    <div className="flex items-center justify-between gap-3 rounded-xl bg-emerald-50/80 px-3 py-2">
                                                        <span className="font-semibold text-emerald-800">Total diterima pemenang</span>
                                                        <span className="font-black tabular-nums text-emerald-700">+{rincianPembayaran.total ?? 0}</span>
                                                    </div>
                                                </>
                                            ) : (
                                                <>
                                                    <div className="flex items-center justify-between gap-3 rounded-xl bg-slate-50/80 px-3 py-2">
                                                        <span className="text-slate-600">
                                                            Tiap lawan
                                                            <span className="ml-1 text-slate-400">× {rincianPembayaran.jumlah_lawan ?? 0} orang</span>
                                                        </span>
                                                        <span className="font-bold tabular-nums text-rose-600">-{rincianPembayaran.per_lawan ?? 0}</span>
                                                    </div>
                                                    <div className="flex items-center justify-between gap-3 rounded-xl bg-emerald-50/80 px-3 py-2">
                                                        <span className="font-semibold text-emerald-800">
                                                            Total diterima pemenang
                                                            <span className="ml-1 font-medium text-emerald-600">
                                                                ({rincianPembayaran.per_lawan ?? 0} × {rincianPembayaran.jumlah_lawan ?? 0})
                                                            </span>
                                                        </span>
                                                        <span className="font-black tabular-nums text-emerald-700">+{rincianPembayaran.total ?? 0}</span>
                                                    </div>
                                                </>
                                            )}
                                        </div>
                                    ) : (
                                        <p className="rounded-xl bg-slate-50 px-3 py-2.5 text-[11px] leading-relaxed text-slate-500">
                                            Aturan ini memakai point dasar hasil analisa tanpa pembagian pembayaran tambahan.
                                            Total point: <span className="font-bold text-slate-700">{totalPointDitampilkan}</span>.
                                        </p>
                                    )}
                                </div>
                            </section>

                            <section className="mt-3 overflow-hidden rounded-2xl border border-slate-200 bg-white">
                                <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                                    <div>
                                        <h3 className="text-xs font-bold text-slate-800">
                                            {modeOrma ? 'Item poin terhitung' : 'Item faan terhitung'}
                                        </h3>
                                        <p className="mt-0.5 text-[10px] text-slate-500">Rincian mengikuti susunan dan aturan main meja.</p>
                                    </div>
                                    <div className="flex shrink-0 flex-wrap items-center justify-end gap-1.5">
                                        {tampilkanJokerOrama && (
                                            <span className={`rounded-lg px-2 py-1 text-[10px] font-bold ring-1 ${memakaiJokerOrama
                                                ? 'bg-amber-50 text-amber-700 ring-amber-200'
                                                : 'bg-slate-100 text-slate-600 ring-slate-200'
                                                }`}>
                                                {memakaiJokerOrama ? 'Pakai joker' : 'Tanpa joker'}
                                            </span>
                                        )}
                                        <span className="rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-600">
                                            Total {hasil.faan ?? 0}
                                        </span>
                                    </div>
                                </div>

                                {daftarFaan.length > 0 ? (
                                    <div className="max-h-56 overflow-y-auto">
                                        <div className="divide-y divide-slate-100">
                                            {daftarFaan.map((detail, index) => {
                                                const pakaiJoker = Number(detail.faan_pakai_joker ?? detail.faan ?? 0);
                                                const tanpaJoker = Number(detail.faan_tanpa_joker ?? detail.faan ?? 0);
                                                const nilaiBerbedaJoker = hasil.mode === 'pb_orama' && pakaiJoker !== tanpaJoker;
                                                const detailPakaiJoker = hasil.mode === 'pb_orama'
                                                    && (typeof detail.memakai_joker === 'boolean'
                                                        ? detail.memakai_joker
                                                        : memakaiJokerOrama);

                                                return (
                                                    <div key={`${detail.label}-${index}`} className="flex items-start justify-between gap-4 px-4 py-2.5">
                                                        <div className="flex min-w-0 items-start gap-2.5">
                                                            <span className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[9px] font-bold text-slate-500">
                                                                {index + 1}
                                                            </span>
                                                            <div className="min-w-0">
                                                                <p className="text-[12px] font-semibold leading-5 text-slate-800">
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
                                                                {detail.nama_faan && detail.nama_faan !== detail.label && (
                                                                    <p className="text-[10px] leading-4 text-slate-500">{detail.label}</p>
                                                                )}
                                                            </div>
                                                        </div>
                                                        <p className="shrink-0 text-[12px] font-bold tabular-nums text-slate-900">+{detail.faan}</p>
                                                    </div>
                                                );
                                            })}
                                        </div>
                                        <div className="space-y-2 border-t border-slate-200 bg-slate-50 px-4 py-2.5">
                                            <div className="flex items-center justify-between gap-3">
                                                <span className="text-[11px] font-semibold text-slate-700">Total {satuan}</span>
                                                <span className="text-sm font-black tabular-nums text-slate-900">{hasil.faan ?? 0}</span>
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
                                    <p className="px-4 py-6 text-center text-[11px] text-slate-500">
                                        Belum ada {satuan} yang terhitung pada aturan ini.
                                    </p>
                                )}
                            </section>

                            {daftarKombinasi.length > 0 && (
                                <section className="mt-3 rounded-2xl border border-slate-200 bg-white p-3">
                                    <h3 className="text-xs font-bold text-slate-800">Kombinasi terbentuk</h3>
                                    <div className="mt-2 space-y-1.5">
                                        {daftarKombinasi.map((kombinasi, index) => (
                                            <div key={`${kombinasi.type}-${index}`} className="flex items-center justify-between gap-2 rounded-xl bg-slate-50/70 px-3 py-2">
                                                <span className={`rounded-full px-2 py-0.5 text-[9px] font-black uppercase tracking-wide ring-1 ${WARNA_TIPE[kombinasi.type] ?? 'bg-slate-100 text-slate-600 ring-slate-200'}`}>
                                                    {kombinasi.type}
                                                </span>
                                                <span className="text-right text-[10px] font-semibold text-slate-700">{kombinasi.label}</span>
                                            </div>
                                        ))}
                                    </div>
                                </section>
                            )}

                            {hasil.message && (
                                <p className="mt-3 text-[10px] leading-relaxed text-slate-500">{hasil.message}</p>
                            )}

                            <DaftarHand
                                className="mt-3"
                                riwayatHand={riwayatHand}
                                kursi={kursi}
                                pratinjau={hasil ? {
                                    ...hasil,
                                    pembagian: pembagianPratinjau,
                                    kursi_pembuang: sumberHasil === 'makan_buangan'
                                        ? (hasil.kursi_pembuang ?? kursiPembuang)
                                        : null,
                                } : null}
                                catatan="Tekan Selesai untuk menyimpan hand ini ke daftar hand meja."
                            />
                        </div>
                    )}
                </div>

                {langkah === 'hasil' && hasil && (
                    <div className="shrink-0 border-t border-slate-200 bg-white/95 px-5 py-3 backdrop-blur">
                        {galat && (
                            <p className="mb-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[10px] font-medium leading-relaxed text-rose-700">
                                {galat}
                            </p>
                        )}
                        {adaPerubahanHasil && (
                            <p className="mb-2 rounded-xl bg-amber-50 px-3 py-2 text-[10px] font-semibold leading-relaxed text-amber-700 ring-1 ring-amber-100">
                                Pilihan berubah. Tekan Hitung Ulang sebelum menyimpan.
                            </p>
                        )}
                        <div className="flex gap-2">
                            <button
                                type="button"
                                onClick={hitungUlangHasil}
                                disabled={memprosesHitung || memprosesSimpan}
                                className={`inline-flex flex-1 items-center justify-center gap-2 rounded-2xl border border-emerald-200 bg-white px-4 py-3 text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-50 ${fokus}`}
                            >
                                {memprosesHitung && (
                                    <span className="h-4 w-4 animate-spin rounded-full border-2 border-emerald-200 border-t-emerald-600" />
                                )}
                                {memprosesHitung ? 'Menghitung...' : 'Hitung Ulang'}
                            </button>
                            <button
                                type="button"
                                onClick={selesaikanHand}
                                disabled={memprosesSimpan || memprosesHitung || adaPerubahanHasil}
                                className={`inline-flex flex-1 items-center justify-center gap-2 rounded-2xl bg-emerald-600 px-4 py-3 text-[11px] font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300 ${fokus}`}
                            >
                                {memprosesSimpan && (
                                    <span className="h-4 w-4 animate-spin rounded-full border-2 border-emerald-200 border-t-white" />
                                )}
                                {memprosesSimpan ? 'Menyimpan...' : 'Selesai'}
                            </button>
                        </div>
                    </div>
                )}

                {kameraAktif && (
                    <div className="absolute inset-0 z-30 flex flex-col bg-slate-950">
                        <div className="flex shrink-0 items-start justify-between gap-3 px-4 pb-3 pt-4">
                            <div className="min-w-0">
                                <p className="text-[10px] font-bold uppercase tracking-widest text-emerald-400">Ambil Foto</p>
                                <p className="mt-0.5 truncate text-xs font-bold text-white">Arahkan kamera ke susunan ubin</p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setKameraAktif(false)}
                                aria-label="Tutup kamera"
                                className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-slate-300 transition hover:bg-white/10 hover:text-white ${fokus}`}
                            >
                                <CloseIcon />
                            </button>
                        </div>

                        <div className="relative min-h-0 flex-1 overflow-hidden bg-black">
                            <video
                                ref={videoRef}
                                autoPlay
                                playsInline
                                muted
                                className="h-full w-full object-cover"
                            />

                            {kameraMemuat && (
                                <div className="absolute inset-0 flex items-center justify-center bg-slate-950/70">
                                    <span className="h-6 w-6 animate-spin rounded-full border-2 border-emerald-200/40 border-t-emerald-400" />
                                </div>
                            )}

                            {kameraGalat && (
                                <div className="absolute inset-0 flex items-center justify-center bg-slate-950/85 p-6 text-center">
                                    <p className="rounded-xl border border-white/15 bg-white/10 px-3 py-2.5 text-[11px] font-medium leading-relaxed text-white">
                                        {kameraGalat}
                                    </p>
                                </div>
                            )}
                        </div>

                        <div className="flex shrink-0 items-center justify-between gap-3 px-4 pb-5 pt-4">
                            <button
                                type="button"
                                onClick={() => setKameraAktif(false)}
                                className={`rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/20 ${fokus}`}
                            >
                                Batal
                            </button>

                            <button
                                type="button"
                                onClick={jepretFoto}
                                disabled={kameraMemuat || Boolean(kameraGalat)}
                                aria-label="Jepret foto"
                                className={`flex h-16 w-16 items-center justify-center rounded-full bg-white text-slate-900 ring-4 ring-emerald-500 transition active:scale-95 disabled:opacity-40 ${fokus}`}
                            >
                                <CameraIcon className="h-7 w-7" />
                            </button>

                            <span className="w-[76px]" aria-hidden="true" />
                        </div>
                    </div>
                )}
            </div>
        </div>,
        document.body,
    );
}
