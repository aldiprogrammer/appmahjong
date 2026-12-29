import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import UserLayout from '../../Layouts/UserLayout';
import ModalTambahPemain from '../../Components/ModalTambahPemain';
import ModalPanggilStaff from '../../Components/ModalPanggilStaff';
import ModalSiapaMenang from '../../Components/ModalSiapaMenang';
import ModalDetailHand from '../../Components/ModalDetailHand';
import ModalSelesaiMain from '../../Components/ModalSelesaiMain';
import DaftarHand from '../../Components/DaftarHand';
import PilihAturanModal from '../../Components/PilihAturanModal';

function MejaIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 8.25h16.5M5.25 8.25v10.5M18.75 8.25v10.5M7.5 18.75h9M6 8.25V6a2.25 2.25 0 0 1 2.25-2.25h7.5A2.25 2.25 0 0 1 18 6v2.25" />
        </svg>
    );
}

function TrophyIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0" />
        </svg>
    );
}

function RefreshIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8M21 3v5h-5" />
        </svg>
    );
}

function BellIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0M3.124 7.5A8.969 8.969 0 0 1 5.292 3m13.416 0a8.969 8.969 0 0 1 2.168 4.5" />
        </svg>
    );
}

function FoodIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 11.25h16.5a8.25 8.25 0 0 1-16.5 0ZM9 7.5c0-1.2 1.25-1.6 1.25-2.75M13.75 7.5c0-1.2 1.25-1.6 1.25-2.75" />
        </svg>
    );
}

function AturanIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5A3.375 3.375 0 0 0 10.125 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125v-2.625M9 11.25h6M9 15h6" />
        </svg>
    );
}

const arahKursi = ['Utara', 'Barat', 'Timur', 'Selatan'];
const singkatanArahKursi = ['N', 'W', 'E', 'S'];
const POSISI_ANGIN_PUTARAN = [
    { value: 'z1', label: 'Timur', hanzi: '東' },
    { value: 'z2', label: 'Selatan', hanzi: '南' },
    { value: 'z3', label: 'Barat', hanzi: '西' },
    { value: 'z4', label: 'Utara', hanzi: '北' },
];

