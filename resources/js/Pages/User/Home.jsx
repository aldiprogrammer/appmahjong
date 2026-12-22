import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import UserLayout from '../../Layouts/UserLayout';

function formatRupiah(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0);
}

function namaPengguna(pengguna) {
    if (!pengguna) {
        return 'Tamu';
    }

    return [pengguna.nama_depan, pengguna.nama_balakang].filter(Boolean).join(' ') || 'Tamu';
}

function SearchIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z" />
        </svg>
    );
}

function ChevronRightIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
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

function DrinkIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M7.5 4.5h9l-1.1 14.1a1.5 1.5 0 0 1-1.5 1.4h-3.8a1.5 1.5 0 0 1-1.5-1.4L7.5 4.5ZM14.5 4.5 17 2M7.5 9h9" />
        </svg>
    );
}

function SnackIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M6.75 9h10.5l-1.2 10.2a1.5 1.5 0 0 1-1.5 1.3H9.45a1.5 1.5 0 0 1-1.5-1.3L6.75 9ZM8 9a4 4 0 0 1 8 0M9.5 12.75v3.5M12 12.75v3.5M14.5 12.75v3.5" />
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

function VoucherMenuIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 8.25A2.25 2.25 0 0 1 6 6h12a2.25 2.25 0 0 1 2.25 2.25v1.5a2.25 2.25 0 0 0 0 4.5v1.5A2.25 2.25 0 0 1 18 18H6a2.25 2.25 0 0 1-2.25-2.25v-1.5a2.25 2.25 0 0 0 0-4.5v-1.5Z" />
            <path strokeLinecap="round" strokeLinejoin="round" strokeDasharray="2 2.5" d="M14.25 8.25v7.5" />
        </svg>
    );
}

function PanggilStaffIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0M3.124 7.5A8.969 8.969 0 0 1 5.292 3m13.416 0a8.969 8.969 0 0 1 2.168 4.5" />
        </svg>
    );
}

const menuCepat = [
    {
        label: 'Pesan',
        note: 'Makanan & minuman',
        href: '/pesan',
        icon: FoodIcon,
        bg: 'from-amber-400 to-orange-500',
        shadow: 'shadow-orange-500/30',
    },
    {
        label: 'Panggil Staff',
        note: 'Bantuan & layanan',
        action: 'panggil-staff',
        icon: PanggilStaffIcon,
        bg: 'from-emerald-500 to-teal-600',
        shadow: 'shadow-emerald-500/30',
    },
    {
        label: 'Aturan',
        note: 'Tata tertib main',
        href: '/aturan',
        icon: AturanIcon,
        bg: 'from-sky-400 to-blue-500',
        shadow: 'shadow-sky-500/30',
    },
    {
        label: 'Voucher',
        note: 'Promo & diskon',
        href: '/voucher',
        icon: VoucherMenuIcon,
        bg: 'from-rose-400 to-pink-500',
        shadow: 'shadow-rose-500/30',
    },
];

function ChairIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M7.5 4.5h9A2.25 2.25 0 0 1 18.75 6.75v6a2.25 2.25 0 0 1-2.25 2.25h-9A2.25 2.25 0 0 1 5.25 12.75v-6A2.25 2.25 0 0 1 7.5 4.5ZM6.75 15v3M17.25 15v3M8.25 9.75h7.5" />
        </svg>
    );
}

function TagIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
            <path strokeLinecap="round" strokeLinejoin="round" d="M6 6h.008v.008H6V6Z" />
        </svg>
    );
}

function MahjongTile({ label, tone, className = '' }) {
    return (
        <span
            className={`flex h-16 w-12 items-center justify-center rounded-xl border-b-4 border-emerald-950/25 bg-gradient-to-b from-white to-emerald-50 shadow-xl ${className}`}
        >
            <span className={`text-2xl font-black leading-none ${tone}`}>{label}</span>
        </span>
    );
}

const opsiPanggilStaff = [
    {
        value: 'bantuan',
        label: 'Bantuan',
        desc: 'Butuh bantuan dari staff',
        icon: (
            <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
            </svg>
        ),
        tone: 'bg-sky-50 text-sky-600 ring-sky-100',
    },
    {
        value: 'tagihan',
        label: 'Tagihan',
        desc: 'Minta tagihan ke meja',
        icon: (
            <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" d="M9 14.25h6m-6 3h3M4.5 6.75h15A1.5 1.5 0 0 1 21 8.25v9A1.5 1.5 0 0 1 19.5 18.75h-15A1.5 1.5 0 0 1 3 17.25v-9A1.5 1.5 0 0 1 4.5 6.75Zm1.5-2.25h12" />
            </svg>
        ),
        tone: 'bg-amber-50 text-amber-600 ring-amber-100',
    },
    {
        value: 'pesan_makanan',
        label: 'Pesan Makanan',
        desc: 'Pesan menu dari meja',
        icon: <FoodIcon className="h-5 w-5" />,
        tone: 'bg-emerald-50 text-emerald-600 ring-emerald-100',
    },
];

