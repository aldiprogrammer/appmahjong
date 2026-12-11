import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AdminLayout from '../../../Layouts/AdminLayout';

function QrIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5Z" />
            <path strokeLinecap="round" strokeLinejoin="round" d="M6.75 6.75h.008v.008H6.75V6.75Zm0 9.75h.008v.008H6.75v-.008Zm9.75-9.75h.008v.008h-.008V6.75ZM13.5 13.5h1.125m1.125 0H18m-4.5 2.25H15m1.5 0h.75m-3.75 2.25H15m1.5 0H18m0-2.25v2.25m0-6.75V15" />
        </svg>
    );
}

function DownloadIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
        </svg>
    );
}

export default function Index({ qrcodevenues = [], vanues = [], bolehPilihVanue = false, filters = {} }) {
    const { flash } = usePage().props;
    const [successMessage, setSuccessMessage] = useState(flash?.success ?? null);
    const [vanueFilter, setVanueFilter] = useState(filters?.vanue_id ?? '');
    const [editItem, setEditItem] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [deleting, setDeleting] = useState(false);

    const defaultVanueId = vanues.length === 1 ? String(vanues[0].id) : '';

    const formTambah = useForm({
        id_venue: defaultVanueId,
        alamat_website: '',
    });

    const formEdit = useForm({
        id_venue: '',
        alamat_website: '',
    });

    useEffect(() => {
        setSuccessMessage(flash?.success ?? null);
    }, [flash?.success]);

    useEffect(() => {
        if (editItem) {
            formEdit.setData({
                id_venue: String(editItem.id_venue ?? ''),
                alamat_website: editItem.alamat_website ?? '',
            });
        }
    }, [editItem]);

    const submitTambah = (event) => {
        event.preventDefault();

        formTambah.post('/admin/qrcodevenues', {
            preserveScroll: true,
            onSuccess: () => formTambah.reset('alamat_website'),
        });
    };

    const submitEdit = (event) => {
        event.preventDefault();

        if (!editItem) {
            return;
        }

        formEdit.put(`/admin/qrcodevenues/${editItem.id}`, {
            preserveScroll: true,
            onSuccess: () => setEditItem(null),
        });
    };

    const submitFilter = (event) => {
        event.preventDefault();
        router.get('/admin/qrcodevenues', { vanue_id: vanueFilter }, { preserveState: true, replace: true });
    };

    const resetFilter = () => {
        setVanueFilter('');
        router.get('/admin/qrcodevenues', {}, { preserveState: true, replace: true });
    };

    const confirmDelete = () => {
        if (!deleteTarget) {
            return;
        }

        setDeleting(true);
        router.delete(`/admin/qrcodevenues/${deleteTarget.id}`, {
            preserveScroll: true,
            onSuccess: () => setDeleteTarget(null),
            onFinish: () => setDeleting(false),
        });
    };

    return (
        <>
            <Head title="QR Code Venue" />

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

                <div>
                    <h1 className="text-xl font-bold text-slate-900">QR Code Venue</h1>
                    <p className="mt-1 text-sm text-slate-500">
                        Simpan alamat website venue dan download QR code-nya untuk dipasang di lokasi.
                    </p>
                </div>

                <div className="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
                    <div className="flex items-start gap-3">
                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                            <QrIcon className="h-5 w-5" />
                        </span>
                        <div>
                            <p className="text-sm font-bold text-slate-800">Tambah QR Code Venue</p>
                            <p className="text-xs text-slate-500">Satu venue bisa memiliki satu alamat website QR code.</p>
                        </div>
                    </div>

                    <form onSubmit={submitTambah} className="mt-4 grid gap-3 md:grid-cols-[minmax(0,220px)_minmax(0,1fr)_auto] md:items-end">
                        <div>
                            <label htmlFor="id_venue" className="mb-1.5 block text-xs font-semibold text-slate-700">
                                Venue <span className="text-rose-500">*</span>
                            </label>
                            <select
                                id="id_venue"
                                value={formTambah.data.id_venue}
                                onChange={(event) => formTambah.setData('id_venue', event.target.value)}
                                className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                required
                            >
                                <option value="">Pilih venue</option>
                                {vanues.map((vanue) => (
                                    <option key={vanue.id} value={String(vanue.id)}>
                                        {vanue.nama}
                                    </option>
                                ))}
                            </select>
                            {formTambah.errors.id_venue && <p className="mt-1 text-xs text-rose-600">{formTambah.errors.id_venue}</p>}
                        </div>

                        <div>
                            <label htmlFor="alamat_website" className="mb-1.5 block text-xs font-semibold text-slate-700">
                                Alamat Website <span className="text-rose-500">*</span>
                            </label>
                            <input
                                id="alamat_website"
                                type="url"
                                value={formTambah.data.alamat_website}
                                onChange={(event) => formTambah.setData('alamat_website', event.target.value)}
                                placeholder="https://contoh.com"
                                className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                required
                            />
                            {formTambah.errors.alamat_website && <p className="mt-1 text-xs text-rose-600">{formTambah.errors.alamat_website}</p>}
                        </div>

                        <button
                            type="submit"
                            disabled={formTambah.processing}
                            className="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {formTambah.processing ? 'Menyimpan...' : 'Simpan'}
                        </button>
                    </form>
                </div>

                <div className="overflow-hidden rounded-2xl border border-emerald-100 bg-white shadow-sm">
                    <div className="flex flex-col gap-3 border-b border-emerald-100 px-4 py-4 sm:px-5">
                        <form onSubmit={submitFilter} className="flex flex-col gap-2 sm:flex-row sm:items-center">
                            {bolehPilihVanue && vanues.length > 0 && (
                                <select
                                    value={vanueFilter}
                                    onChange={(event) => setVanueFilter(event.target.value)}
                                    className="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 sm:w-56"
                                >
                                    <option value="">Semua venue</option>
                                    {vanues.map((vanue) => (
                                        <option key={vanue.id} value={String(vanue.id)}>
                                            {vanue.nama}
                                        </option>
                                    ))}
                                </select>
                            )}

                            {bolehPilihVanue && (
                                <>
                                    <button
                                        type="submit"
                                        className="inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100"
                                    >
                                        Filter
                                    </button>
                                    {filters?.vanue_id && (
                                        <button
                                            type="button"
                                            onClick={resetFilter}
                                            className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-500 transition hover:bg-slate-50"
                                        >
                                            Reset
                                        </button>
                                    )}
                                </>
                            )}
                        </form>

                        <p className="text-xs text-slate-500">
                            Total <span className="font-semibold text-slate-700">{qrcodevenues.length}</span> QR code venue
                        </p>
                    </div>

                    {qrcodevenues.length === 0 ? (
                        <div className="flex flex-col items-center justify-center px-6 py-16 text-center">
                            <span className="flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-500">
                                <QrIcon className="h-10 w-10" />
                            </span>
                            <h2 className="mt-4 text-sm font-semibold text-slate-800">Belum ada QR code venue</h2>
                            <p className="mt-1 max-w-sm text-sm text-slate-500">
                                Tambahkan alamat website venue untuk membuat QR code yang bisa didownload.
                            </p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[860px] text-left text-sm">
                                <thead className="bg-emerald-50/60 text-xs uppercase tracking-wide text-emerald-800">
                                    <tr>
                                        <th className="px-5 py-3 font-semibold">Venue</th>
                                        <th className="px-5 py-3 font-semibold">Alamat Website</th>
                                        <th className="px-5 py-3 font-semibold">QR Code</th>
                                        <th className="px-5 py-3 text-right font-semibold">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-emerald-50">
                                    {qrcodevenues.map((item) => (
                                        <tr key={item.id} className="align-top transition hover:bg-emerald-50/40">
                                            <td className="px-5 py-4 font-medium text-slate-800">{item.vanue?.nama ?? '-'}</td>
                                            <td className="px-5 py-4">
                                                <a
                                                    href={item.alamat_website}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="break-all text-sm font-medium text-emerald-700 underline decoration-emerald-200 underline-offset-2 hover:text-emerald-800"
                                                >
                                                    {item.alamat_website}
                                                </a>
                                            </td>
                                            <td className="px-5 py-4">
                                                <div className="inline-flex rounded-xl border border-slate-200 bg-white p-2">
                                                    <img src={item.qr_svg} alt={`QR ${item.vanue?.nama ?? 'Venue'}`} className="h-28 w-28" />
                                                </div>
                                            </td>
                                            <td className="px-5 py-4">
                                                <div className="flex flex-wrap items-center justify-end gap-2">
                                                    <a
                                                        href={`/admin/qrcodevenues/${item.id}/download`}
                                                        className="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100"
                                                    >
                                                        <DownloadIcon />
                                                        Download
                                                    </a>
                                                    <button
                                                        type="button"
                                                        onClick={() => setEditItem(item)}
                                                        className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                                                    >
                                                        Edit
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => setDeleteTarget(item)}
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
                    )}
                </div>
            </div>

            {editItem && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
                    <div className="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <h2 className="text-base font-semibold text-slate-900">Edit QR Code Venue</h2>
                                <p className="mt-1 text-sm text-slate-500">Perbarui venue atau alamat website.</p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setEditItem(null)}
                                className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                                aria-label="Tutup"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <form onSubmit={submitEdit} className="mt-5 space-y-4">
                            <div>
                                <label htmlFor="edit_id_venue" className="mb-1.5 block text-xs font-semibold text-slate-700">
                                    Venue <span className="text-rose-500">*</span>
                                </label>
                                <select
                                    id="edit_id_venue"
                                    value={formEdit.data.id_venue}
                                    onChange={(event) => formEdit.setData('id_venue', event.target.value)}
                                    className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                    required
                                >
                                    <option value="">Pilih venue</option>
                                    {vanues.map((vanue) => (
                                        <option key={vanue.id} value={String(vanue.id)}>
                                            {vanue.nama}
                                        </option>
                                    ))}
                                </select>
                                {formEdit.errors.id_venue && <p className="mt-1 text-xs text-rose-600">{formEdit.errors.id_venue}</p>}
                            </div>

                            <div>
                                <label htmlFor="edit_alamat_website" className="mb-1.5 block text-xs font-semibold text-slate-700">
                                    Alamat Website <span className="text-rose-500">*</span>
                                </label>
                                <input
                                    id="edit_alamat_website"
                                    type="url"
                                    value={formEdit.data.alamat_website}
                                    onChange={(event) => formEdit.setData('alamat_website', event.target.value)}
                                    placeholder="https://contoh.com"
                                    className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                    required
                                />
                                {formEdit.errors.alamat_website && <p className="mt-1 text-xs text-rose-600">{formEdit.errors.alamat_website}</p>}
                            </div>

                            <div className="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
                                <button
                                    type="button"
                                    onClick={() => setEditItem(null)}
                                    disabled={formEdit.processing}
                                    className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-60"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    disabled={formEdit.processing}
                                    className="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    {formEdit.processing ? 'Menyimpan...' : 'Simpan Perubahan'}
                                </button>
                            </div>
                        </form>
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
                                <h2 className="text-base font-semibold text-slate-900">Hapus QR code ini?</h2>
                                <p className="mt-1 text-sm leading-relaxed text-slate-500">
                                    QR code untuk venue <span className="font-semibold text-slate-700">{deleteTarget.vanue?.nama ?? '-'}</span> akan dihapus.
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
    <AdminLayout title="QR Code Venue" subtitle="QR code alamat website per venue">
        {page}
    </AdminLayout>
);
