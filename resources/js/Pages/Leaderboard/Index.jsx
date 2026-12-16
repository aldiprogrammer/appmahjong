import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const gayaGrid = {
    backgroundImage:
        'linear-gradient(to right, rgba(148, 163, 184, 0.35) 1px, transparent 1px), linear-gradient(to bottom, rgba(148, 163, 184, 0.35) 1px, transparent 1px)',
    backgroundSize: '48px 48px',
};

function formatNumber(value) {
    return new Intl.NumberFormat('id-ID').format(Number(value) || 0);
}

function formatTanggal(value) {
    if (!value) {
        return '-';
    }

    const tanggal = new Date(value);

    if (Number.isNaN(tanggal.getTime())) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(tanggal);
}

function TrophyIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0" />
        </svg>
    );
}

function CrownIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} viewBox="0 0 24 24" fill="currentColor">
            <path d="M11.25 3.75 8.4 7.95 4.05 6.3a.75.75 0 0 0-.99.87l1.8 8.55a1.5 1.5 0 0 0 1.47 1.2h11.34a1.5 1.5 0 0 0 1.47-1.2l1.8-8.55a.75.75 0 0 0-.99-.87L15.6 7.95 12.75 3.75a.9.9 0 0 0-1.5 0ZM6 19.5h12v1.5H6v-1.5Z" />
        </svg>
    );
}

function StarIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} viewBox="0 0 24 24" fill="currentColor">
            <path d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.563 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
        </svg>
    );
}

function SearchIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z" />
        </svg>
    );
}

function UsersIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
        </svg>
    );
}

function BoltIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 13.5 14.25 2.25 12 10.5h8.25L10.5 21.75 12.75 13.5H3.75Z" />
        </svg>
    );
}

function ExpandIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15" />
        </svg>
    );
}

function ShrinkIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M9 9V4.5M9 9H4.5M9 9 3.75 3.75M15 9h4.5M15 9V4.5M15 9l5.25-5.25M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 15h4.5M15 15v4.5m0-4.5 5.25 5.25" />
        </svg>
    );
}

function Avatar({ nama, avatar, ukuran = 'h-11 w-11', ring = 'ring-2 ring-white/20' }) {
    const inisial = nama?.charAt(0)?.toUpperCase() ?? '?';

    if (avatar) {
        return (
            <img
                src={avatar}
                alt={nama}
                referrerPolicy="no-referrer"
                className={`${ukuran} shrink-0 rounded-full object-cover ${ring}`}
            />
        );
    }

    return (
        <span
            className={`${ukuran} flex shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-sky-500/80 to-indigo-600 font-semibold text-white ${ring}`}
        >
            {inisial}
        </span>
    );
}

