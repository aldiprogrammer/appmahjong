import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import AdminLayout from '../../../Layouts/AdminLayout';
import FaanHandForm from './Partials/FaanHandForm';

function EmptyIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-10 w-10" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2Z" />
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

export default function Index({ faanHands, aturanMahjongs, kategoriFaans, presetSyarat, presetFaan, daftarKartu, menggantikanPilihan, filters }) {
    const { flash } = usePage().props;
    const [search, setSearch] = useState(filters?.search ?? '');
    const [aturanTerpilih, setAturanTerpilih] = useState(filters?.aturan ?? '');
    const [successMessage, setSuccessMessage] = useState(flash?.success ?? null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [deleting, setDeleting] = useState(false);
    const [selectedIds, setSelectedIds] = useState([]);
    const [bulkDeleteOpen, setBulkDeleteOpen] = useState(false);
    const [bulkDeleting, setBulkDeleting] = useState(false);
    const [formOpen, setFormOpen] = useState(false);
    const [editingFaan, setEditingFaan] = useState(null);
    const aturanSelectRef = useRef(null);

    const labelNilaiOpsi = (field, nilai) => {
        if (nilai === undefined || nilai === null || nilai === '') {
            return null;
        }

        if (typeof nilai === 'boolean') {
            return nilai ? field.label : null;
        }

        const teks = String(nilai);
        const pilihan = (field.pilihan ?? []).find((item) => String(item.nilai) === teks);

        if (pilihan) {
            return pilihan.label;
        }

        return (daftarKartu ?? []).find((kartu) => kartu.code === teks)?.label ?? teks;
    };

    const labelSyarat = (syarat) => {
        const daftar = (presetSyarat ?? []).flatMap((grup) => grup.daftar ?? []);

        return (syarat ?? []).map((item) => {
            const preset = daftar.find((syaratDaftar) => syaratDaftar.kunci === item.kunci);
            const label = preset?.label ?? item.kunci;
            const detail = (preset?.opsi ?? [])
                .map((field) => {
                    const nilai = labelNilaiOpsi(field, item.opsi?.[field.kunci]);

                    return nilai ? `${field.label}: ${nilai}` : null;
                })
                .filter(Boolean);

            return detail.length > 0 ? `${label} (${detail.join(', ')})` : label;
        });
    };

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        id_aturanmahjong: '',
        id_kategorifaan: '',
        nama_faan: '',
        inggris: '',
        kode: '',
        label_hasil: '',
        pola_kartu: '',
        syarat: [],
        is_active: true,
        kelompok_eksklusif: '',
        menggantikan: [],
        per_kejadian: false,
        faan_asli: '',
        faan: '',
        point_pakai_joker: '',
    });

    useEffect(() => {
        setSuccessMessage(flash?.success ?? null);
    }, [flash?.success]);

    useEffect(() => {
        if (!formOpen) {
            return;
        }

        const timer = setTimeout(() => aturanSelectRef.current?.focus(), 80);

        return () => clearTimeout(timer);
    }, [formOpen]);

    useEffect(() => {
        if (!formOpen && !deleteTarget) {
            return;
        }

        const handleEscape = (event) => {
            if (event.key !== 'Escape' || processing || deleting) {
                return;
            }

            setFormOpen(false);
            setEditingFaan(null);
            setDeleteTarget(null);
        };

        window.addEventListener('keydown', handleEscape);

        return () => window.removeEventListener('keydown', handleEscape);
    }, [formOpen, deleteTarget, processing, deleting]);

    const submitSearch = (event) => {
        event.preventDefault();

        router.get('/admin/faan-hands', {
            ...(search !== '' ? { search } : {}),
            ...(aturanTerpilih !== '' ? { aturan: aturanTerpilih } : {}),
        }, { preserveState: true, replace: true });
    };

    const resetSearch = () => {
        setSearch('');
        setAturanTerpilih('');
        router.get('/admin/faan-hands', {}, { preserveState: true, replace: true });
    };

    const pilihAturan = (id) => {
        setAturanTerpilih(id);
        router.get('/admin/faan-hands', {
            ...(search !== '' ? { search } : {}),
            ...(id !== '' ? { aturan: id } : {}),
        }, { preserveState: true, replace: true });
    };

    const aturanAktif = (aturanMahjongs ?? []).find(
        (aturan) => String(aturan.id) === String(aturanTerpilih),
    );

    const openCreateModal = () => {
        reset();
        clearErrors();
        setEditingFaan(null);
        setData('id_aturanmahjong', aturanTerpilih);
        setFormOpen(true);
    };

    const openPresetPong19 = () => {
        reset();
        clearErrors();
        setEditingFaan(null);
        setData('id_aturanmahjong', aturanTerpilih);
        setData('nama_faan', 'Pong 1 & 9');
        setData('inggris', 'Pong 1 & 9');
        setData('pola_kartu', '');
        setData('syarat', []);
        setData('faan_asli', '1');
        setData('faan', '1');
        setFormOpen(true);
    };

    const openPresetNagaGiok = () => {
        reset();
        clearErrors();
        setEditingFaan(null);
        setData('id_aturanmahjong', aturanTerpilih);
        setData('nama_faan', 'Naga Giok');
        setData('inggris', 'Jade Dragon');
        setData('pola_kartu', '');
        setData('syarat', []);
        setData('faan_asli', '13');
        setData('faan', '13');
        setFormOpen(true);
    };

    const openEditModal = (faan) => {
        clearErrors();
        setData({
            id_aturanmahjong: faan.id_aturanmahjong,
            id_kategorifaan: faan.id_kategorifaan,
            nama_faan: faan.nama_faan,
            inggris: faan.inggris,
            kode: faan.kode ?? '',
            label_hasil: faan.label_hasil ?? '',
            pola_kartu: faan.pola_kartu ?? '',
            syarat: faan.syarat ?? [],
            is_active: faan.is_active ?? true,
            kelompok_eksklusif: faan.kelompok_eksklusif ?? '',
            menggantikan: faan.menggantikan ?? [],
            per_kejadian: faan.per_kejadian ?? false,
            faan_asli: faan.faan_asli,
            faan: faan.faan,
            point_pakai_joker: faan.point_pakai_joker ?? '',
        });
        setEditingFaan(faan);
        setFormOpen(true);
    };

    const closeFormModal = () => {
        if (processing) {
            return;
        }

        setFormOpen(false);
        setEditingFaan(null);
        reset();
        clearErrors();
    };

    const submitForm = (event) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                setFormOpen(false);
                setEditingFaan(null);
                reset();
            },
        };

        if (editingFaan) {
            put(`/admin/faan-hands/${editingFaan.id}`, options);

            return;
        }

        post('/admin/faan-hands', options);
    };

    const confirmDelete = () => {
        if (!deleteTarget) {
            return;
        }

        setDeleting(true);

        router.delete(`/admin/faan-hands/${deleteTarget.id}`, {
            preserveScroll: true,
            onSuccess: () => setDeleteTarget(null),
            onFinish: () => setDeleting(false),
        });
    };

    const pageIds = (faanHands?.data ?? []).map((faan) => faan.id);
    const allSelected = pageIds.length > 0 && pageIds.every((id) => selectedIds.includes(id));
    const someSelected = selectedIds.length > 0;

    const toggleSelectAll = () => {
        if (allSelected) {
            setSelectedIds((sebelumnya) => sebelumnya.filter((id) => !pageIds.includes(id)));

            return;
        }

        setSelectedIds((sebelumnya) => [...new Set([...sebelumnya, ...pageIds])]);
    };

    const toggleSelect = (id) => {
        setSelectedIds((sebelumnya) => (
            sebelumnya.includes(id)
                ? sebelumnya.filter((item) => item !== id)
                : [...sebelumnya, id]
        ));
    };

    useEffect(() => {
        setSelectedIds((sebelumnya) => sebelumnya.filter((id) => pageIds.includes(id)));
    }, [faanHands?.data]);

    const confirmBulkDelete = () => {
        if (selectedIds.length === 0) {
            return;
        }

        setBulkDeleting(true);

        router.delete('/admin/faan-hands/bulk', {
            data: { ids: selectedIds },
            preserveScroll: true,
            onSuccess: () => {
                setSelectedIds([]);
                setBulkDeleteOpen(false);
            },
            onFinish: () => setBulkDeleting(false),
        });
    };

    return (
        <>
            <Head title="Faan Hand" />

            <div className="mx-auto max-w-7xl space-y-6">
                {successMessage && (
                    <div className="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                        </span>
                        <p className="font-medium">{successMessage}</p>
                        <button
                            type="button"
                            onClick={() => setSuccessMessage(null)}
                            className="ml-auto inline-flex h-7 w-7 items-center justify-center rounded-lg text-emerald-600 transition hover:bg-emerald-100"
                            aria-label="Tutup notifikasi"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                )}

                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-xl font-bold text-slate-900">Faan Hand</h1>
                        <p className="text-sm text-slate-500">Kelola faan hand per aturan mahjong. Pilih aturan untuk melihat dan menambah faannya.</p>
                    </div>
                    <div className="flex flex-col gap-2 sm:flex-row">
                        <button
                            type="button"
                            onClick={openPresetPong19}
                            className="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 shadow-sm transition hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Tambah Pong 1 &amp; 9
                        </button>
                        <button
                            type="button"
                            onClick={openPresetNagaGiok}
                            className="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 shadow-sm transition hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Tambah Naga Giok
                        </button>
                        <button
                            type="button"
                            onClick={() => setBulkDeleteOpen(true)}
                            disabled={!someSelected}
                            className="inline-flex items-center justify-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm font-semibold text-rose-700 shadow-sm transition hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                            </svg>
                            Hapus terpilih{someSelected ? ` (${selectedIds.length})` : ''}
                        </button>
                        <button
                            type="button"
                            onClick={openCreateModal}
                            className="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Tambah Faan
                        </button>
                    </div>
                </div>

                <div className="overflow-hidden rounded-2xl border border-emerald-100 bg-white shadow-sm">
                    <div className="space-y-3 border-b border-emerald-100 px-4 py-4 sm:px-5">
                        <div className="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                            <div className="flex w-full flex-col gap-3 sm:flex-row sm:items-end">
                                <div className="w-full sm:max-w-xs">
                                    <label htmlFor="filter_aturan" className="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        Aturan Mahjong
                                    </label>
                                    <select
                                        id="filter_aturan"
                                        value={aturanTerpilih}
                                        onChange={(event) => pilihAturan(event.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                    >
                                        <option value="">Semua aturan</option>
                                        {(aturanMahjongs ?? []).map((aturan) => (
                                            <option key={aturan.id} value={aturan.id}>
                                                {aturan.kode} — {aturan.nama_aturan} ({aturan.faan_hands_count ?? 0} faan)
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <form onSubmit={submitSearch} className="flex w-full flex-1 gap-2 sm:max-w-md">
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
                                            placeholder="Cari nama faan, pola kartu, atau kategori..."
                                            className="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                        />
                                    </div>
                                    <button
                                        type="submit"
                                        className="inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100"
                                    >
                                        Cari
                                    </button>
                                    {(filters?.search || filters?.aturan) && (
                                        <button
                                            type="button"
                                            onClick={resetSearch}
                                            className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-500 transition hover:bg-slate-50"
                                        >
                                            Reset
                                        </button>
                                    )}
                                </form>
                            </div>

                            <p className="shrink-0 text-xs text-slate-500">
                                Total <span className="font-semibold text-slate-700">{faanHands.total}</span> faan
                            </p>
                        </div>

                        {aturanAktif && (
                            <p className="text-xs font-medium text-emerald-700">
                                Menampilkan faan milik {aturanAktif.kode} — {aturanAktif.nama_aturan}
                                {typeof aturanAktif.faan_hands_count === 'number' ? ` (${aturanAktif.faan_hands_count} faan)` : ''}.
                            </p>
                        )}
                    </div>

                    {faanHands.data.length === 0 ? (
                        <div className="flex flex-col items-center justify-center px-6 py-16 text-center">
                            <span className="flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-500">
                                <EmptyIcon />
                            </span>
                            <h2 className="mt-4 text-sm font-semibold text-slate-800">
                                {filters?.search ? 'Faan hand tidak ditemukan' : 'Belum ada faan hand'}
                            </h2>
                            <p className="mt-1 max-w-sm text-sm text-slate-500">
                                {filters?.search
                                    ? 'Coba gunakan kata kunci lain untuk menemukan faan yang dicari.'
                                    : 'Tambahkan faan pertama untuk mulai mengelola data faan hand.'}
                            </p>
                            {!filters?.search && (
                                <button
                                    type="button"
                                    onClick={openCreateModal}
                                    className="mt-5 inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                    Tambah Faan
                                </button>
                            )}
                        </div>
                    ) : (
                        <>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[1180px] text-left text-sm">
                                    <thead className="bg-emerald-50/60 text-xs uppercase tracking-wide text-emerald-800">
                                        <tr>
                                            <th className="px-5 py-3 font-semibold">
                                                <input
                                                    type="checkbox"
                                                    checked={allSelected}
                                                    onChange={toggleSelectAll}
                                                    aria-label="Pilih semua faan di halaman ini"
                                                    className="h-4 w-4 cursor-pointer rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                />
                                            </th>
                                            <th className="px-5 py-3 font-semibold">No</th>
                                            <th className="px-5 py-3 font-semibold">Aturan Mahjong</th>
                                            <th className="px-5 py-3 font-semibold">Kategori Faan</th>
                                            <th className="px-5 py-3 font-semibold">Nama Faan</th>
                                            <th className="px-5 py-3 font-semibold">Inggris</th>
                                            <th className="px-5 py-3 font-semibold">Combo</th>
                                            <th className="px-5 py-3 font-semibold">Faan Asli</th>
                                            <th className="px-5 py-3 font-semibold">Faan</th>
                                            <th className="px-5 py-3 font-semibold">Status</th>
                                            <th className="px-5 py-3 font-semibold text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-emerald-50">
                                        {faanHands.data.map((faan, index) => (
                                            <tr key={faan.id} className="transition hover:bg-emerald-50/40">
                                                <td className="px-5 py-3.5">
                                                    <input
                                                        type="checkbox"
                                                        checked={selectedIds.includes(faan.id)}
                                                        onChange={() => toggleSelect(faan.id)}
                                                        aria-label={`Pilih ${faan.nama_faan}`}
                                                        className="h-4 w-4 cursor-pointer rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                    />
                                                </td>
                                                <td className="px-5 py-3.5 text-slate-500">
                                                    {(faanHands.from ?? 0) + index}
                                                </td>
                                                <td className="px-5 py-3.5">
                                                    <div className="flex flex-col gap-1">
                                                        <span className="inline-flex w-fit items-center rounded-lg bg-slate-100 px-2 py-1 font-mono text-xs font-semibold text-slate-700">
                                                            {faan.aturan_mahjong?.kode ?? '-'}
                                                        </span>
                                                        <span className="text-xs font-semibold text-slate-700">
                                                            {faan.aturan_mahjong?.nama_aturan ?? `ID ${faan.id_aturanmahjong}`}
                                                        </span>
                                                    </div>
                                                </td>
                                                <td className="px-5 py-3.5">
                                                    <span className="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                                        {faan.kategori_faan?.nama ?? '-'}
                                                    </span>
                                                </td>
                                                <td className="px-5 py-3.5 font-semibold text-slate-800">{faan.nama_faan}</td>
                                                <td className="px-5 py-3.5 text-slate-600">{faan.inggris}</td>
                                                <td className="px-5 py-3.5">
                                                    <div className="flex max-w-[240px] flex-wrap gap-1.5">
                                                        {faan.pola_kartu && (
                                                            <span className="inline-flex max-w-full items-center truncate rounded-lg bg-indigo-50 px-2.5 py-1 font-mono text-xs font-semibold text-indigo-700" title={faan.pola_kartu}>
                                                                {faan.pola_kartu}
                                                            </span>
                                                        )}
                                                        {labelSyarat(faan.syarat).map((label, indeks) => (
                                                            <span key={`${label}-${indeks}`} title={label} className="inline-flex max-w-full items-center truncate rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                                                {label}
                                                            </span>
                                                        ))}
                                                        {! faan.pola_kartu && (faan.syarat ?? []).length === 0 && (
                                                            <span className="text-xs text-slate-400">Bawaan</span>
                                                        )}
                                                    </div>
                                                </td>
                                                <td className="px-5 py-3.5">
                                                    <span className="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                                        {faan.faan_asli}
                                                    </span>
                                                </td>
                                                <td className="px-5 py-3.5">
                                                    <span className="inline-flex items-center rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                                        {faan.faan}
                                                    </span>
                                                </td>
                                                <td className="px-5 py-3.5">
                                                    <span className={`inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-semibold ${faan.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'}`}>
                                                        {faan.is_active ? 'Aktif' : 'Tidak aktif'}
                                                    </span>
                                                </td>
                                                <td className="px-5 py-3.5">
                                                    <div className="flex items-center justify-end gap-2">
                                                        <button
                                                            type="button"
                                                            onClick={() => openEditModal(faan)}
                                                            className="inline-flex items-center gap-1.5 rounded-lg border border-emerald-100 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-50"
                                                        >
                                                            <svg xmlns="http://www.w3.org/2000/svg" className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
                                                                <path strokeLinecap="round" strokeLinejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                                            </svg>
                                                            Edit
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => setDeleteTarget(faan)}
                                                            className="inline-flex items-center gap-1.5 rounded-lg border border-rose-100 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50"
                                                        >
                                                            <svg xmlns="http://www.w3.org/2000/svg" className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
                                                                <path strokeLinecap="round" strokeLinejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                            </svg>
                                                            Hapus
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            <div className="flex flex-col gap-3 border-t border-emerald-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                                <p className="text-xs text-slate-500">
                                    Menampilkan <span className="font-semibold text-slate-700">{faanHands.from ?? 0}</span>–
                                    <span className="font-semibold text-slate-700">{faanHands.to ?? 0}</span> dari{' '}
                                    <span className="font-semibold text-slate-700">{faanHands.total}</span> faan
                                </p>

                                {faanHands.last_page > 1 && (
                                    <div className="flex flex-wrap items-center gap-1.5">
                                        {faanHands.links.map((link, index) =>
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
                        </>
                    )}
                </div>
            </div>

            {formOpen && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm"
                    onMouseDown={(event) => {
                        if (event.target === event.currentTarget) {
                            closeFormModal();
                        }
                    }}
                >
                    <div className="w-full max-w-4xl rounded-2xl bg-white shadow-2xl">
                        <div className="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                            <div>
                                <h2 className="text-base font-semibold text-slate-900">
                                    {editingFaan ? 'Edit Faan Hand' : 'Tambah Faan Hand'}
                                </h2>
                                <p className="mt-0.5 text-sm text-slate-500">
                                    {editingFaan
                                        ? `Perbarui data ${editingFaan.nama_faan}.`
                                        : 'Lengkapi data faan hand baru di bawah ini.'}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={closeFormModal}
                                disabled={processing}
                                className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 disabled:opacity-60"
                                aria-label="Tutup modal"
                            >
                                <CloseIcon />
                            </button>
                        </div>

                        <div className="max-h-[70vh] overflow-y-auto px-6 py-5">
                            <FaanHandForm
                                data={data}
                                setData={setData}
                                errors={errors}
                                processing={processing}
                                onSubmit={submitForm}
                                onCancel={closeFormModal}
                                submitLabel={editingFaan ? 'Simpan Perubahan' : 'Simpan Faan'}
                                aturanMahjongs={aturanMahjongs ?? []}
                                aturanSelectRef={aturanSelectRef}
                                kategoriFaans={kategoriFaans ?? []}
                                presetSyarat={presetSyarat ?? []}
                                presetFaan={presetFaan ?? []}
                                daftarKartu={daftarKartu ?? []}
                                menggantikanPilihan={menggantikanPilihan ?? []}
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
                                <h2 className="text-base font-semibold text-slate-900">Hapus faan ini?</h2>
                                <p className="mt-1 text-sm leading-relaxed text-slate-500">
                                    Faan <span className="font-semibold text-slate-700">{deleteTarget.nama_faan}</span> ({deleteTarget.inggris}) akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.
                                </p>
                            </div>
                        </div>

                        <div className="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                onClick={() => setDeleteTarget(null)}
                                disabled={deleting}
                                className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-60"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                onClick={confirmDelete}
                                disabled={deleting}
                                className="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {deleting && (
                                    <svg className="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                        <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                                    </svg>
                                )}
                                {deleting ? 'Menghapus...' : 'Ya, Hapus'}
                            </button>
                        </div>
                    </div>
                </div>
            )}
            {bulkDeleteOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
                    <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                        <div className="flex items-start gap-4">
                            <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                                <svg xmlns="http://www.w3.org/2000/svg" className="h-6 w-6" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M12 9v3.75m0 3h.008v.008H12v-.008ZM12 3.75 2.25 20.25h19.5L12 3.75Z" />
                                </svg>
                            </span>
                            <div className="min-w-0">
                                <h2 className="text-base font-semibold text-slate-900">Hapus faan terpilih?</h2>
                                <p className="mt-1 text-sm leading-relaxed text-slate-500">
                                    Sebanyak <span className="font-semibold text-slate-700">{selectedIds.length}</span> faan hand akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.
                                </p>
                            </div>
                        </div>

                        <div className="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                onClick={() => setBulkDeleteOpen(false)}
                                disabled={bulkDeleting}
                                className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-60"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                onClick={confirmBulkDelete}
                                disabled={bulkDeleting}
                                className="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {bulkDeleting && (
                                    <svg className="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                        <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                                    </svg>
                                )}
                                {bulkDeleting ? 'Menghapus...' : 'Ya, Hapus Semua'}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}

Index.layout = (page) => (
    <AdminLayout title="Faan Hand" subtitle="Kelola daftar faan hand mahjong">
        {page}
    </AdminLayout>
);
