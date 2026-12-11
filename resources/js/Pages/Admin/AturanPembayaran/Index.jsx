import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import AdminLayout from '../../../Layouts/AdminLayout';
import AturanPembayaranForm from './Partials/AturanPembayaranForm';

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

const dataAwal = {
    id_aturanmahjong: '',
    nama: '',
    kode: '',
    mode_chicken: false,
    mode_pembayaran: 'transfer',
    pola_buangan: 'pembuang_2_lainnya_1',
    pola_zimo: 'tiap_1',
    kali_tarik_sendiri: 1,
    tetap_tarik_sendiri: 0,
    kali_pembuang: 2,
    tetap_pembuang: 0,
    kali_lainnya: 1,
    tetap_lainnya: 0,
    orama_kali_zimo: 8,
    orama_kali_makan_buangan: 6,
    orama_kali_lainnya: 1,
    is_active: false,
};

function labelPola(kunci, opsi) {
    return opsi.find((item) => item.value === kunci)?.label ?? 'Pengaturan lama';
}

function adalahOrma(aturan) {
    return aturan.aturan_mahjong?.sistem_penilaian === 'pb_orama';
}

function adalahChicken(aturan) {
    return aturan.aturan_mahjong?.sistem_penilaian === 'chicken';
}

function jenisAturan(aturan) {
    if (adalahOrma(aturan)) {
        return 'ORAMA';
    }

    return aturan.aturan_mahjong?.sistem_penilaian === 'chicken' ? 'Chicken' : 'HK Klasik';
}