export default function Index({
    podium = [],
    klasemen,
    ringkasan = {},
    filters = {},
    daftarAturanMain = [],
}) {
    const daftar = klasemen?.data ?? [];
    const aturanDipilih = filters?.aturan_main ?? '';
    const [search, setSearch] = useState(filters?.search ?? '');
    const [layarPenuh, setLayarPenuh] = useState(false);

    useEffect(() => {
        setSearch(filters?.search ?? '');
    }, [filters?.search]);

    useEffect(() => {
        const pantauLayar = () => setLayarPenuh(Boolean(document.fullscreenElement));

        document.addEventListener('fullscreenchange', pantauLayar);

        return () => document.removeEventListener('fullscreenchange', pantauLayar);
    }, []);

    const toggleLayarPenuh = () => {
        if (document.fullscreenElement) {
            document.exitFullscreen?.();

            return;
        }

        document.documentElement.requestFullscreen?.();
    };

    const juara = podium[0] ?? null;

    const muatUlang = (params) => {
        router.get('/leaderboard', params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const gantiAturan = (event) => {
        const value = event.target.value;

        muatUlang({
            ...(value ? { aturan_main: value } : {}),
            ...(search ? { search } : {}),
        });
    };

    const kirimPencarian = (event) => {
        event.preventDefault();

        muatUlang({
            ...(aturanDipilih ? { aturan_main: aturanDipilih } : {}),
            ...(search ? { search } : {}),
        });
    };

    const resetFilter = () => {
        setSearch('');
        muatUlang({});
    };

    const adaFilter = Boolean(filters?.aturan_main) || Boolean(filters?.search);
    const pointTertinggi = Math.max(1, Number(ringkasan.point_tertinggi) || 1);

    return (
        <>
            <Head title="Leaderboard Pemain" />

            <div className="relative min-h-screen overflow-hidden bg-[#060a15] text-slate-200">
                <div className="pointer-events-none fixed inset-0 opacity-[0.07]" style={gayaGrid} />
                <div className="pointer-events-none fixed left-1/2 top-0 h-[520px] w-[900px] -translate-x-1/2 rounded-full bg-indigo-600/20 blur-[130px]" />
                <div className="pointer-events-none fixed -bottom-40 -right-20 h-[420px] w-[420px] rounded-full bg-sky-500/10 blur-[120px]" />

                <header className="sticky top-0 z-30 border-b border-white/5 bg-[#060a15]/80 backdrop-blur">
                    <div className="mx-auto flex h-16 w-full max-w-[1500px] items-center gap-3 px-4 sm:px-6 lg:px-8">
                        <span className="flex h-9 w-9 items-center justify-center rounded-lg border border-sky-400/20 bg-sky-400/10 text-sky-300">
                            <TrophyIcon className="h-[18px] w-[18px]" />
                        </span>
                        <div className="leading-tight">
                            <p className="text-sm font-semibold text-white">Mahjong</p>
                            <p className="text-[10px] uppercase tracking-[0.18em] text-slate-500">Leaderboard Publik</p>
                        </div>

                        <span className="ml-3 hidden items-center gap-1.5 rounded-full border border-emerald-400/20 bg-emerald-400/10 px-2.5 py-1 text-[10px] font-semibold text-emerald-300 sm:inline-flex">
                            <span className="h-1.5 w-1.5 rounded-full bg-emerald-400" />
                            Dapat diakses tanpa login
                        </span>

                        <div className="ml-auto flex items-center gap-2">
                            <button
                                type="button"
                                onClick={toggleLayarPenuh}
                                className="inline-flex h-9 items-center gap-1.5 rounded-lg border border-white/10 bg-white/5 px-3 text-[11px] font-semibold text-slate-300 transition hover:border-white/20 hover:bg-white/10"
                            >
                                {layarPenuh ? <ShrinkIcon /> : <ExpandIcon />}
                                <span className="hidden sm:inline">{layarPenuh ? 'Keluar' : 'Layar Penuh'}</span>
                            </button>
                            <Link
                                href="/"
                                className="inline-flex h-9 items-center rounded-lg px-3 text-[11px] font-semibold text-slate-400 transition hover:bg-white/5 hover:text-white"
                            >
                                Beranda
                            </Link>
                            <Link
                                href="/login"
                                className="inline-flex h-9 items-center rounded-lg bg-sky-500 px-3.5 text-[11px] font-semibold text-slate-950 transition hover:bg-sky-400"
                            >
                                Masuk
                            </Link>
                        </div>
                    </div>
                </header>

                <main className="relative z-10 mx-auto w-full max-w-[1500px] space-y-6 px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
                    <section className="grid items-center gap-6 lg:grid-cols-[minmax(0,1fr)_400px]">
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-md border border-sky-400/20 bg-sky-400/10 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.2em] text-sky-300">
                                    <StarIcon className="h-3 w-3" />
                                    Papan Peringkat
                                </span>
                                <span className="text-[10px] font-medium uppercase tracking-[0.18em] text-slate-600">
                                    Data terbaru
                                </span>
                            </div>

                            <h1 className="mt-4 text-3xl font-semibold tracking-tight text-white sm:text-4xl">
                                Leaderboard Pemain
                            </h1>
                            <p className="mt-3 max-w-2xl text-sm leading-relaxed text-slate-400">
                                {aturanDipilih
                                    ? `Klasemen pemain untuk aturan main "${aturanDipilih}" berdasarkan akumulasi poin.`
                                    : 'Pantau performa seluruh pemain berdasarkan akumulasi poin dari semua aturan main.'}
                            </p>

                            <div className="mt-6 flex flex-wrap items-center gap-x-6 gap-y-3 text-[11px] text-slate-500">
                                <span className="inline-flex items-center gap-1.5">
                                    <UsersIcon className="h-4 w-4 text-sky-400" />
                                    <span className="font-semibold text-white">{formatNumber(ringkasan.total_pemain)}</span>
                                    pemain
                                </span>
                                <span className="inline-flex items-center gap-1.5">
                                    <StarIcon className="h-4 w-4 text-cyan-400" />
                                    <span className="font-semibold text-white">{formatNumber(ringkasan.total_point)}</span>
                                    total poin
                                </span>
                                <span className="inline-flex items-center gap-1.5">
                                    <BoltIcon className="h-4 w-4 text-indigo-400" />
                                    <span className="font-semibold text-white">{formatNumber(ringkasan.total_kemenangan)}</span>
                                    kemenangan
                                </span>
                            </div>
                        </div>

                        {juara ? (
                            <div className="relative overflow-hidden rounded-2xl border border-sky-400/20 bg-gradient-to-br from-sky-400/[0.08] via-white/[0.03] to-transparent p-5 backdrop-blur-sm">
                                <div className="pointer-events-none absolute -right-10 -top-12 h-32 w-32 rounded-full bg-sky-400/15 blur-2xl" />
                                <div className="relative flex items-center justify-between gap-2">
                                    <p className="text-[9px] font-semibold uppercase tracking-[0.24em] text-sky-300">
                                        Peringkat Pertama
                                    </p>
                                    <span className="rounded-full border border-sky-400/20 bg-sky-400/10 px-2 py-0.5 text-[9px] font-semibold uppercase tracking-wide text-sky-300">
                                        Top 1
                                    </span>
                                </div>

                                <div className="relative mt-4 flex items-center gap-3.5">
                                    <div className="relative">
                                        <Avatar
                                            nama={juara.nama}
                                            avatar={juara.avatar}
                                            ukuran="h-14 w-14"
                                            ring="ring-2 ring-sky-400/50"
                                        />
                                        <span className="absolute -right-1.5 -top-2 flex h-6 w-6 items-center justify-center rounded-full bg-gradient-to-br from-sky-300 to-cyan-500 text-slate-950 shadow">
                                            <CrownIcon className="h-3.5 w-3.5" />
                                        </span>
                                    </div>
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-semibold text-white">{juara.nama}</p>
                                        <p className="text-[11px] text-slate-500">{juara.kode_user || 'Tanpa kode'}</p>
                                    </div>
                                    <div className="shrink-0 text-right">
                                        <p className="text-xl font-semibold leading-none text-sky-300 tabular-nums">
                                            {formatNumber(juara.point)}
                                        </p>
                                        <p className="mt-1 text-[9px] font-medium uppercase tracking-widest text-slate-500">
                                            poin
                                        </p>
                                    </div>
                                </div>

                                <div className="relative mt-4 h-1 overflow-hidden rounded-full bg-white/10">
                                    <div className="h-full w-full rounded-full bg-gradient-to-r from-sky-400 to-cyan-400" />
                                </div>
                                <p className="relative mt-3 text-[10px] leading-relaxed text-slate-500">
                                    {formatNumber(juara.total_kemenangan)} kemenangan tercatat · terakhir main{' '}
                                    {formatTanggal(juara.terakhir_main)}
                                </p>
                            </div>
                        ) : (
                            <div className="rounded-2xl border border-dashed border-white/10 bg-white/[0.02] p-6 text-center">
                                <TrophyIcon className="mx-auto h-8 w-8 text-slate-600" />
                                <p className="mt-2 text-xs font-semibold text-slate-300">Belum ada pemain di puncak klasemen</p>
                                <p className="mt-1 text-[10px] leading-relaxed text-slate-500">
                                    Peringkat akan muncul setelah pemain mengumpulkan poin.
                                </p>
                            </div>
                        )}
                    </section>

                    <section className="rounded-2xl border border-white/10 bg-slate-950/50 p-4 backdrop-blur-sm sm:p-5">
                        <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                            <div className="flex items-center gap-3">
                                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-white/10 bg-white/5 text-sky-300">
                                    <SearchIcon className="h-4 w-4" />
                                </span>
                                <div>
                                    <h2 className="text-sm font-semibold text-white">Filter Klasemen</h2>
                                    <p className="mt-0.5 text-[11px] text-slate-500">
                                        Saring berdasarkan aturan main atau cari pemain tertentu.
                                    </p>
                                </div>
                            </div>

                            <form onSubmit={kirimPencarian} className="flex w-full flex-col gap-2 sm:flex-row lg:w-auto">
                                <div className="relative flex-1 sm:w-64">
                                    <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-500">
                                        <SearchIcon className="h-4 w-4" />
                                    </span>
                                    <input
                                        type="text"
                                        value={search}
                                        onChange={(event) => setSearch(event.target.value)}
                                        placeholder="Cari nama atau kode user..."
                                        className="w-full rounded-lg border border-white/10 bg-white/5 py-2.5 pl-9 pr-3 text-sm text-white transition placeholder:text-slate-600 focus:border-sky-400/60 focus:bg-white/[0.07] focus:outline-none focus:ring-2 focus:ring-sky-400/15"
                                    />
                                </div>

                                <select
                                    value={aturanDipilih}
                                    onChange={gantiAturan}
                                    className="rounded-lg border border-white/10 bg-white/5 px-3 py-2.5 text-sm font-medium text-slate-200 transition focus:border-sky-400/60 focus:outline-none focus:ring-2 focus:ring-sky-400/15 sm:w-44 [&>option]:bg-slate-900 [&>option]:text-slate-100"
                                >
                                    <option value="">Semua aturan</option>
                                    {daftarAturanMain.map((aturan) => (
                                        <option key={aturan} value={aturan}>
                                            {aturan}
                                        </option>
                                    ))}
                                </select>

                                <button
                                    type="submit"
                                    className="inline-flex items-center justify-center rounded-lg bg-sky-500 px-4 py-2.5 text-sm font-semibold text-slate-950 transition hover:bg-sky-400"
                                >
                                    Cari
                                </button>

                                {adaFilter && (
                                    <button
                                        type="button"
                                        onClick={resetFilter}
                                        className="inline-flex items-center justify-center rounded-lg border border-white/10 bg-white/5 px-3.5 py-2.5 text-sm font-medium text-slate-400 transition hover:bg-white/10 hover:text-slate-200"
                                    >
                                        Reset
                                    </button>
                                )}
                            </form>
                        </div>

                        {(aturanDipilih || filters?.search) && (
                            <div className="mt-3 flex flex-wrap items-center gap-2 border-t border-white/5 pt-3">
                                <span className="text-[10px] font-semibold uppercase tracking-wider text-slate-600">
                                    Filter aktif
                                </span>
                                {aturanDipilih && (
                                    <span className="inline-flex items-center gap-1.5 rounded-md border border-sky-400/20 bg-sky-400/10 px-2.5 py-1 text-[11px] font-semibold text-sky-300">
                                        Aturan: {aturanDipilih}
                                    </span>
                                )}
                                {filters?.search && (
                                    <span className="inline-flex items-center gap-1.5 rounded-md border border-white/10 bg-white/5 px-2.5 py-1 text-[11px] font-semibold text-slate-300">
                                        Pencarian: {filters.search}
                                    </span>
                                )}
                            </div>
                        )}
                    </section>

                    <div>
                        <section className="overflow-hidden rounded-2xl border border-white/10 bg-slate-950/50 backdrop-blur-sm">
                            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 px-4 py-4 sm:px-6">
                                <div>
                                    <h2 className="text-sm font-semibold text-white">Klasemen Lengkap</h2>
                                    <p className="mt-0.5 text-[11px] text-slate-500">
                                        Diperbarui otomatis dari total poin setiap pemain.
                                    </p>
                                </div>
                                <span className="rounded-md border border-white/10 bg-white/5 px-3 py-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                    {formatNumber(klasemen?.total ?? 0)} pemain
                                </span>
                            </div>

                            {daftar.length === 0 ? (
                                <div className="flex flex-col items-center justify-center px-6 py-20 text-center">
                                    <span className="flex h-16 w-16 items-center justify-center rounded-2xl border border-white/5 bg-white/5 text-slate-500">
                                        <TrophyIcon className="h-8 w-8" />
                                    </span>
                                    <h3 className="mt-4 text-sm font-semibold text-white">
                                        {adaFilter ? 'Tidak ada pemain yang cocok' : 'Belum ada data klasemen'}
                                    </h3>
                                    <p className="mt-1 max-w-sm text-xs leading-relaxed text-slate-500">
                                        {adaFilter
                                            ? 'Coba ubah aturan main atau kata kunci pencarian untuk melihat pemain lain.'
                                            : 'Klasemen akan terisi setelah pemain mengumpulkan poin dari winning hand.'}
                                    </p>
                                </div>
                            ) : (
                                <>
                                    <div className="overflow-x-auto">
                                        <table className="w-full min-w-[760px] text-left text-sm">
                                            <thead className="border-b border-white/10 bg-white/[0.03] text-[10px] uppercase tracking-[0.12em] text-slate-500">
                                                <tr>
                                                    <th className="px-4 py-3 font-semibold sm:px-6">Peringkat</th>
                                                    <th className="px-4 py-3 font-semibold sm:px-6">Pemain</th>
                                                    <th className="px-4 py-3 font-semibold sm:px-6">Kemenangan</th>
                                                    <th className="px-4 py-3 font-semibold sm:px-6">Terakhir Main</th>
                                                    <th className="px-4 py-3 text-right font-semibold sm:px-6">Total Poin</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-white/5">
                                                {daftar.map((item) => {
                                                    const isTop = item.peringkat <= 3;
                                                    const warnaPeringkat = {
                                                        1: 'border border-sky-400/30 bg-sky-400/10 text-sky-300',
                                                        2: 'border border-slate-400/20 bg-slate-400/10 text-slate-300',
                                                        3: 'border border-indigo-400/25 bg-indigo-400/10 text-indigo-300',
                                                    }[item.peringkat] ?? 'border border-transparent text-slate-500';
                                                    const persentase = Math.max(
                                                        4,
                                                        Math.round((Math.max(0, item.point) / pointTertinggi) * 100),
                                                    );

                                                    return (
                                                        <tr key={item.kode_user} className="transition hover:bg-white/[0.03]">
                                                            <td className="px-4 py-3.5 sm:px-6">
                                                                <span
                                                                    className={`inline-flex h-8 w-8 items-center justify-center rounded-lg text-[11px] font-bold tabular-nums ${warnaPeringkat}`}
                                                                >
                                                                    {item.peringkat}
                                                                </span>
                                                            </td>
                                                            <td className="px-4 py-3.5 sm:px-6">
                                                                <div className="flex items-center gap-3">
                                                                    <Avatar
                                                                        nama={item.nama}
                                                                        avatar={item.avatar}
                                                                        ukuran="h-10 w-10"
                                                                        ring="ring-2 ring-white/10"
                                                                    />
                                                                    <div className="min-w-0">
                                                                        <p className="flex items-center gap-1.5 truncate font-semibold text-white">
                                                                            <span className="truncate">{item.nama}</span>
                                                                            {isTop && (
                                                                                <StarIcon className="h-3 w-3 shrink-0 text-sky-400" />
                                                                            )}
                                                                        </p>
                                                                        <p className="truncate text-[11px] text-slate-500">
                                                                            {item.kode_user || '-'}
                                                                        </p>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td className="px-4 py-3.5 sm:px-6">
                                                                <span className="inline-flex items-center gap-1.5 rounded-md border border-white/10 bg-white/5 px-2.5 py-1 text-[11px] font-semibold text-slate-300">
                                                                    <BoltIcon className="h-3 w-3 text-indigo-400" />
                                                                    <span className="tabular-nums">{formatNumber(item.total_kemenangan)}</span>
                                                                </span>
                                                            </td>
                                                            <td className="px-4 py-3.5 text-xs text-slate-500 sm:px-6">
                                                                {formatTanggal(item.terakhir_main)}
                                                            </td>
                                                            <td className="px-4 py-3.5 sm:px-6">
                                                                <div className="flex flex-col items-end gap-1.5">
                                                                    <span className="text-sm font-semibold text-white tabular-nums">
                                                                        {formatNumber(item.point)}
                                                                    </span>
                                                                    <span className="h-1 w-24 overflow-hidden rounded-full bg-white/10">
                                                                        <span
                                                                            className={`block h-full rounded-full ${
                                                                                isTop
                                                                                    ? 'bg-gradient-to-r from-sky-400 to-cyan-400'
                                                                                    : 'bg-gradient-to-r from-indigo-500 to-blue-500'
                                                                            }`}
                                                                            style={{ width: `${persentase}%` }}
                                                                        />
                                                                    </span>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    );
                                                })}
                                            </tbody>
                                        </table>
                                    </div>

                                    <div className="flex flex-col gap-3 border-t border-white/10 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                                        <p className="text-xs text-slate-500">
                                            Menampilkan{' '}
                                            <span className="font-semibold text-slate-300">{klasemen?.from ?? 0}</span> sampai{' '}
                                            <span className="font-semibold text-slate-300">{klasemen?.to ?? 0}</span> dari{' '}
                                            <span className="font-semibold text-slate-300">{klasemen?.total ?? 0}</span> pemain
                                        </p>

                                        {klasemen?.last_page > 1 && (
                                            <div className="flex flex-wrap items-center gap-1.5">
                                                {klasemen.links.map((link, index) =>
                                                    link.url ? (
                                                        <Link
                                                            key={index}
                                                            href={link.url}
                                                            preserveScroll
                                                            className={`inline-flex min-w-8 items-center justify-center rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition ${
                                                                link.active
                                                                    ? 'border-sky-400 bg-sky-500 text-slate-950'
                                                                    : 'border-white/10 bg-white/5 text-slate-400 hover:border-white/20 hover:bg-white/10 hover:text-white'
                                                            }`}
                                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                                        />
                                                    ) : (
                                                        <span
                                                            key={index}
                                                            className="inline-flex min-w-8 cursor-not-allowed items-center justify-center rounded-lg border border-white/5 bg-white/[0.02] px-2.5 py-1.5 text-xs font-semibold text-slate-700"
                                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                                        />
                                                    ),
                                                )}
                                            </div>
                                        )}
                                    </div>
                                </>
                            )}
                        </section>
                    </div>

                    <footer className="flex flex-wrap items-center justify-between gap-2 border-t border-white/5 pb-2 pt-4 text-[10px] text-slate-600">
                        <p>Leaderboard dihitung otomatis dari data ranking pemain.</p>
                        <p>{new Date().getFullYear()} · Mahjong Leaderboard</p>
                    </footer>
                </main>
            </div>
        </>
    );
}