export default function Home({ pengguna, hargas, vanues = [], mejasPanggilStaff = [], panggilanStaffTerakhir = null }) {
    const { flash } = usePage().props;
    const nama = namaPengguna(pengguna);
    const inisial = nama.trim().charAt(0).toUpperCase() || 'M';
    const maxDiskon = Math.max(...hargas.map((harga) => Number(harga.diskon) || 0), 0);

    const vanueAwalId = vanues.length === 1 ? String(vanues[0].id) : '';

    const [panggilStaffTerbuka, setPanggilStaffTerbuka] = useState(false);
    const [vanueIdPanggil, setVanueIdPanggil] = useState(vanueAwalId);
    const [opsiPanggil, setOpsiPanggil] = useState('');
    const [nomorMejaPanggil, setNomorMejaPanggil] = useState('');
    const [panggilanAktif, setPanggilanAktif] = useState(panggilanStaffTerakhir);
    const [panggilStaffBaruSaja, setPanggilStaffBaruSaja] = useState(null);
    const [panggilStaffDiproses, setPanggilStaffDiproses] = useState(false);
    const [panggilStaffError, setPanggilStaffError] = useState(null);

    const mejasUntukVanue = mejasPanggilStaff.filter((meja) => String(meja.vanue_id) === String(vanueIdPanggil));

    useEffect(() => {
        if (panggilanStaffTerakhir) {
            setPanggilanAktif(panggilanStaffTerakhir);
        }
    }, [panggilanStaffTerakhir]);

    const batalkanPanggilanStaff = () => {
        if (!panggilanAktif?.id || panggilStaffDiproses) {
            return;
        }

        setPanggilStaffError(null);

        router.patch(
            `/panggil-staff/${panggilanAktif.id}/batal`,
            {},
            {
                preserveScroll: true,
                onStart: () => setPanggilStaffDiproses(true),
                onSuccess: () => {
                    setPanggilanAktif(null);
                    setPanggilStaffBaruSaja(null);
                    setPanggilStaffTerbuka(false);
                },
                onError: () => {
                    setPanggilStaffError('Gagal membatalkan panggilan. Coba lagi.');
                },
                onFinish: () => setPanggilStaffDiproses(false),
            },
        );
    };

    const tutupPanggilStaff = () => {
        if (panggilStaffDiproses) {
            return;
        }

        setPanggilStaffTerbuka(false);
        setVanueIdPanggil(vanueAwalId);
        setOpsiPanggil('');
        setNomorMejaPanggil('');
        setPanggilStaffError(null);
    };

    const kirimPanggilStaff = (event) => {
        event.preventDefault();

        if (!vanueIdPanggil || !opsiPanggil || !nomorMejaPanggil.trim() || panggilStaffDiproses) {
            return;
        }

        const label = opsiPanggilStaff.find((item) => item.value === opsiPanggil)?.label ?? 'Panggilan';
        const nomorMeja = nomorMejaPanggil.trim();
        const namaVanue = vanues.find((vanue) => String(vanue.id) === String(vanueIdPanggil))?.nama ?? null;
        setPanggilStaffError(null);

        router.post(
            '/panggil-staff',
            {
                vanue_id: vanueIdPanggil,
                jenis_panggilan: opsiPanggil,
                nomor_meja: nomorMeja,
            },
            {
                preserveScroll: true,
                onStart: () => setPanggilStaffDiproses(true),
                onSuccess: () => {
                    const jam = new Intl.DateTimeFormat('en-GB', {
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: false,
                        timeZone: 'Asia/Jakarta',
                    }).format(new Date());

                    setPanggilStaffBaruSaja({ label, nomorMeja, jam_panggilan: jam, vanue_nama: namaVanue });
                    setPanggilStaffTerbuka(false);
                    setVanueIdPanggil(vanueAwalId);
                    setOpsiPanggil('');
                    setNomorMejaPanggil('');
                },
                onError: (errors) => {
                    setPanggilStaffError(
                        errors?.vanue_id ??
                            errors?.nomor_meja ??
                            errors?.jenis_panggilan ??
                            'Gagal memanggil staff. Coba lagi.',
                    );
                },
                onFinish: () => setPanggilStaffDiproses(false),
            },
        );
    };

    return (
        <>
            <Head title="Home" />

            <header className="relative overflow-hidden rounded-b-[2rem] bg-gradient-to-br from-emerald-600 via-emerald-700 to-emerald-900 px-5 pb-20 pt-6 text-white lg:rounded-b-[2.5rem] lg:px-10 lg:pb-24 lg:pt-8">
                <div className="pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full bg-white/10" />
                <div className="pointer-events-none absolute -bottom-20 -left-12 h-48 w-48 rounded-full bg-emerald-300/20" />

                <div className="relative">
                    <div className="flex items-center justify-between">
                        <div className="flex items-center gap-3">
                            <Link
                                href="/profil"
                                aria-label="Buka profil"
                                className="flex h-11 w-11 items-center justify-center overflow-hidden rounded-2xl bg-white/15 text-lg font-bold ring-1 ring-white/25 transition hover:bg-white/25"
                            >
                                {pengguna?.avatar ? (
                                    <img
                                        src={pengguna.avatar}
                                        alt={nama}
                                        referrerPolicy="no-referrer"
                                        className="h-full w-full object-cover"
                                    />
                                ) : (
                                    inisial
                                )}
                            </Link>
                            <div className="leading-tight">
                                <p className="text-base font-semibold">{nama}</p>
                                <p className="text-xs text-emerald-200">Main nyaman, booking mudah</p>
                            </div>
                        </div>
                    </div>

                    <div className="mt-7">
                        <p className="text-sm text-emerald-100">Halo, {nama}</p>
                        <h1 className="mt-1 text-2xl font-bold leading-snug">Siap main mahjong hari ini?</h1>
                    </div>

                    <Link
                        href="/booking"
                        className="mt-5 flex items-center gap-3 rounded-2xl bg-white px-4 py-3.5 text-sm text-slate-500 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50"
                    >
                        <SearchIcon />
                        <span className="flex-1">Cari meja favoritmu...</span>
                        <span className="rounded-full bg-emerald-600 px-3 py-1 text-xs font-semibold text-white">
                            Booking
                        </span>
                    </Link>
                </div>
            </header>

            <div className="relative -mt-12 space-y-6 px-5 pb-8 lg:grid lg:grid-cols-2 lg:gap-6 lg:space-y-0 lg:px-10 lg:pb-12">
                {flash?.success && (
                    <div className="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-white px-4 py-3 text-sm text-emerald-800 shadow-sm lg:col-span-2">
                        <span className="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" strokeWidth={2.4} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                        </span>
                        <p className="font-medium leading-relaxed">{flash.success}</p>
                    </div>
                )}

                {panggilStaffBaruSaja && (
                    <div className="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-white px-4 py-3 text-sm text-emerald-800 shadow-sm lg:col-span-2">
                        <span className="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" strokeWidth={2.4} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="font-medium leading-relaxed">
                                Permintaan <span className="font-bold">{panggilStaffBaruSaja.label}</span> untuk meja{' '}
                                <span className="font-bold">{panggilStaffBaruSaja.nomorMeja}</span>
                                {panggilStaffBaruSaja.vanue_nama ? (
                                    <> ({panggilStaffBaruSaja.vanue_nama})</>
                                ) : null}{' '}
                                sudah dikirim. Staff akan segera ke mejamu.
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={() => setPanggilStaffBaruSaja(null)}
                            aria-label="Tutup notifikasi"
                            className="shrink-0 text-slate-400 transition hover:text-slate-600"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                )}

                {!pengguna && (
                    <div className="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm lg:col-span-2">
                        <p className="text-sm font-bold text-slate-800">Masuk untuk mulai booking</p>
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

                <section className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-700 via-emerald-800 to-emerald-950 p-5 text-white shadow-xl shadow-emerald-900/25">
                    <div className="pointer-events-none absolute -left-10 -top-12 h-32 w-32 rounded-full bg-emerald-400/20 blur-2xl" />
                    <div className="pointer-events-none absolute -bottom-16 -right-10 h-40 w-40 rounded-full bg-lime-300/10 blur-2xl" />
                    <div
                        className="pointer-events-none absolute inset-0 opacity-[0.08]"
                        style={{
                            backgroundImage: 'radial-gradient(circle, #ffffff 1px, transparent 1px)',
                            backgroundSize: '14px 14px',
                        }}
                    />

                    <div className="relative flex items-center gap-3">
                        <div className="min-w-0 flex-1">
                            {/* <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest ring-1 ring-white/20">
                                <span className="h-1.5 w-1.5 rounded-full bg-lime-300" />
                                Ayo Main
                            </span> */}
                            <h2 className="mt-2.5 text-2xl font-black leading-tight">
                                Serunya Main
                                <br />
                                Mahjong Bareng
                            </h2>
                            <p className="mt-1.5 max-w-[15rem] text-xs leading-relaxed text-emerald-100">
                                Ajak temanmu, pilih meja favorit, dan nikmati serunya bermain mahjong bersama.
                            </p>
                            <Link
                                href="/booking"
                                className="mt-3.5 inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-2 text-xs font-bold text-emerald-800 shadow-md transition hover:bg-emerald-50"
                            >
                                Booking Sekarang
                                <ChevronRightIcon />
                            </Link>
                        </div>

                        <div className="relative flex shrink-0 items-center">
                            <MahjongTile label="中" tone="text-rose-600" className="-mr-5 -rotate-12" />
                            <MahjongTile label="發" tone="text-emerald-600" className="z-10 rotate-3" />
                        </div>
                    </div>
                </section>

                <section className="grid grid-cols-4 gap-2">
                    {menuCepat.map((menu) => {
                        const Icon = menu.icon;
                        const isPanggilStaff = menu.action === 'panggil-staff';
                        const sudahDipanggil = isPanggilStaff && Boolean(panggilanAktif);
                        const className = sudahDipanggil
                            ? 'group flex flex-col items-center gap-2 rounded-2xl border border-emerald-300 bg-emerald-50 px-1.5 py-3 text-center shadow-sm transition duration-200 active:scale-95 hover:-translate-y-0.5 hover:border-emerald-400 hover:shadow-md'
                            : 'group flex flex-col items-center gap-2 rounded-2xl border border-emerald-100 bg-white px-1.5 py-3 text-center shadow-sm transition duration-200 active:scale-95 hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md';

                        const content = (
                            <>
                                <span
                                    className={`relative flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br ${menu.bg} text-white shadow-lg ${menu.shadow} transition duration-200 group-hover:scale-105`}
                                >
                                    <Icon className="h-5 w-5" />
                                    {sudahDipanggil && (
                                        <span className="absolute -right-1 -top-1 flex h-4 w-4 items-center justify-center rounded-full bg-white text-emerald-600 shadow ring-1 ring-emerald-200">
                                            <svg xmlns="http://www.w3.org/2000/svg" className="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" strokeWidth={3} stroke="currentColor">
                                                <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                            </svg>
                                        </span>
                                    )}
                                </span>
                                <span className="leading-tight">
                                    <span className={`block text-[11px] font-bold ${sudahDipanggil ? 'text-emerald-700' : 'text-slate-800'}`}>
                                        {sudahDipanggil ? 'Staff dipanggil' : menu.label}
                                    </span>
                                    <span className={`mt-0.5 block text-[9px] leading-snug ${sudahDipanggil ? 'text-emerald-600' : 'text-slate-500'}`}>
                                        {sudahDipanggil ? `Pukul ${panggilanAktif.jam_panggilan ?? '-'}` : menu.note}
                                    </span>
                                </span>
                            </>
                        );

                        if (isPanggilStaff) {
                            return (
                                <button
                                    key={menu.label}
                                    type="button"
                                    onClick={() => setPanggilStaffTerbuka(true)}
                                    className={className}
                                >
                                    {content}
                                </button>
                            );
                        }

                        return (
                            <Link key={menu.label} href={menu.href} className={className}>
                                {content}
                            </Link>
                        );
                    })}
                </section>

                <Link
                    href="/booking"
                    className="relative flex items-center gap-4 overflow-hidden rounded-2xl bg-gradient-to-r from-rose-500 to-rose-600 p-4 text-white shadow-lg shadow-rose-200"
                >
                    <div className="pointer-events-none absolute -right-6 -top-8 h-24 w-24 rounded-full bg-white/15" />
                    <div className="pointer-events-none absolute -bottom-10 right-12 h-20 w-20 rounded-full bg-white/10" />
                    <div className="relative flex-1">
                        <span className="inline-flex rounded-full bg-white/20 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide">
                            Promo
                        </span>
                        <p className="mt-2 text-base font-bold leading-tight">
                            {maxDiskon > 0 ? `Diskon hingga ${formatRupiah(maxDiskon)}` : 'Harga spesial setiap hari'}
                        </p>
                        <p className="mt-1 text-xs text-rose-50">Khusus booking meja pilihan.</p>
                    </div>
                    <span className="relative flex h-10 w-10 items-center justify-center rounded-full bg-white text-rose-600">
                        <ChevronRightIcon />
                    </span>
                </Link>

                <section>
                    <div className="mb-3 flex items-end justify-between">
                        <div>
                            <h2 className="text-sm font-bold text-slate-800">Promo Buat Kamu</h2>
                            <p className="text-xs text-slate-500">Geser untuk lihat semua poster</p>
                        </div>
                        <Link href="/voucher" className="text-xs font-semibold text-emerald-700">
                            Lihat semua
                        </Link>
                    </div>

                    <div className="-mx-5 flex snap-x snap-mandatory gap-3 overflow-x-auto px-5 pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                        {/* Poster 1 - Diskon harga */}
                        <Link
                            href="/booking"
                            className="relative w-64 shrink-0 snap-start overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-600 via-emerald-700 to-emerald-950 p-4 text-white shadow-lg shadow-emerald-900/25"
                        >
                            <div className="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-white/10" />
                            <div className="pointer-events-none absolute -bottom-12 -left-8 h-28 w-28 rounded-full bg-lime-300/15 blur-xl" />
                            <div
                                className="pointer-events-none absolute inset-0 opacity-[0.07]"
                                style={{ backgroundImage: 'radial-gradient(circle, #ffffff 1px, transparent 1px)', backgroundSize: '12px 12px' }}
                            />
                            <div className="relative flex h-full flex-col">
                                <span className="inline-flex w-fit items-center gap-1.5 rounded-full bg-lime-300/90 px-2.5 py-1 text-[10px] font-black uppercase tracking-widest text-emerald-950">
                                    <span className="h-1.5 w-1.5 rounded-full bg-emerald-700" />
                                    Promo Booking
                                </span>
                                <h3 className="mt-3 text-xl font-black leading-tight">
                                    {maxDiskon > 0
                                        ? <>Diskon Hingga<br />{formatRupiah(maxDiskon)}</>
                                        : <>Harga Spesial<br />Setiap Hari</>}
                                </h3>
                                <p className="mt-1.5 text-[11px] leading-relaxed text-emerald-100">
                                    Booking meja favoritmu sekarang, bayar lebih hemat.
                                </p>
                                <div className="mt-auto flex items-center justify-between pt-4">
                                    <span className="inline-flex items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 text-[11px] font-bold text-emerald-800">
                                        Booking Sekarang
                                        <ChevronRightIcon />
                                    </span>
                                    <span className="flex h-10 w-9 items-center justify-center rounded-lg border-b-4 border-emerald-950/40 bg-gradient-to-b from-white to-emerald-50 text-xl font-black text-rose-600 shadow-md">
                                        中
                                    </span>
                                </div>
                            </div>
                        </Link>

                        {/* Poster 2 - Voucher */}
                        <Link
                            href="/booking"
                            className="relative w-64 shrink-0 snap-start overflow-hidden rounded-3xl bg-gradient-to-br from-rose-500 via-rose-600 to-rose-800 p-4 text-white shadow-lg shadow-rose-900/25"
                        >
                            <div className="pointer-events-none absolute -right-8 -top-8 h-28 w-28 rounded-full bg-white/15" />
                            <div className="pointer-events-none absolute -bottom-10 -left-6 h-24 w-24 rounded-full bg-amber-300/20 blur-xl" />
                            <div className="relative flex h-full flex-col">
                                <span className="inline-flex w-fit items-center gap-1.5 rounded-full bg-white/20 px-2.5 py-1 text-[10px] font-black uppercase tracking-widest ring-1 ring-white/30">
                                    <VoucherMenuIcon className="h-3.5 w-3.5" />
                                    Free Booking
                                </span>
                                <h3 className="mt-3 text-xl font-black leading-tight">
                                    Gratis<br />Main Mahjong
                                </h3>
                                <p className="mt-1.5 text-[11px] leading-relaxed text-rose-50">
                                    Dapatkan gratis main mahjong dengan syarat & aturan yang berlaku
                                </p>
                                <div className="mt-auto flex items-center justify-between pt-4">
                                    <span className="inline-flex items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 text-[11px] font-bold text-rose-600">
                                        Booking Sekarang
                                        <ChevronRightIcon />
                                    </span>
                                    <span className="text-3xl font-black text-white/30">%</span>
                                </div>
                            </div>
                        </Link>

                        {/* Poster 3 - Menu & snack */}
                        <Link
                            href="/pesan"
                            className="relative w-64 shrink-0 snap-start overflow-hidden rounded-3xl bg-gradient-to-br from-amber-500 via-orange-500 to-orange-700 p-4 text-white shadow-lg shadow-orange-900/25"
                        >
                            <div className="pointer-events-none absolute -right-8 -top-8 h-28 w-28 rounded-full bg-white/15" />
                            <div className="pointer-events-none absolute -bottom-10 -left-6 h-24 w-24 rounded-full bg-white/10 blur-xl" />
                            <div className="relative flex h-full flex-col">
                                <span className="inline-flex w-fit items-center gap-1.5 rounded-full bg-white/20 px-2.5 py-1 text-[10px] font-black uppercase tracking-widest ring-1 ring-white/30">
                                    <FoodIcon className="h-3.5 w-3.5" />
                                    Snack & Drink
                                </span>
                                <h3 className="mt-3 text-xl font-black leading-tight">
                                    Main Mahjong,<br />Sambil Pesan Makanan
                                </h3>
                                <p className="mt-1.5 text-[11px] leading-relaxed text-orange-50">
                                    Makanan, minuman, dan snack diantar ke mejamu.
                                </p>
                                <div className="mt-auto flex items-center justify-between pt-4">
                                    <span className="inline-flex items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 text-[11px] font-bold text-orange-600">
                                        Pesan Sekarang
                                        <ChevronRightIcon />
                                    </span>
                                    <span className="flex h-10 w-9 items-center justify-center rounded-lg bg-white/15 text-white">
                                        <DrinkIcon className="h-5 w-5" />
                                    </span>
                                </div>
                            </div>
                        </Link>
                    </div>
                </section>

                <section>
                    <div className="mb-3">
                        <h2 className="text-sm font-bold text-slate-800">Kenapa Main di Sini?</h2>
                        <p className="text-xs text-slate-500">Pengalaman mahjong yang beda</p>
                    </div>

                    <div className="grid grid-cols-2 gap-3">
                        <div className="relative col-span-2 overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-700 to-emerald-900 p-4 text-white shadow-lg shadow-emerald-900/15">
                            <div className="pointer-events-none absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/10" />
                            <div className="pointer-events-none absolute -bottom-10 right-16 h-20 w-20 rounded-full bg-lime-300/10" />
                            <div className="relative flex items-center gap-3">
                                <span className="flex h-12 w-10 shrink-0 items-center justify-center rounded-lg border-b-4 border-emerald-950/30 bg-gradient-to-b from-white to-emerald-50 text-xl font-black text-rose-600 shadow-md">
                                    中
                                </span>
                                <div>
                                    <p className="text-sm font-bold">Meja Premium</p>
                                    <p className="mt-0.5 text-xs leading-relaxed text-emerald-100">
                                        Meja berkualitas dengan suasana nyaman untuk main lebih seru.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div className="rounded-2xl border border-emerald-100 bg-white p-3.5 shadow-sm transition hover:border-emerald-300 hover:shadow-md">
                            <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                <ChairIcon />
                            </span>
                            <p className="mt-2 text-xs font-bold text-slate-800">Suasana Santai</p>
                            <p className="mt-0.5 text-[11px] leading-relaxed text-slate-500">
                                Ruang bersih dan nyaman untuk berlama-lama.
                            </p>
                        </div>

                        <div className="rounded-2xl border border-emerald-100 bg-white p-3.5 shadow-sm transition hover:border-emerald-300 hover:shadow-md">
                            <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-sky-50 text-sky-600">
                                <TagIcon />
                            </span>
                            <p className="mt-2 text-xs font-bold text-slate-800">Harga Bersahabat</p>
                            <p className="mt-0.5 text-[11px] leading-relaxed text-slate-500">
                                Main seru tanpa bikin kantong bolong.
                            </p>
                        </div>
                    </div>
                </section>

                <section>
                    <div className="mb-3">
                        <h2 className="text-sm font-bold text-slate-800">Teman Main Makin Lengkap</h2>
                        <p className="text-xs text-slate-500">Makanan, minuman, dan snack tersedia</p>
                    </div>

                    <div className="grid grid-cols-3 gap-2.5">
                        {[
                            {
                                label: 'Makanan',
                                note: 'Makanan yang lezat',
                                icon: FoodIcon,
                                bg: 'bg-amber-50',
                                tone: 'text-amber-600',
                            },
                            {
                                label: 'Minuman',
                                note: 'Minuman yang segar',
                                icon: DrinkIcon,
                                bg: 'bg-sky-50',
                                tone: 'text-sky-600',
                            },
                            {
                                label: 'Snack',
                                note: 'Camilan ringan',
                                icon: SnackIcon,
                                bg: 'bg-rose-50',
                                tone: 'text-rose-600',
                            },
                        ].map((item) => {
                            const Icon = item.icon;

                            return (
                                <div
                                    key={item.label}
                                    className="rounded-2xl border border-emerald-100 bg-white p-3 text-center shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md"
                                >
                                    <span className={`mx-auto flex h-10 w-10 items-center justify-center rounded-xl ${item.bg} ${item.tone}`}>
                                        <Icon />
                                    </span>
                                    <p className="mt-2 text-xs font-bold text-slate-800">{item.label}</p>
                                    <p className="mt-0.5 text-[10px] leading-relaxed text-slate-500">{item.note}</p>
                                </div>
                            );
                        })}
                    </div>

                    <div className="mt-3 flex items-center gap-2.5 rounded-2xl border border-emerald-100 bg-emerald-50/60 px-4 py-3">
                        <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                        </span>
                        <p className="text-[11px] leading-relaxed text-emerald-800">
                            Pesan makanan, minuman, atau snack langsung di tempat saat kamu main.
                        </p>
                    </div>
                </section>

                <p className="pt-2 text-center text-[11px] text-slate-400 lg:col-span-2">
                    Mahjong Medan &middot; Booking mudah, main nyaman
                </p>
            </div>

            {panggilStaffTerbuka && (
                <div
                    className="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-0 backdrop-blur-sm sm:items-center sm:p-4"
                    onMouseDown={(event) => {
                        if (event.target === event.currentTarget) {
                            tutupPanggilStaff();
                        }
                    }}
                >
                    <div className="w-full rounded-t-3xl bg-white shadow-2xl sm:max-w-md sm:rounded-2xl">
                        <div className="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4">
                            <div>
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest text-emerald-700 ring-1 ring-emerald-100">
                                    <span className="h-1.5 w-1.5 rounded-full bg-emerald-500" />
                                    Panggil Staff
                                </span>
                                <h2 className="mt-2 text-base font-bold text-slate-900">
                                    {panggilanAktif ? 'Panggilan sedang diproses' : 'Butuh bantuan apa?'}
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-500">
                                    {panggilanAktif
                                        ? 'Kamu bisa membatalkan panggilan jika sudah tidak diperlukan.'
                                        : 'Pilih kebutuhanmu, lalu masukkan nomor meja.'}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={tutupPanggilStaff}
                                aria-label="Tutup"
                                className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        {panggilanAktif ? (
                            <div className="space-y-4 px-5 py-4">
                                <div className="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-4">
                                    <div className="flex items-start gap-3">
                                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                                            <PanggilStaffIcon className="h-5 w-5" />
                                        </span>
                                        <div className="min-w-0">
                                            <p className="text-sm font-bold text-emerald-800">Staff sudah dipanggil</p>
                                            <p className="mt-1 text-xs text-emerald-700">
                                                {panggilanAktif.label ?? 'Panggilan'} · Meja {panggilanAktif.nomor_meja ?? panggilanAktif.nomorMeja ?? '-'}
                                                {panggilanAktif.vanue_nama ? ` · ${panggilanAktif.vanue_nama}` : ''}
                                            </p>
                                            <p className="mt-0.5 text-xs text-emerald-700">
                                                Pukul {panggilanAktif.jam_panggilan ?? '-'}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                {panggilStaffError && (
                                    <p className="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700">
                                        {panggilStaffError}
                                    </p>
                                )}

                                <div className="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                                    <button
                                        type="button"
                                        onClick={tutupPanggilStaff}
                                        disabled={panggilStaffDiproses}
                                        className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-60"
                                    >
                                        Tutup
                                    </button>
                                    <button
                                        type="button"
                                        onClick={batalkanPanggilanStaff}
                                        disabled={panggilStaffDiproses || !panggilanAktif.id}
                                        className="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        {panggilStaffDiproses ? 'Membatalkan...' : 'Batalkan Panggilan'}
                                    </button>
                                </div>
                            </div>
                        ) : (
                            <form onSubmit={kirimPanggilStaff} className="space-y-4 px-5 py-4">
                                <div>
                                    <label htmlFor="vanue_panggil" className="mb-1.5 block text-xs font-semibold text-slate-700">
                                        Venue <span className="text-rose-500">*</span>
                                    </label>
                                    <select
                                        id="vanue_panggil"
                                        value={vanueIdPanggil}
                                        onChange={(event) => {
                                            setVanueIdPanggil(event.target.value);
                                            setNomorMejaPanggil('');
                                        }}
                                        required
                                        disabled={vanues.length === 1}
                                        className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 disabled:bg-slate-50 disabled:text-slate-600"
                                    >
                                        <option value="">Pilih venue</option>
                                        {vanues.map((vanue) => (
                                            <option key={vanue.id} value={String(vanue.id)}>
                                                {vanue.nama}
                                            </option>
                                        ))}
                                    </select>
                                    {vanues.length === 0 && (
                                        <p className="mt-1.5 text-[11px] text-rose-600">Venue belum tersedia.</p>
                                    )}
                                </div>

                                <div>
                                    <p className="mb-2 text-xs font-semibold text-slate-700">
                                        Pilih layanan <span className="text-rose-500">*</span>
                                    </p>
                                    <div className="grid grid-cols-1 gap-2">
                                        {opsiPanggilStaff.map((opsi) => {
                                            const terpilih = opsiPanggil === opsi.value;

                                            return (
                                                <button
                                                    key={opsi.value}
                                                    type="button"
                                                    onClick={() => setOpsiPanggil(opsi.value)}
                                                    aria-pressed={terpilih}
                                                    className={`flex items-center gap-3 rounded-xl border px-3.5 py-3 text-left transition active:scale-[0.99] ${
                                                        terpilih
                                                            ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-500/20'
                                                            : 'border-slate-200 bg-white hover:border-emerald-300 hover:bg-emerald-50/50'
                                                    }`}
                                                >
                                                    <span className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 ${opsi.tone}`}>
                                                        {opsi.icon}
                                                    </span>
                                                    <span className="min-w-0 flex-1">
                                                        <span className={`block text-sm font-bold ${terpilih ? 'text-emerald-800' : 'text-slate-800'}`}>
                                                            {opsi.label}
                                                        </span>
                                                        <span className="block text-[11px] text-slate-500">{opsi.desc}</span>
                                                    </span>
                                                    <span
                                                        className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 transition ${
                                                            terpilih ? 'border-emerald-500 bg-emerald-500' : 'border-slate-300 bg-white'
                                                        }`}
                                                    >
                                                        {terpilih && (
                                                            <svg xmlns="http://www.w3.org/2000/svg" className="h-3 w-3 text-white" fill="none" viewBox="0 0 24 24" strokeWidth={3} stroke="currentColor">
                                                                <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                            </svg>
                                                        )}
                                                    </span>
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>

                                {opsiPanggil && (
                                    <div>
                                        <label htmlFor="nomor_meja_panggil" className="mb-1.5 block text-xs font-semibold text-slate-700">
                                            Nomor Meja <span className="text-rose-500">*</span>
                                        </label>
                                        {mejasUntukVanue.length > 0 ? (
                                            <select
                                                id="nomor_meja_panggil"
                                                value={nomorMejaPanggil}
                                                onChange={(event) => setNomorMejaPanggil(event.target.value)}
                                                required
                                                className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                            >
                                                <option value="">Pilih nomor meja</option>
                                                {mejasUntukVanue.map((meja) => {
                                                    const nomor = meja.kode_meja || meja.nama_meja || String(meja.id);

                                                    return (
                                                        <option key={meja.id} value={nomor}>
                                                            {nomor}
                                                            {meja.nama_meja && meja.nama_meja !== nomor ? ` (${meja.nama_meja})` : ''}
                                                        </option>
                                                    );
                                                })}
                                            </select>
                                        ) : (
                                            <input
                                                id="nomor_meja_panggil"
                                                type="text"
                                                value={nomorMejaPanggil}
                                                onChange={(event) => setNomorMejaPanggil(event.target.value)}
                                                placeholder="Contoh: 12 atau A3"
                                                maxLength={20}
                                                required
                                                className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                            />
                                        )}
                                        <p className="mt-1.5 text-[11px] text-slate-500">
                                            {vanueIdPanggil
                                                ? 'Pilih nomor meja pada venue yang dipilih agar staff bisa langsung ke tempatmu.'
                                                : 'Pilih venue dulu untuk menampilkan nomor meja.'}
                                        </p>
                                    </div>
                                )}

                                {panggilStaffError && (
                                    <p className="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700">
                                        {panggilStaffError}
                                    </p>
                                )}

                                <div className="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                                    <button
                                        type="button"
                                        onClick={tutupPanggilStaff}
                                        disabled={panggilStaffDiproses}
                                        className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-60"
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={!vanueIdPanggil || !opsiPanggil || !nomorMejaPanggil.trim() || panggilStaffDiproses}
                                        className="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        <PanggilStaffIcon className="h-4 w-4" />
                                        {panggilStaffDiproses ? 'Mengirim...' : 'Panggil Staff'}
                                    </button>
                                </div>
                            </form>
                        )}
                    </div>
                </div>
            )}
        </>
    );
}

Home.layout = (page) => <UserLayout>{page}</UserLayout>;
