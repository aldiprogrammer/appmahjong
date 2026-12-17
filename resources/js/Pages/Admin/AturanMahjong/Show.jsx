import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import AdminLayout from '../../../Layouts/AdminLayout';
import AturanDasarFaanForm from '../AturanDasarFaan/Partials/AturanDasarFaanForm';
import AturanPembayaranForm from '../AturanPembayaran/Partials/AturanPembayaranForm';

function BackIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
        </svg>
    );
}

function SearchIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z" />
        </svg>
    );
}

function FaanIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.7} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M9 4.5h6M9 4.5v15m6-15v15M6 19.5h12M4.5 7.5h15m-15 9h15M7.5 4.5v15m9-15v15" />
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

function CheckIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
        </svg>
    );
}

function labelSistem(sistem) {
    return {
        chicken: 'Chicken Hand',
        pb_orama: 'Poin 108 PB ORAMA',
        mcr: 'MCR (Chinese Official)',
        hk: 'HK Klasik',
    }[sistem] ?? sistem;
}

function labelPola(kunci, opsi) {
    return opsi.find((item) => item.value === kunci)?.label ?? 'Pengaturan lama';
}

function RingkasanCard({ label, value, hint, tone = 'emerald' }) {
    const tones = {
        emerald: 'from-emerald-500 to-emerald-700 text-emerald-50',
        amber: 'from-amber-400 to-amber-600 text-amber-50',
        sky: 'from-sky-500 to-sky-700 text-sky-50',
        violet: 'from-violet-500 to-violet-700 text-violet-50',
    };

    return (
        <div className={`relative overflow-hidden rounded-2xl bg-gradient-to-br ${tones[tone]} p-4 shadow-sm`}>
            <div className="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-white/10" />
            <p className="relative text-[10px] font-bold uppercase tracking-[0.18em] text-white/70">{label}</p>
            <p className="relative mt-1.5 text-2xl font-black leading-none text-white">{value}</p>
            <p className="relative mt-1 text-[11px] font-medium text-white/75">{hint}</p>
        </div>
    );
}

function Modal({ judul, deskripsi, onClose, children }) {
    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    onClose();
                }
            }}
        >
            <div className="w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
                <div className="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                    <div>
                        <h2 className="text-base font-semibold text-slate-900">{judul}</h2>
                        <p className="mt-0.5 text-sm text-slate-500">{deskripsi}</p>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup modal"
                    >
                        <CloseIcon />
                    </button>
                </div>

                <div className="max-h-[70vh] overflow-y-auto px-6 py-5">{children}</div>
            </div>
        </div>
    );
}

function buatDraftFaan(grupFaan) {
    const draft = {};

    grupFaan.forEach((grup) => {
        grup.items.forEach((item) => {
            draft[item.id] = {
                faan: String(item.faan ?? 0),
                joker: item.point_pakai_joker === null || item.point_pakai_joker === undefined
                    ? ''
                    : String(item.point_pakai_joker),
                aktif: Boolean(item.is_active),
            };
        });
    });

    return draft;
}