export default function Index({ aturanPembayarans, aturanMahjongs, filters, opsiBuangan = [], opsiZimo = [] }) {
    const { flash } = usePage().props;
    const [search, setSearch] = useState(filters?.search ?? '');
    const [successMessage, setSuccessMessage] = useState(flash?.success ?? null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [deleting, setDeleting] = useState(false);
    const [formOpen, setFormOpen] = useState(false);
    const [editingAturan, setEditingAturan] = useState(null);
    const aturanSelectRef = useRef(null);

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({ ...dataAwal });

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

    const submitSearch = (event) => {
        event.preventDefault();

        router.get('/admin/aturan-pembayarans', { search }, { preserveState: true, replace: true });
    };

    const resetSearch = () => {
        setSearch('');
        router.get('/admin/aturan-pembayarans', {}, { preserveState: true, replace: true });
    };

    const openCreateModal = () => {
        reset();
        clearErrors();
        setEditingAturan(null);
        setFormOpen(true);
    };

    const openEditModal = (aturan) => {
        clearErrors();
        setData({
            id_aturanmahjong: aturan.id_aturanmahjong,
            nama: aturan.nama,
            kode: aturan.kode ?? '',
            mode_chicken: aturan.aturan_mahjong?.sistem_penilaian === 'chicken',
            mode_pembayaran: aturan.mode_pembayaran ?? 'transfer',
            pola_buangan: aturan.pola_buangan ?? dataAwal.pola_buangan,
            pola_zimo: aturan.pola_zimo ?? dataAwal.pola_zimo,
            kali_tarik_sendiri: aturan.kali_tarik_sendiri,
            tetap_tarik_sendiri: aturan.tetap_tarik_sendiri,
            kali_pembuang: aturan.kali_pembuang,
            tetap_pembuang: aturan.tetap_pembuang,
            kali_lainnya: aturan.kali_lainnya,
            tetap_lainnya: aturan.tetap_lainnya,
            orama_kali_zimo: aturan.orama_kali_zimo ?? 8,
            orama_kali_makan_buangan: aturan.orama_kali_makan_buangan ?? 6,
            orama_kali_lainnya: aturan.orama_kali_lainnya ?? 1,
            is_active: Boolean(aturan.is_active),
        });
        setEditingAturan(aturan);
        setFormOpen(true);
    };

    const closeFormModal = () => {
        if (processing) {
            return;
        }

        setFormOpen(false);
        setEditingAturan(null);
        reset();
        clearErrors();
    };

    const submitForm = (event) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                setFormOpen(false);
                setEditingAturan(null);
                reset();
            },
        };

        if (editingAturan) {
            put(`/admin/aturan-pembayarans/${editingAturan.id}`, options);

            return;
        }

        post('/admin/aturan-pembayarans', options);
    };

    const toggleStatus = (aturan) => {
        router.patch(`/admin/aturan-pembayarans/${aturan.id}/status`, {
            is_active: !aturan.is_active,
        }, { preserveScroll: true });
    };

    const confirmDelete = () => {
        if (!deleteTarget) {
            return;
        }

        setDeleting(true);

        router.delete(`/admin/aturan-pembayarans/${deleteTarget.id}`, {
            preserveScroll: true,
            onSuccess: () => setDeleteTarget(null),
            onFinish: () => setDeleting(false),
        });
    };

    return (
        <>
            <Head title="Aturan Pembayaran Poin" />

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
                            <CloseIcon />
                        </button>
                    </div>
                )}

                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-xl font-bold text-slate-900">Aturan Pembayaran Poin</h1>
                        <p className="text-sm text-slate-500">
                            Atur siapa yang minus dan berapa kali bayar, sesuai aturan mahjong.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={openCreateModal}
                        className="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Tambah Aturan
                    </button>
                </div>

                <div className="overflow-hidden rounded-2xl border border-emerald-100 bg-white shadow-sm">
                    <div className="flex flex-col gap-3 border-b border-emerald-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                        <form onSubmit={submitSearch} className="flex w-full gap-2 sm:max-w-md">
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
                                    placeholder="Cari nama, kode, atau aturan mahjong..."
                                    className="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                />
                            </div>
                            <button
                                type="submit"
                                className="inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100"
                            >
                                Cari
                            </button>
                            {filters?.search && (
                                <button
                                    type="button"
                                    onClick={resetSearch}
                                    className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-500 transition hover:bg-slate-50"
                                >
                                    Reset
                                </button>
                            )}
                        </form>

                        <p className="text-xs text-slate-500">
                            Total <span className="font-semibold text-slate-700">{aturanPembayarans.total}</span> aturan
                        </p>
                    </div>

                    {aturanPembayarans.data.length === 0 ? (
                        <div className="flex flex-col items-center justify-center px-6 py-16 text-center">
                            <span className="flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-500">
                                <EmptyIcon />
                            </span>
                            <h2 className="mt-4 text-sm font-semibold text-slate-800">
                                {filters?.search ? 'Aturan tidak ditemukan' : 'Belum ada aturan pembayaran'}
                            </h2>
                            <p className="mt-1 max-w-sm text-sm text-slate-500">
                                {filters?.search
                                    ? 'Coba kata kunci lain untuk menemukan aturan yang dicari.'
                                    : 'Tambahkan aturan untuk mengaktifkan pembagian poin minus ke lawan.'}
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
                                    Tambah Aturan
                                </button>
                            )}
                        </div>
                    ) : (
                        <>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[960px] text-left text-sm">
                                    <thead className="bg-emerald-50/60 text-xs uppercase tracking-wide text-emerald-800">
                                        <tr>
                                            <th className="px-5 py-3 font-semibold">No</th>
                                            <th className="px-5 py-3 font-semibold">Nama Aturan</th>
                                            <th className="px-5 py-3 font-semibold">Aturan Mahjong</th>
                                            <th className="px-5 py-3 font-semibold">Jenis</th>
                                            <th className="px-5 py-3 font-semibold">Nilai Dasar</th>
                                            <th className="px-5 py-3 font-semibold">Makan Buangan</th>
                                            <th className="px-5 py-3 font-semibold">Zimo</th>
                                            <th className="px-5 py-3 font-semibold">Status</th>
                                            <th className="px-5 py-3 text-right font-semibold">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-emerald-50">
                                        {aturanPembayarans.data.map((aturan, index) => (
                                            <tr key={aturan.id} className="transition hover:bg-emerald-50/40">
                                                <td className="px-5 py-3.5 text-slate-500">
                                                    {(aturanPembayarans.from ?? 0) + index}
                                                </td>
                                                <td className="px-5 py-3.5">
                                                    <div className="flex flex-col gap-1">
                                                        <span className="font-semibold text-slate-800">{aturan.nama}</span>
                                                        {aturan.kode && (
                                                            <span className="inline-flex w-fit rounded-lg bg-slate-100 px-2 py-1 font-mono text-xs text-slate-600">
                                                                {aturan.kode}
                                                            </span>
                                                        )}
                                                    </div>
                                                </td>
                                                <td className="px-5 py-3.5">
                                                    <div className="flex flex-col gap-1">
                                                        <span className="font-mono text-xs font-semibold text-slate-700">
                                                            {aturan.aturan_mahjong?.kode ?? '-'}
                                                        </span>
                                                        <span className="text-xs text-slate-500">
                                                            {aturan.aturan_mahjong?.nama_aturan ?? `ID ${aturan.id_aturanmahjong}`}
                                                        </span>
                                                    </div>
                                                </td>
                                                <td className="px-5 py-3.5">
                                                    <span className={`inline-flex rounded-lg px-2.5 py-1 text-xs font-bold ${
                                                        adalahOrma(aturan)
                                                            ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-200'
                                                            : 'bg-sky-50 text-sky-700 ring-1 ring-sky-200'
                                                    }`}
                                                    >
                                                        {jenisAturan(aturan)}
                                                    </span>
                                                </td>
                                                <td className="px-5 py-3.5 text-slate-600">
                                                    {adalahOrma(aturan)
                                                        ? 'Poin ORAMA'
                                                        : adalahChicken(aturan)
                                                            ? (aturan.mode_pembayaran === 'additive' ? 'Tanpa minus' : 'Nilai tetap')
                                                            : `×${aturan.pengali_nilai}`}
                                                </td>
                                                <td className="px-5 py-3.5 text-slate-600">
                                                    {adalahOrma(aturan) ? (
                                                        <>
                                                            <span className="block font-medium text-slate-700">
                                                                Pemenang ×{aturan.orama_kali_makan_buangan ?? 6}
                                                            </span>
                                                            <span className="mt-0.5 block text-xs text-slate-500">
                                                                Pembuang 0 · Lainnya ×{aturan.orama_kali_lainnya ?? 1}
                                                            </span>
                                                        </>
                                                    ) : adalahChicken(aturan) ? (
                                                        <>
                                                            <span className="block font-medium text-slate-700">
                                                                {aturan.mode_pembayaran === 'additive' ? 'Pemenang +' : 'Pembuang '}{aturan.tetap_pembuang ?? 0}
                                                            </span>
                                                            <span className="mt-0.5 block text-xs text-slate-500">
                                                                {aturan.mode_pembayaran === 'additive' ? 'Pembuang/pemain lain tidak minus' : `Lainnya ${aturan.tetap_lainnya ?? 0}`}
                                                            </span>
                                                        </>
                                                    ) : (
                                                        <span className="block font-medium text-slate-700">
                                                            {labelPola(aturan.pola_buangan, opsiBuangan)}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-5 py-3.5 text-slate-600">
                                                    {adalahOrma(aturan) ? (
                                                        <>
                                                            <span className="block font-medium text-slate-700">
                                                                Pemenang ×{aturan.orama_kali_zimo ?? 8}
                                                            </span>
                                                            <span className="mt-0.5 block text-xs text-slate-500">Lawan tidak berubah</span>
                                                        </>
                                                    ) : adalahChicken(aturan) ? (
                                                        <span className="block font-medium text-slate-700">
                                                            {aturan.mode_pembayaran === 'additive' ? 'Pemenang +' : 'Tiap lawan '}{aturan.tetap_tarik_sendiri ?? 0}
                                                        </span>
                                                    ) : (
                                                        <span className="block font-medium text-slate-700">
                                                            {labelPola(aturan.pola_zimo, opsiZimo)}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-5 py-3.5">
                                                    <button
                                                        type="button"
                                                        onClick={() => toggleStatus(aturan)}
                                                        className={`inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-semibold ring-1 transition ${
                                                            aturan.is_active
                                                                ? 'bg-emerald-50 text-emerald-700 ring-emerald-200 hover:bg-emerald-100'
                                                                : 'bg-slate-100 text-slate-600 ring-slate-200 hover:bg-slate-200'
                                                        }`}
                                                    >
                                                        {aturan.is_active ? 'Aktif' : 'Nonaktif'}
                                                    </button>
                                                </td>
                                                <td className="px-5 py-3.5">
                                                    <div className="flex items-center justify-end gap-2">
                                                        <button
                                                            type="button"
                                                            onClick={() => openEditModal(aturan)}
                                                            className="inline-flex items-center gap-1.5 rounded-lg border border-emerald-100 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-50"
                                                        >
                                                            Edit
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => setDeleteTarget(aturan)}
                                                            className="inline-flex items-center gap-1.5 rounded-lg border border-rose-100 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50"
                                                        >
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
                                    Menampilkan <span className="font-semibold text-slate-700">{aturanPembayarans.from ?? 0}</span>–
                                    <span className="font-semibold text-slate-700">{aturanPembayarans.to ?? 0}</span> dari{' '}
                                    <span className="font-semibold text-slate-700">{aturanPembayarans.total}</span> aturan
                                </p>

                                {aturanPembayarans.last_page > 1 && (
                                    <div className="flex flex-wrap items-center gap-1.5">
                                        {aturanPembayarans.links.map((link, index) =>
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
                    <div className="w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
                        <div className="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                            <div>
                                <h2 className="text-base font-semibold text-slate-900">
                                    {editingAturan ? 'Edit Aturan Pembayaran' : 'Tambah Aturan Pembayaran'}
                                </h2>
                                <p className="mt-0.5 text-sm text-slate-500">
                                    Pilih pola pembayaran yang paling mirip aturan venue kamu. Nilai dihitung langsung dari point hasil scan.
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
                            <AturanPembayaranForm
                                data={data}
                                setData={setData}
                                errors={errors}
                                processing={processing}
                                onSubmit={submitForm}
                                onCancel={closeFormModal}
                                submitLabel={editingAturan ? 'Simpan Perubahan' : 'Simpan Aturan'}
                                aturanMahjongs={aturanMahjongs ?? []}
                                aturanSelectRef={aturanSelectRef}
                                opsiBuangan={opsiBuangan}
                                opsiZimo={opsiZimo}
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
                                <h2 className="text-base font-semibold text-slate-900">Hapus aturan ini?</h2>
                                <p className="mt-1 text-sm leading-relaxed text-slate-500">
                                    Aturan <span className="font-semibold text-slate-700">{deleteTarget.nama}</span> akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.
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
                                {deleting ? 'Menghapus...' : 'Ya, Hapus'}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}

Index.layout = (page) => (
    <AdminLayout title="Aturan Pembayaran Poin" subtitle="Atur pembagian minus poin tiap aturan mahjong">
        {page}
    </AdminLayout>
);
