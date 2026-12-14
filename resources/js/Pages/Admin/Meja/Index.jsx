import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import AdminLayout from '../../../Layouts/AdminLayout';
import MejaForm from './Partials/MejaForm';

function formatDate(value) {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(value));
}

function formatTanggal(value) {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'short',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(`${value}T00:00:00`));
}

function EmptyIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-10 w-10" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M3 10h18M5 10v8m14-8v8M7 21h10M6 10V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v4" />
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

function ClockIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" />
        </svg>
    );
}

function statusBookingLabel(status) {
    if (String(status) === '200') {
        return { label: 'Disetujui', className: 'bg-emerald-50 text-emerald-700 ring-emerald-100' };
    }

    if (String(status) === '0') {
        return { label: 'Menunggu', className: 'bg-amber-50 text-amber-700 ring-amber-100' };
    }

    return { label: `Status ${status ?? '-'}`, className: 'bg-slate-100 text-slate-600 ring-slate-200' };
}

export default function Index({ mejas, vanues = [], aturanMahjongs = [], filters }) {
    const { flash, auth } = usePage().props;
    const currentAdmin = auth?.admin ?? null;
    const [search, setSearch] = useState(filters?.search ?? '');
    const [vanueId, setVanueId] = useState(filters?.vanue_id ? String(filters.vanue_id) : '');
    const [successMessage, setSuccessMessage] = useState(flash?.success ?? null);
    const [errorMessage, setErrorMessage] = useState(flash?.error ?? null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [deleting, setDeleting] = useState(false);
    const [formOpen, setFormOpen] = useState(false);
    const [editingMeja, setEditingMeja] = useState(null);
    const [qrTarget, setQrTarget] = useState(null);
    const [jadwalTarget, setJadwalTarget] = useState(null);
    const kodeInputRef = useRef(null);

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        kode_meja: '',
        nama_meja: '',
        vanue_id: currentAdmin?.vanue?.id ? String(currentAdmin.vanue.id) : '',
        aturan_main_mode: 'ikut_venue',
        aturan_main: '',
        aturan_main_options_text: '',
    });

    useEffect(() => {
        setSuccessMessage(flash?.success ?? null);
    }, [flash?.success]);

    useEffect(() => {
        setErrorMessage(flash?.error ?? null);
    }, [flash?.error]);

    useEffect(() => {
        if (!formOpen) {
            return;
        }

        const timer = setTimeout(() => kodeInputRef.current?.focus(), 80);

        return () => clearTimeout(timer);
    }, [formOpen]);

    useEffect(() => {
        if (!formOpen && !deleteTarget && !qrTarget && !jadwalTarget) {
            return;
        }

        const handleEscape = (event) => {
            if (event.key !== 'Escape' || processing || deleting) {
                return;
            }

            setFormOpen(false);
            setEditingMeja(null);
            setDeleteTarget(null);
            setQrTarget(null);
            setJadwalTarget(null);
        };

        window.addEventListener('keydown', handleEscape);

        return () => window.removeEventListener('keydown', handleEscape);
    }, [formOpen, deleteTarget, qrTarget, jadwalTarget, processing, deleting]);

    const submitSearch = (event) => {
        event.preventDefault();
        router.get('/admin/mejas', { search, vanue_id: vanueId }, { preserveState: true, replace: true });
    };

    const resetSearch = () => {
        setSearch('');
        setVanueId('');
        router.get('/admin/mejas', {}, { preserveState: true, replace: true });
    };

    const openCreateModal = () => {
        reset();
        clearErrors();
        setEditingMeja(null);
        setFormOpen(true);
    };

    const openEditModal = (meja) => {
        clearErrors();
        setData({
            kode_meja: meja.kode_meja ?? '',
            nama_meja: meja.nama_meja ?? '',
            vanue_id: meja.vanue?.id ? String(meja.vanue.id) : '',
            aturan_main_mode: meja.aturan_main_mode ?? 'ikut_venue',
            aturan_main: meja.aturan_main ?? '',
            aturan_main_options_text: Array.isArray(meja.aturan_main_options) ? meja.aturan_main_options.join('\n') : '',
        });
        setEditingMeja(meja);
        setFormOpen(true);
    };

    const closeFormModal = () => {
        if (processing) {
            return;
        }

        setFormOpen(false);
        setEditingMeja(null);
        reset();
        clearErrors();
    };

    const submitForm = (event) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                setFormOpen(false);
                setEditingMeja(null);
                reset();
            },
        };

        if (editingMeja) {
            put(`/admin/mejas/${editingMeja.id}`, options);
            return;
        }

        post('/admin/mejas', options);
    };

    const confirmDelete = () => {
        if (!deleteTarget) {
            return;
        }

        setDeleting(true);
        router.delete(`/admin/mejas/${deleteTarget.id}`, {
            preserveScroll: true,
            onSuccess: () => setDeleteTarget(null),
            onFinish: () => setDeleting(false),
        });
    };

    const isVenueScoped = Boolean(currentAdmin?.vanue) && currentAdmin?.role !== 'super_admin';
    const hasFilter = Boolean(filters?.search) || Boolean(filters?.vanue_id);
    const mejaList = mejas.data ?? [];
    const sedangDipakai = mejaList.filter((meja) => (meja.booking_berjalan?.length ?? 0) > 0).length;
    const adaJadwal = mejaList.filter((meja) => (meja.jumlah_booking_akan_datang ?? 0) > 0).length;

    return (
        <>
            <Head title="Data Meja" />

            <div className="mx-auto max-w-7xl space-y-6">
                {successMessage && (
                    <div className="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                        </span>
                        <p className="font-medium">{successMessage}</p>
                        <button type="button" onClick={() => setSuccessMessage(null)} className="ml-auto inline-flex h-7 w-7 items-center justify-center rounded-lg text-emerald-600 transition hover:bg-emerald-100" aria-label="Tutup notifikasi">
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                )}

                {errorMessage && (
                    <div className="flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-rose-600 text-white">
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 9v3.75m0 3h.008v.008H12v-.008ZM12 3.75 2.25 20.25h19.5L12 3.75Z" />
                            </svg>
                        </span>
                        <p className="font-medium">{errorMessage}</p>
                        <button type="button" onClick={() => setErrorMessage(null)} className="ml-auto inline-flex h-7 w-7 items-center justify-center rounded-lg text-rose-600 transition hover:bg-rose-100" aria-label="Tutup notifikasi">
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                )}

                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-xl font-bold text-slate-900">Data Meja</h1>
                        <p className="text-sm text-slate-500">Pantau meja per venue, booking yang sedang berjalan, dan jadwal yang akan datang.</p>
                        {isVenueScoped && (
                            <span className="mt-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-100">
                                <svg xmlns="http://www.w3.org/2000/svg" className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                                </svg>
                                Venue aktif: {currentAdmin?.vanue?.nama}
                            </span>
                        )}
                    </div>
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <a href="/admin/mejas/qr-code/semua" className="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100">
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M3 4.5h5v5H3v-5Zm13 0h5v5h-5v-5ZM3 14.5h5v5H3v-5Zm9.5 0h2v2h-2v-2Zm3 0h2v2h-2v-2Zm-3 3h2v2h-2v-2Zm3 0h2v2h-2v-2Zm3 0h2v2h-2v-2Zm0-3h2v2h-2v-2Z" />
                            </svg>
                            Download Semua QR
                        </a>
                        <button type="button" onClick={openCreateModal} className="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Tambah Meja
                        </button>
                    </div>
                </div>

                <div className="grid gap-3 sm:grid-cols-3">
                    <div className="rounded-2xl border border-slate-200 bg-gradient-to-br from-white to-slate-50 p-4 shadow-sm">
                        <p className="text-xs font-semibold uppercase tracking-wide text-slate-400">Total Meja</p>
                        <p className="mt-2 text-2xl font-bold text-slate-900">{mejas.total ?? mejaList.length}</p>
                        <p className="mt-1 text-xs text-slate-500">Pada halaman/filter saat ini</p>
                    </div>
                    <div className="rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50 to-white p-4 shadow-sm">
                        <p className="text-xs font-semibold uppercase tracking-wide text-emerald-600">Sedang Dipakai</p>
                        <p className="mt-2 text-2xl font-bold text-emerald-700">{sedangDipakai}</p>
                        <p className="mt-1 text-xs text-emerald-700/70">Ada booking yang sedang berjalan</p>
                    </div>
                    <div className="rounded-2xl border border-sky-200 bg-gradient-to-br from-sky-50 to-white p-4 shadow-sm">
                        <p className="text-xs font-semibold uppercase tracking-wide text-sky-600">Punya Jadwal</p>
                        <p className="mt-2 text-2xl font-bold text-sky-700">{adaJadwal}</p>
                        <p className="mt-1 text-xs text-sky-700/70">Meja dengan booking akan datang</p>
                    </div>
                </div>

                <div className="rounded-2xl border border-emerald-100 bg-white shadow-sm">
                    <div className="flex flex-col gap-3 border-b border-emerald-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                        <form onSubmit={submitSearch} className="flex w-full flex-col gap-2 sm:max-w-2xl sm:flex-row">
                            <div className="relative flex-1">
                                <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                        <path strokeLinecap="round" strokeLinejoin="round" d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z" />
                                    </svg>
                                </span>
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    placeholder="Cari kode atau nama meja..."
                                    className="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                />
                            </div>
                            <select
                                value={vanueId}
                                onChange={(event) => setVanueId(event.target.value)}
                                className="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 sm:w-44"
                            >
                                <option value="">Semua venue</option>
                                {(vanues ?? []).map((vanue) => (
                                    <option key={vanue.id} value={vanue.id}>
                                        {vanue.nama}
                                    </option>
                                ))}
                            </select>
                            <button type="submit" className="inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100">
                                Cari
                            </button>
                            {hasFilter && (
                                <button type="button" onClick={resetSearch} className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-500 transition hover:bg-slate-50">
                                    Reset
                                </button>
                            )}
                        </form>

                        <p className="text-xs text-slate-500">
                            Total <span className="font-semibold text-slate-700">{mejas.total}</span> meja
                        </p>
                    </div>

                    {mejaList.length === 0 ? (
                        <div className="flex flex-col items-center justify-center px-6 py-16 text-center">
                            <span className="flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-500">
                                <EmptyIcon />
                            </span>
                            <h2 className="mt-4 text-sm font-semibold text-slate-800">
                                {hasFilter ? 'Meja tidak ditemukan' : 'Belum ada data meja'}
                            </h2>
                            <p className="mt-1 max-w-sm text-sm text-slate-500">
                                {hasFilter
                                    ? 'Coba gunakan kata kunci atau venue lain untuk menemukan meja yang dicari.'
                                    : 'Tambahkan meja pertama pada venue Anda untuk mulai mengelola data meja mahjong.'}
                            </p>
                            {!hasFilter && (
                                <button type="button" onClick={openCreateModal} className="mt-5 inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                    Tambah Meja
                                </button>
                            )}
                        </div>
                    ) : (
                        <div className="grid gap-4 p-4 sm:p-5 xl:grid-cols-2">
                            {mejaList.map((meja) => {
                                const berjalan = meja.booking_berjalan ?? [];
                                const akanDatang = meja.booking_akan_datang ?? [];
                                const sedangAktif = berjalan.length > 0;
                                const warna = sedangAktif
                                    ? {
                                          card: 'border-emerald-200 ring-1 ring-emerald-100',
                                          top: 'from-emerald-500 via-emerald-400 to-teal-400',
                                          header: 'bg-gradient-to-r from-emerald-50 to-teal-50/60',
                                          icon: 'bg-emerald-600 text-white shadow-emerald-200',
                                      }
                                    : {
                                          card: 'border-sky-100',
                                          top: 'from-sky-400 via-cyan-400 to-emerald-300',
                                          header: 'bg-gradient-to-r from-sky-50 to-cyan-50/60',
                                          icon: 'bg-sky-500 text-white shadow-sky-200',
                                      };

                                return (
                                    <div key={meja.id} className={`overflow-hidden rounded-2xl border bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md ${warna.card}`}>
                                        <div className={`h-1.5 bg-gradient-to-r ${warna.top}`} />
                                        <div className={`flex items-start justify-between gap-3 border-b border-slate-100 px-4 py-4 ${warna.header}`}>
                                            <div className="min-w-0">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <span className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-xl shadow-sm ${warna.icon}`}>
                                                        <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                                            <path strokeLinecap="round" strokeLinejoin="round" d="M3 10h18M5 10v8m14-8v8M7 21h10M6 10V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v4" />
                                                        </svg>
                                                    </span>
                                                    <div className="min-w-0">
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <h3 className="text-base font-bold text-slate-900">{meja.nama_meja}</h3>
                                                            <span className="inline-flex rounded-lg bg-white/80 px-2 py-0.5 text-[11px] font-semibold text-slate-700 ring-1 ring-slate-200">
                                                                {meja.kode_meja}
                                                            </span>
                                                        </div>
                                                        <div className="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                                            <span className="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-2.5 py-1 font-semibold text-sky-700 ring-1 ring-sky-100">
                                                                <svg xmlns="http://www.w3.org/2000/svg" className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                                                    <path strokeLinecap="round" strokeLinejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                                    <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                                                                </svg>
                                                                {meja.vanue?.nama ?? 'Tanpa venue'}
                                                            </span>
                                                            <span className="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-2.5 py-1 font-semibold text-violet-700 ring-1 ring-violet-100">
                                                                Aturan: {meja.aturan_main_mode === 'bebas'
                                                                    ? 'Bebas pilih'
                                                                    : meja.aturan_main_mode === 'tetap'
                                                                        ? (meja.aturan_main || 'Tetap')
                                                                        : 'Ikut venue'}
                                                            </span>
                                                            {sedangAktif ? (
                                                                <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white">
                                                                    <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-white" />
                                                                    Sedang Dipakai
                                                                </span>
                                                            ) : (
                                                                <span className="inline-flex rounded-full bg-white/80 px-2.5 py-1 text-[11px] font-semibold text-slate-600 ring-1 ring-slate-200">
                                                                    Kosong
                                                                </span>
                                                            )}
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div className="flex shrink-0 items-center gap-1.5">
                                                <button type="button" onClick={() => setQrTarget(meja)} className="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50" aria-label="QR" title="QR Code">
                                                    <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
                                                        <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 4.5h4.5v4.5h-4.5V4.5Zm12 0h4.5v4.5h-4.5V4.5Zm-12 10.5h4.5v4.5h-4.5V15Zm9.75-3h3v3h-3v-3Zm3.75 3h.75v.75H17.25V15Zm-3 3h3v.75h-3V18Zm3.75.75h.75V21H18v-2.25Zm-4.5-.75h.75V21h-.75v-2.25Z" />
                                                    </svg>
                                                </button>
                                                <button type="button" onClick={() => openEditModal(meja)} className="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-emerald-100 bg-white text-emerald-700 transition hover:bg-emerald-50" aria-label="Edit" title="Edit">
                                                    <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
                                                        <path strokeLinecap="round" strokeLinejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                                    </svg>
                                                </button>
                                                <button type="button" onClick={() => setDeleteTarget(meja)} className="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-rose-100 bg-white text-rose-600 transition hover:bg-rose-50" aria-label="Hapus" title="Hapus">
                                                    <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
                                                        <path strokeLinecap="round" strokeLinejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>

                                        <div className="space-y-4 px-4 py-4">
                                            <div className="rounded-xl border border-emerald-100 bg-emerald-50/30 p-3">
                                                <div className="mb-2 flex items-center justify-between gap-2">
                                                    <p className="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-emerald-700">
                                                        <span className="h-2 w-2 rounded-full bg-emerald-500" />
                                                        Sedang Berjalan
                                                    </p>
                                                    {berjalan.length > 0 && <span className="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">{berjalan.length} booking</span>}
                                                </div>
                                                {berjalan.length === 0 ? (
                                                    <div className="rounded-lg border border-dashed border-emerald-200 bg-white/70 px-3 py-3 text-xs text-slate-500">
                                                        Tidak ada booking yang sedang berjalan sekarang.
                                                    </div>
                                                ) : (
                                                    <div className="space-y-2">
                                                        {berjalan.map((booking) => {
                                                            const status = statusBookingLabel(booking.status_booking);
                                                            return (
                                                                <div key={booking.id} className="rounded-xl border border-emerald-200 bg-white px-3 py-3 shadow-sm">
                                                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                                                        <div>
                                                                            <p className="text-sm font-semibold text-slate-900">{booking.nama_pemesan}</p>
                                                                            <p className="mt-0.5 text-xs text-slate-600">
                                                                                {booking.kode_user ? `${booking.kode_user} · ` : ''}{booking.kode_booking ?? '-'}
                                                                            </p>
                                                                        </div>
                                                                        <span className={`inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ${status.className}`}>
                                                                            {status.label}
                                                                        </span>
                                                                    </div>
                                                                    <div className="mt-2 flex items-center gap-1.5 text-xs font-medium text-emerald-800">
                                                                        <ClockIcon className="h-3.5 w-3.5" />
                                                                        <span>{booking.jam_mulai} - {booking.jam_selesai}</span>
                                                                        <span className="text-emerald-600">· Hari ini</span>
                                                                    </div>
                                                                </div>
                                                            );
                                                        })}
                                                    </div>
                                                )}
                                            </div>

                                            <div className="rounded-xl border border-sky-100 bg-sky-50/40 p-3">
                                                <div className="mb-2 flex items-center justify-between gap-2">
                                                    <p className="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-sky-700">
                                                        <span className="h-2 w-2 rounded-full bg-sky-400" />
                                                        Jadwal Akan Datang
                                                    </p>
                                                    <span className="rounded-full bg-sky-100 px-2 py-0.5 text-[11px] font-semibold text-sky-700">{meja.jumlah_booking_akan_datang ?? 0} jadwal</span>
                                                </div>
                                                {akanDatang.length === 0 ? (
                                                    <div className="rounded-lg border border-dashed border-sky-200 bg-white/70 px-3 py-3 text-xs text-slate-500">
                                                        Belum ada jadwal booking berikutnya.
                                                    </div>
                                                ) : (
                                                    <div className="space-y-2">
                                                        {akanDatang.slice(0, 3).map((booking) => {
                                                            const status = statusBookingLabel(booking.status_booking);
                                                            return (
                                                                <div key={booking.id} className="flex items-start justify-between gap-3 rounded-xl border border-sky-100 bg-white px-3 py-2.5 shadow-sm">
                                                                    <div className="min-w-0">
                                                                        <p className="truncate text-sm font-medium text-slate-800">{booking.nama_pemesan}</p>
                                                                        <p className="mt-0.5 text-xs text-slate-500">{formatTanggal(booking.tgl_main)}</p>
                                                                        <p className="mt-0.5 text-xs font-medium text-sky-800">{booking.jam_mulai} - {booking.jam_selesai}</p>
                                                                    </div>
                                                                    <span className={`inline-flex shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ${status.className}`}>
                                                                        {status.label}
                                                                    </span>
                                                                </div>
                                                            );
                                                        })}
                                                    </div>
                                                )}
                                            </div>
                                        </div>

                                        <div className={`flex items-center justify-between gap-3 border-t px-4 py-3 ${sedangAktif ? 'border-emerald-100 bg-emerald-50/50' : 'border-sky-100 bg-sky-50/40'}`}>
                                            <p className="text-[11px] text-slate-500">
                                                {akanDatang.length > 3
                                                    ? `+${(meja.jumlah_booking_akan_datang ?? 0) - 3} jadwal lainnya`
                                                    : 'Pantau jadwal meja dari sini'}
                                            </p>
                                            <button
                                                type="button"
                                                onClick={() => setJadwalTarget(meja)}
                                                className={`inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold transition ${sedangAktif ? 'border-emerald-200 bg-white text-emerald-700 hover:bg-emerald-50' : 'border-sky-200 bg-white text-sky-700 hover:bg-sky-50'}`}
                                            >
                                                <ClockIcon className="h-3.5 w-3.5" />
                                                Lihat Jadwal
                                            </button>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    )}

                    {mejaList.length > 0 && (
                        <div className="flex flex-col gap-3 border-t border-emerald-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                            <p className="text-xs text-slate-500">
                                Menampilkan <span className="font-semibold text-slate-700">{mejas.from ?? 0}</span>–<span className="font-semibold text-slate-700">{mejas.to ?? 0}</span> dari{' '}
                                <span className="font-semibold text-slate-700">{mejas.total}</span> meja
                            </p>

                            {mejas.last_page > 1 && (
                                <div className="flex flex-wrap items-center gap-1.5">
                                    {mejas.links.map((link, index) =>
                                        link.url ? (
                                            <Link
                                                key={index}
                                                href={link.url}
                                                preserveScroll
                                                className={`inline-flex min-w-8 items-center justify-center rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition ${
                                                    link.active
                                                        ? 'border-emerald-600 bg-emerald-600 text-white'
                                                        : 'border-slate-200 bg-white text-slate-600 hover:bg-emerald-50 hover:text-emerald-700'
                                                }`}
                                                dangerouslySetInnerHTML={{ __html: link.label }}
                                            />
                                        ) : (
                                            <span
                                                key={index}
                                                className="inline-flex min-w-8 cursor-not-allowed items-center justify-center rounded-lg border border-slate-100 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-300"
                                                dangerouslySetInnerHTML={{ __html: link.label }}
                                            />
                                        ),
                                    )}
                                </div>
                            )}
                        </div>
                    )}
                </div>
            </div>

            {jadwalTarget && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm" onMouseDown={(event) => { if (event.target === event.currentTarget) setJadwalTarget(null); }}>
                    <div className="max-h-[85vh] w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl">
                        <div className="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                            <div>
                                <h2 className="text-base font-semibold text-slate-900">Jadwal Meja {jadwalTarget.nama_meja}</h2>
                                <p className="mt-0.5 text-sm text-slate-500">
                                    {jadwalTarget.kode_meja} · {jadwalTarget.vanue?.nama ?? 'Tanpa venue'}
                                </p>
                            </div>
                            <button type="button" onClick={() => setJadwalTarget(null)} className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup modal">
                                <CloseIcon />
                            </button>
                        </div>

                        <div className="max-h-[calc(85vh-88px)] space-y-5 overflow-y-auto px-6 py-5">
                            <div>
                                <h3 className="text-sm font-semibold text-slate-900">Sedang Berjalan</h3>
                                <div className="mt-3 space-y-2">
                                    {(jadwalTarget.booking_berjalan ?? []).length === 0 ? (
                                        <p className="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-500">Tidak ada booking yang sedang berjalan.</p>
                                    ) : (
                                        (jadwalTarget.booking_berjalan ?? []).map((booking) => {
                                            const status = statusBookingLabel(booking.status_booking);
                                            return (
                                                <div key={booking.id} className="rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3">
                                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                                        <div>
                                                            <p className="text-sm font-semibold text-slate-900">{booking.nama_pemesan}</p>
                                                            <p className="mt-0.5 text-xs text-slate-500">{booking.kode_user ? `${booking.kode_user} · ` : ''}{booking.kode_booking ?? '-'}</p>
                                                        </div>
                                                        <span className={`inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ${status.className}`}>{status.label}</span>
                                                    </div>
                                                    <p className="mt-2 text-sm font-medium text-emerald-800">{formatTanggal(booking.tgl_main)} · {booking.jam_mulai} - {booking.jam_selesai}</p>
                                                </div>
                                            );
                                        })
                                    )}
                                </div>
                            </div>

                            <div>
                                <h3 className="text-sm font-semibold text-slate-900">Jadwal Akan Datang</h3>
                                <div className="mt-3 space-y-2">
                                    {(jadwalTarget.booking_akan_datang ?? []).length === 0 ? (
                                        <p className="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-500">Belum ada jadwal booking akan datang.</p>
                                    ) : (
                                        (jadwalTarget.booking_akan_datang ?? []).map((booking) => {
                                            const status = statusBookingLabel(booking.status_booking);
                                            return (
                                                <div key={booking.id} className="rounded-xl border border-slate-200 bg-white px-4 py-3">
                                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                                        <div>
                                                            <p className="text-sm font-semibold text-slate-900">{booking.nama_pemesan}</p>
                                                            <p className="mt-0.5 text-xs text-slate-500">{booking.kode_user ? `${booking.kode_user} · ` : ''}{booking.kode_booking ?? '-'}</p>
                                                        </div>
                                                        <span className={`inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ${status.className}`}>{status.label}</span>
                                                    </div>
                                                    <p className="mt-2 text-sm font-medium text-slate-700">{formatTanggal(booking.tgl_main)} · {booking.jam_mulai} - {booking.jam_selesai}</p>
                                                </div>
                                            );
                                        })
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {formOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm" onMouseDown={(event) => { if (event.target === event.currentTarget) { closeFormModal(); } }}>
                    <div className="w-full max-w-lg rounded-2xl bg-white shadow-2xl">
                        <div className="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                            <div>
                                <h2 className="text-base font-semibold text-slate-900">{editingMeja ? 'Edit Meja' : 'Tambah Meja'}</h2>
                                <p className="mt-0.5 text-sm text-slate-500">{editingMeja ? `Perbarui data meja ${editingMeja.kode_meja}.` : 'Lengkapi data meja baru di bawah ini.'}</p>
                            </div>
                            <button type="button" onClick={closeFormModal} disabled={processing} className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 disabled:opacity-60" aria-label="Tutup modal">
                                <CloseIcon />
                            </button>
                        </div>
                        <div className="max-h-[70vh] overflow-y-auto px-6 py-5">
                            <MejaForm
                                data={data}
                                setData={setData}
                                errors={errors}
                                processing={processing}
                                onSubmit={submitForm}
                                onCancel={closeFormModal}
                                submitLabel={editingMeja ? 'Simpan Perubahan' : 'Simpan Meja'}
                                isEditing={Boolean(editingMeja)}
                                vanues={vanues}
                                aturanMahjongs={aturanMahjongs}
                                currentAdmin={currentAdmin}
                                kodeInputRef={kodeInputRef}
                            />
                        </div>
                    </div>
                </div>
            )}

            {deleteTarget && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
                    <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                        <div className="flex items-start gap-4">
                            <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                                <svg xmlns="http://www.w3.org/2000/svg" className="h-6 w-6" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M12 9v3.75m0 3h.008v.008H12v-.008ZM12 3.75 2.25 20.25h19.5L12 3.75Z" />
                                </svg>
                            </span>
                            <div className="min-w-0">
                                <h2 className="text-base font-semibold text-slate-900">Hapus meja ini?</h2>
                                <p className="mt-1 text-sm leading-relaxed text-slate-500">
                                    Meja <span className="font-semibold text-slate-700">{deleteTarget.nama_meja}</span> ({deleteTarget.kode_meja})
                                    {deleteTarget.vanue ? <> di venue <span className="font-semibold text-slate-700">{deleteTarget.vanue.nama}</span></> : null} akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.
                                </p>
                            </div>
                        </div>
                        <div className="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                            <button type="button" onClick={() => setDeleteTarget(null)} disabled={deleting} className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-60">Batal</button>
                            <button type="button" onClick={confirmDelete} disabled={deleting} className="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60">
                                {deleting && <svg className="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" /><path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" /></svg>}
                                {deleting ? 'Menghapus...' : 'Ya, Hapus'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {qrTarget && (
                <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm" onMouseDown={(event) => { if (event.target === event.currentTarget) { setQrTarget(null); } }}>
                    <div className="w-full max-w-sm rounded-2xl bg-white shadow-2xl">
                        <div className="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
                            <div>
                                <h2 className="text-base font-semibold text-slate-900">QR Code Meja</h2>
                                <p className="mt-0.5 text-sm text-slate-500">{qrTarget.nama_meja} · {qrTarget.kode_meja}{qrTarget.vanue ? ` · ${qrTarget.vanue.nama}` : ''}</p>
                            </div>
                            <button type="button" onClick={() => setQrTarget(null)} className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup modal">
                                <CloseIcon />
                            </button>
                        </div>
                        <div className="px-6 py-6 text-center">
                            <div className="mx-auto inline-flex rounded-2xl border-2 border-emerald-600 bg-white p-4">
                                <img src={`/admin/mejas/${qrTarget.id}/qr-code/gambar`} alt={`QR Code ${qrTarget.kode_meja}`} className="h-48 w-48" />
                            </div>
                            <p className="mt-4 inline-flex rounded-lg bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-700 ring-1 ring-emerald-100">{qrTarget.kode_meja}</p>
                            <p className="mt-2 text-xs text-slate-500">QR code diambil dari kode meja. Cetak dan tempelkan pada meja.</p>
                        </div>
                        <div className="flex flex-col-reverse gap-3 border-t border-slate-100 px-6 py-4 sm:flex-row sm:justify-end">
                            <button type="button" onClick={() => setQrTarget(null)} className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Tutup</button>
                            <a href={`/admin/mejas/${qrTarget.id}/qr-code`} className="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                                <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                                Download PDF
                            </a>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}

Index.layout = (page) => (
    <AdminLayout title="Data Meja" subtitle="Monitor meja, booking berjalan, dan jadwal venue">
        {page}
    </AdminLayout>
);
