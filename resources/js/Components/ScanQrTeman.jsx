import { useCallback, useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';

function ScanIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M7.5 3.75H5.25A1.5 1.5 0 0 0 3.75 5.25V7.5M16.5 3.75h2.25a1.5 1.5 0 0 1 1.5 1.5V7.5M7.5 20.25H5.25a1.5 1.5 0 0 1-1.5-1.5V16.5M16.5 20.25h2.25a1.5 1.5 0 0 0 1.5-1.5V16.5M3.75 12h16.5" />
        </svg>
    );
}

function CloseIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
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

/**
 * Pemindai QR kode pengguna. QR berisi kode pengguna mentah dari menu Profil,
 * namun komponen ini juga menerima masukan manual bila kamera tidak tersedia.
 */
export default function ScanQrTeman({ open, onClose, onKode }) {
    const [kodeManual, setKodeManual] = useState('');
    const [kameraSiap, setKameraSiap] = useState(false);
    const [dukungKamera, setDukungKamera] = useState(false);
    const [galat, setGalat] = useState('');
    const [memproses, setMemproses] = useState(false);

    const videoRef = useRef(null);
    const streamRef = useRef(null);
    const frameRef = useRef(null);
    const berhentiRef = useRef(true);
    const sedangProsesRef = useRef(false);
    const kodeTerakhirRef = useRef({ kode: '', waktu: 0 });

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

    const prosesKode = useCallback(
        async (nilai) => {
            const kode = (nilai ?? '').trim();

            if (kode === '') {
                setGalat('Masukkan kode pengguna terlebih dahulu.');
                return;
            }

            if (sedangProsesRef.current) {
                return;
            }

            sedangProsesRef.current = true;
            setMemproses(true);
            setGalat('');

            try {
                const hasil = await onKode(kode);

                if (hasil?.ok) {
                    hentikanKamera();
                    onClose();
                } else {
                    setGalat(hasil?.message || 'Gagal menambahkan teman bermain. Coba lagi.');
                }
            } catch {
                setGalat('Gagal menambahkan teman bermain. Periksa koneksi lalu coba lagi.');
            } finally {
                sedangProsesRef.current = false;
                setMemproses(false);
            }
        },
        [hentikanKamera, onClose, onKode],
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
                        const terdeteksi = await detector.detect(videoRef.current);
                        const nilai = (terdeteksi[0]?.rawValue ?? '').trim();
                        const terakhir = kodeTerakhirRef.current;

                        if (
                            nilai !== '' &&
                            !sedangProsesRef.current &&
                            (nilai !== terakhir.kode || Date.now() - terakhir.waktu > 3000)
                        ) {
                            kodeTerakhirRef.current = { kode: nilai, waktu: Date.now() };
                            await prosesKode(nilai);
                        }
                    } catch {
                        // Frame gagal dibaca; lanjutkan ke frame berikutnya.
                    }
                }

                if (!berhentiRef.current) {
                    frameRef.current = requestAnimationFrame(deteksi);
                }
            };

            frameRef.current = requestAnimationFrame(deteksi);
        } catch {
            setDukungKamera(false);
            setGalat('Kamera tidak bisa diakses. Masukkan kode pengguna secara manual di bawah.');
        }
    }, [prosesKode]);

    useEffect(() => {
        if (!open) {
            hentikanKamera();
            return;
        }

        setKodeManual('');
        setGalat('');
        setDukungKamera(false);
        kodeTerakhirRef.current = { kode: '', waktu: 0 };
        mulaiKamera();

        return () => hentikanKamera();
    }, [open, mulaiKamera, hentikanKamera]);

    if (!open || typeof document === 'undefined') {
        return null;
    }

    return createPortal(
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
                            : 'Izinkan akses kamera atau masukkan kode pengguna teman secara manual di bawah.'}
                    </p>
                </div>
            )}

            <div className="pointer-events-none absolute inset-0 bg-gradient-to-b from-black/70 via-transparent to-black/80" />

            <div className="absolute inset-x-0 top-0 flex items-center justify-between gap-3 px-4 pt-[max(1rem,env(safe-area-inset-top))]">
                <button
                    type="button"
                    onClick={() => {
                        hentikanKamera();
                        onClose();
                    }}
                    aria-label="Tutup pemindai"
                    className="flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-white ring-1 ring-white/25 backdrop-blur-md transition hover:bg-white/25"
                >
                    <CloseIcon />
                </button>
                <div className="text-center">
                    <p className="text-sm font-bold text-white">Scan QR Teman</p>
                    <p className="text-[11px] text-white/70">Arahkan kamera ke QR kode pengguna</p>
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
                {galat && (
                    <p className="rounded-xl bg-rose-500/15 px-3 py-2 text-xs font-medium text-rose-200 ring-1 ring-rose-400/40 backdrop-blur-md">
                        {galat}
                    </p>
                )}

                <div className="rounded-2xl bg-black/45 p-3 ring-1 ring-white/10 backdrop-blur-md">
                    <p className="mb-2 text-center text-[11px] font-semibold uppercase tracking-wide text-white/60">
                        atau masukkan kode manual
                    </p>
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            prosesKode(kodeManual);
                        }}
                        className="flex items-center gap-2"
                    >
                        <input
                            type="text"
                            value={kodeManual}
                            onChange={(event) => setKodeManual(event.target.value.toUpperCase())}
                            placeholder="PG-XXXXXX"
                            autoComplete="off"
                            className="min-w-0 flex-1 rounded-xl border border-white/20 bg-white/10 px-3 py-2.5 text-sm font-semibold uppercase text-white placeholder:text-white/40 focus:border-emerald-400 focus:outline-none"
                        />
                        <button
                            type="submit"
                            disabled={memproses || kodeManual.trim() === ''}
                            className="shrink-0 rounded-xl bg-emerald-500 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-600 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {memproses ? 'Menambah...' : 'Tambah'}
                        </button>
                    </form>
                </div>
            </div>
        </div>,
        document.body,
    );
}
