import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AdminLayout from '../../../Layouts/AdminLayout';

const LABEL_STATUS = {
    pending: 'Menunggu',
    terverifikasi: 'Terverifikasi',
    terpakai: 'Sudah daftar',
};

function formatDateTime(value) {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
}

function EmptyIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-10 w-10" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M20.25 11.67a8.25 8.25 0 0 1-12.6 7.02L3.75 20.25l1.62-3.75A8.25 8.25 0 1 1 20.25 11.67Z" />
            <path strokeLinecap="round" strokeLinejoin="round" d="m9 12 2 2 4.5-4.5" />
        </svg>
    );
}

function labelStatus(item) {
    if (item.status === 'pending' && item.kedaluwarsa) {
        return { teks: 'Kedaluwarsa', kelas: 'bg-amber-50 text-amber-700 ring-amber-100', titik: 'bg-amber-500' };
    }

    if (item.status === 'terverifikasi') {
        return { teks: 'Terverifikasi', kelas: 'bg-emerald-50 text-emerald-700 ring-emerald-100', titik: 'bg-emerald-500' };
    }

    if (item.status === 'terpakai') {
        return { teks: 'Sudah daftar', kelas: 'bg-slate-100 text-slate-600 ring-slate-200', titik: 'bg-slate-400' };
    }

    return { teks: 'Menunggu', kelas: 'bg-sky-50 text-sky-700 ring-sky-100', titik: 'bg-sky-500' };
}

