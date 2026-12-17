import { Head, Link, useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import AdminLayout from '../../../Layouts/AdminLayout';

const LANGKAH = [
    { label: 'Identitas', deskripsi: 'Nama & sistem' },
    { label: 'Cara hitung', deskripsi: 'Min, maks, point' },
    { label: 'Faan', deskripsi: 'Pilih yang dipakai' },
    { label: 'Pembayaran', deskripsi: 'Pola poin' },
    { label: 'Ringkasan', deskripsi: 'Cek lalu simpan' },
];

const SISTEM = [
    {
        value: 'hk',
        label: 'HK Klasik',
        deskripsi: 'Poin dihitung dari total faan. Cocok untuk aturan Hong Kong.',
    },
    {
        value: 'chicken',
        label: 'Chicken Hand',
        deskripsi: 'Poin dihitung per susunan ubin, bukan dari total faan.',
    },
    {
        value: 'pb_orama',
        label: 'Poin 108 PB ORAMA',
        deskripsi: 'Tanpa faan. 35 kombinasi poin ORAMA, 4 joker, minimal 5 poin, konversi pertandingan; point dibatasi minimal dan maksimal point.',
    },
];

export default function Wizard({
    katalogFaan = [],
    kodeAwal = '',
    sumberNama = null,
    sumberAturan = [],
    opsiBuangan = [],
    opsiZimo = [],
}) {
    const { data, setData, post, processing, errors } = useForm({
        nama_aturan: '',
        keterangan: '',
        sistem_penilaian: 'hk',
        is_active: false,
        minimal_faan: 3,
        batas_faan: 13,
        hitung_kelipatan: false,
        poin_dasar: 8,
        pangkat: 2,
        faan_dasar: 1,
        minimal_point: 0,
        maksimal_point: '',
        faan_pilihan: [],
        buat_pembayaran: true,
        nama_pembayaran: '',
        pola_buangan: 'pembuang_2_lainnya_1',
        pola_zimo: 'tiap_1',
        tetap_tarik_sendiri: 6,
        tetap_pembuang: 6,
        tetap_lainnya: 4,
        mode_pembayaran: 'transfer',
    });

    const [langkahAktif, setLangkahAktif] = useState(0);
    const [cariFaan, setCariFaan] = useState('');
    const [polaSumberId, setPolaSumberId] = useState('');

    const pbOrama = data.sistem_penilaian === 'pb_orama';
    const chicken = data.sistem_penilaian === 'chicken';
    const satuanNilai = pbOrama ? 'point' : 'faan';

    const pilihanFaan = useMemo(
        () => Object.fromEntries(data.faan_pilihan.map((item) => [item.id_faan_sumber, item.faan])),
        [data.faan_pilihan],
    );

    const katalogAktif = useMemo(() => {
        if (polaSumberId === '') {
            return katalogFaan;
        }

        const sumber = sumberAturan.find((aturan) => String(aturan.id) === String(polaSumberId));

        return sumber?.katalog_faan ?? katalogFaan;
    }, [katalogFaan, polaSumberId, sumberAturan]);

    const katalogTerfilter = useMemo(() => {
        const kataKunci = cariFaan.trim().toLowerCase();

        return katalogAktif
            .map((grup) => ({
                ...grup,
                items: grup.items.filter((item) => (
                    kataKunci === ''
                    || item.nama.toLowerCase().includes(kataKunci)
                    || item.inggris.toLowerCase().includes(kataKunci)
                )),
            }))
            .filter((grup) => grup.items.length > 0);
    }, [cariFaan, katalogAktif]);

    const jumlahFaanDipilih = data.faan_pilihan.length;
    const daftarFaanTerpilih = data.faan_pilihan
        .map((item) => {
            for (const grup of katalogAktif) {
                const cocok = grup.items.find((entry) => entry.id === item.id_faan_sumber);

                if (cocok) {
                    return { ...cocok, faan: item.faan };
                }
            }

            return null;
        })
        .filter(Boolean);

    const terapkanPola = (id) => {
        setPolaSumberId(id);

        // Ganti katalog tanpa mencentang faan otomatis. Admin memilih sendiri
        // faan mana yang ingin dipakai lewat checkbox di bawah.
        setData('faan_pilihan', []);
    };

    const minimal = Number(data.minimal_faan);
    const batas = Number(data.batas_faan);
    const minimalPoint = Number(data.minimal_point);
    const maksimalPoint = data.maksimal_point === '' ? null : Number(data.maksimal_point);
    const bisaLanjut = langkahAktif === 0
        ? data.nama_aturan.trim() !== ''
        : langkahAktif === 1
            ? pbOrama
                ? Number.isInteger(minimalPoint)
                    && minimalPoint >= 0
                    && (maksimalPoint === null || (Number.isInteger(maksimalPoint) && maksimalPoint >= minimalPoint))
                : Number.isInteger(minimal) && Number.isInteger(batas) && minimal >= 0 && batas >= minimal
            : true;

    const contohPoin = (faan) => {
        const faanAkhir = Math.min(faan, Number.isFinite(batas) ? batas : 13);

        if (!data.hitung_kelipatan) {
            return faanAkhir;
        }

        const faanDasar = Math.max(0, Number(data.faan_dasar) || 0);
        const poinDasar = Math.max(1, Number(data.poin_dasar) || 1);
        const pangkat = Math.max(1, Number(data.pangkat) || 1);

        return Math.round(poinDasar * (pangkat ** Math.max(0, faanAkhir - faanDasar)));
    };

    const pilihFaan = (id, faanAwal, dicentang) => {
        const tersisa = data.faan_pilihan.filter((item) => item.id_faan_sumber !== id);
        const berikutnya = dicentang
            ? [...tersisa, { id_faan_sumber: id, faan: Number(faanAwal) || 0 }]
            : tersisa;

        setData('faan_pilihan', berikutnya);
    };

    const ubahNilaiFaan = (id, nilai) => {
        setData('faan_pilihan', data.faan_pilihan.map((item) => (
            item.id_faan_sumber === id
                ? { ...item, faan: Math.max(0, Number(nilai) || 0) }
                : item
        )));
    };

    const ubahNilaiPakaiJoker = (id, nilai) => {
        setData('faan_pilihan', data.faan_pilihan.map((item) => (
            item.id_faan_sumber === id
                ? { ...item, point_pakai_joker: nilai === '' ? null : Math.max(0, Number(nilai) || 0) }
                : item
        )));
    };

    const pilihPola = (item, namaPola) => {
        setData(namaPola, item.value);
    };

    const polaBuanganTerpilih = opsiBuangan.find((item) => item.value === data.pola_buangan);
    const polaZimoTerpilih = opsiZimo.find((item) => item.value === data.pola_zimo);

    const simpan = (event) => {
        event.preventDefault();

        if (langkahAktif < LANGKAH.length - 1) {
            return;
        }

        post('/admin/aturan-mahjongs/wizard', { preserveScroll: true });
    };

    const pesanError = Object.values(errors)[0];

    return (
        <>
            <Head title="Buat Aturan Mahjong" />

            <form onSubmit={simpan} className="mx-auto max-w-5xl space-y-6">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <Link
                            href="/admin/aturan-mahjongs"
                            className="text-xs font-semibold text-emerald-700 hover:text-emerald-900"
                        >
                            ← Kembali ke daftar aturan
                        </Link>
                        <h1 className="mt-2 text-xl font-bold text-slate-900">Buat aturan sendiri</h1>
                        <p className="mt-1 text-sm leading-relaxed text-slate-500">
                            Ikuti lima langkah singkat. Pilihannya dimulai kosong, jadi Anda yang menentukan aturannya.
                        </p>
                    </div>
                    <span className="inline-flex w-fit items-center gap-2 rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">
                        Kode aturan
                        <span className="font-mono text-sm">{kodeAwal || '...'}</span>
                    </span>
                </div>

                {pesanError && (
                    <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
                        {Array.isArray(pesanError) ? pesanError[0] : pesanError}
                    </div>
                )}

                <div className="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm sm:p-5">
                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-5">
                        {LANGKAH.map((langkah, indeks) => {
                            const selesai = indeks < langkahAktif;
                            const aktif = indeks === langkahAktif;

                            return (
                                <button
                                    key={langkah.label}
                                    type="button"
                                    disabled={indeks > langkahAktif}
                                    onClick={() => setLangkahAktif(indeks)}
                                    className={`rounded-xl border px-3 py-3 text-left transition disabled:cursor-not-allowed ${
                                        aktif
                                            ? 'border-emerald-500 bg-emerald-600 text-white shadow-sm'
                                            : selesai
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
                                                : 'border-slate-200 bg-white text-slate-400'
                                    }`}
                                >
                                    <span className="flex items-center gap-2">
                                        <span className={`flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-black ${
                                            aktif ? 'bg-white/20 text-white' : selesai ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-400'
                                        }`}>
                                            {selesai ? '✓' : indeks + 1}
                                        </span>
                                        <span className="truncate text-xs font-bold sm:text-sm">{langkah.label}</span>
                                    </span>
                                    <span className={`mt-1.5 block truncate text-[10px] ${aktif ? 'text-emerald-100' : 'text-slate-500'}`}>
                                        {langkah.deskripsi}
                                    </span>
                                </button>
                            );
                        })}
                    </div>

                    <div className="mt-5 border-t border-slate-100 pt-5">
                        <p className="text-xs font-bold uppercase tracking-wide text-emerald-700">
                            Langkah {langkahAktif + 1} dari {LANGKAH.length} · {LANGKAH[langkahAktif].label}
                        </p>

                        {langkahAktif === 0 && (
                            <div className="mt-4 space-y-5">
                                <div>
                                    <label htmlFor="nama_aturan" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                        Nama aturan <span className="text-rose-500">*</span>
                                    </label>
                                    <input
                                        id="nama_aturan"
                                        type="text"
                                        value={data.nama_aturan}
                                        onChange={(event) => setData('nama_aturan', event.target.value)}
                                        placeholder="Contoh: HK klasik tanpa pangkat"
                                        className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                    />
                                    <p className="mt-1.5 text-xs text-slate-500">
                                        Nama ini yang dilihat pemain saat menghitung poin.
                                    </p>
                                </div>

                                <div>
                                    <label htmlFor="keterangan" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                        Keterangan
                                    </label>
                                    <textarea
                                        id="keterangan"
                                        rows={3}
                                        value={data.keterangan}
                                        onChange={(event) => setData('keterangan', event.target.value)}
                                        placeholder="Contoh: Poin dihitung dari total faan, cocok untuk permainan santai."
                                        className={`w-full resize-y rounded-xl border bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                                            errors.keterangan ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200'
                                        }`}
                                    />
                                    <p className="mt-1.5 text-xs text-slate-500">
                                        Deskripsi singkat agar aturan ini mudah dipahami pemain. Maksimal 1000 karakter.
                                    </p>
                                    {errors.keterangan && (
                                        <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.keterangan}</p>
                                    )}
                                </div>

                                <div>
                                    <p className="mb-2 text-sm font-semibold text-slate-700">Sistem penilaian</p>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        {SISTEM.map((sistem) => {
                                            const dipilih = data.sistem_penilaian === sistem.value;

                                            return (
                                                <button
                                                    key={sistem.value}
                                                    type="button"
                                                    onClick={() => setData('sistem_penilaian', sistem.value)}
                                                    className={`rounded-xl border p-4 text-left transition ${
                                                        dipilih
                                                            ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-500/20'
                                                            : 'border-slate-200 bg-white hover:border-emerald-200 hover:bg-emerald-50/40'
                                                    }`}
                                                >
                                                    <span className="flex items-center gap-2">
                                                        <span className={`flex h-4 w-4 items-center justify-center rounded-full border ${
                                                            dipilih ? 'border-emerald-600 bg-emerald-600' : 'border-slate-300 bg-white'
                                                        }`}>
                                                            {dipilih && <span className="h-1.5 w-1.5 rounded-full bg-white" />}
                                                        </span>
                                                        <span className="text-sm font-bold text-slate-800">{sistem.label}</span>
                                                    </span>
                                                    <span className="mt-2 block text-xs leading-relaxed text-slate-500">
                                                        {sistem.deskripsi}
                                                    </span>
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>

                                <label className="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                                    <input
                                        type="checkbox"
                                        checked={Boolean(data.is_active)}
                                        onChange={(event) => setData('is_active', event.target.checked)}
                                        className="mt-0.5 h-4 w-4 accent-emerald-600"
                                    />
                                    <span>
                                        <span className="block text-sm font-semibold text-slate-800">Pakai aturan ini sekarang</span>
                                        <span className="mt-0.5 block text-xs text-slate-500">
                                            Bisa mengaktifkan lebih dari satu aturan sekaligus.
                                        </span>
                                    </span>
                                </label>
                            </div>
                        )}

                        {langkahAktif === 1 && (
                            <div className="mt-4 space-y-5">
                                {pbOrama && (
                                    <div className="space-y-5">
                                        <div className="grid gap-4 sm:grid-cols-2">
                                            <div>
                                                <label htmlFor="minimal_point" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                                    Minimal point untuk menang
                                                </label>
                                                <input
                                                    id="minimal_point"
                                                    type="number"
                                                    min="0"
                                                    value={data.minimal_point}
                                                    onChange={(event) => setData('minimal_point', event.target.value)}
                                                    className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                                />
                                            </div>
                                            <div>
                                                <label htmlFor="maksimal_point" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                                    Maksimal point <span className="font-normal text-slate-400">(opsional)</span>
                                                </label>
                                                <input
                                                    id="maksimal_point"
                                                    type="number"
                                                    min="0"
                                                    placeholder="Kosongkan jika tanpa maksimal"
                                                    value={data.maksimal_point}
                                                    onChange={(event) => setData('maksimal_point', event.target.value)}
                                                    className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                                />
                                            </div>
                                        </div>

                                        <div className="rounded-xl border border-emerald-100 bg-emerald-50/60 p-4">
                                            <p className="text-xs font-bold uppercase tracking-wide text-emerald-800">Cara menghitung point</p>
                                            <p className="mt-2 text-xs leading-relaxed text-slate-600">
                                                PB ORAMA tidak memakai faan. Nilai point setiap kondisi tangan dijumlahkan,
                                                lalu dibatasi minimal dan maksimal point. Kosongkan maksimal point bila tidak ada batas atas.
                                            </p>
                                        </div>
                                    </div>
                                )}

                                {chicken && (
                                    <div className="rounded-xl border border-emerald-100 bg-emerald-50/60 p-4">
                                        <p className="text-xs font-bold uppercase tracking-wide text-emerald-800">Chicken Hand</p>
                                        <p className="mt-2 text-xs leading-relaxed text-slate-600">
                                            Faan tidak dihitung. Susunan kartu yang benar langsung dianggap menang,
                                            lalu pembayaran memakai nilai tetap yang diatur pada langkah Pembayaran.
                                        </p>
                                    </div>
                                )}

                                {!pbOrama && !chicken && (
                                    <>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label htmlFor="minimal_faan" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                            Minimal faan untuk menang
                                        </label>
                                        <input
                                            id="minimal_faan"
                                            type="number"
                                            min="0"
                                            value={data.minimal_faan}
                                            onChange={(event) => setData('minimal_faan', event.target.value)}
                                            className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                        />
                                    </div>
                                    <div>
                                        <label htmlFor="batas_faan" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                            Batas faan maksimal
                                        </label>
                                        <input
                                            id="batas_faan"
                                            type="number"
                                            min="0"
                                            value={data.batas_faan}
                                            onChange={(event) => setData('batas_faan', event.target.value)}
                                            className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                        />
                                    </div>
                                </div>

                                <div>
                                    <p className="mb-2 text-sm font-semibold text-slate-700">Cara menghitung point</p>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <label
                                            className={`flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3 transition ${
                                                !data.hitung_kelipatan
                                                    ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-500/20'
                                                    : 'border-slate-200 bg-white hover:border-emerald-200 hover:bg-emerald-50/40'
                                            }`}
                                        >
                                            <input
                                                type="radio"
                                                name="cara_point_wizard"
                                                checked={!data.hitung_kelipatan}
                                                onChange={() => setData('hitung_kelipatan', false)}
                                                className="mt-0.5 h-4 w-4 accent-emerald-600"
                                            />
                                            <span>
                                                <span className="block text-sm font-semibold text-slate-800">Point sesuai Faan</span>
                                                <span className="mt-0.5 block text-xs leading-relaxed text-slate-500">
                                                    Poin = faan. Contoh 3 faan jadi 3 poin.
                                                </span>
                                            </span>
                                        </label>
                                        <label
                                            className={`flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3 transition ${
                                                data.hitung_kelipatan
                                                    ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-500/20'
                                                    : 'border-slate-200 bg-white hover:border-emerald-200 hover:bg-emerald-50/40'
                                            }`}
                                        >
                                            <input
                                                type="radio"
                                                name="cara_point_wizard"
                                                checked={Boolean(data.hitung_kelipatan)}
                                                onChange={() => setData('hitung_kelipatan', true)}
                                                className="mt-0.5 h-4 w-4 accent-emerald-600"
                                            />
                                            <span>
                                                <span className="block text-sm font-semibold text-slate-800">Point dengan Pangkat</span>
                                                <span className="mt-0.5 block text-xs leading-relaxed text-slate-500">
                                                    Poin = poin dasar × pangkat selisih faan. Contoh 8 × 2 pangkat faan−1.
                                                </span>
                                            </span>
                                        </label>
                                    </div>
                                </div>

                                {data.hitung_kelipatan && (
                                    <div className="grid gap-4 sm:grid-cols-3">
                                        <div>
                                            <label htmlFor="poin_dasar" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                                Poin dasar
                                            </label>
                                            <input
                                                id="poin_dasar"
                                                type="number"
                                                min="1"
                                                value={data.poin_dasar}
                                                onChange={(event) => setData('poin_dasar', event.target.value)}
                                                className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                            />
                                        </div>
                                        <div>
                                            <label htmlFor="pangkat" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                                Pangkat (×)
                                            </label>
                                            <input
                                                id="pangkat"
                                                type="number"
                                                min="1"
                                                step="0.01"
                                                value={data.pangkat}
                                                onChange={(event) => setData('pangkat', event.target.value)}
                                                className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                            />
                                        </div>
                                        <div>
                                            <label htmlFor="faan_dasar" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                                Faan dasar
                                            </label>
                                            <input
                                                id="faan_dasar"
                                                type="number"
                                                min="0"
                                                value={data.faan_dasar}
                                                onChange={(event) => setData('faan_dasar', event.target.value)}
                                                className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                            />
                                        </div>
                                    </div>
                                )}

                                <div className="rounded-xl border border-emerald-100 bg-emerald-50/60 p-4">
                                    <p className="text-xs font-bold uppercase tracking-wide text-emerald-800">Contoh perhitungan</p>
                                    <div className="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                                        {[3, 4, 5, 13].map((faan) => (
                                            <div key={faan} className="rounded-lg bg-white px-3 py-2 text-center ring-1 ring-emerald-100">
                                                <span className="block text-[11px] text-slate-500">{faan} faan</span>
                                                <span className="block text-sm font-black text-emerald-700">{contohPoin(faan)} poin</span>
                                            </div>
                                        ))}
                                    </div>
                                    <p className="mt-3 text-xs leading-relaxed text-slate-600">
                                        Contoh 5 faan dari buangan: pemenang +{contohPoin(5)}, yang membuang −{Math.round(contohPoin(5) / 2)}, dua pemain lain masing-masing −{Math.round(contohPoin(5) / 4)}.
                                    </p>
                                </div>
                                    </>
                                )}
                            </div>
                        )}

                        {langkahAktif === 2 && (
                            <div className="mt-4 space-y-4">
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <p className="text-sm leading-relaxed text-slate-600">
                                        Pilih pola faan dari aturan yang sudah ada agar semua faan tersalin otomatis, atau centang manual satu per satu.
                                    </p>
                                    <span className="inline-flex w-fit items-center rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100">
                                        {jumlahFaanDipilih} {satuanNilai} dipilih
                                    </span>
                                </div>

                                <div className="rounded-xl border border-emerald-100 bg-emerald-50/50 p-4">
                                    <label htmlFor="pola_sumber" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                        Salin pola faan dari aturan mahjong
                                    </label>
                                    <select
                                        id="pola_sumber"
                                        value={polaSumberId}
                                        onChange={(event) => terapkanPola(event.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                    >
                                        <option value="">Mulai kosong / pilih manual</option>
                                        {sumberAturan.map((aturan) => {
                                            const jumlahFaan = aturan.katalog_faan.reduce((total, grup) => total + grup.items.length, 0);

                                            return (
                                                <option key={aturan.id} value={aturan.id}>
                                                    {aturan.kode} — {aturan.nama_aturan} ({jumlahFaan} faan)
                                                </option>
                                            );
                                        })}
                                    </select>
                                    {polaSumberId === '' ? (
                                        <p className="mt-2 text-xs leading-relaxed text-slate-500">
                                            Pilih salah satu aturan untuk menyalin seluruh faan beserta nilainya sekaligus.
                                        </p>
                                    ) : (
                                        <p className="mt-2 text-xs leading-relaxed text-emerald-700">
                                            Katalog faan diganti sesuai aturan terpilih. Semua faan tetap <span className="font-semibold">tidak tercentang</span>; centang manual faan yang ingin dipakai di bawah.
                                        </p>
                                    )}
                                    {sumberAturan.length === 0 && (
                                        <p className="mt-2 text-xs leading-relaxed text-amber-600">
                                            Belum ada pola faan yang bisa disalin. Tambahkan Faan Hand pada aturan yang sudah ada terlebih dahulu.
                                        </p>
                                    )}
                                </div>

                                <input
                                    type="search"
                                    value={cariFaan}
                                    onChange={(event) => setCariFaan(event.target.value)}
                                    placeholder="Cari faan..."
                                    className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                />

                                {katalogTerfilter.length === 0 ? (
                                    <div className="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-10 text-center">
                                        <p className="text-sm font-semibold text-slate-700">
                                            {sumberNama ? 'Belum ada faan untuk dipilih' : 'Katalog faan belum tersedia'}
                                        </p>
                                        <p className="mx-auto mt-1 max-w-md text-xs leading-relaxed text-slate-500">
                                            {sumberNama
                                                ? `Aturan "${sumberNama}" belum memiliki faan. Tambahkan faan di menu Faan Hand terlebih dahulu.`
                                                : 'Aktifkan satu aturan mahjong yang memiliki daftar faan, lalu buka wizard ini lagi.'}
                                        </p>
                                    </div>
                                ) : (
                                    <div className="space-y-4">
                                        {katalogTerfilter.map((grup) => (
                                            <div key={grup.label} className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                                                <div className="border-b border-slate-100 bg-slate-50/70 px-4 py-2.5">
                                                    <p className="text-xs font-black uppercase tracking-wide text-slate-600">{grup.label}</p>
                                                </div>
                                                <div className="divide-y divide-slate-100">
                                                    {grup.items.map((item) => {
                                                        const dipilih = Object.prototype.hasOwnProperty.call(pilihanFaan, item.id);

                                                        return (
                                                            <div key={item.id} className={`flex items-center gap-3 px-4 py-3 ${dipilih ? 'bg-emerald-50/40' : ''}`}>
                                                                <input
                                                                    id={`faan-${item.id}`}
                                                                    type="checkbox"
                                                                    checked={dipilih}
                                                                    onChange={(event) => pilihFaan(item.id, item.faan, event.target.checked)}
                                                                    className="h-4 w-4 shrink-0 accent-emerald-600"
                                                                />
                                                                <label htmlFor={`faan-${item.id}`} className="min-w-0 flex-1 cursor-pointer">
                                                                    <span className="block truncate text-sm font-semibold text-slate-800">{item.nama}</span>
                                                                    <span className="block truncate text-[11px] text-slate-500">{item.inggris}</span>
                                                                </label>
                                                                <div className="flex items-center gap-1.5">
                                                                    <input
                                                                        type="number"
                                                                        min="0"
                                                                        disabled={!dipilih}
                                                                        value={dipilih ? pilihanFaan[item.id] : item.faan}
                                                                        onChange={(event) => ubahNilaiFaan(item.id, event.target.value)}
                                                                        aria-label={`${item.nama} nilai ${satuanNilai}`}
                                                                        className="w-16 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-center text-sm font-bold text-slate-700 shadow-sm disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                                                    />
                                                                    <span className="text-[11px] text-slate-500">{satuanNilai}</span>
                                                                </div>
                                                                {pbOrama && (
                                                                    <div className="flex items-center gap-1.5">
                                                                        <input
                                                                            type="number"
                                                                            min="0"
                                                                            disabled={!dipilih}
                                                                            value={dipilih ? (item.point_pakai_joker ?? pilihanFaan[item.id]) : item.faan}
                                                                            onChange={(event) => {
                                                                                ubahNilaiFaan(item.id, event.target.value);

                                                                                if (event.target.value === '') {
                                                                                    ubahNilaiPakaiJoker(item.id, '');
                                                                                }
                                                                            }}
                                                                            aria-label={`${item.nama} nilai ${satuanNilai} pakai joker`}
                                                                            className="w-16 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-center text-sm font-bold text-slate-700 shadow-sm disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                                                        />
                                                                        <span className="text-[11px] text-slate-500">joker</span>
                                                                    </div>
                                                                )}
                                                            </div>
                                                        );
                                                    })}
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        )}

                        {langkahAktif === 3 && (
                            <div className="mt-4 space-y-5">
                                <p className="text-sm leading-relaxed text-slate-600">
                                    Tentukan bagaimana poin dibagikan saat pemain menang. Poin dihitung langsung dari point hasil scan, tanpa nilai dasar tambahan.
                                </p>

                                <label className="flex items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/50 px-4 py-3">
                                    <input
                                        type="checkbox"
                                        checked={Boolean(data.buat_pembayaran)}
                                        onChange={(event) => setData('buat_pembayaran', event.target.checked)}
                                        className="mt-0.5 h-4 w-4 accent-emerald-600"
                                    />
                                    <span>
                                        <span className="block text-sm font-semibold text-slate-800">Buat aturan pembayaran poin</span>
                                        <span className="mt-0.5 block text-xs leading-relaxed text-slate-600">
                                            Aktifkan agar aturan baru langsung punya cara pembagian poin saat permainan selesai.
                                        </span>
                                    </span>
                                </label>

                                {data.buat_pembayaran && (
                                    <>
                                        <div>
                                            <label htmlFor="nama_pembayaran" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                                Nama aturan pembayaran
                                            </label>
                                            <input
                                                id="nama_pembayaran"
                                                type="text"
                                                value={data.nama_pembayaran}
                                                onChange={(event) => setData('nama_pembayaran', event.target.value)}
                                                placeholder={data.nama_aturan ? `${data.nama_aturan} - Pembayaran` : 'Contoh: HK klasik pembayaran'}
                                                className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                            />
                                            <p className="mt-1.5 text-xs text-slate-500">
                                                Boleh dikosongkan. Nama otomatis memakai nama aturan.
                                            </p>
                                        </div>

                                        {chicken ? (
                                            <div className="rounded-xl border border-emerald-100 bg-emerald-50/60 p-4">
                                                <p className="text-xs font-bold uppercase tracking-wide text-emerald-800">Nilai pembayaran tetap</p>
                                                <p className="mt-1 text-xs leading-relaxed text-slate-600">
                                                    Faan tidak dihitung. Tentukan nilai yang dibayar saat kemenangan.
                                                </p>
                                                <div className="mt-3">
                                                    <label htmlFor="mode_pembayaran" className="mb-1.5 block text-sm font-semibold text-slate-700">Model pembayaran</label>
                                                    <select
                                                        id="mode_pembayaran"
                                                        value={data.mode_pembayaran ?? 'transfer'}
                                                        onChange={(event) => setData('mode_pembayaran', event.target.value)}
                                                        className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                                    >
                                                        <option value="transfer">Pembayaran antar pemain</option>
                                                        <option value="additive">Tambah point tanpa minus</option>
                                                    </select>
                                                </div>
                                                <div className={`mt-3 grid gap-4 ${data.mode_pembayaran === 'additive' ? 'sm:grid-cols-2' : 'sm:grid-cols-3'}`}>
                                                    <div>
                                                        <label htmlFor="tetap_tarik_sendiri" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                                            {data.mode_pembayaran === 'additive' ? 'Zimo total' : 'Zimo per lawan'}
                                                        </label>
                                                        <input
                                                            id="tetap_tarik_sendiri"
                                                            type="number"
                                                            min="0"
                                                            value={data.tetap_tarik_sendiri}
                                                            onChange={(event) => setData('tetap_tarik_sendiri', event.target.value)}
                                                            className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                                        />
                                                    </div>
                                                    <div>
                                                        <label htmlFor="tetap_pembuang" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                                            {data.mode_pembayaran === 'additive' ? 'HU total' : 'HU — pembuang'}
                                                        </label>
                                                        <input
                                                            id="tetap_pembuang"
                                                            type="number"
                                                            min="0"
                                                            value={data.tetap_pembuang}
                                                            onChange={(event) => setData('tetap_pembuang', event.target.value)}
                                                            className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                                        />
                                                    </div>
                                                    {data.mode_pembayaran !== 'additive' && (
                                                    <div>
                                                        <label htmlFor="tetap_lainnya" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                                            HU — pemain lain
                                                        </label>
                                                        <input
                                                            id="tetap_lainnya"
                                                            type="number"
                                                            min="0"
                                                            value={data.tetap_lainnya}
                                                            onChange={(event) => setData('tetap_lainnya', event.target.value)}
                                                            className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                                        />
                                                    </div>
                                                    )}
                                                </div>
                                                {data.mode_pembayaran === 'additive' ? (
                                                    <p className="mt-3 text-xs leading-relaxed text-slate-600">
                                                        Pemenang menerima total yang disetel untuk Zimo/HU; pembuang dan pemain lain tidak mendapat pengurangan.
                                                    </p>
                                                ) : (
                                                    <p className="mt-3 text-xs leading-relaxed text-slate-600">
                                                        Zimo: tiap lawan membayar nilai zimo. HU: pembuang membayar nilai pembuang, pemain lain membayar nilai lainnya.
                                                    </p>
                                                )}
                                            </div>
                                        ) : (
                                        <>
                                        <div className="space-y-3">
                                            <div className="rounded-xl border border-slate-200 bg-white p-4">
                                                <div className="flex flex-wrap items-baseline justify-between gap-2">
                                                    <p className="text-sm font-bold text-slate-800">Makan buangan</p>
                                                    <p className="text-xs font-medium text-emerald-700">Siapa yang minus?</p>
                                                </div>
                                                <div className="mt-3 grid gap-2">
                                                    {opsiBuangan.map((item) => {
                                                        const dipilih = data.pola_buangan === item.value;

                                                        return (
                                                            <label
                                                                key={item.value}
                                                                className={`flex cursor-pointer gap-3 rounded-xl border px-3.5 py-3 transition ${
                                                                    dipilih
                                                                        ? 'border-emerald-500 bg-emerald-50/70 ring-2 ring-emerald-500/20'
                                                                        : 'border-slate-200 bg-white hover:border-emerald-200 hover:bg-emerald-50/30'
                                                                }`}
                                                            >
                                                                <input
                                                                    type="radio"
                                                                    name="pola_buangan"
                                                                    value={item.value}
                                                                    checked={dipilih}
                                                                    onChange={() => pilihPola(item, 'pola_buangan')}
                                                                    className="mt-0.5 h-4 w-4 shrink-0 accent-emerald-600"
                                                                />
                                                                <span className="min-w-0">
                                                                    <span className="block text-sm font-semibold text-slate-800">{item.label}</span>
                                                                    <span className="mt-1 block text-xs leading-relaxed text-slate-500">{item.deskripsi}</span>
                                                                </span>
                                                            </label>
                                                        );
                                                    })}
                                                </div>
                                            </div>

                                            <div className="rounded-xl border border-slate-200 bg-white p-4">
                                                <div className="flex flex-wrap items-baseline justify-between gap-2">
                                                    <p className="text-sm font-bold text-slate-800">Zimo (tarik sendiri)</p>
                                                    <p className="text-xs font-medium text-emerald-700">Siapa yang minus?</p>
                                                </div>
                                                <div className="mt-3 grid gap-2">
                                                    {opsiZimo.map((item) => {
                                                        const dipilih = data.pola_zimo === item.value;

                                                        return (
                                                            <label
                                                                key={item.value}
                                                                className={`flex cursor-pointer gap-3 rounded-xl border px-3.5 py-3 transition ${
                                                                    dipilih
                                                                        ? 'border-emerald-500 bg-emerald-50/70 ring-2 ring-emerald-500/20'
                                                                        : 'border-slate-200 bg-white hover:border-emerald-200 hover:bg-emerald-50/30'
                                                                }`}
                                                            >
                                                                <input
                                                                    type="radio"
                                                                    name="pola_zimo"
                                                                    value={item.value}
                                                                    checked={dipilih}
                                                                    onChange={() => pilihPola(item, 'pola_zimo')}
                                                                    className="mt-0.5 h-4 w-4 shrink-0 accent-emerald-600"
                                                                />
                                                                <span className="min-w-0">
                                                                    <span className="block text-sm font-semibold text-slate-800">{item.label}</span>
                                                                    <span className="mt-1 block text-xs leading-relaxed text-slate-500">{item.deskripsi}</span>
                                                                </span>
                                                            </label>
                                                        );
                                                    })}
                                                </div>
                                            </div>
                                        </div>

                                        <div className="rounded-xl border border-emerald-100 bg-emerald-50/60 p-4">
                                            <p className="text-xs font-bold uppercase tracking-wide text-emerald-800">Contoh point 5</p>
                                            <ul className="mt-2 space-y-1 text-xs leading-relaxed text-slate-600">
                                                <li>Buangan: yang buang −{5 * Number(polaBuanganTerpilih?.nilai?.kali_pembuang ?? 0)}, pemain lain −{5 * Number(polaBuanganTerpilih?.nilai?.kali_lainnya ?? 0)}.</li>
                                                <li>Zimo: tiap lawan −{5 * Number(polaZimoTerpilih?.nilai?.kali_tarik_sendiri ?? 0)}.</li>
                                            </ul>
                                        </div>
                                        </>
                                        )}
                                    </>
                                )}
                            </div>
                        )}

                        {langkahAktif === 4 && (
                            <div className="mt-4 space-y-5">
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div className="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                                        <p className="text-[11px] font-bold uppercase tracking-wide text-slate-500">Nama aturan</p>
                                        <p className="mt-1 text-sm font-bold text-slate-800">{data.nama_aturan || '-'}</p>
                                        <p className="mt-2 text-[11px] font-bold uppercase tracking-wide text-slate-500">Sistem</p>
                                        <p className="mt-1 text-sm font-semibold text-slate-700">
                                            {SISTEM.find((sistem) => sistem.value === data.sistem_penilaian)?.label ?? data.sistem_penilaian}
                                        </p>
                                        {data.keterangan.trim() !== '' && (
                                            <>
                                                <p className="mt-2 text-[11px] font-bold uppercase tracking-wide text-slate-500">Keterangan</p>
                                                <p className="mt-1 whitespace-pre-line text-xs leading-relaxed text-slate-600">
                                                    {data.keterangan}
                                                </p>
                                            </>
                                        )}
                                    </div>
                                    <div className="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                                        <p className="text-[11px] font-bold uppercase tracking-wide text-slate-500">Cara hitung</p>
                                        <p className="mt-1 text-sm font-bold text-slate-800">
                                            {pbOrama
                                                ? `${minimalPoint} – ${maksimalPoint === null ? 'tanpa maksimal' : maksimalPoint} point`
                                                : chicken
                                                    ? 'Tanpa faan'
                                                    : `${minimal} – ${batas} faan`}
                                        </p>
                                        <p className="mt-1 text-xs text-slate-600">
                                            {pbOrama
                                                ? 'Point dijumlahkan dari kondisi tangan, tanpa faan'
                                                : chicken
                                                    ? 'Susunan kartu menentukan kemenangan, faan tidak dihitung'
                                                    : data.hitung_kelipatan
                                                        ? `Sistem point ${data.poin_dasar} × ${data.pangkat}^(faan−${data.faan_dasar})`
                                                        : 'Poin = faan'}
                                        </p>
                                    </div>
                                </div>

                                <div className="rounded-xl border border-emerald-100 bg-emerald-50/50 p-4">
                                    <div className="flex items-center justify-between gap-3">
                                        <p className="text-xs font-black uppercase tracking-wide text-emerald-800">
                                            {pbOrama ? 'Kondisi & point yang dipakai' : 'Faan yang dipakai'} ({jumlahFaanDipilih})
                                        </p>
                                        {jumlahFaanDipilih === 0 && (
                                            <button
                                                type="button"
                                                onClick={() => setLangkahAktif(2)}
                                                className="text-xs font-bold text-emerald-700 underline hover:text-emerald-900"
                                            >
                                                {pbOrama ? 'Pilih kondisi' : 'Pilih faan'}
                                            </button>
                                        )}
                                    </div>
                                    {daftarFaanTerpilih.length === 0 ? (
                                        <p className="mt-2 text-xs text-slate-600">
                                            {pbOrama
                                                ? 'Belum ada kondisi dipilih. Aturan tetap bisa disimpan, tetapi belum bisa menghitung point.'
                                                : 'Belum ada faan dipilih. Aturan tetap bisa disimpan, tetapi belum bisa menghitung faan.'}
                                        </p>
                                    ) : (
                                        <div className="mt-3 grid gap-2 sm:grid-cols-2">
                                            {daftarFaanTerpilih.map((item) => (
                                                <div key={item.id} className="flex items-center justify-between gap-3 rounded-lg bg-white px-3 py-2 ring-1 ring-emerald-100">
                                                    <span className="min-w-0 truncate text-xs font-semibold text-slate-700">{item.nama}</span>
                                                    <span className="shrink-0 text-xs font-black text-emerald-700">{item.faan} {satuanNilai}</span>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>

                                <div className="rounded-xl border border-emerald-100 bg-white p-4">
                                    <div className="flex items-center justify-between gap-3">
                                        <p className="text-xs font-black uppercase tracking-wide text-emerald-800">Aturan pembayaran</p>
                                        <button
                                            type="button"
                                            onClick={() => setLangkahAktif(3)}
                                            className="text-xs font-bold text-emerald-700 underline hover:text-emerald-900"
                                        >
                                            Ubah
                                        </button>
                                    </div>
                                    {data.buat_pembayaran ? (
                                        <div className="mt-2 space-y-1 text-xs leading-relaxed text-slate-600">
                                            <p className="text-sm font-semibold text-slate-800">
                                                {data.nama_pembayaran || `${data.nama_aturan || 'Aturan baru'} - Pembayaran`}
                                            </p>
                                            <p>Buangan: {polaBuanganTerpilih?.label ?? data.pola_buangan}</p>
                                            <p>Zimo: {polaZimoTerpilih?.label ?? data.pola_zimo}</p>
                                            {chicken ? (
                                                <div className="mt-1 space-y-1">
                                                    <p>{data.mode_pembayaran === 'additive' ? `Zimo total: ${data.tetap_tarik_sendiri}` : `Zimo per lawan: ${data.tetap_tarik_sendiri}`}</p>
                                                    <p>{data.mode_pembayaran === 'additive'
                                                ? `HU total: ${data.tetap_pembuang} · Tanpa pengurangan pemain lain`
                                                : `HU pembuang: ${data.tetap_pembuang} · HU pemain lain: ${data.tetap_lainnya}`}</p>
                                                    <p className="text-emerald-700">Pembayaran nilai tetap; faan tidak dihitung.</p>
                                                </div>
                                            ) : (
                                                <p className="text-emerald-700">Poin dihitung langsung dari point hasil scan (tanpa nilai dasar).</p>
                                            )}
                                        </div>
                                    ) : (
                                        <p className="mt-2 text-xs leading-relaxed text-slate-600">
                                            Tidak dibuat. Aturan pembayaran bisa ditambahkan nanti dari menu Aturan Pembayaran.
                                        </p>
                                    )}
                                </div>

                                <div className="rounded-xl border border-slate-200 bg-white p-4">
                                    <p className="text-xs font-black uppercase tracking-wide text-slate-600">Contoh poin</p>
                                    {pbOrama ? (
                                        <p className="mt-2 text-xs leading-relaxed text-slate-600">
                                            Total point bergantung pada nilai tiap kondisi tangan yang dipilih.
                                            Hasil akhir minimal {minimalPoint} point{maksimalPoint === null ? ' tanpa batas maksimal' : ` dan maksimal ${maksimalPoint} point`}.
                                        </p>
                                    ) : chicken ? (
                                        <p className="mt-2 text-xs leading-relaxed text-slate-600">
                                            Faan tidak dipakai. Setiap tangan yang susunannya benar dianggap menang,
                                            lalu dibayar memakai nilai tetap zimo/HU di atas.
                                        </p>
                                    ) : (
                                        <div className="mt-3 grid grid-cols-3 gap-2 text-center">
                                            {[minimal, 5, batas].map((faan, indeks) => (
                                                <div key={`${faan}-${indeks}`} className="rounded-lg bg-slate-50 px-2 py-3">
                                                    <span className="block text-[11px] text-slate-500">{faan} faan</span>
                                                    <span className="block text-sm font-black text-slate-800">{contohPoin(faan)}</span>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            </div>
                        )}
                    </div>

                    <div className="mt-5 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <Link
                            href="/admin/aturan-mahjongs"
                            className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                        >
                            Batal
                        </Link>

                        <div className="flex flex-col gap-3 sm:flex-row">
                            {langkahAktif > 0 && (
                                <button
                                    type="button"
                                    onClick={() => setLangkahAktif(langkahAktif - 1)}
                                    className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                                >
                                    Kembali
                                </button>
                            )}

                            {langkahAktif < LANGKAH.length - 1 ? (
                                <button
                                    type="button"
                                    disabled={!bisaLanjut}
                                    onClick={() => setLangkahAktif(langkahAktif + 1)}
                                    className="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    Lanjut
                                </button>
                            ) : (
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    {processing ? 'Menyimpan...' : 'Simpan aturan'}
                                </button>
                            )}
                        </div>
                    </div>
                </div>
            </form>
        </>
    );
}

Wizard.layout = (page) => (
    <AdminLayout title="Buat Aturan Mahjong" subtitle="Buat aturan sendiri langkah demi langkah">
        {page}
    </AdminLayout>
);
