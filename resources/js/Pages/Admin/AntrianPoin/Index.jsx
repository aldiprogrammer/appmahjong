import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AdminLayout from '../../../Layouts/AdminLayout';

const deretGlif = (awal, jumlah, awalan) => Object.fromEntries(
    Array.from({ length: jumlah }, (_, index) => [
        `${awalan}${index + 1}`,
        String.fromCodePoint(awal + index),
    ]),
);

const GLIF_KARTU = {
    ...deretGlif(0x1F000, 4, 'z'),
    z5: String.fromCodePoint(0x1F004),
    z6: String.fromCodePoint(0x1F005),
    z7: String.fromCodePoint(0x1F006),
    ...deretGlif(0x1F007, 9, 'w'),
    ...deretGlif(0x1F010, 9, 'b'),
    ...deretGlif(0x1F019, 9, 't'),
    ...deretGlif(0x1F026, 4, 'f'),
    f5: String.fromCodePoint(0x1F022),
    f6: String.fromCodePoint(0x1F023),
    f7: String.fromCodePoint(0x1F024),
    f8: String.fromCodePoint(0x1F025),
    joker: String.fromCodePoint(0x1F02A),
};

const GRUP_KARTU = {
    w: { label: 'Wan', aksen: 'bg-rose-500', glif: 'text-rose-700' },
    t: { label: 'Tong', aksen: 'bg-sky-500', glif: 'text-sky-700' },
    b: { label: 'Bambu', aksen: 'bg-emerald-600', glif: 'text-emerald-700' },
    z: { label: 'Honor', aksen: 'bg-violet-600', glif: 'text-violet-700' },
    f: { label: 'Bunga', aksen: 'bg-fuchsia-600', glif: 'text-fuchsia-700' },
    j: { label: 'Joker', aksen: 'bg-amber-500', glif: 'text-amber-700' },
};

const NAMA_HONOR = {
    z1: 'Timur',
    z2: 'Selatan',
    z3: 'Barat',
    z4: 'Utara',
    z5: 'Naga Merah',
    z6: 'Naga Hijau',
    z7: 'Naga Putih',
};

function infoKartu(code) {
    return GRUP_KARTU[code?.[0]] ?? { label: '', aksen: 'bg-slate-400', glif: 'text-slate-700' };
}

function glifKartu(code) {
    if (code === 'j') {
        return 'J';
    }

    if (['w', 't', 'b'].includes(code?.[0])) {
        return code.slice(1);
    }

    const glif = GLIF_KARTU[code] ?? String.fromCodePoint(0x1F02B);

    return code === 'z5' ? `${glif}\uFE0E` : glif;
}

function labelKartu(code) {
    if (NAMA_HONOR[code]) {
        return NAMA_HONOR[code];
    }

    if (code === 'j') {
        return 'Joker';
    }

    const grup = GRUP_KARTU[code?.[0]];

    return grup && code?.length > 1 ? `${grup.label} ${code.slice(1)}` : code;
}

function KartuMahjong({ code }) {
    const gaya = infoKartu(code);

    return (
        <span
            title={labelKartu(code)}
            className="relative flex h-12 w-9 shrink-0 select-none flex-col items-center justify-center overflow-hidden rounded-[7px] border border-[#d8cfb6] bg-gradient-to-b from-[#fffef8] via-[#f7f1de] to-[#e4d9bd] px-0.5 py-1 shadow-[inset_0_1px_0_rgba(255,255,255,0.95),0_3px_0_#bfb395,0_4px_10px_-5px_rgba(15,23,42,0.45)]"
        >
            <span className={`pointer-events-none absolute inset-x-1 top-1 h-1 rounded-full ${gaya.aksen} opacity-80`} />
            <span className="pointer-events-none absolute inset-[3px] rounded-[4px] border border-white/70 ring-1 ring-[#d8cfb6]/70" />
            <span className={`pointer-events-none relative mt-1.5 font-sans text-xl leading-none ${gaya.glif} ${['w', 't', 'b'].includes(code?.[0]) ? 'font-black tracking-tight' : ''}`}>
                {glifKartu(code)}
            </span>
        </span>
    );
}

