import { Head, router, usePoll } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';

const LEBAR_FRAME = 1920;
const TINGGI_FRAME = 1080;

const REFRESH_DETIK = 15;

const appName = import.meta.env.VITE_APP_NAME || 'Mahjong';

const ANIMASI = `
@keyframes tv-muncul {
    from { opacity: 0; transform: translateY(18px); }
    to { opacity: 1; transform: translateY(0); }
}
@keyframes tv-ganti {
    from { opacity: 0; }
    to { opacity: 1; }
}
@keyframes tv-denyut {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.45; transform: scale(0.82); }
}
@keyframes tv-gerak {
    0% { transform: translate3d(0, 0, 0) scale(1); }
    50% { transform: translate3d(-120px, 60px, 0) scale(1.12); }
    100% { transform: translate3d(0, 0, 0) scale(1); }
}
@keyframes tv-kejip {
    0%, 100% { opacity: 0.5; }
    50% { opacity: 1; }
}
@keyframes tv-masuk {
    from { opacity: 0; transform: translateX(90px) scale(0.97); filter: blur(8px); }
    to { opacity: 1; transform: translateX(0) scale(1); filter: blur(0); }
}
@keyframes tv-tirai {
    0% { opacity: 0; }
    12% { opacity: 1; }
    82% { opacity: 1; }
    100% { opacity: 0; }
}
@keyframes tv-sapu {
    0% { transform: translateX(-110%) skewX(-14deg); }
    100% { transform: translateX(110%) skewX(-14deg); }
}
@keyframes tv-label {
    0% { opacity: 0; transform: translateY(26px) scale(0.9); }
    22% { opacity: 1; transform: translateY(0) scale(1); }
    78% { opacity: 1; }
    100% { opacity: 0; transform: translateY(-18px) scale(0.96); }
}
`;

function labelPapan(papan) {
    if (! papan) {
        return 'Layar TV';
    }

    if (papan.kunci.startsWith('peringkat')) {
        return papan.aturan ? `Peringkat ${papan.aturan}` : 'Peringkat';
    }

    if (papan.kunci === 'meja') {
        return 'Meja yang sedang main';
    }

    if (papan.kunci === 'rayain') {
        return 'Hand besar';
    }

    return papan.slide?.judul || 'Promo';
}

function JamTv() {
    const [sekarang, setSekarang] = useState(() => new Date());

    useEffect(() => {
        const id = window.setInterval(() => setSekarang(new Date()), 1000);

        return () => window.clearInterval(id);
    }, []);

    const jam = new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        timeZone: 'Asia/Jakarta',
    }).format(sekarang);

    const tanggal = new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'Asia/Jakarta',
    }).format(sekarang);

    return (
        <div className="text-right">
            <p className="text-6xl font-black leading-none tracking-tight text-white tabular-nums">{jam}</p>
            <p className="mt-2 text-2xl font-medium text-emerald-200/70">{tanggal} WIB</p>
        </div>
    );
}

function TrophyIcon({ className = 'h-16 w-16' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.4} stroke="currentColor">
            <path
                strokeLinecap="round"
                strokeLinejoin="round"
                d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M18.75 4.236c.982.143 1.954.317 2.916.52A6.003 6.003 0 0 1 16.27 9.728m0 0a7.454 7.454 0 0 1-2.495-3.172m0 3.172a7.454 7.454 0 0 1-2.495-3.172"
            />
        </svg>
    );
}

function PapanKosong({ pesan, catatan }) {
    return (
        <div className="flex min-h-0 flex-1 flex-col items-center justify-center gap-6 text-center">
            <span className="flex h-32 w-32 items-center justify-center rounded-full bg-white/5 text-emerald-300/80 ring-1 ring-white/10">
                <TrophyIcon />
            </span>
            <p className="text-5xl font-bold text-white">{pesan}</p>
            {catatan && <p className="text-3xl text-emerald-100/60">{catatan}</p>}
        </div>
    );
}

