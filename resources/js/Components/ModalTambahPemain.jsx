import { router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';

function CloseIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
        </svg>
    );
}

function SearchIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z" />
        </svg>
    );
}

function QrIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M7.5 3.75H5.25A1.5 1.5 0 0 0 3.75 5.25V7.5M16.5 3.75h2.25a1.5 1.5 0 0 1 1.5 1.5V7.5M7.5 20.25H5.25a1.5 1.5 0 0 1-1.5-1.5V16.5M16.5 20.25h2.25a1.5 1.5 0 0 0 1.5-1.5V16.5M3.75 12h16.5" />
        </svg>
    );
}

function UserIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0" />
        </svg>
    );
}

function GuestIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
        </svg>
    );
}

function Avatar({ pengguna, ukuran = 'h-10 w-10' }) {
    const inisial = pengguna.nama?.trim().charAt(0).toUpperCase() || 'M';

    if (pengguna.avatar) {
        return (
            <img
                src={pengguna.avatar}
                alt={pengguna.nama}
                referrerPolicy="no-referrer"
                className={`${ukuran} shrink-0 rounded-full object-cover ring-2 ring-emerald-100`}
            />
        );
    }

    return (
        <span
            className={`${ukuran} flex shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-emerald-500 to-emerald-700 text-sm font-black text-white ring-2 ring-emerald-100`}
        >
            {inisial}
        </span>
    );
}

const arahKursi = ['Utara', 'Barat', 'Timur', 'Selatan'];