function FaanRow({ item, draft, onChange, disabled, tampilkanJoker }) {
    return (
        <div className="group flex flex-col gap-3 rounded-xl border border-slate-100 bg-white px-3.5 py-3 transition hover:border-emerald-200 hover:bg-emerald-50/30 sm:flex-row sm:items-start">
            <span className="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-50 to-emerald-100 text-emerald-700 ring-1 ring-emerald-100">
                <FaanIcon />
            </span>

            <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center gap-1.5">
                    <p className="text-sm font-bold text-slate-800">{item.nama}</p>
                    {item.kode && item.kode !== '-' && (
                        <code className="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500">{item.kode}</code>
                    )}
                    {!draft.aktif && (
                        <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-500">Nonaktif</span>
                    )}
                </div>
                {item.inggris && (
                    <p className="mt-0.5 text-[11px] italic text-slate-400">{item.inggris}</p>
                )}
                <div className="mt-1 flex flex-wrap gap-1.5">
                    {item.label_hasil && (
                        <span className="rounded-md bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-sky-700 ring-1 ring-sky-100">
                            {item.label_hasil}
                        </span>
                    )}
                    {item.kelompok_eksklusif && (
                        <span className="rounded-md bg-violet-50 px-1.5 py-0.5 text-[10px] font-semibold text-violet-700 ring-1 ring-violet-100">
                            Grup: {item.kelompok_eksklusif}
                        </span>
                    )}
                    {item.per_kejadian && (
                        <span className="rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700 ring-1 ring-amber-100">
                            Per kejadian
                        </span>
                    )}
                </div>
            </div>

            <div className="flex shrink-0 items-end gap-2">
                <label className="block">
                    <span className="mb-1 block text-[9px] font-bold uppercase tracking-wide text-slate-400">Faan</span>
                    <input
                        type="number"
                        min={0}
                        max={999}
                        value={draft.faan}
                        disabled={disabled}
                        onChange={(event) => onChange('faan', event.target.value)}
                        className="w-16 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-center text-sm font-bold text-emerald-700 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 disabled:bg-slate-50"
                    />
                </label>
                {tampilkanJoker && (
                    <label className="block">
                        <span className="mb-1 block text-[9px] font-bold uppercase tracking-wide text-slate-400">Joker</span>
                        <input
                            type="number"
                            min={0}
                            max={9999}
                            value={draft.joker}
                            placeholder="-"
                            disabled={disabled}
                            onChange={(event) => onChange('joker', event.target.value)}
                            className="w-16 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-center text-sm font-semibold text-slate-600 shadow-sm transition placeholder:text-slate-300 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 disabled:bg-slate-50"
                        />
                    </label>
                )}
                <label className="flex h-[34px] cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2 text-[11px] font-semibold text-slate-600 shadow-sm transition hover:bg-emerald-50/50">
                    <input
                        type="checkbox"
                        checked={draft.aktif}
                        disabled={disabled}
                        onChange={(event) => onChange('aktif', event.target.checked)}
                        className="h-3.5 w-3.5 rounded border-slate-300 accent-emerald-600"
                    />
                    Aktif
                </label>
            </div>
        </div>
    );
}