function RingkasanSesi({ ringkasan, modeOrma = false }) {
    const totalHand = Number(ringkasan?.total_hand ?? 0);
    const pemain = Array.isArray(ringkasan?.pemain) ? ringkasan.pemain : [];

    if (totalHand <= 0) {
        return null;
    }

    const faanTertinggi = ringkasan?.tertinggi_faan ?? null;
    const poinTertinggi = ringkasan?.tertinggi_points ?? null;
    const satuanFaan = modeOrma ? 'poin' : 'faan';
    const gayaPeringkat = [
        'bg-amber-400 text-white',
        'bg-slate-300 text-slate-800',
        'bg-orange-300 text-orange-950',
    ];

    return (
        <div className="rounded-2xl border border-emerald-100 bg-emerald-50/40 p-3">
            <div className="flex items-start justify-between gap-2">
                <div className="min-w-0">
                    <h3 className="text-xs font-black text-slate-800">Ringkasan Sesi</h3>
                    <p className="mt-0.5 text-[10px] font-medium text-slate-500">
                        {totalHand} hand &middot; {pemain.length} pemain
                    </p>
                </div>
                <div className="shrink-0 space-y-0.5 text-right text-[9px] font-semibold leading-relaxed text-slate-500">
                    {faanTertinggi && (
                        <p>
                            {modeOrma ? 'Poin tertinggi' : 'Faan tertinggi'} <span className="font-black text-emerald-700">{faanTertinggi.nilai}</span>
                            <span className="block max-w-[130px] truncate">{faanTertinggi.nama_pemenang}</span>
                        </p>
                    )}
                    {poinTertinggi && poinTertinggi.nilai > 0 && (
                        <p>
                            {modeOrma ? 'Total poin tertinggi' : 'Poin tertinggi'} <span className="font-black text-emerald-700">{poinTertinggi.nilai}</span>
                            <span className="block max-w-[130px] truncate">{poinTertinggi.nama_pemenang}</span>
                        </p>
                    )}
                </div>
            </div>

            {pemain.length > 0 && (
                <div className="mt-2.5 space-y-1.5">
                    {pemain.slice(0, 3).map((item, index) => (
                        <div
                            key={`${item.pengguna_id ?? 'nama'}-${item.nama}-${index}`}
                            className="flex items-center gap-2 rounded-xl bg-white px-2.5 py-2 ring-1 ring-emerald-100/80"
                        >
                            <span
                                className={`flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[10px] font-black ${
                                    gayaPeringkat[index] ?? 'bg-emerald-50 text-emerald-700'
                                }`}
                            >
                                {index + 1}
                            </span>
                            <span className="min-w-0 flex-1">
                                <span className="block truncate text-[11px] font-bold text-slate-800">{item.nama}</span>
                                <span className="block text-[9px] font-medium text-slate-400">
                                    {Number(item.menang ?? 0)}x menang
                                </span>
                            </span>
                            <span className="shrink-0 text-right leading-tight">
                                <span className="block text-[11px] font-black tabular-nums text-emerald-700">
                                    {Number(item.total_faan ?? 0)} {satuanFaan}
                                </span>
                                <span className="block text-[9px] font-semibold tabular-nums text-slate-500">
                                    {Number(item.total_points ?? 0)} poin
                                </span>
                            </span>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}

const gayaKursi = [
    {
        ring: 'ring-emerald-400',
        badge: 'bg-emerald-500',
        kartu: 'border-emerald-100 bg-white',
    },
    {
        ring: 'ring-sky-400',
        badge: 'bg-sky-500',
        kartu: 'border-sky-100 bg-white',
    },
    {
        ring: 'ring-cyan-400',
        badge: 'bg-cyan-500',
        kartu: 'border-cyan-100 bg-white',
    },
    {
        ring: 'ring-violet-400',
        badge: 'bg-violet-500',
        kartu: 'border-violet-100 bg-white',
    },
];

function AvatarKursi({ kursi, indeks }) {
    const gaya = gayaKursi[indeks % gayaKursi.length];
    const inisial = kursi.nama?.trim().charAt(0).toUpperCase() || 'P';

    if (kursi.avatar) {
        return (
            <img
                src={kursi.avatar}
                alt={kursi.nama}
                referrerPolicy="no-referrer"
                className={`h-11 w-11 shrink-0 rounded-full object-cover ring-2 ring-offset-2 ring-offset-white ${gaya.ring}`}
            />
        );
    }

    return (
        <span
            className={`flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-sm font-black text-white shadow-sm ring-2 ring-offset-2 ring-offset-white ${gaya.badge} ${gaya.ring}`}
        >
            {inisial}
        </span>
    );
}

function Kursi({ kursi, indeks, meja, onKlikKosong, onHapus, modeAksi, terpilih, sedangDisorot, onPilihKursi }) {
    const arah = arahKursi[indeks % arahKursi.length];

    if (!kursi) {
        const nonaktif = Boolean(modeAksi);

        return (
            <button
                type="button"
                disabled={nonaktif}
                onClick={() => {
                    if (!nonaktif) {
                        onKlikKosong(indeks);
                    }
                }}
                aria-label={`Kursi ${arah} (${indeks + 1}) kosong, tambah pemain`}
                className={`group flex w-full flex-col items-center gap-1 rounded-2xl border-2 border-dashed border-emerald-200 bg-emerald-50/50 p-2 text-center transition duration-200 ${
                    nonaktif
                        ? 'cursor-not-allowed opacity-40'
                        : 'hover:-translate-y-0.5 hover:border-emerald-400 hover:bg-emerald-50 active:scale-95'
                }`}
            >
                <span className="flex h-11 w-11 items-center justify-center overflow-hidden rounded-full bg-white text-emerald-300 shadow-sm ring-1 ring-emerald-100 transition group-hover:text-emerald-400 group-hover:ring-emerald-300">
                    <svg xmlns="http://www.w3.org/2000/svg" className="h-7 w-7" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" aria-hidden="true">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0" />
                    </svg>
                </span>
                <span className="text-[10px] font-bold leading-tight text-emerald-700">Kursi {arah}</span>
                <span className="text-[8px] leading-tight text-slate-400">Kosong · Tambah pemain</span>
            </button>
        );
    }

    const gaya = gayaKursi[indeks % gayaKursi.length];
    const dealerAktif = Boolean(kursi.dealer) || Boolean(sedangDisorot);
    const poinKursi = Number(kursi.points ?? 0);

    return (
        <div
            className={`relative flex w-full flex-col items-center gap-1 rounded-2xl border p-2 text-center shadow-sm transition duration-150 ${gaya.kartu} ${
                dealerAktif
                    ? 'ring-2 ring-amber-400 ring-offset-2 ring-offset-white'
                    : terpilih
                        ? 'ring-2 ring-sky-500 ring-offset-2 ring-offset-white'
                        : kursi.saya
                            ? 'ring-2 ring-emerald-400'
                            : ''
            }`}
        >
            {!modeAksi && kursi.sumber === 'manual' && kursi.id_pemain && (
                <button
                    type="button"
                    onClick={() => onHapus(kursi)}
                    aria-label={`Hapus ${kursi.nama} dari kursi`}
                    title="Hapus pemain"
                    className="absolute -right-1.5 -top-1.5 z-20 flex h-5 w-5 items-center justify-center rounded-full bg-white text-slate-400 shadow ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" className="h-3 w-3" fill="none" viewBox="0 0 24 24" strokeWidth={2.4} stroke="currentColor">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            )}

            {modeAksi && (
                <button
                    type="button"
                    onClick={() => onPilihKursi(indeks)}
                    aria-label={
                        modeAksi === 'tukar'
                            ? `Pilih ${kursi.nama} di kursi ${arah} untuk ditukar posisinya`
                            : `Jadikan ${kursi.nama} di kursi ${arah} sebagai dealer`
                    }
                    aria-pressed={terpilih}
                    className={`absolute inset-0 z-10 rounded-2xl transition active:scale-95 ${
                        terpilih ? 'bg-sky-500/10' : 'hover:bg-emerald-500/5'
                    }`}
                >
                    <span className="sr-only">Pilih {kursi.nama}</span>
                </button>
            )}

            <span
                className="flex h-4 w-4 items-center justify-center rounded-full bg-slate-100 text-[8px] font-extrabold text-slate-500"
                title={arah}
                aria-label={arah}
            >
                {singkatanArahKursi[indeks % singkatanArahKursi.length]}
            </span>
            <AvatarKursi kursi={kursi} indeks={indeks} />
            <span className="w-full truncate text-[10px] font-bold leading-tight text-slate-800" title={kursi.nama}>
                {kursi.nama}
            </span>
            <span
                className="inline-flex max-w-full items-center justify-center rounded-full bg-emerald-50 px-1.5 py-0.5 text-[8px] font-extrabold leading-none tabular-nums text-emerald-700 ring-1 ring-emerald-200/80"
                title={`Point ${kursi.nama}`}
            >
                <span className="truncate">{poinKursi.toLocaleString('id-ID')} poin</span>
            </span>
            {dealerAktif ? (
                <span className="rounded-full bg-amber-500 px-1.5 py-0.5 text-[8px] font-bold uppercase tracking-wide text-white shadow-sm">
                    Dealer
                </span>
            ) : kursi.saya ? (
                <span className="rounded-full bg-emerald-600 px-1.5 py-0.5 text-[8px] font-bold uppercase tracking-wide text-white">
                    Kamu
                </span>
            ) : kursi.tipe === 'tamu' ? (
                <span className="rounded-full bg-amber-50 px-1.5 py-0.5 text-[8px] font-bold uppercase tracking-wide text-amber-700 ring-1 ring-amber-100">
                    Tamu
                </span>
            ) : kursi.sumber === 'manual' ? (
                <span className="rounded-full bg-emerald-50 px-1.5 py-0.5 text-[8px] font-bold uppercase tracking-wide text-emerald-700 ring-1 ring-emerald-100">
                    Member
                </span>
            ) : (
                <span className="text-[8px] leading-tight text-slate-400">
                    {kursi.jam_mulai} - {kursi.jam_selesai}
                </span>
            )}
        </div>
    );
}

function MejaVisual({
    meja,
    kursi,
    onKlikKosong,
    onHapus,
    modeAksi,
    kursiPilih,
    dealerSorot,
    onPilihKursi,
}) {
    const propertiKursi = (indeks) => ({
        meja,
        onKlikKosong,
        onHapus,
        modeAksi,
        terpilih: kursiPilih === indeks,
        sedangDisorot: dealerSorot === indeks,
        onPilihKursi,
    });

    return (
        <div className="mx-auto grid w-full max-w-sm grid-cols-[minmax(0,1fr)_112px_minmax(0,1fr)] grid-rows-[auto_auto_auto] items-center gap-2.5">
            <div className="col-start-2 row-start-1">
                <Kursi kursi={kursi[0]} indeks={0} {...propertiKursi(0)} />
            </div>
            <div className="col-start-1 row-start-2">
                <Kursi kursi={kursi[1]} indeks={1} {...propertiKursi(1)} />
            </div>

            <div className="relative col-start-2 row-start-2 flex aspect-square items-center justify-center self-center overflow-hidden rounded-[1.75rem] border-[6px] border-emerald-950/15 bg-gradient-to-br from-emerald-500 via-emerald-600 to-emerald-800 shadow-xl shadow-emerald-900/25">
                <div
                    className="pointer-events-none absolute inset-0 opacity-[0.12]"
                    style={{
                        backgroundImage: 'radial-gradient(circle, #ffffff 1px, transparent 1px)',
                        backgroundSize: '11px 11px',
                    }}
                />
                <div className="pointer-events-none absolute -right-5 -top-5 h-16 w-16 rounded-full bg-white/10" />
                <div className="pointer-events-none absolute -bottom-6 -left-5 h-16 w-16 rounded-full bg-lime-300/15 blur-lg" />

                <div className="relative flex flex-col items-center text-white">
                    <span className="flex h-9 w-7 items-center justify-center rounded-lg border-b-[3px] border-emerald-950/30 bg-gradient-to-b from-white to-emerald-50 text-base font-black leading-none text-rose-600 shadow-md">
                        中
                    </span>
                    <p className="mt-1.5 max-w-full truncate px-1 text-[11px] font-black leading-tight" title={meja.nama_meja}>
                        {meja.nama_meja}
                    </p>
                    <p className="text-[8px] font-semibold tracking-wide text-emerald-100">{meja.kode_meja}</p>
                </div>
            </div>

            <div className="col-start-3 row-start-2">
                <Kursi kursi={kursi[2]} indeks={2} {...propertiKursi(2)} />
            </div>
            <div className="col-start-2 row-start-3">
                <Kursi kursi={kursi[3]} indeks={3} {...propertiKursi(3)} />
            </div>
        </div>
    );
}

export default function Meja({
    pengguna = null,
    mejas = [],
    mejaTerpilih = null,
    kursi = [],
    sesiMeja = null,
    sudahDuduk = false,
    jumlahKosong = 0,
    panggilanStaffTerakhir = null,
    pesan_url = '/pesan',
    aturan_url = '/aturan',
    aturan_main_aktif = [],
    kondisi_tangan = [],
}) {
    const { flash } = usePage().props;
    const daftarMeja = Array.isArray(mejas) ? mejas : [];
    const daftarKursi = Array.isArray(kursi) ? kursi : [];
    const daftarAturanMain = Array.isArray(aturan_main_aktif) ? aturan_main_aktif : [];
    const [kursiModal, setKursiModal] = useState(null);
    const [panggilStaffTerbuka, setPanggilStaffTerbuka] = useState(false);
    const [panggilanAktif, setPanggilanAktif] = useState(panggilanStaffTerakhir);
    const [modalAturanTerbuka, setModalAturanTerbuka] = useState(false);
    const [modalSiapaMenangTerbuka, setModalSiapaMenangTerbuka] = useState(false);
    const [modalSelesaiMain, setModalSelesaiMain] = useState(false);
    const [memprosesSelesai, setMemprosesSelesai] = useState(false);
    const [riwayatHand, setRiwayatHand] = useState(() => (Array.isArray(sesiMeja?.hands) ? sesiMeja.hands : []));
    const [ringkasanSesi, setRingkasanSesi] = useState(sesiMeja?.ringkasan ?? null);
    const [detailHand, setDetailHand] = useState(null);
    const [memprosesAturan, setMemprosesAturan] = useState(false);
    const [galatAturan, setGalatAturan] = useState('');
    const modeOrma = mejaTerpilih?.mode_aturan === 'pb_orama';
    const [modeAksi, setModeAksi] = useState(null);
    const [kursiPilih, setKursiPilih] = useState(null);
    const [mengocok, setMengocok] = useState(false);
    const [dealerSorot, setDealerSorot] = useState(null);
    const [galatAksi, setGalatAksi] = useState('');
    const [memproses, setMemproses] = useState(false);
    const [galatSesi, setGalatSesi] = useState('');
    const [infoPersetujuan, setInfoPersetujuan] = useState(null);
    const [roundWind, setRoundWind] = useState(mejaTerpilih?.round_wind ?? 'z1');
    const [memprosesAnginPutaran, setMemprosesAnginPutaran] = useState(false);
    const [galatAnginPutaran, setGalatAnginPutaran] = useState('');
    const timerKocokRef = useRef(null);
    const lanjutKeSiapaMenangRef = useRef(false);

    const indeksTerisi = daftarKursi
        .map((item, indeks) => (item ? indeks : null))
        .filter((indeks) => indeks !== null);

    const hentikanTimerKocok = () => {
        if (timerKocokRef.current) {
            clearInterval(timerKocokRef.current);
            timerKocokRef.current = null;
        }
    };

    useEffect(() => {
        return () => hentikanTimerKocok();
    }, []);

    useEffect(() => {
        hentikanTimerKocok();
        setModeAksi(null);
        setKursiPilih(null);
        setMengocok(false);
        setDealerSorot(null);
        setGalatAksi('');
        setMemproses(false);
        setModalAturanTerbuka(false);
        setModalSiapaMenangTerbuka(false);
        setModalSelesaiMain(false);
        setMemprosesSelesai(false);
        setDetailHand(null);
        setMemprosesAturan(false);
        setGalatAturan('');
        setRiwayatHand(Array.isArray(sesiMeja?.hands) ? sesiMeja.hands : []);
        setRingkasanSesi(sesiMeja?.ringkasan ?? null);
        setGalatSesi('');
        setInfoPersetujuan(null);
        lanjutKeSiapaMenangRef.current = false;
    }, [mejaTerpilih?.id, sesiMeja]);

    useEffect(() => {
        setRoundWind(mejaTerpilih?.round_wind ?? 'z1');
        setGalatAnginPutaran('');
    }, [mejaTerpilih?.id, mejaTerpilih?.round_wind]);

    useEffect(() => {
        setPanggilanAktif(panggilanStaffTerakhir);
    }, [panggilanStaffTerakhir]);

    const catatRiwayatHand = (data) => {
        if (!mejaTerpilih || !data?.sesi) {
            return;
        }

        setRiwayatHand(Array.isArray(data.sesi.hands) ? data.sesi.hands : []);
        setRingkasanSesi(data.sesi.ringkasan ?? null);
        setGalatSesi('');
        setInfoPersetujuan(
            data?.persetujuan?.pesan
                ? { berhasil: Boolean(data.persetujuan.dibuat), pesan: data.persetujuan.pesan }
                : null,
        );
    };

    const selesaikanSesi = () => {
        if (!mejaTerpilih || memprosesSelesai) {
            return;
        }

        setMemprosesSelesai(true);
        setGalatSesi('');
        router.delete(`/meja/${mejaTerpilih.id}/sesi`, {
            preserveScroll: true,
            onSuccess: () => {
                setModalSelesaiMain(false);
                setRiwayatHand([]);
                setRingkasanSesi(null);
                setDetailHand(null);
                setInfoPersetujuan(null);
            },
            onError: () => {
                setGalatSesi('Gagal menyelesaikan sesi. Coba lagi.');
            },
            onFinish: () => {
                setMemprosesSelesai(false);
            },
        });
    };

    const hapusPemain = (item) => {
        if (!mejaTerpilih || !item?.id_pemain || memproses || mengocok || modeAksi) {
            return;
        }

        router.delete(`/meja/${mejaTerpilih.id}/pemain/${item.id_pemain}`, {
            preserveScroll: true,
        });
    };

    const pilihMode = (mode) => {
        if (memproses || mengocok) {
            return;
        }

        if (mode === 'tukar' && indeksTerisi.length < 2) {
            setGalatAksi('Butuh minimal dua pemain di meja untuk menukar posisi.');
            return;
        }

        if (mode === 'dealer' && indeksTerisi.length === 0) {
            setGalatAksi('Belum ada pemain di meja.');
            return;
        }

        setGalatAksi('');
        setKursiPilih(null);
        setModeAksi((sebelumnya) => (sebelumnya === mode ? null : mode));
    };

    const batalMode = () => {
        if (memproses) {
            return;
        }

        setModeAksi(null);
        setKursiPilih(null);
        setGalatAksi('');
    };

    const pilihKursi = (indeks) => {
        if (!mejaTerpilih || memproses || mengocok || !modeAksi) {
            return;
        }

        if (!daftarKursi[indeks]) {
            return;
        }

        setGalatAksi('');

        if (modeAksi === 'dealer') {
            setMemproses(true);
            router.post(
                `/meja/${mejaTerpilih.id}/dealer`,
                { kursi: indeks },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setModeAksi(null);
                        setKursiPilih(null);
                    },
                    onError: (errors) => {
                        setGalatAksi(errors?.kursi ?? 'Gagal menentukan dealer. Coba lagi.');
                    },
                    onFinish: () => setMemproses(false),
                },
            );
            return;
        }

        if (modeAksi === 'tukar') {
            if (kursiPilih === null) {
                setKursiPilih(indeks);
                return;
            }

            if (kursiPilih === indeks) {
                setKursiPilih(null);
                return;
            }

            setMemproses(true);
            router.post(
                `/meja/${mejaTerpilih.id}/tukar-kursi`,
                { kursi_a: kursiPilih, kursi_b: indeks },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setModeAksi(null);
                        setKursiPilih(null);
                    },
                    onError: (errors) => {
                        setGalatAksi(
                            errors?.kursi ??
                                errors?.kursi_a ??
                                errors?.kursi_b ??
                                'Gagal menukar posisi. Coba lagi.',
                        );
                        setKursiPilih(null);
                    },
                    onFinish: () => setMemproses(false),
                },
            );
        }
    };

    const kocokDealer = () => {
        if (!mejaTerpilih || memproses || mengocok) {
            return;
        }

        if (indeksTerisi.length === 0) {
            setGalatAksi('Belum ada pemain di meja untuk dikocok.');
            return;
        }

        setGalatAksi('');
        setModeAksi(null);
        setKursiPilih(null);
        setMengocok(true);
        hentikanTimerKocok();

        let putaran = 0;
        const mulai = Date.now();
        setDealerSorot(indeksTerisi[0]);

        timerKocokRef.current = setInterval(() => {
            putaran += 1;
            setDealerSorot(indeksTerisi[putaran % indeksTerisi.length]);

            if (Date.now() - mulai >= 1200) {
                hentikanTimerKocok();
                router.post(
                    `/meja/${mejaTerpilih.id}/dealer/kocok`,
                    {},
                    {
                        preserveScroll: true,
                        onError: (errors) => {
                            setGalatAksi(errors?.kursi ?? 'Gagal mengocok dealer. Coba lagi.');
                        },
                        onFinish: () => {
                            setMengocok(false);
                            setDealerSorot(null);
                        },
                    },
                );
            }
        }, 110);
    };

    const pilihAturanMain = (nilai) => {
        if (!mejaTerpilih || memprosesAturan) {
            return;
        }

        const lanjutKeSiapaMenang = lanjutKeSiapaMenangRef.current;
        lanjutKeSiapaMenangRef.current = false;

        setGalatAturan('');
        setMemprosesAturan(true);

        router.post(
            `/meja/${mejaTerpilih.id}/aturan-main`,
            { aturan_id: nilai },
            {
                preserveScroll: true,
                onSuccess: () => {
                    if (lanjutKeSiapaMenang) {
                        setModalSiapaMenangTerbuka(true);
                    }
                },
                onError: (errors) => {
                    setGalatAturan(errors?.aturan_id ?? 'Gagal menyimpan aturan main. Coba lagi.');
                },
                onFinish: () => setMemprosesAturan(false),
            },
        );
    };

    const pilihAnginPutaran = (nilai) => {
        if (!mejaTerpilih || memprosesAnginPutaran || roundWind === nilai) {
            return;
        }

        const sebelumnya = roundWind;
        setRoundWind(nilai);
        setGalatAnginPutaran('');
        setMemprosesAnginPutaran(true);

        router.post(
            `/meja/${mejaTerpilih.id}/angin-putaran`,
            { round_wind: nilai },
            {
                preserveScroll: true,
                onError: (errors) => {
                    setRoundWind(sebelumnya);
                    setGalatAnginPutaran(errors?.round_wind ?? 'Gagal menyimpan angin putaran. Coba lagi.');
                },
                onFinish: () => setMemprosesAnginPutaran(false),
            },
        );
    };

    const aturanDipilih = daftarAturanMain.find(
        (item) => String(item.label ?? '').toLowerCase() === String(mejaTerpilih?.aturan_main_terpilih ?? '').toLowerCase(),
    ) ?? null;
    const namaAturanDipilih = mejaTerpilih?.aturan_main_terpilih || aturanDipilih?.label || null;
    const adaPemain = daftarKursi.some(Boolean);
    const adaDealer = daftarKursi.some((item) => Boolean(item?.dealer));

    const bukaSiapaMenang = () => {
        if (!adaPemain) {
            return;
        }

        if (!adaDealer) {
            setGalatAksi('Tentukan dealer terlebih dahulu sebelum menghitung pemenang.');
            return;
        }

        if (!namaAturanDipilih) {
            lanjutKeSiapaMenangRef.current = true;
            setGalatAturan('');
            setModalAturanTerbuka(true);
            return;
        }

        lanjutKeSiapaMenangRef.current = false;
        setModalSiapaMenangTerbuka(true);
    };

    return (
        <>
            <Head title="Meja" />

            <header className="relative overflow-hidden rounded-b-[2.25rem] bg-gradient-to-br from-emerald-800 via-emerald-700 to-teal-700 px-5 pb-16 pt-7 text-white shadow-lg shadow-emerald-950/20 lg:px-10 lg:pb-20 lg:pt-8">
                <div
                    className="pointer-events-none absolute inset-0 opacity-[0.08]"
                    style={{
                        backgroundImage: 'radial-gradient(circle, #ffffff 1px, transparent 1px)',
                        backgroundSize: '16px 16px',
                    }}
                />
                <div className="pointer-events-none absolute -right-14 -top-16 h-48 w-48 rounded-full bg-emerald-300/20 blur-2xl" />
                <div className="pointer-events-none absolute -bottom-24 -left-16 h-56 w-56 rounded-full bg-teal-300/15 blur-2xl" />
                <div className="pointer-events-none absolute right-16 top-20 h-2 w-2 rounded-full bg-amber-300/70" />
                <div className="pointer-events-none absolute right-24 top-12 h-1.5 w-1.5 rounded-full bg-white/50" />

                <div className="relative flex items-start justify-between gap-4">
                    <div className="flex min-w-0 items-center gap-3.5">
                        <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 shadow-inner ring-1 ring-white/25 backdrop-blur-sm">
                            <MejaIcon className="h-6 w-6" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-emerald-200/90">
                                Area Bermain
                            </p>
                            <h1 className="mt-0.5 text-2xl font-black leading-tight tracking-tight">
                                Meja Main
                            </h1>
                            <p className="mt-1 text-[11px] leading-snug text-emerald-50/85">
                                Pantau meja, kursi, dan sesi main secara langsung.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={() => router.reload({ preserveScroll: true })}
                        aria-label="Muat ulang"
                        title="Muat ulang"
                        className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-emerald-50 ring-1 ring-white/20 backdrop-blur-sm transition hover:bg-white/20 hover:text-white active:scale-95"
                    >
                        <RefreshIcon />
                    </button>
                </div>

                <div className="relative mt-5 flex flex-wrap items-center gap-2">
                    {mejaTerpilih ? (
                        <span className="inline-flex max-w-full items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[10px] font-bold text-white ring-1 ring-white/20 backdrop-blur-sm">
                            <span className="h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-300" />
                            <span className="truncate">
                                {mejaTerpilih.nama_meja}
                                {mejaTerpilih.vanue_nama ? ` · ${mejaTerpilih.vanue_nama}` : ''}
                            </span>
                        </span>
                    ) : (
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[10px] font-bold text-white ring-1 ring-white/20 backdrop-blur-sm">
                            <span className="h-1.5 w-1.5 rounded-full bg-amber-300" />
                            Pilih meja untuk mulai
                        </span>
                    )}
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-950/25 px-3 py-1 text-[10px] font-semibold text-emerald-50 ring-1 ring-white/10">
                        {daftarMeja.length} meja tersedia
                    </span>
                </div>
            </header>

            <main className="relative -mt-10 space-y-4 px-5 pb-32 sm:pb-28 lg:grid lg:grid-cols-2 lg:gap-5 lg:space-y-0 lg:px-10 lg:pb-12">
                {(flash?.success || flash?.success_panggilan || flash?.error) && (
                    <div
                        className={`flex items-start gap-3 rounded-2xl border px-4 py-3 text-sm shadow-sm lg:col-span-2 ${
                            flash?.error
                                ? 'border-rose-200 bg-white text-rose-700'
                                : 'border-emerald-200 bg-white text-emerald-800'
                        }`}
                    >
                        <p className="font-medium leading-relaxed">
                            {flash.error ?? flash.success ?? flash.success_panggilan}
                        </p>
                    </div>
                )}

                {daftarMeja.length > 1 && (
                    <section className="lg:col-span-2">
                        <div className="mb-2 flex items-center justify-between">
                            <h2 className="text-xs font-bold text-slate-700">Pilih Meja</h2>
                            <span className="text-[10px] text-slate-400">{daftarMeja.length} meja</span>
                        </div>
                        <div className="-mx-5 flex snap-x gap-2 overflow-x-auto px-5 pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                            {daftarMeja.map((meja) => {
                                const aktif = mejaTerpilih && String(meja.id) === String(mejaTerpilih.id);

                                return (
                                    <Link
                                        key={meja.id}
                                        href={`/meja?meja=${encodeURIComponent(meja.kode_meja)}`}
                                        preserveScroll
                                        className={`shrink-0 snap-start rounded-2xl border px-3 py-2 text-left transition active:scale-95 ${
                                            aktif
                                                ? 'border-emerald-500 bg-emerald-600 text-white shadow-md shadow-emerald-600/25'
                                                : 'border-emerald-100 bg-white text-slate-700 shadow-sm hover:border-emerald-300 hover:bg-emerald-50'
                                        }`}
                                    >
                                        <span className="block text-[11px] font-bold leading-tight">{meja.nama_meja}</span>
                                        <span className={`block text-[9px] leading-tight ${aktif ? 'text-emerald-100' : 'text-slate-400'}`}>
                                            {meja.vanue_nama ?? 'Tanpa venue'}
                                        </span>
                                    </Link>
                                );
                            })}
                        </div>
                    </section>
                )}

                {mejaTerpilih && (
                    <div className="grid grid-cols-3 gap-2 lg:col-span-2">
                        <Link
                            href={pesan_url || `/pesan?meja=${encodeURIComponent(mejaTerpilih.kode_meja)}`}
                            className="group flex flex-col items-center gap-1.5 rounded-2xl border border-emerald-100 bg-white px-1.5 py-2.5 text-center shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md active:scale-95"
                        >
                            <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-md shadow-orange-500/30 transition duration-200 group-hover:scale-105">
                                <FoodIcon className="h-4 w-4" />
                            </span>
                            <span className="leading-tight">
                                <span className="block text-[10px] font-bold text-slate-800">Pesan Makanan</span>
                                <span className="mt-0.5 block text-[8px] leading-snug text-slate-500">Makanan & minuman</span>
                            </span>
                        </Link>

                        <button
                            type="button"
                            onClick={() => setPanggilStaffTerbuka(true)}
                            className={`group flex flex-col items-center gap-1.5 rounded-2xl border px-1.5 py-2.5 text-center shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md active:scale-95 ${
                                panggilanAktif
                                    ? 'border-emerald-300 bg-emerald-50 hover:border-emerald-400'
                                    : 'border-emerald-100 bg-white hover:border-emerald-300'
                            }`}
                        >
                            <span className="relative flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-md shadow-emerald-500/30 transition duration-200 group-hover:scale-105">
                                <BellIcon className="h-4 w-4" />
                                {panggilanAktif && (
                                    <span className="absolute -right-1 -top-1 flex h-3.5 w-3.5 items-center justify-center rounded-full bg-white text-emerald-600 shadow ring-1 ring-emerald-200">
                                        <svg xmlns="http://www.w3.org/2000/svg" className="h-2 w-2" fill="none" viewBox="0 0 24 24" strokeWidth={3} stroke="currentColor">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    </span>
                                )}
                            </span>
                            <span className="leading-tight">
                                <span className={`block text-[10px] font-bold ${panggilanAktif ? 'text-emerald-700' : 'text-slate-800'}`}>
                                    {panggilanAktif ? 'Staff Dipanggil' : 'Panggil Staff'}
                                </span>
                                <span className={`mt-0.5 block text-[8px] leading-snug ${panggilanAktif ? 'text-emerald-600' : 'text-slate-500'}`}>
                                    {panggilanAktif ? `Pukul ${panggilanAktif.jam_panggilan ?? '-'}` : 'Bantuan & layanan'}
                                </span>
                            </span>
                        </button>

                        <Link
                            href={aturan_url || '/aturan'}
                            className="group flex flex-col items-center gap-1.5 rounded-2xl border border-emerald-100 bg-white px-1.5 py-2.5 text-center shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md active:scale-95"
                        >
                            <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-sky-400 to-blue-500 text-white shadow-md shadow-sky-500/30 transition duration-200 group-hover:scale-105">
                                <AturanIcon className="h-4 w-4" />
                            </span>
                            <span className="leading-tight">
                                <span className="block text-[10px] font-bold text-slate-800">Aturan</span>
                                <span className="mt-0.5 block text-[8px] leading-snug text-slate-500">Tata tertib main</span>
                            </span>
                        </Link>
                    </div>
                )}

                {mejaTerpilih ? (
                    <section className="rounded-3xl border border-emerald-100 bg-white p-4 shadow-lg shadow-emerald-900/5 sm:p-5">
                        <div className="mb-4 flex items-center justify-between gap-3">
                            <div className="flex min-w-0 items-center gap-2.5">
                                <span className="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-emerald-900 text-white shadow-sm">
                                    {mejaTerpilih.vanue_logo_url ? (
                                        <img
                                            src={mejaTerpilih.vanue_logo_url}
                                            alt={mejaTerpilih.vanue_nama ?? 'Venue'}
                                            className="h-full w-full object-cover"
                                        />
                                    ) : (
                                        <MejaIcon className="h-4 w-4" />
                                    )}
                                </span>
                                <div className="min-w-0">
                                    <p className="truncate text-[11px] font-bold text-slate-800">{mejaTerpilih.vanue_nama ?? 'Venue'}</p>
                                    <p className="text-[9px] font-semibold uppercase tracking-wide text-emerald-600">Meja {mejaTerpilih.nama_meja}</p>
                                </div>
                            </div>
                            <span className="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[9px] font-bold uppercase tracking-wide text-emerald-700 ring-1 ring-emerald-100">
                                <span className={`h-1.5 w-1.5 rounded-full ${jumlahKosong > 0 ? 'bg-emerald-500' : 'bg-amber-500'}`} />
                                {jumlahKosong > 0 ? `${jumlahKosong} kosong` : 'Penuh'}
                            </span>
                        </div>

                        <MejaVisual
                            meja={mejaTerpilih}
                            kursi={daftarKursi}
                            onKlikKosong={(indeks) => {
                                if (!modeAksi && !mengocok && !memproses) {
                                    setKursiModal(indeks);
                                }
                            }}
                            onHapus={hapusPemain}
                            modeAksi={modeAksi}
                            kursiPilih={kursiPilih}
                            dealerSorot={dealerSorot}
                            onPilihKursi={pilihKursi}
                        />

                        <div className="mt-4 space-y-2">
                            <div className="grid grid-cols-3 gap-2">
                                <button
                                    type="button"
                                    onClick={() => pilihMode('tukar')}
                                    disabled={indeksTerisi.length < 2 || memproses || mengocok}
                                    className={`rounded-xl border px-2 py-2.5 text-[11px] font-bold transition active:scale-95 disabled:cursor-not-allowed disabled:opacity-50 ${
                                        modeAksi === 'tukar'
                                            ? 'border-sky-500 bg-sky-500 text-white shadow-md shadow-sky-500/25'
                                            : 'border-emerald-200 bg-white text-emerald-700 hover:border-emerald-300 hover:bg-emerald-50'
                                    }`}
                                >
                                    Tukar Posisi
                                </button>
                                <button
                                    type="button"
                                    onClick={() => pilihMode('dealer')}
                                    disabled={indeksTerisi.length === 0 || memproses || mengocok}
                                    className={`rounded-xl border px-2 py-2.5 text-[11px] font-bold transition active:scale-95 disabled:cursor-not-allowed disabled:opacity-50 ${
                                        modeAksi === 'dealer'
                                            ? 'border-amber-500 bg-amber-500 text-white shadow-md shadow-amber-500/25'
                                            : 'border-emerald-200 bg-white text-emerald-700 hover:border-emerald-300 hover:bg-emerald-50'
                                    }`}
                                >
                                    Tentukan Dealer
                                </button>
                                <button
                                    type="button"
                                    onClick={kocokDealer}
                                    disabled={indeksTerisi.length === 0 || memproses || mengocok}
                                    className="rounded-xl border border-emerald-200 bg-gradient-to-r from-emerald-500 to-emerald-700 px-2 py-2.5 text-[11px] font-bold text-white shadow-md shadow-emerald-600/25 transition hover:from-emerald-600 hover:to-emerald-800 active:scale-95 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    {mengocok ? 'Mengocok...' : 'Kocok Dealer'}
                                </button>
                            </div>

                            {modeAksi && (
                                <div className="flex items-center justify-between gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 px-3 py-2">
                                    <p className="text-[11px] font-semibold leading-relaxed text-emerald-800">
                                        {modeAksi === 'tukar'
                                            ? kursiPilih === null
                                                ? 'Pilih pemain pertama yang ingin ditukar posisinya.'
                                                : 'Pilih pemain kedua untuk bertukar posisi.'
                                            : 'Klik pemain yang akan dijadikan dealer. Klik dealer yang sama untuk menghapus.'}
                                    </p>
                                    <button
                                        type="button"
                                        onClick={batalMode}
                                        disabled={memproses}
                                        className="shrink-0 rounded-lg border border-emerald-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-50 disabled:opacity-50"
                                    >
                                        Batal
                                    </button>
                                </div>
                            )}

                            {galatAksi && (
                                <p className="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-medium leading-relaxed text-rose-700">
                                    {galatAksi}
                                </p>
                            )}
                        </div>

                        <div className="mt-4 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-3">
                            <div className="flex items-center justify-between gap-2">
                                <p className="text-[10px] font-bold uppercase tracking-wide text-emerald-700">
                                    Angin Putaran Meja
                                </p>
                                <span className="rounded-full bg-white px-2 py-0.5 text-[9px] font-bold text-emerald-700 ring-1 ring-emerald-100">
                                    Default Timur
                                </span>
                            </div>
                            <div className="mt-2 grid grid-cols-4 gap-2" role="group" aria-label="Pilih angin putaran meja">
                                {POSISI_ANGIN_PUTARAN.map((item) => (
                                    <button
                                        key={item.value}
                                        type="button"
                                        onClick={() => pilihAnginPutaran(item.value)}
                                        disabled={memprosesAnginPutaran || mengocok || Boolean(modeAksi)}
                                        aria-pressed={roundWind === item.value}
                                        className={`rounded-xl border px-2 py-2 text-center transition active:scale-95 disabled:cursor-not-allowed disabled:opacity-60 ${roundWind === item.value
                                            ? 'border-emerald-500 bg-emerald-600 text-white shadow-md shadow-emerald-600/25'
                                            : 'border-emerald-200 bg-white text-slate-700 hover:border-emerald-300 hover:bg-emerald-50'
                                            }`}
                                    >
                                        <span className={`block text-base font-black leading-none ${roundWind === item.value ? 'text-white' : 'text-emerald-700'}`}>
                                            {item.hanzi}
                                        </span>
                                        <span className={`mt-1 block text-[10px] font-bold ${roundWind === item.value ? 'text-emerald-50' : 'text-slate-500'}`}>
                                            {item.label}
                                        </span>
                                    </button>
                                ))}
                            </div>
                            <p className="mt-1.5 text-[10px] leading-relaxed text-slate-500">
                                Dipakai untuk menghitung Pong angin putaran saat mencatat pemenang.
                            </p>
                            {galatAnginPutaran && (
                                <p className="mt-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[10px] font-medium leading-relaxed text-rose-700">
                                    {galatAnginPutaran}
                                </p>
                            )}
                        </div>

                        <div className="mt-5 text-center">
                            <p className="text-[15px] font-bold leading-snug text-slate-800">
                                Meja {mejaTerpilih.nama_meja}
                                <span className="mx-1.5 text-emerald-300">&middot;</span>
                                {sudahDuduk ? 'Kamu sedang duduk di meja ini.' : 'Kamu belum duduk di meja ini.'}
                            </p>
                            <p className="mx-auto mt-1.5 max-w-xs text-xs leading-relaxed text-slate-500">
                                {jumlahKosong > 0
                                    ? `Ada ${jumlahKosong} kursi kosong. Klik kursi kosong untuk tambah pemain lewat scan QR, member, atau tamu.`
                                    : sudahDuduk
                                        ? 'Semua kursi sudah terisi. Selamat bermain!'
                                        : 'Semua kursi sedang terisi. Coba lagi nanti atau pilih meja lain.'}
                            </p>

                            <Link
                                href="/ranking"
                                className="mt-4 inline-flex items-center justify-center gap-2 rounded-xl border-2 border-emerald-200 bg-white px-4 py-2.5 text-xs font-bold text-emerald-700 transition hover:border-emerald-300 hover:bg-emerald-50 active:scale-95"
                            >
                                <TrophyIcon />
                                Lihat peringkat
                            </Link>
                        </div>
                    </section>
                ) : (
                    <section className="flex flex-col items-center rounded-3xl border border-emerald-100 bg-white px-6 py-12 text-center shadow-sm">
                        <span className="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-500">
                            <MejaIcon className="h-7 w-7" />
                        </span>
                        <h2 className="mt-4 text-sm font-bold text-slate-800">Belum ada meja</h2>
                        <p className="mt-1 max-w-xs text-xs leading-relaxed text-slate-500">
                            Data meja akan muncul di sini setelah ditambahkan admin.
                        </p>
                    </section>
                )}

                {mejaTerpilih && (
                    <section className="rounded-3xl border border-emerald-100 bg-white p-4 shadow-lg shadow-emerald-900/5">
                        {namaAturanDipilih ? (
                            <div className="flex items-center justify-between gap-3">
                                <div className="flex min-w-0 items-center gap-3">
                                    <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-md shadow-emerald-500/25">
                                        <AturanIcon className="h-5 w-5" />
                                    </span>
                                    <div className="min-w-0">
                                        <p className="text-[10px] font-bold uppercase tracking-widest text-emerald-600">Aturan Main</p>
                                        <p className="mt-0.5 truncate text-sm font-bold leading-snug text-slate-800" title={namaAturanDipilih}>
                                            {namaAturanDipilih}
                                        </p>
                                        <p className="mt-0.5 text-[10px] leading-snug text-slate-500">
                                            Aturan yang berlaku di meja ini.
                                        </p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setModalAturanTerbuka(true)}
                                    disabled={memprosesAturan}
                                    className="shrink-0 rounded-xl border border-emerald-200 bg-white px-3 py-2 text-[10px] font-bold text-emerald-700 transition hover:border-emerald-300 hover:bg-emerald-50 active:scale-95 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    Ganti Aturan
                                </button>
                            </div>
                        ) : (
                            <button
                                type="button"
                                onClick={() => setModalAturanTerbuka(true)}
                                disabled={memprosesAturan}
                                className="group flex w-full items-center gap-3 text-left transition active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-md shadow-emerald-500/25 transition group-hover:scale-105">
                                    <AturanIcon className="h-5 w-5" />
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="block text-sm font-bold leading-snug text-slate-800">Tentukan Aturan Main</span>
                                    <span className="mt-0.5 block text-[10px] leading-snug text-slate-500">
                                        Belum ada aturan yang dipilih. Ketuk untuk memilih aturan aktif.
                                    </span>
                                </span>
                                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 transition group-hover:bg-emerald-100">
                                    <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
                                        <path strokeLinecap="round" strokeLinejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                    </svg>
                                </span>
                            </button>
                        )}

                        {galatAturan && (
                            <p className="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-medium leading-relaxed text-rose-700">
                                {galatAturan}
                            </p>
                        )}
                    </section>
                )}

                {mejaTerpilih && (
                    <section className="rounded-3xl border border-emerald-100 bg-white p-4 shadow-lg shadow-emerald-900/5">
                        {ringkasanSesi?.total_hand > 0 && <RingkasanSesi ringkasan={ringkasanSesi} modeOrma={modeOrma} />}
                        <DaftarHand
                            className={ringkasanSesi?.total_hand > 0 ? 'mt-3' : ''}
                            riwayatHand={riwayatHand}
                            kursi={daftarKursi}
                            onDetail={setDetailHand}
                        />
                        {(riwayatHand.length > 0 || (ringkasanSesi?.total_hand ?? 0) > 0) && (
                            <button
                                type="button"
                                onClick={() => setModalSelesaiMain(true)}
                                disabled={memprosesSelesai || mengocok || Boolean(modeAksi)}
                                className="mt-3 flex w-full items-center justify-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-xs font-bold text-rose-600 transition hover:border-rose-300 hover:bg-rose-100 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                                Selesai Main
                            </button>
                        )}
                        {galatSesi && (
                            <p className="mt-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[10px] font-medium leading-relaxed text-rose-700">
                                {galatSesi}
                            </p>
                        )}
                        {infoPersetujuan && (
                            <p
                                className={`mt-2 rounded-xl border px-3 py-2 text-[10px] font-medium leading-relaxed ${
                                    infoPersetujuan.berhasil
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                        : 'border-amber-200 bg-amber-50 text-amber-700'
                                }`}
                            >
                                {infoPersetujuan.pesan}
                            </p>
                        )}
                    </section>
                )}

                {!pengguna && (
                    <div className="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm lg:col-span-2">
                        <p className="text-sm font-bold text-slate-800">Masuk untuk ikut main</p>
                        <p className="mt-0.5 text-xs leading-relaxed text-slate-500">
                            Daftar akun atau masuk dengan nomor WhatsApp dan email yang terdaftar.
                        </p>
                        <div className="mt-3 flex gap-2">
                            <Link
                                href="/register"
                                className="flex-1 rounded-xl bg-emerald-600 px-4 py-2.5 text-center text-xs font-bold text-white transition hover:bg-emerald-700"
                            >
                                Daftar
                            </Link>
                            <Link
                                href="/login"
                                className="flex-1 rounded-xl border border-emerald-200 bg-white px-4 py-2.5 text-center text-xs font-bold text-emerald-700 transition hover:bg-emerald-50"
                            >
                                Masuk
                            </Link>
                        </div>
                    </div>
                )}

                <p className="pt-2 text-center text-[11px] text-slate-400 lg:col-span-2">
                    Hanya untuk hitung poin, bukan judi.
                </p>
                <p className="text-center text-[11px] text-slate-400 lg:col-span-2">
                    Mahjong Medan &middot; Booking mudah, main nyaman
                </p>
            </main>

            {mejaTerpilih && (
                <div className="pointer-events-none fixed inset-x-0 bottom-[calc(env(safe-area-inset-bottom)+5.5rem)] z-30 mx-auto w-full max-w-md px-5">
                    <button
                        type="button"
                        onClick={bukaSiapaMenang}
                        disabled={!adaPemain || !adaDealer}
                        className="group pointer-events-auto flex w-full items-center gap-3 rounded-2xl bg-gradient-to-r from-emerald-600 via-emerald-600 to-teal-600 px-4 py-3.5 text-left text-white shadow-xl shadow-emerald-900/30 ring-1 ring-white/30 transition hover:from-emerald-700 hover:to-teal-700 active:scale-[0.99] disabled:cursor-not-allowed disabled:from-slate-300 disabled:to-slate-400 disabled:shadow-lg"
                    >
                        <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/25">
                            <TrophyIcon className="h-5 w-5" />
                        </span>
                        <span className="min-w-0 flex-1">
                            <span className="block text-sm font-black leading-snug">Siapa yang Menang</span>
                            <span className={`mt-0.5 block text-[10px] leading-snug ${adaPemain && adaDealer ? 'text-emerald-50/85' : 'text-white/80'}`}>
                                {!adaPemain
                                    ? 'Tambahkan pemain ke kursi terlebih dahulu.'
                                    : !adaDealer
                                        ? 'Tentukan dealer terlebih dahulu sebelum menghitung pemenang.'
                                        : namaAturanDipilih
                                            ? `Pilih pemenang, susun ubin atau foto, lalu hitung total ${modeOrma ? 'poin' : 'faan'}.`
                                            : 'Pilih aturan main terlebih dahulu sebelum menghitung pemenang.'}
                            </span>
                        </span>
                        <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/15 ring-1 ring-white/20 transition group-hover:bg-white/25">
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </span>
                    </button>
                </div>
            )}

            {mejaTerpilih && kursiModal !== null && (
                <ModalTambahPemain
                    key={`${mejaTerpilih.id}-${kursiModal}`}
                    meja={mejaTerpilih}
                    kursi={kursiModal}
                    onTutup={() => setKursiModal(null)}
                />
            )}

            {mejaTerpilih && panggilStaffTerbuka && (
                <ModalPanggilStaff
                    meja={mejaTerpilih}
                    panggilanAktif={panggilanAktif}
                    onTutup={() => setPanggilStaffTerbuka(false)}
                />
            )}

            <PilihAturanModal
                open={modalAturanTerbuka}
                onClose={() => {
                    lanjutKeSiapaMenangRef.current = false;
                    setModalAturanTerbuka(false);
                }}
                title="Pilih Aturan Main"
                subtitle="Pilih aturan main aktif yang berlaku di meja ini."
                options={daftarAturanMain}
                value={aturanDipilih?.value ?? null}
                onSelect={pilihAturanMain}
            />

            {mejaTerpilih && (
                <ModalSiapaMenang
                    open={modalSiapaMenangTerbuka}
                    onClose={() => setModalSiapaMenangTerbuka(false)}
                    meja={mejaTerpilih}
                    kursi={daftarKursi}
                    roundWind={roundWind}
                    onSelesai={catatRiwayatHand}
                    riwayatHand={riwayatHand}
                    kondisiTangan={kondisi_tangan}
                />
            )}

            <ModalSelesaiMain
                open={modalSelesaiMain}
                ringkasan={ringkasanSesi}
                modeOrma={modeOrma}
                memproses={memprosesSelesai}
                onLanjut={() => setModalSelesaiMain(false)}
                onSelesai={selesaikanSesi}
            />

            <ModalDetailHand hand={detailHand} onClose={() => setDetailHand(null)} />
        </>
    );
}

Meja.layout = (page) => <UserLayout>{page}</UserLayout>;
