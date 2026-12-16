import { Head, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AdminLayout from '../../../Layouts/AdminLayout';

function CheckIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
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

function ScanIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-6 w-6" fill="none" viewBox="0 0 24 24" strokeWidth={1.7} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 4.5v15m16.5-15v15M7.5 8.25v7.5m9-7.5v7.5M10.5 3.75h3m-3 16.5h3" />
        </svg>
    );
}

export default function Index({ pengaturan }) {
    const { flash } = usePage().props;
    const [successMessage, setSuccessMessage] = useState(flash?.success ?? null);

    const form = useForm({
        wajib_kode_booking: Boolean(pengaturan?.wajib_kode_booking ?? true),
        toleransi_menit: String(pengaturan?.toleransi_menit ?? 30),
    });

    useEffect(() => {
        setSuccessMessage(flash?.success ?? null);
    }, [flash?.success]);

    const simpan = (event) => {
        event.preventDefault();
        form.put('/admin/pengaturan-scan-points', { preserveScroll: true });
    };

    const wajibKode = Boolean(form.data.wajib_kode_booking);

    return (
        <>
            <Head title="Pengaturan Scan Point" />

            <div className="mx-auto max-w-3xl space-y-6">
                {successMessage && (
                    <div className="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                            <CheckIcon />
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

                <div className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-700 via-emerald-800 to-slate-900 px-5 py-6 text-white shadow-xl sm:px-7 sm:py-7">
                    <div className="pointer-events-none absolute -right-14 -top-14 h-48 w-48 rounded-full bg-white/10" />
                    <div className="relative flex items-start gap-4">
                        <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/20">
                            <ScanIcon />
                        </span>
                        <div>
                            <h1 className="text-2xl font-black tracking-tight">Pengaturan Scan Point</h1>
                            <p className="mt-1.5 max-w-xl text-sm leading-relaxed text-emerald-100/80">
                                Tentukan apakah pengguna wajib memasukkan kode booking sebelum scan point, atau bisa
                                langsung scan tanpa kode. Batas toleransi mengatur berapa lama setelah jam main berakhir
                                scan masih diperbolehkan.
                            </p>
                        </div>
                    </div>
                </div>

                <form onSubmit={simpan} className="space-y-5 rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm sm:p-6">
                    <div>
                        <p className="text-sm font-bold text-slate-800">Metode Scan Point</p>
                        <p className="mt-0.5 text-xs text-slate-500">Pilih salah satu cara pengguna memulai scan point.</p>

                        <div className="mt-3 grid gap-3 sm:grid-cols-2">
                            <button
                                type="button"
                                onClick={() => form.setData('wajib_kode_booking', true)}
                                className={`rounded-xl border p-4 text-left transition ${
                                    wajibKode
                                        ? 'border-emerald-500 bg-emerald-50/70 ring-2 ring-emerald-500/20'
                                        : 'border-slate-200 bg-white hover:border-emerald-200'
                                }`}
                            >
                                <span className={`inline-flex items-center gap-2 text-sm font-bold ${wajibKode ? 'text-emerald-700' : 'text-slate-700'}`}>
                                    <span className={`flex h-4 w-4 items-center justify-center rounded-full border-2 ${wajibKode ? 'border-emerald-600' : 'border-slate-300'}`}>
                                        {wajibKode && <span className="h-2 w-2 rounded-full bg-emerald-600" />}
                                    </span>
                                    Wajib kode booking
                                </span>
                                <p className="mt-1.5 text-xs leading-relaxed text-slate-500">
                                    Pengguna harus memasukkan kode booking yang valid sebelum bisa scan.
                                </p>
                            </button>

                            <button
                                type="button"
                                onClick={() => form.setData('wajib_kode_booking', false)}
                                className={`rounded-xl border p-4 text-left transition ${
                                    !wajibKode
                                        ? 'border-emerald-500 bg-emerald-50/70 ring-2 ring-emerald-500/20'
                                        : 'border-slate-200 bg-white hover:border-emerald-200'
                                }`}
                            >
                                <span className={`inline-flex items-center gap-2 text-sm font-bold ${!wajibKode ? 'text-emerald-700' : 'text-slate-700'}`}>
                                    <span className={`flex h-4 w-4 items-center justify-center rounded-full border-2 ${!wajibKode ? 'border-emerald-600' : 'border-slate-300'}`}>
                                        {!wajibKode && <span className="h-2 w-2 rounded-full bg-emerald-600" />}
                                    </span>
                                    Langsung scan
                                </span>
                                <p className="mt-1.5 text-xs leading-relaxed text-slate-500">
                                    Pengguna bisa scan langsung tanpa memasukkan kode booking.
                                </p>
                            </button>
                        </div>
                        {form.errors.wajib_kode_booking && (
                            <p className="mt-1.5 text-xs font-medium text-rose-600">{form.errors.wajib_kode_booking}</p>
                        )}
                    </div>

                    <div className={`rounded-xl border p-4 transition ${wajibKode ? 'border-slate-200 bg-slate-50/60' : 'border-slate-100 bg-slate-50/30 opacity-60'}`}>
                        <label htmlFor="toleransi_menit" className="block text-sm font-bold text-slate-800">
                            Batas toleransi setelah jam main berakhir
                        </label>
                        <p className="mt-0.5 text-xs leading-relaxed text-slate-500">
                            Scan point masih diizinkan maksimal sekian menit setelah jam selesai main. Default 30 menit.
                            Pengaturan ini juga dipakai saat menambahkan teman bermain.
                        </p>

                        <div className="mt-3 flex items-center gap-3">
                            <input
                                id="toleransi_menit"
                                type="number"
                                min={0}
                                max={1440}
                                step={1}
                                disabled={!wajibKode}
                                value={form.data.toleransi_menit}
                                onChange={(event) => form.setData('toleransi_menit', event.target.value)}
                                className={`w-32 rounded-xl border px-3.5 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition focus:outline-none focus:ring-2 focus:ring-emerald-500/20 disabled:bg-slate-100 disabled:text-slate-400 ${
                                    form.errors.toleransi_menit
                                        ? 'border-rose-300 bg-rose-50/40'
                                        : 'border-slate-200 bg-white focus:border-emerald-500'
                                }`}
                            />
                            <span className="text-sm font-medium text-slate-500">menit</span>
                        </div>
                        {!wajibKode && (
                            <p className="mt-2 text-[11px] font-medium text-slate-400">
                                Toleransi hanya dipakai saat mode wajib kode booking aktif.
                            </p>
                        )}
                        {form.errors.toleransi_menit && (
                            <p className="mt-1.5 text-xs font-medium text-rose-600">{form.errors.toleransi_menit}</p>
                        )}
                    </div>

                    <div className="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {form.processing ? 'Menyimpan...' : 'Simpan Pengaturan'}
                        </button>
                    </div>
                </form>
            </div>
        </>
    );
}

Index.layout = (page) => (
    <AdminLayout title="Pengaturan Scan Point" subtitle="Atur kode booking dan toleransi waktu scan">
        {page}
    </AdminLayout>
);