function PapanPeringkat({ klasemen, periode, vanue, aturan = [], aturanTerpilih = null }) {
    const padat = klasemen.length > 8;
    const duaKolom = klasemen.length > 12;

    const kolom = duaKolom
        ? [
            klasemen.slice(0, Math.ceil(klasemen.length / 2)),
            klasemen.slice(Math.ceil(klasemen.length / 2)),
        ]
        : [klasemen];

    const warnaPeringkat = (peringkat) => {
        if (peringkat === 1) {
            return {
                lencana: 'bg-gradient-to-br from-amber-300 to-amber-500 text-amber-950 shadow-[0_0_36px_rgba(251,191,36,0.45)]',
                baris: 'bg-gradient-to-r from-amber-400/15 to-transparent ring-amber-400/30',
            };
        }

        if (peringkat === 2) {
            return {
                lencana: 'bg-gradient-to-br from-slate-200 to-slate-400 text-slate-900 shadow-[0_0_28px_rgba(203,213,225,0.3)]',
                baris: 'bg-gradient-to-r from-slate-300/12 to-transparent ring-slate-300/25',
            };
        }

        if (peringkat === 3) {
            return {
                lencana: 'bg-gradient-to-br from-amber-600 to-amber-800 text-amber-100 shadow-[0_0_28px_rgba(180,83,9,0.35)]',
                baris: 'bg-gradient-to-r from-amber-700/12 to-transparent ring-amber-700/25',
            };
        }

        return {
            lencana: 'bg-white/10 text-emerald-100/80 ring-1 ring-white/10',
            baris: 'bg-white/[0.04] ring-transparent',
        };
    };

    return (
        <div className="flex min-h-0 flex-1 flex-col">
            <div className="flex items-end justify-between gap-8">
                <div>
                    <p className="flex items-center gap-3 text-2xl font-bold uppercase tracking-[0.3em] text-emerald-400">
                        <span className="inline-block h-2.5 w-2.5 rounded-full bg-emerald-400" style={{ animation: 'tv-kejip 1.6s ease-in-out infinite' }} />
                        Peringkat · {periode.label}
                    </p>
                    <h1
                        className={`mt-3 break-words font-black tracking-tight text-white ${
                            aturanTerpilih
                                ? (aturanTerpilih.length > 22 ? 'text-6xl' : 'text-8xl')
                                : 'text-7xl'
                        }`}
                    >
                        {aturanTerpilih ?? `Klasemen ${vanue?.nama ?? 'Pemain'}`}
                    </h1>

                    {aturanTerpilih ? (
                        <p className="mt-4 text-2xl font-semibold text-emerald-200/55">
                            Klasemen {vanue?.nama ?? 'Pemain'}
                        </p>
                    ) : (
                        aturan.length > 0 && (
                            <div className="mt-4 flex flex-wrap items-center gap-2.5">
                                <span className="text-xl font-bold uppercase tracking-[0.2em] text-emerald-200/45">Aturan aktif</span>
                                {aturan.slice(0, 3).map((nama) => (
                                    <span
                                        key={nama}
                                        className="rounded-full bg-emerald-400/10 px-4 py-1.5 text-xl font-semibold text-emerald-200 ring-1 ring-emerald-400/25"
                                    >
                                        {nama}
                                    </span>
                                ))}
                                {aturan.length > 3 && (
                                    <span className="text-xl font-semibold text-emerald-200/50">+{aturan.length - 3} aturan lainnya</span>
                                )}
                            </div>
                        )
                    )}
                </div>
                <span className="rounded-full bg-white/5 px-6 py-3 text-2xl font-semibold text-emerald-200 ring-1 ring-white/10">
                    {klasemen.length} pemain teratas
                </span>
            </div>

            {klasemen.length === 0 ? (
                <div className="flex flex-1 items-center justify-center">
                    {aturan.length === 0 ? (
                        <PapanKosong
                            pesan="Belum ada aturan mahjong yang aktif."
                            catatan="Nyalakan aturnya di menu Aturan Mahjong, peringkat langsung muncul."
                        />
                    ) : (
                        <PapanKosong
                            pesan="Belum ada hand tercatat di periode ini."
                            catatan={
                                aturanTerpilih
                                    ? `Belum ada hand dengan aturan ${aturanTerpilih} yang masuk peringkat.`
                                    : 'Hanya hand dengan aturan aktif yang masuk peringkat.'
                            }
                        />
                    )}
                </div>
            ) : (
                <div className="mt-8 flex min-h-0 flex-1 flex-col overflow-hidden rounded-[28px] bg-white/[0.04] p-4 ring-1 ring-white/10">
                    <div className={`grid min-h-0 flex-1 gap-6 ${duaKolom ? 'grid-cols-2' : 'grid-cols-1'}`}>
                        {kolom.map((bagian, kolomKe) => (
                            <div key={kolomKe} className="flex min-h-0 flex-col">
                                <div
                                    className={`grid grid-cols-16 gap-4 px-5 font-bold uppercase tracking-[0.16em] text-emerald-200/50 ${
                                        padat ? 'pb-1.5 text-lg' : 'pb-3 text-xl'
                                    }`}
                                >
                                    <span className="col-span-2">#</span>
                                    <span className="col-span-9">Pemain</span>
                                    <span className="col-span-2 text-center">Menang</span>
                                    <span className="col-span-3 text-right">Point</span>
                                </div>

                                <ul className="flex min-h-0 flex-1 flex-col gap-1.5">
                                    {bagian.map((baris) => {
                                        const warna = warnaPeringkat(baris.peringkat);

                                        return (
                                            <li
                                                key={baris.peringkat}
                                                className={`grid min-h-0 flex-1 grid-cols-16 items-center gap-4 rounded-2xl px-5 ring-1 ${warna.baris}`}
                                                style={{ animation: 'tv-muncul 0.5s ease-out both' }}
                                            >
                                                <span
                                                    className={`col-span-2 flex items-center justify-center rounded-xl font-black tabular-nums ${
                                                        padat ? 'h-10 w-10 text-xl' : 'h-16 w-16 text-4xl'
                                                    } ${warna.lencana}`}
                                                >
                                                    {baris.peringkat}
                                                </span>
                                                <span
                                                    className={`col-span-9 truncate font-bold text-white ${padat ? 'text-2xl' : 'text-4xl'}`}
                                                >
                                                    {baris.nama}
                                                </span>
                                                <span
                                                    className={`col-span-2 text-center font-semibold text-emerald-100/60 tabular-nums ${
                                                        padat ? 'text-xl' : 'text-3xl'
                                                    }`}
                                                >
                                                    {baris.total_kemenangan}
                                                </span>
                                                <span
                                                    className={`col-span-3 text-right font-black text-emerald-300 tabular-nums ${
                                                        padat ? 'text-2xl' : 'text-5xl'
                                                    }`}
                                                >
                                                    {baris.point}
                                                </span>
                                            </li>
                                        );
                                    })}
                                </ul>
                            </div>
                        ))}
                    </div>
                </div>
            )}
        </div>
    );
}