export default function Show({
    aturan,
    dasar,
    pembayaran = null,
    opsiBuangan = [],
    opsiZimo = [],
    grupFaan = [],
    ringkasan,
    menggunakanJoker = false,
}) {
    const { flash } = usePage().props;
    const [cari, setCari] = useState('');
    const [successMessage, setSuccessMessage] = useState(flash?.success ?? null);
    const [modalDasar, setModalDasar] = useState(false);
    const [modalPembayaran, setModalPembayaran] = useState(false);
    const [draftFaan, setDraftFaan] = useState(() => buatDraftFaan(grupFaan));
    const [faanErrors, setFaanErrors] = useState({});
    const [menyimpanFaan, setMenyimpanFaan] = useState(false);

    const adalahOrma = aturan.sistem_penilaian === 'pb_orama';
    const adalahChicken = aturan.sistem_penilaian === 'chicken';

    const aturanTerpilih = [{ id: aturan.id, kode: aturan.kode, nama_aturan: aturan.nama_aturan, sistem_penilaian: aturan.sistem_penilaian }];

    const formDasar = useForm({
        id_aturanmahjong: String(aturan.id),
        minimal_faan: dasar?.minimal_faan ?? 0,
        batas_faan: dasar?.batas_faan ?? 0,
        hitung_kelipatan: Boolean(dasar?.hitung_kelipatan),
        minimal_point: dasar?.minimal_point ?? 5,
        maksimal_point: dasar?.maksimal_point ?? '',
        poin_dasar: dasar?.poin_dasar ?? 8,
        pangkat: dasar?.pangkat ?? 2,
        faan_dasar: dasar?.faan_dasar ?? 1,
    });

    const formPembayaran = useForm({
        id_aturanmahjong: String(aturan.id),
        nama: pembayaran?.nama ?? `${aturan.nama_aturan} - Pembayaran`,
        kode: pembayaran?.kode ?? '',
        mode_chicken: adalahChicken,
        mode_pembayaran: pembayaran?.mode_pembayaran ?? 'transfer',
        pola_buangan: pembayaran?.pola_buangan ?? 'pembuang_2_lainnya_1',
        pola_zimo: pembayaran?.pola_zimo ?? 'tiap_1',
        pengali_nilai: 1,
        kali_tarik_sendiri: pembayaran?.kali_tarik_sendiri ?? 1,
        tetap_tarik_sendiri: pembayaran?.tetap_tarik_sendiri ?? 0,
        kali_pembuang: pembayaran?.kali_pembuang ?? 2,
        tetap_pembuang: pembayaran?.tetap_pembuang ?? 0,
        kali_lainnya: pembayaran?.kali_lainnya ?? 1,
        tetap_lainnya: pembayaran?.tetap_lainnya ?? 0,
        orama_kali_zimo: pembayaran?.orama_kali_zimo ?? 8,
        orama_kali_makan_buangan: pembayaran?.orama_kali_makan_buangan ?? 6,
        orama_kali_lainnya: pembayaran?.orama_kali_lainnya ?? 1,
        is_active: pembayaran ? Boolean(pembayaran.is_active) : true,
    });

    useEffect(() => {
        setSuccessMessage(flash?.success ?? null);
    }, [flash?.success]);

    const semuaFaan = useMemo(() => grupFaan.flatMap((grup) => grup.items), [grupFaan]);

    const adaPerubahanFaan = useMemo(
        () => semuaFaan.some((item) => {
            const draft = draftFaan[item.id];

            if (!draft) {
                return false;
            }

            const jokerAsli = item.point_pakai_joker === null || item.point_pakai_joker === undefined
                ? ''
                : String(item.point_pakai_joker);

            return String(draft.faan) !== String(item.faan)
                || String(draft.joker) !== jokerAsli
                || Boolean(draft.aktif) !== Boolean(item.is_active);
        }),
        [semuaFaan, draftFaan],
    );

    const grupTampil = useMemo(() => {
        const kataKunci = cari.trim().toLowerCase();

        if (kataKunci === '') {
            return grupFaan;
        }

        return grupFaan
            .map((grup) => ({
                ...grup,
                items: grup.items.filter((item) => {
                    const teks = [item.nama, item.inggris, item.kode, item.label_hasil, grup.kategori]
                        .filter(Boolean)
                        .join(' ')
                        .toLowerCase();

                    return teks.includes(kataKunci);
                }),
            }))
            .filter((grup) => grup.items.length > 0);
    }, [cari, grupFaan]);

    const ubahDraftFaan = (id, field, value) => {
        setFaanErrors({});
        setDraftFaan((sebelumnya) => ({
            ...sebelumnya,
            [id]: {
                ...(sebelumnya[id] ?? { faan: '0', joker: '', aktif: true }),
                [field]: value,
            },
        }));
    };

    const resetDraftFaan = () => {
        setDraftFaan(buatDraftFaan(grupFaan));
        setFaanErrors({});
    };

    const simpanFaan = () => {
        const payload = semuaFaan.map((item) => {
            const draft = draftFaan[item.id] ?? {};

            return {
                id: item.id,
                faan: Number(draft.faan ?? 0),
                point_pakai_joker: draft.joker === '' || draft.joker === undefined ? null : Number(draft.joker),
                is_active: Boolean(draft.aktif),
            };
        });

        setMenyimpanFaan(true);

        router.put(`/admin/aturan-mahjongs/${aturan.id}/faan`, { faan: payload }, {
            preserveScroll: true,
            onError: (errors) => setFaanErrors(errors),
            onFinish: () => setMenyimpanFaan(false),
        });
    };

    const simpanDasar = (event) => {
        event.preventDefault();

        const opsi = {
            preserveScroll: true,
            onSuccess: () => setModalDasar(false),
        };

        if (dasar?.id) {
            formDasar.put(`/admin/aturan-dasar-faans/${dasar.id}`, opsi);

            return;
        }

        formDasar.post('/admin/aturan-dasar-faans', opsi);
    };

    const simpanPembayaran = (event) => {
        event.preventDefault();

        const opsi = {
            preserveScroll: true,
            onSuccess: () => setModalPembayaran(false),
        };

        if (pembayaran?.id) {
            formPembayaran.put(`/admin/aturan-pembayarans/${pembayaran.id}`, opsi);

            return;
        }

        formPembayaran.post('/admin/aturan-pembayarans', opsi);
    };

    const daftarErrorFaan = Object.values(faanErrors);

    return (
        <>
            <Head title={`Detail ${aturan.nama_aturan}`} />

            <div className="mx-auto max-w-7xl space-y-6">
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
                    <div className="pointer-events-none absolute -bottom-20 right-20 h-48 w-48 rounded-full bg-emerald-400/10" />

                    <div className="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                        <div className="min-w-0">
                            <Link
                                href="/admin/aturan-mahjongs"
                                className="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1.5 text-[11px] font-bold text-emerald-50 ring-1 ring-white/15 transition hover:bg-white/15"
                            >
                                <BackIcon />
                                Kembali ke daftar aturan
                            </Link>

                            <div className="mt-4 flex flex-wrap items-center gap-2">
                                <code className="rounded-lg bg-white/15 px-2.5 py-1 font-mono text-xs font-bold text-emerald-50 ring-1 ring-white/15">
                                    {aturan.kode}
                                </code>
                                <span className="rounded-full bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-emerald-100 ring-1 ring-white/15">
                                    {labelSistem(aturan.sistem_penilaian)}
                                </span>
                                <span
                                    className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ${
                                        aturan.is_active
                                            ? 'bg-emerald-400/20 text-emerald-50 ring-emerald-300/30'
                                            : 'bg-slate-400/20 text-slate-100 ring-slate-300/30'
                                    }`}
                                >
                                    <span className={`h-1.5 w-1.5 rounded-full ${aturan.is_active ? 'bg-emerald-300' : 'bg-slate-300'}`} />
                                    {aturan.is_active ? 'Aktif' : 'Nonaktif'}
                                </span>
                            </div>

                            <h1 className="mt-3 text-2xl font-black tracking-tight sm:text-3xl">{aturan.nama_aturan}</h1>
                            <p className="mt-1.5 max-w-2xl text-sm leading-relaxed text-emerald-100/80">
                                Atur minimal &amp; maksimal faan, nilai point, nilai tiap faan, dan pembayaran langsung dari halaman ini.
                            </p>
                        </div>

                        <Link
                            href={`/admin/faan-hands?aturan=${aturan.id}`}
                            className="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50"
                        >
                            <FaanIcon />
                            Kelola Faan Hand
                        </Link>
                    </div>
                </div>

                <section className="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm sm:p-5">
                    <div className="flex items-center gap-2.5">
                        <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                            </svg>
                        </span>
                        <h2 className="text-sm font-bold text-slate-800">Keterangan Aturan</h2>
                    </div>
                    <p className="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-600">
                        {String(aturan.keterangan ?? '').trim() !== ''
                            ? aturan.keterangan
                            : 'Belum ada keterangan untuk aturan ini.'}
                    </p>
                </section>

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <RingkasanCard label="Total Faan" value={ringkasan.total_faan} hint="Kondisi tangan terdaftar" tone="emerald" />
                    <RingkasanCard label="Kategori" value={ringkasan.jumlah_kategori} hint="Kelompok faan" tone="sky" />
                    <RingkasanCard label="Faan Aktif" value={ringkasan.faan_aktif} hint="Dipakai saat perhitungan" tone="amber" />
                    <RingkasanCard label="Faan Tertinggi" value={ringkasan.faan_tertinggi} hint="Nilai faan maksimal" tone="violet" />
                </div>

                <div className="grid gap-4 lg:grid-cols-[320px_minmax(0,1fr)]">
                    <aside className="space-y-4">
                        <section className="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm">
                            <div className="flex items-start justify-between gap-2">
                                <h2 className="text-sm font-bold text-slate-800">Dasar Perhitungan</h2>
                                <button
                                    type="button"
                                    onClick={() => setModalDasar(true)}
                                    className="inline-flex items-center gap-1.5 rounded-lg border border-emerald-100 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-50"
                                >
                                    {dasar ? 'Ubah' : 'Atur'}
                                </button>
                            </div>

                            {dasar ? (
                                <dl className="mt-3 space-y-2.5 text-sm">
                                    {adalahOrma ? (
                                        <>
                                            <div className="flex items-center justify-between gap-3">
                                                <dt className="text-slate-500">Minimal poin</dt>
                                                <dd className="font-bold text-slate-800">{dasar.minimal_point}</dd>
                                            </div>
                                            <div className="flex items-center justify-between gap-3">
                                                <dt className="text-slate-500">Maksimal poin</dt>
                                                <dd className="font-bold text-slate-800">{dasar.maksimal_point ?? 'Tanpa batas'}</dd>
                                            </div>
                                            <div className="flex items-center justify-between gap-3">
                                                <dt className="text-slate-500">Minimal faan</dt>
                                                <dd className="font-bold text-slate-800">{dasar.minimal_faan}</dd>
                                            </div>
                                            <div className="flex items-center justify-between gap-3">
                                                <dt className="text-slate-500">Batas faan</dt>
                                                <dd className="font-bold text-slate-800">{dasar.batas_faan}</dd>
                                            </div>
                                        </>
                                    ) : adalahChicken ? (
                                        <>
                                            <div className="flex items-center justify-between gap-3">
                                                <dt className="text-slate-500">Sistem</dt>
                                                <dd className="font-bold text-slate-800">Nilai tetap</dd>
                                            </div>
                                            <p className="rounded-xl bg-amber-50 px-3 py-2 text-[11px] leading-relaxed text-amber-700 ring-1 ring-amber-100">
                                                Chicken Hand tidak memakai faan. Pembayaran memakai nilai tetap di kartu pembayaran.
                                            </p>
                                        </>
                                    ) : (
                                        <>
                                            <div className="flex items-center justify-between gap-3">
                                                <dt className="text-slate-500">Minimal faan</dt>
                                                <dd className="font-bold text-slate-800">{dasar.minimal_faan}</dd>
                                            </div>
                                            <div className="flex items-center justify-between gap-3">
                                                <dt className="text-slate-500">Batas faan</dt>
                                                <dd className="font-bold text-slate-800">{dasar.batas_faan}</dd>
                                            </div>
                                            <div className="flex items-center justify-between gap-3">
                                                <dt className="text-slate-500">Poin dasar</dt>
                                                <dd className="font-bold text-slate-800">{dasar.poin_dasar}</dd>
                                            </div>
                                            <div className="flex items-center justify-between gap-3">
                                                <dt className="text-slate-500">Faan dasar</dt>
                                                <dd className="font-bold text-slate-800">{dasar.faan_dasar}</dd>
                                            </div>
                                            <div className="flex items-center justify-between gap-3">
                                                <dt className="text-slate-500">Pangkat</dt>
                                                <dd className="font-bold text-slate-800">{dasar.pangkat}</dd>
                                            </div>
                                            <div className="flex items-center justify-between gap-3">
                                                <dt className="text-slate-500">Minimal point</dt>
                                                <dd className="font-bold text-slate-800">{dasar.minimal_point}</dd>
                                            </div>
                                            <div className="flex items-center justify-between gap-3">
                                                <dt className="text-slate-500">Maksimal point</dt>
                                                <dd className="font-bold text-slate-800">{dasar.maksimal_point ?? 'Tanpa batas'}</dd>
                                            </div>
                                            <p className="mt-1 rounded-lg bg-emerald-50 px-2.5 py-2 text-[11px] font-medium text-emerald-700 ring-1 ring-emerald-100">
                                                {dasar.hitung_kelipatan
                                                    ? `Point = ${dasar.poin_dasar} × ${dasar.pangkat}^(faan − ${dasar.faan_dasar})`
                                                    : 'Point = Faan'}
                                            </p>
                                        </>
                                    )}
                                </dl>
                            ) : (
                                <p className="mt-3 rounded-xl bg-amber-50 px-3 py-2.5 text-xs leading-relaxed text-amber-700 ring-1 ring-amber-100">
                                    Dasar perhitungan belum diatur. Klik <strong>Atur</strong> untuk menentukan minimal &amp; maksimal faan serta point.
                                </p>
                            )}
                        </section>

                        <section className="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm">
                            <div className="flex items-start justify-between gap-2">
                                <h2 className="text-sm font-bold text-slate-800">Pembayaran</h2>
                                <button
                                    type="button"
                                    onClick={() => setModalPembayaran(true)}
                                    className="inline-flex items-center gap-1.5 rounded-lg border border-emerald-100 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-50"
                                >
                                    {pembayaran ? 'Ubah' : 'Atur'}
                                </button>
                            </div>

                            {pembayaran ? (
                                <div className="mt-3 space-y-2.5 text-sm">
                                    <div className="flex items-start justify-between gap-3">
                                        <span className="text-slate-500">Nama</span>
                                        <span className="text-right font-bold text-slate-800">{pembayaran.nama}</span>
                                    </div>
                                    <div className="flex items-center justify-between gap-3">
                                        <span className="text-slate-500">Status</span>
                                        <span className={`rounded-full px-2 py-0.5 text-[10px] font-bold ${
                                            pembayaran.is_active
                                                ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'
                                                : 'bg-slate-100 text-slate-500'
                                        }`}
                                        >
                                            {pembayaran.is_active ? 'Aktif' : 'Nonaktif'}
                                        </span>
                                    </div>

                                    {adalahOrma ? (
                                        <>
                                            <div className="flex items-center justify-between gap-3">
                                                <span className="text-slate-500">Zimo ×</span>
                                                <span className="font-bold text-slate-800">{pembayaran.orama_kali_zimo}</span>
                                            </div>
                                            <div className="flex items-center justify-between gap-3">
                                                <span className="text-slate-500">Makan buangan ×</span>
                                                <span className="font-bold text-slate-800">{pembayaran.orama_kali_makan_buangan}</span>
                                            </div>
                                            <div className="flex items-center justify-between gap-3">
                                                <span className="text-slate-500">Lainnya ×</span>
                                                <span className="font-bold text-slate-800">{pembayaran.orama_kali_lainnya}</span>
                                            </div>
                                        </>
                                    ) : adalahChicken ? (
                                        <>
                                            <div className="flex items-center justify-between gap-3">
                                                <span className="text-slate-500">Zimo</span>
                                                <span className="font-bold text-slate-800">{pembayaran.tetap_tarik_sendiri}</span>
                                            </div>
                                            <div className="flex items-center justify-between gap-3">
                                                <span className="text-slate-500">Pembuang</span>
                                                <span className="font-bold text-slate-800">{pembayaran.tetap_pembuang}</span>
                                            </div>
                                            <div className="flex items-center justify-between gap-3">
                                                <span className="text-slate-500">Pemain lain</span>
                                                <span className="font-bold text-slate-800">{pembayaran.tetap_lainnya}</span>
                                            </div>
                                        </>
                                    ) : (
                                        <>
                                            <div className="flex flex-col gap-1 rounded-lg bg-slate-50 px-2.5 py-2">
                                                <span className="text-[10px] font-bold uppercase tracking-wide text-slate-400">Makan buangan</span>
                                                <span className="text-xs font-semibold text-slate-700">{labelPola(pembayaran.pola_buangan, opsiBuangan)}</span>
                                                <span className="text-[11px] text-slate-500">
                                                    Pembuang ×{pembayaran.kali_pembuang} + {pembayaran.tetap_pembuang} · Lainnya ×{pembayaran.kali_lainnya} + {pembayaran.tetap_lainnya}
                                                </span>
                                            </div>
                                            <div className="flex flex-col gap-1 rounded-lg bg-slate-50 px-2.5 py-2">
                                                <span className="text-[10px] font-bold uppercase tracking-wide text-slate-400">Zimo</span>
                                                <span className="text-xs font-semibold text-slate-700">{labelPola(pembayaran.pola_zimo, opsiZimo)}</span>
                                                <span className="text-[11px] text-slate-500">
                                                    Tiap lawan ×{pembayaran.kali_tarik_sendiri} + {pembayaran.tetap_tarik_sendiri}
                                                </span>
                                            </div>
                                        </>
                                    )}
                                </div>
                            ) : (
                                <p className="mt-3 rounded-xl bg-amber-50 px-3 py-2.5 text-xs leading-relaxed text-amber-700 ring-1 ring-amber-100">
                                    Aturan pembayaran belum diatur. Klik <strong>Atur</strong> untuk menentukan siapa yang membayar dan berapa nilainya.
                                </p>
                            )}
                        </section>

                        <section className="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4">
                            <p className="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Keterangan</p>
                            <p className="mt-2 text-xs leading-relaxed text-emerald-900">
                                Nilai faan di bawah bisa diubah bebas. Faan nonaktif tetap tampil tetapi tidak dipakai saat perhitungan.
                            </p>
                        </section>
                    </aside>

                    <section className="min-w-0 rounded-2xl border border-emerald-100 bg-white shadow-sm">
                        <div className="flex flex-col gap-3 border-b border-emerald-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                            <div>
                                <h2 className="text-sm font-bold text-slate-800">Daftar Faan Hand</h2>
                                <p className="mt-0.5 text-xs text-slate-500">
                                    {ringkasan.total_faan} faan dalam {ringkasan.jumlah_kategori} kategori
                                </p>
                            </div>

                            <div className="relative w-full sm:max-w-xs">
                                <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <SearchIcon />
                                </span>
                                <input
                                    type="text"
                                    value={cari}
                                    onChange={(event) => setCari(event.target.value)}
                                    placeholder="Cari faan, kode, atau kategori..."
                                    className="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                />
                            </div>
                        </div>

                        {semuaFaan.length > 0 && (
                            <div className="flex flex-col gap-2 border-b border-emerald-100 bg-emerald-50/40 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                                <p className="text-xs text-slate-600">
                                    {adaPerubahanFaan ? (
                                        <span className="font-semibold text-amber-700">Ada perubahan nilai faan yang belum disimpan.</span>
                                    ) : (
                                        <span>Ubah nilai faan atau joker, lalu simpan.</span>
                                    )}
                                </p>
                                <div className="flex items-center gap-2">
                                    <button
                                        type="button"
                                        onClick={resetDraftFaan}
                                        disabled={!adaPerubahanFaan || menyimpanFaan}
                                        className="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="button"
                                        onClick={simpanFaan}
                                        disabled={!adaPerubahanFaan || menyimpanFaan}
                                        className="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        {menyimpanFaan && (
                                            <svg className="h-3.5 w-3.5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                                <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                                            </svg>
                                        )}
                                        {menyimpanFaan ? 'Menyimpan...' : 'Simpan Nilai Faan'}
                                    </button>
                                </div>
                            </div>
                        )}

                        {daftarErrorFaan.length > 0 && (
                            <div className="border-b border-rose-100 bg-rose-50 px-4 py-2.5 text-xs font-medium text-rose-700 sm:px-5">
                                {daftarErrorFaan[0]}
                            </div>
                        )}

                        {grupTampil.length === 0 ? (
                            <div className="flex flex-col items-center justify-center px-6 py-16 text-center">
                                <span className="flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-500">
                                    <FaanIcon />
                                </span>
                                <h3 className="mt-4 text-sm font-semibold text-slate-800">
                                    {cari ? 'Faan hand tidak ditemukan' : 'Belum ada faan hand'}
                                </h3>
                                <p className="mt-1 max-w-sm text-sm text-slate-500">
                                    {cari
                                        ? 'Coba gunakan kata kunci lain.'
                                        : 'Tambahkan faan hand agar aturan ini bisa dipakai dalam perhitungan.'}
                                </p>
                                {!cari && (
                                    <Link
                                        href={`/admin/faan-hands?aturan=${aturan.id}`}
                                        className="mt-5 inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700"
                                    >
                                        Tambah Faan Hand
                                    </Link>
                                )}
                            </div>
                        ) : (
                            <div className="space-y-5 p-4 sm:p-5">
                                {grupTampil.map((grup) => (
                                    <div key={grup.kategori} className="overflow-hidden rounded-2xl border border-slate-100">
                                        <div className="flex items-center justify-between gap-3 bg-gradient-to-r from-emerald-50 to-white px-4 py-2.5">
                                            <h3 className="text-xs font-black uppercase tracking-[0.12em] text-emerald-800">{grup.kategori}</h3>
                                            <span className="rounded-full bg-white px-2 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-100">
                                                {grup.items.length} faan
                                            </span>
                                        </div>
                                        <div className="space-y-2 bg-slate-50/40 p-3">
                                            {grup.items.map((item) => (
                                                <FaanRow
                                                    key={item.id}
                                                    item={item}
                                                    draft={draftFaan[item.id] ?? {
                                                        faan: String(item.faan ?? 0),
                                                        joker: item.point_pakai_joker ?? '',
                                                        aktif: Boolean(item.is_active),
                                                    }}
                                                    onChange={(field, value) => ubahDraftFaan(item.id, field, value)}
                                                    disabled={menyimpanFaan}
                                                    tampilkanJoker={menggunakanJoker}
                                                />
                                            ))}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>
                </div>
            </div>

            {modalDasar && (
                <Modal
                    judul="Atur Dasar & Point"
                    deskripsi="Tentukan minimal faan, batas faan, dan cara menghitung point untuk aturan ini."
                    onClose={() => {
                        if (!formDasar.processing) {
                            setModalDasar(false);
                        }
                    }}
                >
                    <AturanDasarFaanForm
                        data={formDasar.data}
                        setData={formDasar.setData}
                        errors={formDasar.errors}
                        processing={formDasar.processing}
                        onSubmit={simpanDasar}
                        onCancel={() => setModalDasar(false)}
                        submitLabel="Simpan Dasar"
                        aturanMahjongs={aturanTerpilih}
                        kunciAturan
                    />
                </Modal>
            )}

            {modalPembayaran && (
                <Modal
                    judul="Atur Pembayaran"
                    deskripsi="Tentukan siapa yang membayar dan berapa nilai pembayaran untuk aturan ini."
                    onClose={() => {
                        if (!formPembayaran.processing) {
                            setModalPembayaran(false);
                        }
                    }}
                >
                    <AturanPembayaranForm
                        data={formPembayaran.data}
                        setData={formPembayaran.setData}
                        errors={formPembayaran.errors}
                        processing={formPembayaran.processing}
                        onSubmit={simpanPembayaran}
                        onCancel={() => setModalPembayaran(false)}
                        submitLabel="Simpan Pembayaran"
                        aturanMahjongs={aturanTerpilih}
                        opsiBuangan={opsiBuangan}
                        opsiZimo={opsiZimo}
                        kunciAturan
                    />
                </Modal>
            )}
        </>
    );
}

Show.layout = (page) => (
    <AdminLayout title="Detail Aturan Mahjong" subtitle="Atur faan, point, dan pembayaran dalam satu tempat">
        {page}
    </AdminLayout>
);
