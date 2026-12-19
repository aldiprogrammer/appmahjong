import { router } from '@inertiajs/react';
import { useState } from 'react';
import { createPortal } from 'react-dom';

function CloseIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
        </svg>
    );
}

function BellIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0M3.124 7.5A8.969 8.969 0 0 1 5.292 3m13.416 0a8.969 8.969 0 0 1 2.168 4.5" />
        </svg>
    );
}

const opsiPanggil = [
    {
        value: 'bantuan',
        label: 'Bantuan',
        desc: 'Butuh bantuan dari staff',
        tone: 'bg-sky-50 text-sky-600 ring-sky-100',
        icon: (
            <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
            </svg>
        ),
    },
    {
        value: 'tagihan',
        label: 'Tagihan',
        desc: 'Minta tagihan ke meja',
        tone: 'bg-amber-50 text-amber-600 ring-amber-100',
        icon: (
            <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" d="M9 14.25h6m-6 3h3M4.5 6.75h15A1.5 1.5 0 0 1 21 8.25v9A1.5 1.5 0 0 1 19.5 18.75h-15A1.5 1.5 0 0 1 3 17.25v-9A1.5 1.5 0 0 1 4.5 6.75Zm1.5-2.25h12" />
            </svg>
        ),
    },
    {
        value: 'pesan_makanan',
        label: 'Pesan Makanan',
        desc: 'Bantu pesan makanan',
        tone: 'bg-emerald-50 text-emerald-600 ring-emerald-100',
        icon: (
            <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 11.25h16.5a8.25 8.25 0 0 1-16.5 0ZM9 7.5c0-1.2 1.25-1.6 1.25-2.75M13.75 7.5c0-1.2 1.25-1.6 1.25-2.75" />
            </svg>
        ),
    },
];

export default function ModalPanggilStaff({ meja, panggilanAktif, onTutup }) {
    const [jenis, setJenis] = useState('bantuan');
    const [memproses, setMemproses] = useState(false);
    const [galat, setGalat] = useState('');

    const nomorMeja = meja.kode_meja || meja.nama_meja || String(meja.id);

    const kirim = (event) => {
        event.preventDefault();

        if (memproses || !meja.vanue_id) {
            return;
        }

        setGalat('');
        setMemproses(true);

        router.post(
            '/panggil-staff',
            {
                vanue_id: meja.vanue_id,
                jenis_panggilan: jenis,
                nomor_meja: nomorMeja,
            },
            {
                preserveScroll: true,
                onSuccess: () => onTutup(),
                onError: (errors) => {
                    setGalat(
                        errors?.vanue_id ??
                            errors?.jenis_panggilan ??
                            errors?.nomor_meja ??
                            'Gagal memanggil staff. Coba lagi.',
                    );
                },
                onFinish: () => setMemproses(false),
            },
        );
    };

    const batalkan = () => {
        if (!panggilanAktif?.id || memproses) {
            return;
        }

        setGalat('');
        setMemproses(true);

        router.patch(
            `/panggil-staff/${panggilanAktif.id}/batal`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => onTutup(),
                onError: () => setGalat('Gagal membatalkan panggilan. Coba lagi.'),
                onFinish: () => setMemproses(false),
            },
        );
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
                            Panggil Staff
                        </span>
                        <h2 className="mt-2 text-base font-bold text-slate-900">
                            {panggilanAktif ? 'Panggilan sedang diproses' : 'Butuh bantuan apa?'}
                        </h2>
                        <p className="mt-0.5 text-xs text-slate-500">
                            {panggilanAktif
                                ? 'Kamu bisa membatalkan panggilan jika sudah tidak diperlukan.'
                                : `Meja ${nomorMeja}${meja.vanue_nama ? ` · ${meja.vanue_nama}` : ''}`}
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

                {panggilanAktif ? (
                    <div className="space-y-4 px-5 py-4">
                        <div className="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-4">
                            <div className="flex items-start gap-3">
                                <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                                    <BellIcon className="h-5 w-5" />
                                </span>
                                <div className="min-w-0">
                                    <p className="text-sm font-bold text-emerald-800">Staff sedang menuju meja</p>
                                    <p className="mt-1 text-xs text-emerald-700">
                                        {panggilanAktif.label ?? 'Panggilan'} · Meja {panggilanAktif.nomor_meja ?? '-'}
                                        {panggilanAktif.vanue_nama ? ` · ${panggilanAktif.vanue_nama}` : ''}
                                    </p>
                                    <p className="mt-0.5 text-xs text-emerald-700">
                                        Pukul {panggilanAktif.jam_panggilan ?? '-'}
                                    </p>
                                </div>
                            </div>
                        </div>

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
                                Tutup
                            </button>
                            <button
                                type="button"
                                onClick={batalkan}
                                disabled={memproses || !panggilanAktif.id}
                                className="inline-flex items-center justify-center rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {memproses ? 'Membatalkan...' : 'Batalkan Panggilan'}
                            </button>
                        </div>
                    </div>
                ) : (
                    <form onSubmit={kirim} className="space-y-4 px-5 py-4">
                        <div>
                            <p className="mb-2 text-xs font-semibold text-slate-700">
                                Pilih layanan <span className="text-rose-500">*</span>
                            </p>
                            <div className="space-y-2">
                                {opsiPanggil.map((opsi) => {
                                    const terpilih = jenis === opsi.value;

                                    return (
                                        <button
                                            key={opsi.value}
                                            type="button"
                                            onClick={() => setJenis(opsi.value)}
                                            aria-pressed={terpilih}
                                            className={`flex w-full items-center gap-3 rounded-xl border px-3.5 py-3 text-left transition active:scale-[0.99] ${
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

                        <div className="rounded-xl border border-slate-100 bg-slate-50 px-3.5 py-2.5 text-[11px] leading-relaxed text-slate-500">
                            Panggilan akan dikirim untuk <span className="font-bold text-slate-700">Meja {nomorMeja}</span>
                            {meja.vanue_nama ? (
                                <>
                                    {' '}di <span className="font-bold text-slate-700">{meja.vanue_nama}</span>
                                </>
                            ) : null}
                            .
                        </div>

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
                            <button
                                type="submit"
                                disabled={!meja.vanue_id || memproses}
                                className="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <BellIcon className="h-4 w-4" />
                                {memproses ? 'Mengirim...' : 'Panggil Staff'}
                            </button>
                        </div>
                    </form>
                )}
            </div>
        </div>,
        document.body,
    );
}