function PapanMeja({ meja }) {
    const tampil = meja.slice(0, 6);

    return (
        <div className="flex min-h-0 flex-1 flex-col">
            <p className="flex items-center gap-3 text-2xl font-bold uppercase tracking-[0.3em] text-emerald-400">
                <span className="inline-block h-2.5 w-2.5 rounded-full bg-emerald-400" style={{ animation: 'tv-kejip 1.6s ease-in-out infinite' }} />
                Semua meja
            </p>
            <h1 className="mt-3 text-6xl font-black tracking-tight text-white">
                Meja yang sedang main
                {meja.length > tampil.length && (
                    <span className="ml-4 text-3xl font-semibold text-emerald-200/50">+{meja.length - tampil.length} meja lagi</span>
                )}
            </h1>

            {tampil.length === 0 ? (
                <div className="flex flex-1 items-center justify-center">
                    <PapanKosong pesan="Belum ada meja yang main." catatan="Meja muncul di sini begitu sesi dibuka." />
                </div>
            ) : (
                <div className="mt-7 grid min-h-0 flex-1 grid-cols-3 content-start gap-5 overflow-hidden">
                    {tampil.map((sesi, indeks) => (
                        <div
                            key={`${sesi.kode_meja}-${sesi.nama_meja}`}
                            className="rounded-[28px] p-7 ring-1 ring-white/10"
                            style={{
                                animation: 'tv-muncul 0.5s ease-out both',
                                animationDelay: `${indeks * 70}ms`,
                                backgroundImage:
                                    'linear-gradient(140deg, rgba(16,185,129,0.16) 0%, rgba(255,255,255,0.04) 45%, rgba(255,255,255,0.02) 100%)',
                            }}
                        >
                            <div className="flex items-center justify-between gap-4">
                                <p className="truncate text-4xl font-black tracking-tight text-white">{sesi.nama_meja}</p>
                                <span className="shrink-0 rounded-full bg-emerald-400/15 px-4 py-1.5 text-2xl font-bold text-emerald-300 ring-1 ring-emerald-400/30">
                                    {sesi.jumlah_hand} hand
                                </span>
                            </div>
                            <div className="mt-4 h-px bg-white/10" />
                            <p className="mt-4 text-xl text-emerald-100/60">
                                {sesi.pemenang_terakhir ? 'Terakhir menang' : 'Belum ada hand tercatat'}
                            </p>
                            {sesi.pemenang_terakhir && (
                                <p className="mt-1 truncate text-2xl font-bold text-white">{sesi.pemenang_terakhir}</p>
                            )}
                            {sesi.aturan_terakhir && (
                                <p className="mt-2 truncate text-xl font-medium text-emerald-200/70">{sesi.aturan_terakhir}</p>
                            )}
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}

function PapanSlide({ slide }) {
    return (
        <div className="relative min-h-0 w-full flex-1 overflow-hidden rounded-[32px] bg-slate-950 ring-1 ring-white/10">
            <img src={slide.gambar_url} alt={slide.judul ?? 'Slide promo'} className="h-full w-full object-cover" />
            <div className="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent" />
            <div className="absolute inset-x-0 bottom-0 p-16">
                <span className="rounded-full bg-emerald-400/20 px-6 py-2 text-2xl font-bold uppercase tracking-[0.2em] text-emerald-300 ring-1 ring-emerald-400/40">
                    Promo
                </span>
                {slide.judul && <p className="mt-6 text-7xl font-black leading-tight text-white drop-shadow">{slide.judul}</p>}
            </div>
        </div>
    );
}

function PapanRayain({ rayain }) {
    return (
        <div className="relative flex min-h-0 flex-1 flex-col items-center justify-center gap-5 text-center">
            <span className="rounded-full bg-emerald-400/15 px-8 py-3 text-3xl font-black uppercase tracking-[0.35em] text-emerald-300 ring-1 ring-emerald-400/40">
                Hand besar!
            </span>
            <p
                className="text-9xl font-black tracking-tight text-white drop-shadow-[0_0_60px_rgba(16,185,129,0.55)]"
                style={{ animation: 'tv-muncul 0.6s ease-out both' }}
            >
                {rayain.nama}
            </p>
            <p className="text-8xl font-black text-emerald-300 tabular-nums">+{rayain.point} point</p>
            {rayain.aturan && <p className="text-3xl text-emerald-100/70">{rayain.aturan}</p>}
            {rayain.pada && <p className="text-2xl text-emerald-100/40">Tercatat pukul {rayain.pada} WIB</p>}
        </div>
    );
}

export default function TvIndex({
    pengaturan = {},
    periode = { key: 'today', label: 'HARI INI' },
    klasemen_per_aturan = [],
    meja = [],
    slides = [],
    rayain = null,
    vanue = null,
    aturan = [],
}) {
    const [skala, setSkala] = useState(1);
    const [zoomKhusus, setZoomKhusus] = useState(null);
    const [rotasiBoleh, setRotasiBoleh] = useState(true);
    const [indeks, setIndeks] = useState(0);
    const [transisi, setTransisi] = useState(null);
    const pertamaRef = useRef(true);

    usePoll(REFRESH_DETIK * 1000, {
        only: ['pengaturan', 'periode', 'klasemen_per_aturan', 'meja', 'slides', 'rayain', 'aturan', 'diperbarui_pada'],
    });

    useEffect(() => {
        const hitung = () =>
            setSkala(Math.min(window.innerWidth / LEBAR_FRAME, window.innerHeight / TINGGI_FRAME));

        hitung();
        window.addEventListener('resize', hitung);

        return () => window.removeEventListener('resize', hitung);
    }, []);

    useEffect(() => {
        const params = new URLSearchParams(window.location.search);
        const zoom = Number(params.get('zoom'));

        if (zoom > 0) {
            setZoomKhusus(zoom);
        }

        if (params.get('rotate') === '0') {
            setRotasiBoleh(false);
        }

        const period = params.get('period');

        if (period && period !== periode.key) {
            router.reload({ data: { period } });
        }

        // Hanya dibaca sekali saat layar TV dibuka.
    }, []);

    const papan = useMemo(() => {
        const daftar = [];

        if (rayain) {
            daftar.push({ kunci: 'rayain' });
        }

        if (pengaturan.papan_peringkat) {
            if (klasemen_per_aturan.length === 0) {
                daftar.push({ kunci: 'peringkat', aturan: null, klasemen: [] });
            } else {
                klasemen_per_aturan.forEach((item) =>
                    daftar.push({
                        kunci: `peringkat-${item.aturan}`,
                        aturan: item.aturan,
                        klasemen: item.klasemen,
                    }),
                );
            }
        }

        if (pengaturan.papan_meja && meja.length > 0) {
            daftar.push({ kunci: 'meja' });
        }

        if (pengaturan.slide_aktif) {
            slides.forEach((slide) => daftar.push({ kunci: `slide-${slide.id}`, slide }));
        }

        return daftar;
    }, [pengaturan, klasemen_per_aturan, meja, slides, rayain]);

    const rotasiAktif = rotasiBoleh && pengaturan.rotasi_otomatis && papan.length > 1;

    useEffect(() => {
        if (! rotasiAktif) {
            return undefined;
        }

        const id = window.setInterval(
            () => setIndeks((sebelumnya) => (sebelumnya + 1) % papan.length),
            Math.max(1, pengaturan.detik_rotasi) * 1000,
        );

        return () => window.clearInterval(id);
    }, [rotasiAktif, papan.length, pengaturan.detik_rotasi]);

    useEffect(() => {
        setIndeks((sebelumnya) => (sebelumnya < papan.length ? sebelumnya : 0));
    }, [papan.length]);

    const papanSekarang = papan.length > 0 ? papan[Math.min(indeks, papan.length - 1)] : null;
    const kunciPapan = papanSekarang?.kunci ?? 'kosong';

    // Tampilkan efek tirai + label papan tiap kali layar berganti halaman.
    useEffect(() => {
        if (pertamaRef.current) {
            pertamaRef.current = false;
            return undefined;
        }

        setTransisi({ token: Date.now(), label: labelPapan(papanSekarang) });
        const id = window.setTimeout(() => setTransisi(null), 1100);

        return () => window.clearTimeout(id);
    }, [kunciPapan]);

    const zoom = zoomKhusus ?? pengaturan.zoom ?? 100;

    const isiPapan = () => {
        if (! papanSekarang) {
            return (
                <PapanKosong
                    pesan="Layar TV belum diatur."
                    catatan="Buka panel admin, lalu menu Layar TV."
                />
            );
        }

        if (papanSekarang.kunci.startsWith('peringkat')) {
            return (
                <PapanPeringkat
                    klasemen={papanSekarang.klasemen}
                    periode={periode}
                    vanue={vanue}
                    aturan={papanSekarang.aturan ? [papanSekarang.aturan] : aturan}
                    aturanTerpilih={papanSekarang.aturan}
                />
            );
        }

        if (papanSekarang.kunci === 'meja') {
            return <PapanMeja meja={meja} />;
        }

        if (papanSekarang.kunci === 'rayain') {
            return <PapanRayain rayain={rayain} />;
        }

        return <PapanSlide slide={papanSekarang.slide} />;
    };

    return (
        <>
            <Head title="Layar TV" />

            <style>{ANIMASI}</style>

            <div className="fixed inset-0 overflow-hidden bg-[#04100c]">
                {/* Cahaya latar */}
                <div className="pointer-events-none absolute inset-0">
                    <div
                        className="absolute -left-40 -top-40 h-[700px] w-[700px] rounded-full bg-emerald-500/25 blur-[140px]"
                        style={{ animation: 'tv-gerak 18s ease-in-out infinite' }}
                    />
                    <div
                        className="absolute -bottom-52 right-0 h-[620px] w-[620px] rounded-full bg-teal-400/18 blur-[150px]"
                        style={{ animation: 'tv-gerak 22s ease-in-out infinite reverse' }}
                    />
                    <div
                        className="absolute inset-0 opacity-[0.35]"
                        style={{
                            backgroundImage:
                                'linear-gradient(rgba(52,211,153,0.07) 1px, transparent 1px), linear-gradient(90deg, rgba(52,211,153,0.07) 1px, transparent 1px)',
                            backgroundSize: '72px 72px',
                        }}
                    />
                </div>

                <div
                    className="absolute left-1/2 top-1/2 overflow-hidden rounded-[8px] bg-[#061512] shadow-[0_60px_160px_rgba(0,0,0,0.65)] ring-1 ring-white/10"
                    style={{
                        width: LEBAR_FRAME,
                        height: TINGGI_FRAME,
                        transform: `translate(-50%, -50%) scale(${skala})`,
                    }}
                >
                    <div
                        className="absolute inset-0 flex flex-col"
                        style={{
                            transform: `scale(${zoom / 100})`,
                            transformOrigin: 'center',
                        }}
                    >
                        <header className="flex items-center justify-between border-b border-white/10 bg-white/[0.03] px-20 py-9">
                            <div className="flex items-center gap-7">
                                {vanue?.logo_url && (
                                    <span className="flex h-24 w-24 items-center justify-center rounded-3xl bg-white/10 p-2.5 ring-1 ring-white/15">
                                        <img
                                            src={vanue.logo_url}
                                            alt={vanue.nama ?? ''}
                                            className="h-full w-full rounded-2xl object-contain"
                                        />
                                    </span>
                                )}
                                <div>
                                    <p className="flex items-center gap-3 text-xl font-bold uppercase tracking-[0.3em] text-emerald-300/80">
                                        <span
                                            className="inline-block h-2.5 w-2.5 rounded-full bg-red-500"
                                            style={{ animation: 'tv-denyut 1.4s ease-in-out infinite' }}
                                        />
                                        Live
                                    </p>
                                    <p className="mt-1 text-5xl font-black tracking-tight text-white">
                                        {vanue?.nama ?? appName}
                                    </p>
                                </div>
                            </div>

                            <div className="flex items-center gap-8">
                                <span className="rounded-full bg-white/5 px-6 py-3 text-2xl font-semibold text-emerald-200 ring-1 ring-white/10">
                                    {appName}
                                </span>
                                <JamTv />
                            </div>
                        </header>

                        <main className="flex min-h-0 flex-1 flex-col px-20 py-12">
                            <div
                                key={kunciPapan}
                                className="flex min-h-0 flex-1 flex-col"
                                style={{ animation: 'tv-masuk 0.75s cubic-bezier(0.22, 1, 0.36, 1) both' }}
                            >
                                {isiPapan()}
                            </div>
                        </main>

                        <footer className="flex items-center justify-between border-t border-white/10 bg-white/[0.03] px-20 py-6 text-xl text-emerald-100/45">
                            <p className="font-semibold">powered by {appName}</p>
                            <p className="flex items-center gap-6">
                                <span className="inline-block h-2 w-2 rounded-full bg-emerald-400" style={{ animation: 'tv-kejip 1.6s ease-in-out infinite' }} />
                                Diperbarui otomatis tiap {REFRESH_DETIK} detik
                                {papan.length > 1 && rotasiAktif ? ` · Ganti papan tiap ${pengaturan.detik_rotasi} dtk` : ''}
                            </p>
                        </footer>

                        {transisi && (
                            <div
                                key={transisi.token}
                                className="pointer-events-none absolute inset-0 z-30 flex items-center justify-center overflow-hidden"
                                style={{ animation: 'tv-tirai 1.1s ease-in-out both' }}
                            >
                                <div className="absolute inset-0 bg-[#04100c]/55" />
                                <div
                                    className="absolute inset-y-0 left-0 w-1/2 bg-gradient-to-r from-transparent via-emerald-400/30 to-transparent"
                                    style={{ animation: 'tv-sapu 0.9s cubic-bezier(0.4, 0, 0.2, 1) both' }}
                                />
                                <div
                                    className="relative flex items-center gap-5 rounded-full border border-emerald-300/50 bg-emerald-400/15 px-12 py-5 shadow-[0_0_80px_rgba(16,185,129,0.45)] backdrop-blur-md"
                                    style={{ animation: 'tv-label 1.1s ease-in-out both' }}
                                >
                                    <span className="inline-block h-3 w-3 rounded-full bg-emerald-300" />
                                    <span className="text-2xl font-bold uppercase tracking-[0.3em] text-emerald-200/80">
                                        Halaman berikutnya
                                    </span>
                                    <span className="text-4xl font-black tracking-tight text-white">{transisi.label}</span>
                                </div>
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}