function badge(value) {
    if (value === 'menunggu') {
        return <span className="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700 ring-1 ring-amber-100">Menunggu</span>;
    }

    if (value === 'confirmed') {
        return <span className="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-100">Disetujui</span>;
    }

    if (value === 'ditolak') {
        return <span className="rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-700 ring-1 ring-rose-100">Ditolak</span>;
    }

    return <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600 ring-1 ring-slate-200">{value}</span>;
}

function badgePemain(scan) {
    if (scan?.is_tamu || scan?.tipe_pemenang === 'tamu') {
        return (
            <span className="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-black uppercase tracking-wide text-amber-800 ring-1 ring-amber-300">
                <span aria-hidden="true">★</span>
                Tamu
            </span>
        );
    }

    return (
        <span className="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-emerald-700 ring-1 ring-emerald-200">
            Member
        </span>
    );
}

function tanggal(value) {
    if (! value) {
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

function labelSumber(value) {
    if (value === 'tarik_sendiri') {
        return 'Tarik sendiri';
    }

    if (value === 'makan_buangan') {
        return 'Makan buangan';
    }

    return '-';
}

function RincianPembagianPoint({ pembagian }) {
    if (! pembagian) {
        return null;
    }

    const rincian = pembagian.rincian ?? [];

    return (
        <div className="mt-3 rounded-xl border border-sky-100 bg-sky-50/50 p-2.5">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-[10px] font-black uppercase tracking-wide text-sky-800">
                    Pembagian point · {pembagian.jenis || 'Tidak diketahui'}
                </p>
                <span className="rounded-full bg-sky-600 px-2 py-0.5 text-[10px] font-bold text-white">
                    Diterima +{pembagian.total_diterima ?? 0} point
                </span>
            </div>

            {rincian.length > 0 ? (
                <ul className="mt-2 space-y-1">
                    {rincian.map((baris, index) => {
                        const penerima = baris.peran === 'penerima';
                        const tamu = baris.peran === 'tamu';

                        return (
                            <li
                                key={`${baris.kode_user ?? baris.nama}-${index}`}
                                className={`flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 text-[11px] ring-1 ${tamu ? 'bg-amber-50/60 ring-amber-200' : 'bg-white ring-sky-100'}`}
                            >
                                <span className="min-w-0 truncate font-semibold text-slate-700">
                                    {baris.nama}
                                    {baris.kode_user && (
                                        <span className="ml-1 text-[9px] font-medium text-slate-400">{baris.kode_user}</span>
                                    )}
                                    <span className={`ml-1.5 rounded px-1 py-0.5 text-[8px] font-bold uppercase ${tamu ? 'bg-amber-100 text-amber-800' : penerima ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-600'}`}>
                                        {tamu ? 'Tamu' : penerima ? 'Penerima' : 'Membayar'}
                                    </span>
                                </span>
                                <span className={`shrink-0 font-black ${baris.jumlah >= 0 ? 'text-emerald-700' : 'text-rose-600'}`}>
                                    {baris.jumlah >= 0 ? '+' : ''}{baris.jumlah} point
                                </span>
                            </li>
                        );
                    })}
                </ul>
            ) : (
                <p className="mt-1.5 text-[10px] text-slate-500">
                    {pembagian.keterangan || 'Rincian pembagian point tidak tersedia.'}
                </p>
            )}

            {rincian.length > 0 && pembagian.keterangan && (
                <p className="mt-1.5 text-[10px] leading-relaxed text-sky-800/80">{pembagian.keterangan}</p>
            )}
        </div>
    );
}

export default function Index({ scans, riwayat = [], ringkasan = {}, vanues = [], bolehPilihVanue = false, filters = {} }) {
    const { flash } = usePage().props;
    const [search, setSearch] = useState(filters.search ?? '');
    const [vanueId, setVanueId] = useState(filters.vanue_id ? String(filters.vanue_id) : '');

    const cari = (event) => {
        event.preventDefault();

        router.get('/admin/antrian-poin', {
            search: search || undefined,
            vanue_id: vanueId || undefined,
        }, {
            preserveState: true,
            replace: true,
        });
    };

    const setujui = (scan) => {
        const pesanTamu = scan.is_tamu || scan.tipe_pemenang === 'tamu'
            ? `Setujui kemenangan tamu ${scan.pemenang ?? 'Tamu'} (${scan.points} point)? Tamu tidak memiliki akun sehingga saldo pemain tidak berubah.`
            : `Setujui ${scan.points} point untuk ${scan.pemenang ?? 'pemenang'}? Point akan langsung masuk ke akun pemenang.`;

        if (! window.confirm(pesanTamu)) {
            return;
        }

        router.post(`/admin/antrian-poin/${scan.id}/setujui`, {}, { preserveScroll: true });
    };

    const tolak = (scan) => {
        if (! window.confirm(`Tolak permintaan ${scan.points} point dari ${scan.pengguna ?? 'pengguna'}? Point tidak akan ditambahkan.`)) {
            return;
        }

        router.post(`/admin/antrian-poin/${scan.id}/tolak`, {}, { preserveScroll: true });
    };

    const tarik = (scan) => {
        if (! window.confirm(`Tarik kembali ${scan.points} point dari ${scan.pemenang ?? scan.pengguna ?? 'pemain'}? Point yang sudah masuk akan dikurangi dan permintaan kembali ke antrian persetujuan.`)) {
            return;
        }

        router.post(`/admin/antrian-poin/${scan.id}/tarik`, {}, { preserveScroll: true });
    };

    return (
        <AdminLayout title="Antrian Poin" subtitle="Persetujuan klaim poin pemain">
            <Head title="Antrian Poin" />

            <div className="mx-auto max-w-6xl space-y-6">
                {flash?.success && (
                    <div className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {flash.success}
                    </div>
                )}

                {flash?.error && (
                    <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        {flash.error}
                    </div>
                )}

                <div>
                    <h1 className="text-xl font-bold text-slate-900">Antrian Poin</h1>
                    <p className="mt-1 text-sm text-slate-500">
                        Poin yang diklaim user tidak langsung masuk. Setujui di sini agar point langsung ditambahkan ke akun pemenang.
                    </p>
                </div>

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div className="rounded-2xl border border-amber-100 bg-amber-50/60 p-4">
                        <p className="text-xs font-semibold uppercase tracking-wide text-amber-700">Menunggu</p>
                        <p className="mt-1 text-2xl font-bold text-amber-800">{ringkasan.menunggu ?? 0}</p>
                    </div>
                    <div className="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4">
                        <p className="text-xs font-semibold uppercase tracking-wide text-emerald-700">Disetujui hari ini</p>
                        <p className="mt-1 text-2xl font-bold text-emerald-800">{ringkasan.disetujui_hari_ini ?? 0}</p>
                    </div>
                    <div className="rounded-2xl border border-rose-100 bg-rose-50/60 p-4">
                        <p className="text-xs font-semibold uppercase tracking-wide text-rose-700">Ditolak hari ini</p>
                        <p className="mt-1 text-2xl font-bold text-rose-800">{ringkasan.ditolak_hari_ini ?? 0}</p>
                    </div>
                </div>

                <form onSubmit={cari} className="flex flex-col gap-2 rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm sm:flex-row sm:items-center">
                    <input
                        type="text"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Cari nama pemain, kode pengguna, atau kode booking"
                        className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                    />

                    {bolehPilihVanue && (
                        <select
                            value={vanueId}
                            onChange={(event) => setVanueId(event.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                        >
                            <option value="">Semua venue</option>
                            {vanues.map((vanue) => (
                                <option key={vanue.id} value={vanue.id}>{vanue.nama}</option>
                            ))}
                        </select>
                    )}

                    <button
                        type="submit"
                        className="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-emerald-700"
                    >
                        Cari
                    </button>
                </form>

                <div className="space-y-3">
                    <div className="flex items-center justify-between">
                        <h2 className="text-sm font-bold text-slate-800">Menunggu persetujuan</h2>
                        <span className="text-xs text-slate-500">{scans.total} permintaan</span>
                    </div>

                    {scans.data.length === 0 ? (
                        <div className="rounded-2xl border border-dashed border-slate-200 bg-white px-4 py-10 text-center text-sm text-slate-500">
                            Belum ada permintaan poin yang menunggu persetujuan.
                        </div>
                    ) : (
                        scans.data.map((scan) => (
                            <div
                                key={scan.id}
                                className={`overflow-hidden rounded-2xl border bg-white shadow-sm ${scan.is_tamu || scan.tipe_pemenang === 'tamu' ? 'border-amber-300 ring-1 ring-amber-200/70' : 'border-emerald-100'}`}
                            >
                                <div className="flex flex-col gap-4 p-4 sm:flex-row">
                                    {scan.image_url ? (
                                        <a href={scan.image_url} target="_blank" rel="noreferrer" className="shrink-0">
                                            <img
                                                src={scan.image_url}
                                                alt={`Susunan mahjong ${scan.kode_pengguna ?? ''}`}
                                                className="h-24 w-24 rounded-xl border border-slate-100 object-cover"
                                            />
                                        </a>
                                    ) : (
                                        <div className="flex h-24 w-24 shrink-0 items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50 text-[10px] text-slate-400">
                                            Tanpa foto
                                        </div>
                                    )}

                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <p className="text-sm font-bold text-slate-800">{scan.pemenang ?? scan.pengguna ?? '-'}</p>
                                            {badgePemain(scan)}
                                            {badge(scan.status)}
                                            {scan.kode_pemenang && (
                                                <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                                    {scan.kode_pemenang}
                                                </span>
                                            )}
                                        </div>

                                        <p className="mt-0.5 text-xs text-slate-500">
                                            Pemindai: <span className="font-semibold text-slate-700">{scan.pengguna ?? '-'}</span>
                                            {scan.kode_pengguna ? ` (${scan.kode_pengguna})` : ''} · {scan.kode_booking || 'Tanpa kode booking'}
                                        </p>

                                        <div className="mt-2 flex flex-wrap items-center gap-1.5">
                                            <span className="rounded-lg bg-violet-600 px-2.5 py-1 text-[11px] font-bold text-white shadow-sm">
                                                Aturan: {scan.aturan?.nama || '-'}
                                            </span>
                                            {scan.aturan?.kode && (
                                                <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                                    {scan.aturan.kode}
                                                </span>
                                            )}
                                            <span className="rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-sky-700 ring-1 ring-sky-100">
                                                Sistem: {scan.aturan?.mode_label ?? scan.scoring_mode ?? '-'}
                                            </span>
                                            {scan.aturan_main && scan.aturan_main !== scan.aturan?.nama && (
                                                <span className="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 ring-1 ring-emerald-100">
                                                    Aturan main: {scan.aturan_main}
                                                </span>
                                            )}
                                        </div>

                                        <div className="mt-2 grid grid-cols-2 gap-2 text-xs text-slate-600 sm:grid-cols-4">
                                            <p>
                                                <span className="font-semibold text-slate-800">Point:</span> {scan.points}
                                            </p>
                                            <p>
                                                <span className="font-semibold text-slate-800">Faan:</span> {scan.faan}
                                            </p>
                                            <p>
                                                <span className="font-semibold text-slate-800">Ubin:</span> {scan.jumlah_ubin}
                                            </p>
                                            <p>
                                                <span className="font-semibold text-slate-800">Kemenangan:</span> {labelSumber(scan.sumber_kemenangan)}
                                            </p>
                                            <p>
                                                <span className="font-semibold text-slate-800">Dikirim:</span> {tanggal(scan.dikirim_at)}
                                            </p>
                                        </div>

                                        <RincianPembagianPoint pembagian={scan.pembagian_point} />

                                        <div className="mt-3 rounded-xl border border-slate-100 bg-slate-50/60 p-2.5">
                                            <p className="text-[10px] font-bold uppercase tracking-wide text-slate-500">Susunan kartu</p>
                                            {scan.tiles?.length > 0 ? (
                                                <div className="mt-2 flex flex-wrap gap-1">
                                                    {scan.tiles.map((code, index) => (
                                                        <KartuMahjong key={`${code}-${index}`} code={code} />
                                                    ))}
                                                </div>
                                            ) : (
                                                <p className="mt-1 text-[11px] text-slate-400">Susunan kartu tidak tersimpan.</p>
                                            )}

                                            {(scan.faan_details ?? []).length > 0 && (
                                                <div className="mt-2 flex flex-wrap gap-1">
                                                    {scan.faan_details.map((detail, index) => (
                                                        <span
                                                            key={`${detail.label}-${index}`}
                                                            className="rounded-full bg-white px-2 py-0.5 text-[10px] font-semibold text-slate-600 ring-1 ring-slate-200"
                                                        >
                                                            {detail.nama_faan ?? detail.label} +{detail.faan ?? 0}
                                                        </span>
                                                    ))}
                                                </div>
                                            )}
                                        </div>
                                    </div>

                                    <div className="flex shrink-0 items-start gap-2 sm:flex-col">
                                        <button
                                            type="button"
                                            onClick={() => setujui(scan)}
                                            className="rounded-xl bg-emerald-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-emerald-700"
                                        >
                                            Setujui
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => tolak(scan)}
                                            className="rounded-xl border border-rose-200 bg-white px-3 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-50"
                                        >
                                            Tolak
                                        </button>
                                    </div>
                                </div>
                            </div>
                        ))
                    )}

                    {scans.last_page > 1 && (
                        <div className="flex flex-wrap items-center justify-center gap-1.5 pt-1">
                            {scans.links.map((link, index) =>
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

                <div className="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div className="border-b border-slate-100 px-4 py-3">
                        <h2 className="text-sm font-bold text-slate-800">Riwayat terbaru</h2>
                        <p className="text-xs text-slate-500">Permintaan yang sudah diproses admin.</p>
                    </div>

                    {riwayat.length === 0 ? (
                        <p className="px-4 py-8 text-center text-xs text-slate-500">Belum ada riwayat permintaan poin.</p>
                    ) : (
                        <div className="divide-y divide-slate-100">
                            {riwayat.map((scan) => (
                                <div key={scan.id} className="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                                    <div className="min-w-0">
                                        <p className="flex flex-wrap items-center gap-1.5 text-sm font-semibold text-slate-800">
                                            <span>{scan.pemenang ?? scan.pengguna ?? '-'} · {scan.points} point</span>
                                            {badgePemain(scan)}
                                        </p>
                                        <p className="text-[11px] text-slate-500">
                                            {scan.aturan?.nama || 'Aturan tidak diketahui'} · {scan.kode_booking || 'Tanpa kode booking'} · {tanggal(scan.diproses_at ?? scan.dikirim_at)}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        {scan.bisa_ditarik && (
                                            <button
                                                type="button"
                                                onClick={() => tarik(scan)}
                                                className="rounded-lg border border-amber-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-amber-700 transition hover:bg-amber-50"
                                            >
                                                Tarik poin
                                            </button>
                                        )}
                                        {badge(scan.status)}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </AdminLayout>
    );
}