export default function ModalTambahPemain({ meja, kursi, onTutup }) {
    const [tab, setTab] = useState('member');
    const [kueri, setKueri] = useState('');
    const [hasil, setHasil] = useState([]);
    const [mencari, setMencari] = useState(false);
    const [sudahCari, setSudahCari] = useState(false);
    const [terpilih, setTerpilih] = useState(null);
    const [namaTamu, setNamaTamu] = useState('');
    const [galat, setGalat] = useState('');
    const [memproses, setMemproses] = useState(false);

    const [scanAktif, setScanAktif] = useState(false);
    const [kameraSiap, setKameraSiap] = useState(false);
    const [galatScan, setGalatScan] = useState('');
    const [kodeManual, setKodeManual] = useState('');
    const [cekKodeManual, setCekKodeManual] = useState(false);

    const videoRef = useRef(null);
    const streamRef = useRef(null);
    const frameRef = useRef(null);
    const berhentiRef = useRef(true);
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

    const pilihDariKode = useCallback(async (kode) => {
        const bersih = (kode ?? '').trim();

        if (bersih === '') {
            return false;
        }

        try {
            const response = await fetch(`/meja/cari-pengguna?q=${encodeURIComponent(bersih)}`, {
                headers: { Accept: 'application/json' },
            });
            const data = await response.json();
            const daftar = Array.isArray(data?.pengguna) ? data.pengguna : [];
            const cocok = daftar.find(
                (item) =>
                    String(item.kode_user ?? '').toLowerCase() === bersih.toLowerCase() ||
                    String(item.id) === bersih,
            );

            if (cocok) {
                setTerpilih(cocok);
                setKueri(cocok.nama);
                setHasil([]);
                setGalat('');
                setGalatScan('');
                return true;
            }

            setGalatScan('QR tidak dikenali. Pastikan QR adalah kode member yang terdaftar.');
        } catch {
            setGalatScan('Gagal memeriksa QR. Periksa koneksi lalu coba lagi.');
        }

        return false;
    }, []);

    const mulaiKamera = useCallback(async () => {
        const didukung =
            typeof navigator !== 'undefined' &&
            Boolean(navigator.mediaDevices?.getUserMedia) &&
            typeof window !== 'undefined' &&
            typeof window.BarcodeDetector !== 'undefined';

        if (!didukung) {
            setGalatScan('Kamera atau pemindai QR tidak didukung browser ini. Gunakan kode member manual.');
            return;
        }

        setGalatScan('');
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

                        if (terdeteksi.length > 0) {
                            const nilai = (terdeteksi[0].rawValue ?? '').trim();
                            const terakhir = kodeTerakhirRef.current;

                            if (nilai !== '' && (nilai !== terakhir.kode || Date.now() - terakhir.waktu > 3000)) {
                                kodeTerakhirRef.current = { kode: nilai, waktu: Date.now() };
                                const berhasil = await pilihDariKode(nilai);

                                if (berhasil) {
                                    setScanAktif(false);
                                    return;
                                }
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
            setGalatScan('Kamera tidak bisa diakses. Gunakan kode member manual di bawah.');
        }
    }, [pilihDariKode]);

    useEffect(() => {
        if (!scanAktif || terpilih) {
            hentikanKamera();
            return;
        }

        mulaiKamera();

        return () => hentikanKamera();
    }, [scanAktif, terpilih, mulaiKamera, hentikanKamera]);

    useEffect(() => {
        if (terpilih || tab !== 'member') {
            return;
        }

        const bersih = kueri.trim();

        if (bersih.length < 2) {
            setHasil([]);
            setSudahCari(false);
            setMencari(false);
            return;
        }

        let batal = false;
        setMencari(true);

        const timer = setTimeout(async () => {
            try {
                const response = await fetch(`/meja/cari-pengguna?q=${encodeURIComponent(bersih)}`, {
                    headers: { Accept: 'application/json' },
                });
                const data = await response.json();

                if (!batal) {
                    setHasil(Array.isArray(data?.pengguna) ? data.pengguna : []);
                    setSudahCari(true);
                }
            } catch {
                if (!batal) {
                    setHasil([]);
                    setSudahCari(true);
                }
            } finally {
                if (!batal) {
                    setMencari(false);
                }
            }
        }, 300);

        return () => {
            batal = true;
            clearTimeout(timer);
        };
    }, [kueri, terpilih, tab]);

    const kirim = (payload) => {
        if (memproses) {
            return;
        }

        setGalat('');

        router.post(`/meja/${meja.id}/pemain`, payload, {
            preserveScroll: true,
            onStart: () => setMemproses(true),
            onSuccess: () => onTutup(),
            onError: (errors) => {
                setGalat(
                    errors?.pengguna_id ??
                        errors?.nama ??
                        errors?.kursi ??
                        errors?.tipe ??
                        'Gagal menambahkan pemain. Coba lagi.',
                );
            },
            onFinish: () => setMemproses(false),
        });
    };

    const kirimMember = () => {
        if (!terpilih) {
            setGalat('Pilih member terdaftar terlebih dahulu.');
            return;
        }

        kirim({ kursi, tipe: 'member', pengguna_id: terpilih.id });
    };

    const kirimTamu = () => {
        const nama = namaTamu.trim();

        if (nama === '') {
            setGalat('Nama tamu wajib diisi.');
            return;
        }

        kirim({ kursi, tipe: 'tamu', nama });
    };

    const kirimKodeManual = async (event) => {
        event.preventDefault();

        if (cekKodeManual) {
            return;
        }

        setCekKodeManual(true);
        const berhasil = await pilihDariKode(kodeManual);

        if (berhasil) {
            setScanAktif(false);
            setKodeManual('');
        }

        setCekKodeManual(false);
    };

    if (typeof document === 'undefined') {
        return null;
    }

    return createPortal(
        <div
            className="fixed inset-0 z-[90] flex items-end justify-center bg-slate-900/50 p-0 backdrop-blur-sm sm:items-center sm:p-4"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget && !memproses) {
                    onTutup();
                }
            }}
        >
            <div className="max-h-[92vh] w-full overflow-y-auto rounded-t-3xl bg-white shadow-2xl sm:max-w-md sm:rounded-3xl">
                <div className="sticky top-0 z-10 flex items-start justify-between gap-3 border-b border-slate-100 bg-white/95 px-5 py-4 backdrop-blur">
                    <div>
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest text-emerald-700 ring-1 ring-emerald-100">
                            <span className="h-1.5 w-1.5 rounded-full bg-emerald-500" />
                            Kursi {arahKursi[kursi % arahKursi.length] ?? kursi + 1} &middot; {kursi + 1}
                        </span>
                        <h2 className="mt-2 text-base font-bold text-slate-900">Tambah Pemain</h2>
                        <p className="mt-0.5 text-xs text-slate-500">
                            {meja.nama_meja} &middot; pilih member terdaftar, scan QR, atau tambah tamu.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={onTutup}
                        disabled={memproses}
                        aria-label="Tutup"
                        className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 disabled:opacity-50"
                    >
                        <CloseIcon />
                    </button>
                </div>

                <div className="space-y-4 px-5 py-4">
                    <div className="grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1">
                        <button
                            type="button"
                            onClick={() => {
                                setTab('member');
                                setGalat('');
                                setScanAktif(false);
                            }}
                            className={`flex items-center justify-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition ${
                                tab === 'member'
                                    ? 'bg-white text-emerald-700 shadow-sm ring-1 ring-emerald-100'
                                    : 'text-slate-500 hover:text-slate-700'
                            }`}
                        >
                            <UserIcon />
                            Member
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                setTab('tamu');
                                setGalat('');
                                setScanAktif(false);
                            }}
                            className={`flex items-center justify-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition ${
                                tab === 'tamu'
                                    ? 'bg-white text-emerald-700 shadow-sm ring-1 ring-emerald-100'
                                    : 'text-slate-500 hover:text-slate-700'
                            }`}
                        >
                            <GuestIcon />
                            Tamu
                        </button>
                    </div>

                    {tab === 'member' ? (
                        terpilih ? (
                            <div className="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-3.5">
                                <Avatar pengguna={terpilih} ukuran="h-11 w-11" />
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-sm font-bold text-slate-800">{terpilih.nama}</p>
                                    <p className="text-[11px] font-semibold text-emerald-700">{terpilih.kode_user}</p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => {
                                        setTerpilih(null);
                                        setKueri('');
                                        setHasil([]);
                                        setSudahCari(false);
                                        setGalatScan('');
                                    }}
                                    className="shrink-0 rounded-xl border border-emerald-200 bg-white px-3 py-2 text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-50"
                                >
                                    Ganti
                                </button>
                            </div>
                        ) : scanAktif ? (
                            <div className="space-y-3">
                                <div className="relative h-56 overflow-hidden rounded-2xl bg-slate-950">
                                    <video
                                        ref={videoRef}
                                        playsInline
                                        muted
                                        autoPlay
                                        className={`absolute inset-0 h-full w-full object-cover ${kameraSiap ? 'opacity-100' : 'opacity-0'}`}
                                    />

                                    {!kameraSiap && (
                                        <div className="absolute inset-0 flex flex-col items-center justify-center gap-2 px-6 text-center">
                                            <QrIcon className="h-10 w-10 text-slate-600" />
                                            <p className="text-xs font-semibold text-white">Menyiapkan kamera...</p>
                                            <p className="text-[11px] leading-relaxed text-slate-400">
                                                Izinkan akses kamera untuk memindai QR member.
                                            </p>
                                        </div>
                                    )}

                                    <div className="pointer-events-none absolute inset-0 flex items-center justify-center">
                                        <div className="relative h-40 w-40">
                                            <span className="absolute left-0 top-0 h-7 w-7 rounded-tl-xl border-l-4 border-t-4 border-emerald-400" />
                                            <span className="absolute right-0 top-0 h-7 w-7 rounded-tr-xl border-r-4 border-t-4 border-emerald-400" />
                                            <span className="absolute bottom-0 left-0 h-7 w-7 rounded-bl-xl border-b-4 border-l-4 border-emerald-400" />
                                            <span className="absolute bottom-0 right-0 h-7 w-7 rounded-br-xl border-b-4 border-r-4 border-emerald-400" />
                                            <span
                                                className={`absolute inset-x-3 top-1/2 h-0.5 -translate-y-1/2 bg-emerald-400 shadow-[0_0_14px_3px_rgba(52,211,153,0.75)] ${
                                                    kameraSiap ? 'animate-pulse' : ''
                                                }`}
                                            />
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        onClick={() => {
                                            setScanAktif(false);
                                            setGalatScan('');
                                        }}
                                        className="absolute right-2.5 top-2.5 rounded-full bg-black/50 px-3 py-1.5 text-[11px] font-bold text-white ring-1 ring-white/20 backdrop-blur transition hover:bg-black/70"
                                    >
                                        Tutup Kamera
                                    </button>

                                    <p className="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent px-3 pb-2.5 pt-6 text-center text-[11px] font-medium text-white">
                                        Arahkan kamera ke QR kode member
                                    </p>
                                </div>

                                {galatScan && (
                                    <p className="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] font-medium leading-relaxed text-amber-800">
                                        {galatScan}
                                    </p>
                                )}

                                <form onSubmit={kirimKodeManual} className="flex items-center gap-2">
                                    <input
                                        type="text"
                                        value={kodeManual}
                                        onChange={(event) => setKodeManual(event.target.value)}
                                        placeholder="Atau ketik kode member, contoh: PG-ABC123"
                                        maxLength={40}
                                        className="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-xs placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                    />
                                    <button
                                        type="submit"
                                        disabled={cekKodeManual || kodeManual.trim() === ''}
                                        className="shrink-0 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        {cekKodeManual ? 'Memeriksa...' : 'Cek'}
                                    </button>
                                </form>
                            </div>
                        ) : (
                            <div className="space-y-3">
                                <div className="flex items-center gap-2">
                                    <div className="relative min-w-0 flex-1">
                                        <span className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                                            <SearchIcon />
                                        </span>
                                        <input
                                            type="text"
                                            value={kueri}
                                            onChange={(event) => {
                                                setKueri(event.target.value);
                                                setGalat('');
                                            }}
                                            placeholder="Cari nama atau kode member..."
                                            autoFocus
                                            className="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3 text-sm text-slate-800 shadow-sm transition placeholder:text-xs placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                        />
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setGalatScan('');
                                            setKodeManual('');
                                            kodeTerakhirRef.current = { kode: '', waktu: 0 };
                                            setScanAktif(true);
                                        }}
                                        className="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-gradient-to-r from-emerald-500 to-emerald-700 px-3.5 py-2.5 text-xs font-bold text-white shadow-md shadow-emerald-600/25 transition hover:from-emerald-600 hover:to-emerald-800 active:scale-95"
                                    >
                                        <QrIcon />
                                        Scan QR
                                    </button>
                                </div>

                                {galatScan && (
                                    <p className="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] font-medium leading-relaxed text-amber-800">
                                        {galatScan}
                                    </p>
                                )}

                                {mencari && (
                                    <p className="px-1 text-[11px] text-slate-400">Mencari member...</p>
                                )}

                                {!mencari && hasil.length > 0 && (
                                    <div className="max-h-60 space-y-1.5 overflow-y-auto pr-0.5">
                                        {hasil.map((item) => (
                                            <button
                                                key={item.id}
                                                type="button"
                                                onClick={() => {
                                                    setTerpilih(item);
                                                    setKueri(item.nama);
                                                    setHasil([]);
                                                    setGalat('');
                                                    setGalatScan('');
                                                }}
                                                className="flex w-full items-center gap-3 rounded-2xl border border-slate-100 bg-white px-3 py-2.5 text-left shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50/60 active:scale-[0.99]"
                                            >
                                                <Avatar pengguna={item} />
                                                <span className="min-w-0 flex-1">
                                                    <span className="block truncate text-sm font-bold text-slate-800">{item.nama}</span>
                                                    <span className="block text-[11px] font-semibold text-emerald-700">{item.kode_user}</span>
                                                </span>
                                                <span className="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-emerald-700 ring-1 ring-emerald-100">
                                                    Pilih
                                                </span>
                                            </button>
                                        ))}
                                    </div>
                                )}

                                {!mencari && sudahCari && hasil.length === 0 && kueri.trim().length >= 2 && (
                                    <div className="rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-4 text-center">
                                        <p className="text-xs font-semibold text-slate-600">Member tidak ditemukan</p>
                                        <p className="mt-1 text-[11px] leading-relaxed text-slate-400">
                                            Periksa ejaan nama/kode, atau tambahkan pemain sebagai tamu.
                                        </p>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setNamaTamu(kueri.trim());
                                                setTab('tamu');
                                                setGalat('');
                                            }}
                                            className="mt-2 rounded-xl bg-white px-3.5 py-2 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200 transition hover:bg-emerald-50"
                                        >
                                            Tambah sebagai tamu
                                        </button>
                                    </div>
                                )}

                                {kueri.trim().length < 2 && (
                                    <p className="px-1 text-[11px] leading-relaxed text-slate-400">
                                        Ketik minimal 2 huruf nama atau kode member, atau tekan Scan QR untuk memindai QR member.
                                    </p>
                                )}
                            </div>
                        )
                    ) : (
                        <div className="space-y-3">
                            <div>
                                <label htmlFor="nama_tamu" className="mb-1.5 block text-xs font-semibold text-slate-700">
                                    Nama Tamu <span className="text-rose-500">*</span>
                                </label>
                                <input
                                    id="nama_tamu"
                                    type="text"
                                    value={namaTamu}
                                    onChange={(event) => {
                                        setNamaTamu(event.target.value);
                                        setGalat('');
                                    }}
                                    placeholder="Contoh: Budi (teman Andi)"
                                    maxLength={100}
                                    autoFocus
                                    className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-xs placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                />
                                <p className="mt-1.5 text-[11px] leading-relaxed text-slate-400">
                                    Tamu tidak perlu punya akun. Nama akan tampil di kursi meja.
                                </p>
                            </div>
                        </div>
                    )}

                    {galat && (
                        <p className="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700">
                            {galat}
                        </p>
                    )}

                    <div className="flex flex-col-reverse gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            onClick={onTutup}
                            disabled={memproses}
                            className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-60"
                        >
                            Batal
                        </button>
                        {tab === 'member' ? (
                            <button
                                type="button"
                                onClick={kirimMember}
                                disabled={!terpilih || memproses}
                                className="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {memproses ? 'Menambahkan...' : 'Tambahkan Member'}
                            </button>
                        ) : (
                            <button
                                type="button"
                                onClick={kirimTamu}
                                disabled={namaTamu.trim() === '' || memproses}
                                className="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {memproses ? 'Menambahkan...' : 'Tambahkan Tamu'}
                            </button>
                        )}
                    </div>
                </div>
            </div>
        </div>,
        document.body,
    );
}
