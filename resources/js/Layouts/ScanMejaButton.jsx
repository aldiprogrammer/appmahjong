import { Link, router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';

const KUNCI_MEJA_TERSIMPAN = 'meja-terpilih';
const EVENT_MEJA_BERUBAH = 'meja-terpilih-berubah';

function ScanIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M7.5 3.75H5.25A1.5 1.5 0 0 0 3.75 5.25V7.5M16.5 3.75h2.25a1.5 1.5 0 0 1 1.5 1.5V7.5M7.5 20.25H5.25a1.5 1.5 0 0 1-1.5-1.5V16.5M16.5 20.25h2.25a1.5 1.5 0 0 0 1.5-1.5V16.5M3.75 12h16.5" />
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

function CornerBrackets() {
    return (
        <>
            <span className="absolute left-0 top-0 h-10 w-10 rounded-tl-2xl border-l-4 border-t-4 border-emerald-400" />
            <span className="absolute right-0 top-0 h-10 w-10 rounded-tr-2xl border-r-4 border-t-4 border-emerald-400" />
            <span className="absolute bottom-0 left-0 h-10 w-10 rounded-bl-2xl border-b-4 border-l-4 border-emerald-400" />
            <span className="absolute bottom-0 right-0 h-10 w-10 rounded-br-2xl border-b-4 border-r-4 border-emerald-400" />
        </>
    );
}

function bacaMejaTersimpan() {
    if (typeof window === 'undefined') {
        return null;
    }

    try {
        const mentah = window.localStorage.getItem(KUNCI_MEJA_TERSIMPAN);
        const data = mentah ? JSON.parse(mentah) : null;

        if (data && (data.kode_meja || data.nama_meja)) {
            return data;
        }
    } catch {
        // Abaikan data localStorage yang rusak.
    }

    return null;
}

function simpanMejaTersimpan(meja) {
    if (typeof window === 'undefined' || !meja) {
        return;
    }

    try {
        window.localStorage.setItem(KUNCI_MEJA_TERSIMPAN, JSON.stringify(meja));
    } catch {
        // Abaikan bila localStorage tidak tersedia.
    }

    window.dispatchEvent(new CustomEvent(EVENT_MEJA_BERUBAH, { detail: meja }));
}

/**
 * Tombol menu utama di tengah bottom navigation.
 * Saat belum ada meja terpilih tampil "Main" dan membuka pemindai QR meja.
 * Setelah QR meja dipindai, menu berubah menjadi "Meja" dengan nomor meja terpilih.
 */
export default function ScanMejaButton({ tampilan = 'tengah' }) {
    const { url, props } = usePage();
    const path = (url ?? '').split('?')[0];
    const [scanOpen, setScanOpen] = useState(false);
    const [kodeManual, setKodeManual] = useState('');
    const [mencari, setMencari] = useState(false);
    const [galatPindai, setGalatPindai] = useState('');
    const [kameraSiap, setKameraSiap] = useState(false);
    const [dukungKamera, setDukungKamera] = useState(false);
    const [mejaAktif, setMejaAktif] = useState(() => bacaMejaTersimpan());

    const videoRef = useRef(null);
    const streamRef = useRef(null);
    const frameRef = useRef(null);
    const berhentiRef = useRef(true);
    const sedangCariRef = useRef(false);
    const kodeTerakhirRef = useRef({ kode: '', waktu: 0 });

    useEffect(() => {
        const perbarui = (event) => {
            if (event?.detail) {
                setMejaAktif(event.detail);
                return;
            }

            setMejaAktif(bacaMejaTersimpan());
        };

        window.addEventListener(EVENT_MEJA_BERUBAH, perbarui);
        window.addEventListener('storage', perbarui);

        return () => {
            window.removeEventListener(EVENT_MEJA_BERUBAH, perbarui);
            window.removeEventListener('storage', perbarui);
        };
    }, []);

    useEffect(() => {
        if (path !== '/meja') {
            return;
        }

        const parameter = new URLSearchParams((url ?? '').split('?')[1] ?? '');
        const kodeDariUrl = parameter.get('meja');

        if (!kodeDariUrl) {
            return;
        }

        const mejaHalaman = props?.mejaTerpilih;

        if (mejaHalaman && (mejaHalaman.kode_meja || mejaHalaman.nama_meja)) {
            simpanMejaTersimpan({
                id: mejaHalaman.id,
                kode_meja: mejaHalaman.kode_meja,
                nama_meja: mejaHalaman.nama_meja,
            });
        }
    }, [path, url, props?.mejaTerpilih]);

    const hentikanKamera = useCallback(() => {
        berhentiRef.current = true;

        if (frameRef.current) {
            cancelAnimationFrame(frameRef.current);
            frameRef.current = null;
        }

        if (streamRef.current) {
            streamRef.current.getTracks().forEach((track) => track.stop());
            streamRef.current = null;
        }

        if (videoRef.current) {
            videoRef.current.srcObject = null;
        }

        setKameraSiap(false);
    }, []);

    const pilihMeja = useCallback(
        (meja) => {
            const dataMeja = {
                id: meja.id,
                kode_meja: meja.kode_meja,
                nama_meja: meja.nama_meja,
            };

            simpanMejaTersimpan(dataMeja);
            setMejaAktif(dataMeja);
            hentikanKamera();
            setScanOpen(false);
            setKodeManual('');
            setGalatPindai('');
            router.visit(`/meja?meja=${encodeURIComponent(meja.kode_meja)}`);
        },
        [hentikanKamera],
    );

    const cariKode = useCallback(
        async (kode) => {
            const bersih = (kode ?? '').trim();

            if (bersih === '') {
                setGalatPindai('Masukkan kode meja terlebih dahulu.');
                return;
            }

            if (sedangCariRef.current) {
                return;
            }

            sedangCariRef.current = true;
            setMencari(true);
            setGalatPindai('');

            try {
                const response = await fetch(`/meja/cari?kode=${encodeURIComponent(bersih)}`, {
                    headers: { Accept: 'application/json' },
                });
                const hasil = await response.json();

                if (hasil.found && hasil.meja) {
                    pilihMeja(hasil.meja);
                } else {
                    setGalatPindai(hasil.message || 'Kode meja tidak ditemukan.');
                }
            } catch {
                setGalatPindai('Gagal memeriksa kode meja. Periksa koneksi lalu coba lagi.');
            } finally {
                sedangCariRef.current = false;
                setMencari(false);
            }
        },
        [pilihMeja],
    );

    const mulaiKamera = useCallback(async () => {
        const didukung =
            typeof navigator !== 'undefined' &&
            Boolean(navigator.mediaDevices?.getUserMedia) &&
            typeof window !== 'undefined' &&
            typeof window.BarcodeDetector !== 'undefined';

        if (!didukung) {
            setDukungKamera(false);
            return;
        }

        setDukungKamera(true);
        setGalatPindai('');
        berhentiRef.current = false;

        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'environment' },
            });

            if (berhentiRef.current) {
                stream.getTracks().forEach((track) => track.stop());
                return;
            }

            streamRef.current = stream;

            if (videoRef.current) {
                videoRef.current.srcObject = stream;
                await videoRef.current.play().catch(() => {});
            }

            setKameraSiap(true);

            const detector = new window.BarcodeDetector({ formats: ['qr_code'] });

            const deteksi = async () => {
                if (berhentiRef.current) {
                    return;
                }

                if (videoRef.current && videoRef.current.readyState >= 2) {
                    try {
                        const kodeTerdeteksi = await detector.detect(videoRef.current);

                        if (kodeTerdeteksi.length > 0) {
                            const nilai = (kodeTerdeteksi[0].rawValue ?? '').trim();
                            const terakhir = kodeTerakhirRef.current;

                            if (nilai !== '' && (nilai !== terakhir.kode || Date.now() - terakhir.waktu > 3000)) {
                                kodeTerakhirRef.current = { kode: nilai, waktu: Date.now() };
                                await cariKode(nilai);
                            }
                        }
                    } catch {
                        // Abaikan frame yang gagal diproses, lanjut ke frame berikutnya.
                    }
                }

                if (!berhentiRef.current) {
                    frameRef.current = requestAnimationFrame(deteksi);
                }
            };

            frameRef.current = requestAnimationFrame(deteksi);
        } catch {
            setDukungKamera(false);
            setGalatPindai('Kamera tidak bisa diakses. Masukkan kode meja secara manual.');
        }
    }, [cariKode]);

    useEffect(() => {
        if (!scanOpen) {
            hentikanKamera();
            return;
        }

        mulaiKamera();

        return () => hentikanKamera();
    }, [scanOpen, mulaiKamera, hentikanKamera]);

    const bukaScan = () => {
        setKodeManual('');
        setGalatPindai('');
        setDukungKamera(false);
        kodeTerakhirRef.current = { kode: '', waktu: 0 };
        setScanOpen(true);
    };

    const tutupScan = () => {
        setScanOpen(false);
        setKodeManual('');
        setGalatPindai('');
    };

    const kirimKodeManual = (event) => {
        event.preventDefault();
        cariKode(kodeManual);
    };

    if (mejaAktif) {
        const kodeMeja = mejaAktif.kode_meja || mejaAktif.nama_meja || '';
        const aktif = path === '/meja';
        const labelMeja = mejaAktif.nama_meja ? `Meja ${mejaAktif.nama_meja}` : `Meja ${kodeMeja}`;

        if (tampilan === 'sidebar') {
            return (
                <Link
                    href={`/meja?meja=${encodeURIComponent(kodeMeja)}`}
                    title={labelMeja}
                    className={`flex items-center gap-3 rounded-2xl px-3 py-2.5 transition ${
                        aktif
                            ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-600/25'
                            : 'bg-white text-slate-700 ring-1 ring-emerald-100 hover:bg-emerald-50 hover:ring-emerald-200'
                    }`}
                >
                    <span
                        className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl px-0.5 text-center text-[9px] font-black leading-tight tracking-tight ${
                            aktif ? 'bg-white/20 text-white' : 'bg-gradient-to-br from-emerald-500 to-emerald-700 text-white shadow-md shadow-emerald-600/25'
                        }`}
                    >
                        <span className="line-clamp-2 break-all">{kodeMeja}</span>
                    </span>
                    <span className="min-w-0 flex-1 text-left leading-tight">
                        <span className="block text-sm font-bold">Meja</span>
                        <span className={`block truncate text-[11px] ${aktif ? 'text-emerald-50/90' : 'text-slate-400'}`}>
                            {mejaAktif.nama_meja || kodeMeja}
                        </span>
                    </span>
                </Link>
            );
        }

        return (
            <Link
                href={`/meja?meja=${encodeURIComponent(kodeMeja)}`}
                title={labelMeja}
                className="group relative -mt-6 flex flex-col items-center gap-1 active:scale-95"
            >
                <span
                    className={`flex h-14 w-14 items-center justify-center rounded-full px-1 text-center text-[11px] font-black leading-tight tracking-tight text-white shadow-xl ring-4 ring-[#f6faf7] transition duration-200 group-hover:scale-105 ${
                        aktif
                            ? 'bg-gradient-to-br from-emerald-600 to-emerald-800 shadow-emerald-600/50'
                            : 'bg-gradient-to-br from-emerald-500 to-emerald-700 shadow-emerald-600/45'
                    }`}
                >
                    <span className="line-clamp-2 break-all">{kodeMeja}</span>
                </span>
                <span className="text-[10px] font-semibold leading-none tracking-wide text-emerald-700">
                    Meja
                </span>
            </Link>
        );
    }

    return (
        <>
            {tampilan === 'sidebar' ? (
                <button
                    type="button"
                    onClick={bukaScan}
                    aria-label="Scan QR Code Meja"
                    className="flex w-full items-center gap-3 rounded-2xl bg-gradient-to-r from-emerald-500 to-emerald-700 px-3 py-2.5 text-left text-white shadow-lg shadow-emerald-600/25 transition hover:from-emerald-600 hover:to-emerald-800 active:scale-[0.98]"
                >
                    <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15">
                        <ScanIcon className="h-5 w-5" />
                    </span>
                    <span className="min-w-0 flex-1 leading-tight">
                        <span className="block text-sm font-bold">Main</span>
                        <span className="block text-[11px] text-emerald-50/85">Scan QR meja</span>
                    </span>
                </button>
            ) : (
                <button
                    type="button"
                    onClick={bukaScan}
                    aria-label="Scan QR Code Meja"
                    className="group relative -mt-6 flex flex-col items-center gap-1 active:scale-95"
                >
                    <span className="flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-emerald-500 to-emerald-700 text-white shadow-xl shadow-emerald-600/45 ring-4 ring-[#f6faf7] transition duration-200 group-hover:scale-105">
                        <ScanIcon className="h-6 w-6" />
                    </span>
                    <span className="text-[10px] font-semibold leading-none tracking-wide text-emerald-700">
                        Main
                    </span>
                </button>
            )}

            {scanOpen && typeof document !== 'undefined' && createPortal(
                <div className="fixed inset-0 z-[100] overflow-hidden bg-black">
                    <video
                        ref={videoRef}
                        playsInline
                        muted
                        autoPlay
                        className={`absolute inset-0 h-full w-full object-cover ${kameraSiap ? 'opacity-100' : 'opacity-0'}`}
                    />

                    {!kameraSiap && (
                        <div className="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-slate-950 px-8 text-center">
                            <ScanIcon className="h-14 w-14 text-slate-600" />
                            <p className="text-sm font-semibold text-white">Kamera tidak tersedia</p>
                            <p className="max-w-xs text-xs leading-relaxed text-slate-400">
                                {dukungKamera
                                    ? 'Menyiapkan kamera...'
                                    : 'Izinkan akses kamera atau masukkan kode meja secara manual di bawah.'}
                            </p>
                        </div>
                    )}

                    <div className="pointer-events-none absolute inset-0 bg-gradient-to-b from-black/70 via-transparent to-black/80" />

                    <div className="absolute inset-x-0 top-0 flex items-center justify-between gap-3 px-4 pt-[max(1rem,env(safe-area-inset-top))]">
                        <button
                            type="button"
                            onClick={tutupScan}
                            aria-label="Tutup"
                            className="flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-white ring-1 ring-white/25 backdrop-blur-md transition hover:bg-white/25"
                        >
                            <CloseIcon />
                        </button>
                        <div className="text-center">
                            <p className="text-sm font-bold text-white">Scan QR Meja</p>
                            <p className="text-[11px] text-white/70">Arahkan kamera ke QR code di meja</p>
                        </div>
                        <span className="h-10 w-10" />
                    </div>

                    <div className="pointer-events-none absolute inset-0 flex items-center justify-center px-8">
                        <div className="relative h-64 w-64 max-h-[45vh] max-w-[70vw]">
                            <CornerBrackets />
                            <span
                                className={`absolute inset-x-3 top-1/2 h-0.5 -translate-y-1/2 bg-emerald-400 shadow-[0_0_14px_3px_rgba(52,211,153,0.75)] ${kameraSiap ? 'animate-pulse' : ''}`}
                            />
                        </div>
                    </div>

                    <div className="absolute inset-x-0 bottom-0 space-y-3 px-4 pb-[max(1rem,env(safe-area-inset-bottom))] pt-4">
                        {galatPindai && (
                            <p className="rounded-xl bg-rose-500/15 px-3 py-2 text-xs font-medium text-rose-200 ring-1 ring-rose-400/40 backdrop-blur-md">
                                {galatPindai}
                            </p>
                        )}

                        <div className="rounded-2xl bg-black/45 p-3 ring-1 ring-white/10 backdrop-blur-md">
                            <p className="mb-2 text-center text-[11px] font-semibold uppercase tracking-wide text-white/60">
                                atau masukkan kode manual
                            </p>
                            <form onSubmit={kirimKodeManual} className="flex items-center gap-2">
                                <input
                                    type="text"
                                    value={kodeManual}
                                    onChange={(event) => setKodeManual(event.target.value)}
                                    placeholder="Contoh: MJ-01"
                                    maxLength={30}
                                    autoCapitalize="characters"
                                    className="min-w-0 flex-1 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2.5 text-sm font-semibold uppercase tracking-wide text-white transition placeholder:font-normal placeholder:normal-case placeholder:tracking-normal placeholder:text-white/40 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/30"
                                />
                                <button
                                    type="submit"
                                    disabled={mencari}
                                    className="shrink-0 rounded-xl bg-emerald-500 px-4 py-2.5 text-sm font-bold text-white shadow-md shadow-emerald-500/30 transition hover:bg-emerald-600 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    {mencari ? 'Memeriksa...' : 'Cek'}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>,
                document.body,
            )}
        </>
    );
}