export default function Index({ registrasis, filters, webhook = null }) {
    const { flash } = usePage().props;
    const [search, setSearch] = useState(filters?.search ?? '');
    const [statusFilter, setStatusFilter] = useState(filters?.status ?? '');
    const [successMessage, setSuccessMessage] = useState(flash?.success ?? null);
    const [errorMessage, setErrorMessage] = useState(flash?.error ?? null);
    const [memprosesId, setMemprosesId] = useState(null);
    const [hapusTarget, setHapusTarget] = useState(null);
    const [menghapus, setMenghapus] = useState(false);
    const [menyalinWebhook, setMenyalinWebhook] = useState(false);
    const [mengaktifkanWebhook, setMengaktifkanWebhook] = useState(false);

    useEffect(() => {
        setSuccessMessage(flash?.success ?? null);
    }, [flash?.success]);

    useEffect(() => {
        setErrorMessage(flash?.error ?? null);
    }, [flash?.error]);

    // Muat ulang daftar secara berkala agar kode baru yang dikirim pengguna cepat tampil.
    useEffect(() => {
        const timer = window.setInterval(() => {
            if (menghapus || memprosesId !== null || mengaktifkanWebhook) {
                return;
            }

            router.reload({
                only: ['registrasis', 'filters'],
                preserveScroll: true,
                preserveState: true,
            });
        }, 5000);

        return () => window.clearInterval(timer);
    }, [menghapus, memprosesId, mengaktifkanWebhook]);

    const salinWebhook = () => {
        if (!webhook?.url || !navigator.clipboard) {
            return;
        }

        navigator.clipboard.writeText(webhook.url).then(() => {
            setMenyalinWebhook(true);
            window.setTimeout(() => setMenyalinWebhook(false), 2000);
        });
    };

    const aktifkanWebhook = () => {
        setMengaktifkanWebhook(true);

        router.post(
            '/admin/verifikasi-registrasis/webhook-otomatis',
            {},
            {
                preserveScroll: true,
                onFinish: () => setMengaktifkanWebhook(false),
            },
        );
    };

    const submitSearch = (event) => {
        event.preventDefault();

        router.get('/admin/verifikasi-registrasis', { search, status: statusFilter }, { preserveState: true, replace: true });
    };

    const resetSearch = () => {
        setSearch('');
        setStatusFilter('');
        router.get('/admin/verifikasi-registrasis', {}, { preserveState: true, replace: true });
    };

    const setujui = (item) => {
        setMemprosesId(item.id);

        router.post(
            `/admin/verifikasi-registrasis/${item.id}/setujui`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setMemprosesId(null),
            },
        );
    };

    const konfirmasiHapus = () => {
        if (!hapusTarget) {
            return;
        }

        setMenghapus(true);

        router.delete(`/admin/verifikasi-registrasis/${hapusTarget.id}`, {
            preserveScroll: true,
            onSuccess: () => setHapusTarget(null),
            onFinish: () => setMenghapus(false),
        });
    };

    return (
        <>
            <Head title="Verifikasi Registrasi" />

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
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                )}

                {errorMessage && (
                    <div className="flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <p className="font-medium">{errorMessage}</p>
                        <button
                            type="button"
                            onClick={() => setErrorMessage(null)}
                            className="ml-auto inline-flex h-7 w-7 items-center justify-center rounded-lg text-rose-600 transition hover:bg-rose-100"
                            aria-label="Tutup notifikasi"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                )}

                <div>
                    <h1 className="text-xl font-bold text-slate-900">Verifikasi Registrasi</h1>
                    <p className="text-sm text-slate-500">
                        Pengguna mengirim kode unik ke WhatsApp admin. Sistem bisa memverifikasinya otomatis lewat webhook Fonnte, atau admin menyetujui manual di daftar bawah.
                    </p>
                </div>

                {webhook && (
                    <div className="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
                        <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div className="min-w-0 flex-1 space-y-3">
                                <div>
                                    <p className="text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-700">Otomatis seperti Tilerank</p>
                                    <h2 className="mt-1 text-base font-bold text-slate-900">Verifikasi Otomatis lewat Fonnte</h2>
                                    <p className="mt-1 max-w-2xl text-xs leading-relaxed text-slate-500">
                                        Pengguna mengirim kode ke WhatsApp admin{webhook.wa_admin ? <> (<span className="font-semibold text-slate-700">+{webhook.wa_admin}</span>)</> : null} → Fonnte
                                        meneruskan pesan masuk ke aplikasi → nomor langsung terverifikasi dan halaman daftar pengguna otomatis lanjut tanpa perlu klik Setujui.
                                    </p>
                                </div>

                                <div className="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-3">
                                    <p className="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500">URL Webhook</p>
                                    <div className="mt-1.5 flex items-center gap-2">
                                        <code className="min-w-0 flex-1 truncate rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 font-mono text-[11px] text-slate-700" title={webhook.url}>
                                            {webhook.url}
                                        </code>
                                        <button
                                            type="button"
                                            onClick={salinWebhook}
                                            className="shrink-0 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-100"
                                        >
                                            {menyalinWebhook ? 'Tersalin' : 'Salin'}
                                        </button>
                                    </div>
                                </div>

                                {webhook.publik ? (
                                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                        <p className="text-[11px] leading-relaxed text-slate-500">
                                            Sekali klik: URL webhook didaftarkan ke device Fonnte aktif dan Auto Read diaktifkan.
                                        </p>
                                        <button
                                            type="button"
                                            onClick={aktifkanWebhook}
                                            disabled={mengaktifkanWebhook}
                                            className="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                            {mengaktifkanWebhook ? 'Menghubungkan...' : 'Aktifkan Verifikasi Otomatis'}
                                        </button>
                                    </div>
                                ) : (
                                    <div className="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-[11px] leading-relaxed text-amber-800">
                                        <span className="font-bold">Belum bisa otomatis di alamat lokal.</span> Isi <code className="rounded bg-white/70 px-1 py-0.5">APP_URL</code> di{' '}
                                        <code className="rounded bg-white/70 px-1 py-0.5">.env</code> dengan domain publik (https), lalu muat ulang halaman ini dan klik{' '}
                                        <span className="font-semibold">Aktifkan Verifikasi Otomatis</span>. Sementara itu Anda tetap bisa menekan <span className="font-semibold">Setujui</span> di tabel bawah.
                                    </div>
                                )}
                            </div>

                            <div className="w-full rounded-xl border border-emerald-100 bg-emerald-50/60 px-4 py-3.5 text-xs leading-relaxed text-emerald-900 lg:max-w-sm">
                                <p className="font-bold">Cara kerja</p>
                                <ol className="mt-2 list-decimal space-y-1.5 pl-4 text-emerald-900/90">
                                    <li>Pengguna memasukkan nomor lalu menekan Kirim ke WhatsApp Admin.</li>
                                    <li>Fonnte menerima pesan masuk berisi kode dan memanggil URL webhook di atas.</li>
                                    <li>Kode dicocokkan → nomor otomatis terverifikasi → pengguna lanjut isi akun.</li>
                                </ol>
                                <p className="mt-2 text-[11px] text-emerald-800/80">
                                    Bisa juga diatur manual di dashboard Fonnte: Device → Edit → Webhook URL, lalu aktifkan Auto Read.
                                </p>
                            </div>
                        </div>
                    </div>
                )}

                <div className="rounded-xl border border-emerald-100 bg-emerald-50/60 px-4 py-3 text-sm text-emerald-900">
                    Daftar ini menjadi cadangan verifikasi manual. Bila pesan sudah masuk tetapi belum terverifikasi otomatis, cari kode atau nomornya lalu tekan{' '}
                    <span className="font-semibold">Setujui</span>. Kode berlaku 10 menit sejak dibuat.
                </div>

                <div className="overflow-hidden rounded-2xl border border-emerald-100 bg-white shadow-sm">
                    <div className="flex flex-col gap-3 border-b border-emerald-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                        <form onSubmit={submitSearch} className="flex w-full flex-col gap-2 sm:max-w-xl sm:flex-row">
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
                                    placeholder="Cari nomor atau kode..."
                                    className="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                />
                            </div>
                            <select
                                value={statusFilter}
                                onChange={(event) => setStatusFilter(event.target.value)}
                                className="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            >
                                <option value="">Semua status</option>
                                <option value="pending">Menunggu</option>
                                <option value="terverifikasi">Terverifikasi</option>
                                <option value="terpakai">Sudah daftar</option>
                                <option value="kedaluwarsa">Kedaluwarsa</option>
                            </select>
                            <button
                                type="submit"
                                className="inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100"
                            >
                                Cari
                            </button>
                            {(filters?.search || filters?.status) && (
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
                            Total <span className="font-semibold text-slate-700">{registrasis.total}</span> data
                        </p>
                    </div>

                    {registrasis.data.length === 0 ? (
                        <div className="flex flex-col items-center justify-center px-6 py-16 text-center">
                            <span className="flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-500">
                                <EmptyIcon />
                            </span>
                            <h2 className="mt-4 text-sm font-semibold text-slate-800">
                                {filters?.search || filters?.status ? 'Data tidak ditemukan' : 'Belum ada verifikasi registrasi'}
                            </h2>
                            <p className="mt-1 max-w-sm text-sm text-slate-500">
                                {filters?.search || filters?.status
                                    ? 'Coba gunakan kata kunci atau status lain.'
                                    : 'Kode yang dibuat pengguna di halaman daftar akan muncul di sini.'}
                            </p>
                        </div>
                    ) : (
                        <>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[760px] text-left text-sm">
                                    <thead className="bg-emerald-50/60 text-xs uppercase tracking-wide text-emerald-800">
                                        <tr>
                                            <th className="px-5 py-3 font-semibold">No</th>
                                            <th className="px-5 py-3 font-semibold">Nomor WhatsApp</th>
                                            <th className="px-5 py-3 font-semibold">Kode Unik</th>
                                            <th className="px-5 py-3 font-semibold">Status</th>
                                            <th className="px-5 py-3 font-semibold">Dibuat</th>
                                            <th className="px-5 py-3 text-right font-semibold">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-emerald-50">
                                        {registrasis.data.map((item, index) => {
                                            const status = labelStatus(item);
                                            const bisaDisetujui = item.status === 'pending' && !item.kedaluwarsa;

                                            return (
                                                <tr key={item.id} className="transition hover:bg-emerald-50/40">
                                                    <td className="px-5 py-3.5 text-slate-500">{(registrasis.from ?? 0) + index}</td>
                                                    <td className="px-5 py-3.5">
                                                        <p className="font-medium text-slate-800">{item.nowa}</p>
                                                        {item.nowa_pengirim && item.nowa_pengirim !== item.nowa && (
                                                            <p className="mt-0.5 text-xs text-slate-500">Pengirim: {item.nowa_pengirim}</p>
                                                        )}
                                                    </td>
                                                    <td className="px-5 py-3.5">
                                                        <code className="rounded-lg bg-slate-100 px-2 py-1 font-mono text-xs font-semibold text-slate-700">
                                                            {item.kode}
                                                        </code>
                                                    </td>
                                                    <td className="px-5 py-3.5">
                                                        <span className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ${status.kelas}`}>
                                                            <span className={`h-1.5 w-1.5 rounded-full ${status.titik}`} />
                                                            {status.teks}
                                                        </span>
                                                    </td>
                                                    <td className="px-5 py-3.5 text-slate-500">{formatDateTime(item.created_at)}</td>
                                                    <td className="px-5 py-3.5">
                                                        <div className="flex items-center justify-end gap-2">
                                                            <button
                                                                type="button"
                                                                onClick={() => setujui(item)}
                                                                disabled={!bisaDisetujui || memprosesId === item.id}
                                                                className="inline-flex items-center gap-1.5 rounded-lg border border-emerald-100 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-40"
                                                            >
                                                                {memprosesId === item.id ? 'Memproses...' : 'Setujui'}
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => setHapusTarget(item)}
                                                                className="inline-flex items-center gap-1.5 rounded-lg border border-rose-100 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50"
                                                            >
                                                                Hapus
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>

                            <div className="flex flex-col gap-3 border-t border-emerald-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                                <p className="text-xs text-slate-500">
                                    Menampilkan <span className="font-semibold text-slate-700">{registrasis.from ?? 0}</span>-
                                    <span className="font-semibold text-slate-700">{registrasis.to ?? 0}</span> dari{' '}
                                    <span className="font-semibold text-slate-700">{registrasis.total}</span> data
                                </p>

                                {registrasis.last_page > 1 && (
                                    <div className="flex flex-wrap items-center gap-1.5">
                                        {registrasis.links.map((link, index) =>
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

            {hapusTarget && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
                    <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                        <div className="flex items-start gap-4">
                            <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                                <svg xmlns="http://www.w3.org/2000/svg" className="h-6 w-6" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M12 9v3.75m0 3h.008v.008H12v-.008ZM12 3.75 2.25 20.25h19.5L12 3.75Z" />
                                </svg>
                            </span>
                            <div className="min-w-0">
                                <h2 className="text-base font-semibold text-slate-900">Hapus data verifikasi ini?</h2>
                                <p className="mt-1 text-sm leading-relaxed text-slate-500">
                                    Nomor <span className="font-semibold text-slate-700">{hapusTarget.nowa}</span> dengan kode{' '}
                                    <span className="font-semibold text-slate-700">{hapusTarget.kode}</span> akan dihapus permanen.
                                </p>
                            </div>
                        </div>

                        <div className="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                onClick={() => setHapusTarget(null)}
                                disabled={menghapus}
                                className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-60"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                onClick={konfirmasiHapus}
                                disabled={menghapus}
                                className="inline-flex items-center justify-center rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {menghapus ? 'Menghapus...' : 'Ya, Hapus'}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}

Index.layout = (page) => (
    <AdminLayout title="Verifikasi Registrasi" subtitle="Persetujuan kode verifikasi pendaftaran pengguna">
        {page}
    </AdminLayout>
);
