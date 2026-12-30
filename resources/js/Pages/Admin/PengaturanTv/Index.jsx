import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import AdminLayout from '../../../Layouts/AdminLayout';

const OPSI_PERIODE = [
    { value: 'today', label: 'Hari ini' },
    { value: 'week', label: 'Minggu ini' },
    { value: 'month', label: 'Bulan ini' },
    { value: 'all', label: 'Semua' },
];

const OPSI_ROTASI = [8, 12, 20, 30];

const OPSI_ZOOM = [100, 115, 130, 150];

const OPSI_JUMLAH = [5, 10, 15, 20];

const TIPS_TV = [
    {
        kode: '?zoom=130',
        teks: 'Tambahin di link TV itu, atau tekan + dan - di remotenya.',
    },
    {
        kode: '?rotate=0',
        teks: 'Biar TV itu diam di papan peringkat, gak ikut berganti.',
    },
    {
        kode: '?period=week',
        teks: 'Biar TV itu cuma nampilin periode minggu ini.',
    },
    {
        kode: '?aturan=HK',
        teks: 'Biar TV itu cuma nampilin peringkat satu aturan mahjong tertentu (harus aturan aktif).',
    },
];

function CheckIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
        </svg>
    );
}

function LinkIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m10.9-10.9a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757" />
        </svg>
    );
}

function ArrowUpIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 10.5l7.5-7.5 7.5 7.5M12 3v18" />
        </svg>
    );
}

function ArrowDownIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 13.5L12 21l-7.5-7.5M12 21V3" />
        </svg>
    );
}

function TrashIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.277H7.904a2.25 2.25 0 0 1-2.244-2.277L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
        </svg>
    );
}

function Sakelar({ aktif, onChange, label }) {
    return (
        <button
            type="button"
            role="switch"
            aria-checked={aktif}
            aria-label={label}
            onClick={() => onChange(!aktif)}
            className={`relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition focus:outline-none focus:ring-2 focus:ring-emerald-500/30 ${
                aktif ? 'bg-emerald-600' : 'bg-slate-300'
            }`}
        >
            <span
                className={`inline-block h-5 w-5 transform rounded-full bg-white shadow-sm transition ${
                    aktif ? 'translate-x-[22px]' : 'translate-x-0.5'
                }`}
            />
        </button>
    );
}

function BarisSakelar({ judul, deskripsi, aktif, onChange }) {
    return (
        <div className="flex items-center justify-between gap-4 rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3">
            <div className="min-w-0">
                <p className="text-sm font-semibold text-slate-800">{judul}</p>
                {deskripsi && <p className="mt-0.5 text-xs leading-relaxed text-slate-500">{deskripsi}</p>}
            </div>
            <Sakelar aktif={aktif} onChange={onChange} label={judul} />
        </div>
    );
}

function Kartu({ judul, deskripsi, children, footer }) {
    return (
        <section className="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
            <div>
                <h2 className="text-base font-bold text-slate-900">{judul}</h2>
                {deskripsi && <p className="mt-0.5 text-xs leading-relaxed text-slate-500">{deskripsi}</p>}
            </div>

            <div className="mt-4">{children}</div>

            {footer && (
                <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">{footer}</div>
            )}
        </section>
    );
}

function Label({ htmlFor, children }) {
    return (
        <label htmlFor={htmlFor} className="mb-1.5 block text-sm font-medium text-slate-700">
            {children}
        </label>
    );
}

function Select({ id, value, onChange, children, error }) {
    return (
        <select
            id={id}
            value={value}
            onChange={onChange}
            className={`w-full rounded-xl border px-3.5 py-2.5 text-sm font-medium text-slate-800 shadow-sm transition focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                error ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white focus:border-emerald-500'
            }`}
        >
            {children}
        </select>
    );
}

export default function Index({ pengaturan, slides = [], aturanAktif = [], tvUrl }) {
    const { flash, errors } = usePage().props;
    const [successMessage, setSuccessMessage] = useState(flash?.success ?? null);
    const [errorMessage, setErrorMessage] = useState(flash?.error ?? null);
    const [tersalin, setTersalin] = useState(false);
    const [daftarSlide, setDaftarSlide] = useState(slides);
    const [pratinjau, setPratinjau] = useState(null);
    const inputTautan = useRef(null);
    const objekPratinjau = useRef(null);

    const form = useForm({
        papan_peringkat: pengaturan?.papan_peringkat ?? true,
        papan_meja: pengaturan?.papan_meja ?? true,
        slide_aktif: pengaturan?.slide_aktif ?? false,
        periode: pengaturan?.periode ?? 'today',
        aturan_tampil: pengaturan?.aturan_tampil ?? [],
        rotasi_otomatis: pengaturan?.rotasi_otomatis ?? false,
        detik_rotasi: pengaturan?.detik_rotasi ?? 12,
        zoom: pengaturan?.zoom ?? 100,
        jumlah_pemain: pengaturan?.jumlah_pemain ?? 10,
        rayain_hand_besar: pengaturan?.rayain_hand_besar ?? false,
    });

    const formSlide = useForm({
        judul: '',
        gambar: null,
    });

    useEffect(() => {
        if (flash?.success) {
            setSuccessMessage(flash.success);
            setErrorMessage(null);
        }

        if (flash?.error) {
            setErrorMessage(flash.error);
            setSuccessMessage(null);
        }
    }, [flash]);

    useEffect(() => {
        setDaftarSlide(slides);
    }, [slides]);

    useEffect(() => {
        return () => {
            if (objekPratinjau.current) {
                URL.revokeObjectURL(objekPratinjau.current);
            }
        };
    }, []);

    const simpan = () => {
        form.put('/admin/tv', { preserveScroll: true });
    };

    const tambahSlide = (event) => {
        event.preventDefault();

        formSlide.post('/admin/tv/slides', {
            preserveScroll: true,
            onSuccess: () => {
                formSlide.reset();
                setPratinjau(null);
            },
        });
    };

    const pilihGambar = (event) => {
        const file = event.target.files?.[0] ?? null;

        if (objekPratinjau.current) {
            URL.revokeObjectURL(objekPratinjau.current);
            objekPratinjau.current = null;
        }

        formSlide.setData('gambar', file);

        if (file) {
            objekPratinjau.current = URL.createObjectURL(file);
            setPratinjau(objekPratinjau.current);
        } else {
            setPratinjau(null);
        }
    };

    const geserSlide = (indeks, arah) => {
        const tujuan = indeks + arah;

        if (tujuan < 0 || tujuan >= daftarSlide.length) {
            return;
        }

        const urut = [...daftarSlide];
        [urut[indeks], urut[tujuan]] = [urut[tujuan], urut[indeks]];
        setDaftarSlide(urut);

        router.put(
            '/admin/tv/slides/urutan',
            { ids: urut.map((slide) => slide.id) },
            { preserveScroll: true },
        );
    };

    const hapusSlide = (slide) => {
        if (! window.confirm('Hapus slide ini dari layar TV?')) {
            return;
        }

        router.delete(`/admin/tv/slides/${slide.id}`, { preserveScroll: true });
    };

    const salinTautan = async () => {
        try {
            await navigator.clipboard.writeText(tvUrl);
        } catch {
            inputTautan.current?.select();
            document.execCommand('copy');
        }

        setTersalin(true);
        window.setTimeout(() => setTersalin(false), 2000);
    };

    const jumlahSlide = daftarSlide.length;
    const aturanDipilih = form.data.aturan_tampil ?? [];

    const toggleAturan = (nama) => {
        const sekarang = form.data.aturan_tampil ?? [];

        form.setData(
            'aturan_tampil',
            sekarang.includes(nama) ? sekarang.filter((item) => item !== nama) : [...sekarang, nama],
        );
    };

    return (
        <>
            <Head title="Layar TV" />

            <div className="mx-auto max-w-5xl space-y-6">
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
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                )}

                {errorMessage && (
                    <div className="flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-rose-600 text-white">
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                            </svg>
                        </span>
                        <p className="font-medium">{errorMessage}</p>
                        <button
                            type="button"
                            onClick={() => setErrorMessage(null)}
                            className="ml-auto inline-flex h-7 w-7 items-center justify-center rounded-lg text-rose-600 transition hover:bg-rose-100"
                            aria-label="Tutup notifikasi"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                )}

                <Kartu
                    judul="Tampilan langsung"
                    deskripsi={`Peringkat tampil ${form.data.detik_rotasi} dtk, lalu 1 slide, lalu peringkat lagi, lalu slide berikutnya. Berlaku juga di TV lama (tampilan ringan).`}
                    footer={
                        <>
                            <p className="text-xs text-slate-500">Isi layar TV ikut pilihan di bawah ini.</p>
                            <button
                                type="button"
                                onClick={simpan}
                                disabled={form.processing}
                                className="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {form.processing ? 'Menyimpan...' : 'Simpan Tampilan'}
                            </button>
                        </>
                    }
                >
                    <div className="space-y-3">
                        <BarisSakelar
                            judul="Papan peringkat"
                            deskripsi="Tabel peringkat pemain sesuai periode yang dipilih. Tiap aturan mahjong yang dipilih dapat papannya sendiri dan berganti otomatis."
                            aktif={form.data.papan_peringkat}
                            onChange={(value) => form.setData('papan_peringkat', value)}
                        />
                        <BarisSakelar
                            judul="Papan meja"
                            deskripsi="Meja yang sedang main beserta hand terakhir yang tercatat."
                            aktif={form.data.papan_meja}
                            onChange={(value) => form.setData('papan_meja', value)}
                        />
                        <BarisSakelar
                            judul="Slide promo"
                            deskripsi={
                                jumlahSlide > 0
                                    ? `${jumlahSlide} slide siap tayang bergantian dengan papan peringkat.`
                                    : 'Belum ada slide. TV tetap menampilkan peringkat saja.'
                            }
                            aktif={form.data.slide_aktif}
                            onChange={(value) => form.setData('slide_aktif', value)}
                        />
                    </div>
                </Kartu>

                <Kartu
                    judul="Buka di TV"
                    deskripsi="Salin tautan ini ke browser di TV venue, lalu buat layarnya fullscreen (F11)."
                >
                    <div className="flex flex-wrap items-center gap-3">
                        <input
                            ref={inputTautan}
                            readOnly
                            value={tvUrl}
                            onFocus={(event) => event.target.select()}
                            className="min-w-0 flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 font-mono text-sm text-slate-700"
                        />
                        <button
                            type="button"
                            onClick={salinTautan}
                            className="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100"
                        >
                            {tersalin ? <CheckIcon /> : <LinkIcon />}
                            {tersalin ? 'Tersalin!' : 'Salin tautan'}
                        </button>
                        <a
                            href={tvUrl}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700"
                        >
                            Buka layar TV
                        </a>
                    </div>
                </Kartu>

                <div className="grid gap-6 md:grid-cols-2">
                    <Kartu
                        judul="Ganti papan otomatis"
                        deskripsi="Tiap papan tampil segini lama, lalu geser ke berikutnya. Jalan kalau ada 2 papan atau lebih."
                        footer={
                            <p className="text-xs text-slate-500">Matikan biar TV diam di papan peringkat saja.</p>
                        }
                    >
                        <BarisSakelar
                            judul="Rotasi otomatis"
                            aktif={form.data.rotasi_otomatis}
                            onChange={(value) => form.setData('rotasi_otomatis', value)}
                        />
                        <div className={`mt-3 ${form.data.rotasi_otomatis ? '' : 'opacity-50'}`}>
                            <Label htmlFor="detik_rotasi">Tiap berapa lama</Label>
                            <Select
                                id="detik_rotasi"
                                value={form.data.detik_rotasi}
                                onChange={(event) => form.setData('detik_rotasi', Number(event.target.value))}
                                error={errors.detik_rotasi}
                            >
                                {OPSI_ROTASI.map((detik) => (
                                    <option key={detik} value={detik}>
                                        {detik} detik
                                    </option>
                                ))}
                            </Select>
                            {errors.detik_rotasi && <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.detik_rotasi}</p>}
                        </div>
                    </Kartu>

                    <Kartu
                        judul="Periode"
                        deskripsi="Peringkat di HP pemain gak berubah."
                        footer={
                            <p className="text-xs text-slate-500">Yang berubah cuma isi layar TV.</p>
                        }
                    >
                        <Label htmlFor="periode">Periode peringkat</Label>
                        <Select
                            id="periode"
                            value={form.data.periode}
                            onChange={(event) => form.setData('periode', event.target.value)}
                            error={errors.periode}
                        >
                            {OPSI_PERIODE.map((periode) => (
                                <option key={periode.value} value={periode.value}>
                                    {periode.label}
                                </option>
                            ))}
                        </Select>
                        {errors.periode && <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.periode}</p>}
                        <button
                            type="button"
                            onClick={simpan}
                            disabled={form.processing}
                            className="mt-4 inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {form.processing ? 'Menyimpan...' : 'Simpan Periode'}
                        </button>
                    </Kartu>
                </div>

                <Kartu
                    judul="Aturan mahjong yang tampil di TV"
                    deskripsi="Pilih aturan aktif mana saja yang peringkatnya mau muncul di TV. Kalau tidak ada yang dipilih, semua aturan aktif ditampilkan bergantian."
                    footer={
                        <>
                            <p className="text-xs text-slate-500">
                                {aturanDipilih.length === 0
                                    ? 'Belum ada yang dipilih: semua aturan aktif akan bergantian.'
                                    : `${aturanDipilih.length} dari ${aturanAktif.length} aturan aktif dipilih.`}
                            </p>
                            <button
                                type="button"
                                onClick={simpan}
                                disabled={form.processing}
                                className="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {form.processing ? 'Menyimpan...' : 'Simpan Aturan TV'}
                            </button>
                        </>
                    }
                >
                    {aturanAktif.length === 0 ? (
                        <p className="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-4 py-5 text-center text-xs leading-relaxed text-slate-500">
                            Belum ada aturan mahjong yang aktif. Nyalakan dulu di menu Aturan Mahjong.
                        </p>
                    ) : (
                        <>
                            <div className="flex flex-wrap gap-2">
                                {aturanAktif.map((nama) => {
                                    const aktif = aturanDipilih.includes(nama);

                                    return (
                                        <button
                                            key={nama}
                                            type="button"
                                            aria-pressed={aktif}
                                            onClick={() => toggleAturan(nama)}
                                            className={`inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-sm font-semibold transition ${
                                                aktif
                                                    ? 'border-emerald-500 bg-emerald-50 text-emerald-700'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-200'
                                            }`}
                                        >
                                            <span
                                                className={`flex h-4 w-4 shrink-0 items-center justify-center rounded border ${
                                                    aktif ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white'
                                                }`}
                                            >
                                                {aktif && (
                                                    <svg xmlns="http://www.w3.org/2000/svg" className="h-3 w-3" fill="none" viewBox="0 0 24 24" strokeWidth={3} stroke="currentColor">
                                                        <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                    </svg>
                                                )}
                                            </span>
                                            {nama}
                                        </button>
                                    );
                                })}
                            </div>

                            <div className="mt-3 flex flex-wrap items-center gap-4">
                                <button
                                    type="button"
                                    onClick={() => form.setData('aturan_tampil', [...aturanAktif])}
                                    className="text-xs font-semibold text-emerald-700 hover:underline"
                                >
                                    Pilih semua
                                </button>
                                <button
                                    type="button"
                                    onClick={() => form.setData('aturan_tampil', [])}
                                    className="text-xs font-semibold text-slate-500 hover:underline"
                                >
                                    Kosongkan (tampilkan semua aturan aktif)
                                </button>
                            </div>

                            {errors.aturan_tampil && (
                                <p className="mt-2 text-xs font-medium text-rose-600">{errors.aturan_tampil}</p>
                            )}
                        </>
                    )}
                </Kartu>

                <Kartu
                    judul="Tampilan"
                    deskripsi="Besarin kalau TV-nya kecil atau dilihat dari jauh. Berlaku di semua layar TV."
                    footer={
                        <>
                            <p className="text-xs text-slate-500">Pilih ukuran tulisan, jumlah pemain, dan perayaan hand besar.</p>
                            <button
                                type="button"
                                onClick={simpan}
                                disabled={form.processing}
                                className="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {form.processing ? 'Menyimpan...' : 'Simpan Tampilan TV'}
                            </button>
                        </>
                    }
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <Label htmlFor="zoom">Ukuran tulisan</Label>
                            <Select id="zoom" value={form.data.zoom} onChange={(event) => form.setData('zoom', Number(event.target.value))} error={errors.zoom}>
                                {OPSI_ZOOM.map((ukuran) => (
                                    <option key={ukuran} value={ukuran}>
                                        {ukuran}%
                                    </option>
                                ))}
                            </Select>
                            {errors.zoom && <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.zoom}</p>}
                        </div>
                        <div>
                            <Label htmlFor="jumlah_pemain">Jumlah pemain</Label>
                            <Select
                                id="jumlah_pemain"
                                value={form.data.jumlah_pemain}
                                onChange={(event) => form.setData('jumlah_pemain', Number(event.target.value))}
                                error={errors.jumlah_pemain}
                            >
                                {OPSI_JUMLAH.map((jumlah) => (
                                    <option key={jumlah} value={jumlah}>
                                        {jumlah} pemain
                                    </option>
                                ))}
                            </Select>
                            {errors.jumlah_pemain && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.jumlah_pemain}</p>
                            )}
                            <p className="mt-1.5 text-xs leading-relaxed text-slate-500">
                                Kalau gak muat satu layar, TV ganti halaman sendiri.
                            </p>
                        </div>
                    </div>

                    <div className="mt-4">
                        <BarisSakelar
                            judul="Rayain hand besar"
                            deskripsi="Muncul satu layar penuh beberapa detik."
                            aktif={form.data.rayain_hand_besar}
                            onChange={(value) => form.setData('rayain_hand_besar', value)}
                        />
                    </div>
                </Kartu>

                <Kartu
                    judul="Slide promo"
                    deskripsi="Geser naik/turun untuk ubah urutan. Yang tayang ikut urutan ini."
                    footer={
                        <>
                            <p className="text-xs text-slate-500">JPG, PNG atau WebP · maks 5 MB · maksimal 20 slide.</p>
                            <span className="text-xs font-semibold text-slate-600">{jumlahSlide}/20 slide</span>
                        </>
                    }
                >
                    <form onSubmit={tambahSlide} className="rounded-xl border border-slate-100 bg-slate-50/70 p-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <Label htmlFor="judul_slide">Judul slide (opsional)</Label>
                                <input
                                    id="judul_slide"
                                    type="text"
                                    maxLength={120}
                                    value={formSlide.data.judul}
                                    onChange={(event) => formSlide.setData('judul', event.target.value)}
                                    placeholder="Contoh: Promo member bulan ini"
                                    className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                />
                                {errors.judul && <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.judul}</p>}
                            </div>
                            <div>
                                <Label htmlFor="gambar_slide">Gambar</Label>
                                <input
                                    id="gambar_slide"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    onChange={pilihGambar}
                                    className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-600 shadow-sm file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-emerald-700"
                                />
                                {errors.gambar && <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.gambar}</p>}
                            </div>
                        </div>

                        <div className="mt-3 flex flex-wrap items-center gap-4">
                            {pratinjau && (
                                <img src={pratinjau} alt="Pratinjau slide" className="h-20 w-32 rounded-lg object-cover ring-1 ring-slate-200" />
                            )}
                            <button
                                type="submit"
                                disabled={formSlide.processing || ! formSlide.data.gambar || jumlahSlide >= 20}
                                className="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {formSlide.processing ? 'Mengunggah...' : 'Tambah slide'}
                            </button>
                            {jumlahSlide >= 20 && (
                                <p className="text-xs font-medium text-amber-600">Maksimal 20 slide. Hapus yang sudah tidak dipakai dulu.</p>
                            )}
                        </div>
                    </form>

                    <div className="mt-4">
                        {jumlahSlide === 0 ? (
                            <p className="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-4 py-6 text-center text-xs leading-relaxed text-slate-500">
                                Belum ada slide. TV tetap menampilkan peringkat saja.
                            </p>
                        ) : (
                            <ul className="space-y-2">
                                {daftarSlide.map((slide, indeks) => (
                                    <li
                                        key={slide.id}
                                        className="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5"
                                    >
                                        <span className="inline-flex h-6 min-w-6 items-center justify-center rounded-lg bg-emerald-50 px-1.5 text-[11px] font-bold text-emerald-700">
                                            #{indeks + 1}
                                        </span>
                                        <img
                                            src={slide.gambar_url}
                                            alt={slide.judul ?? `Slide ${indeks + 1}`}
                                            className="h-12 w-20 shrink-0 rounded-lg object-cover ring-1 ring-slate-200"
                                        />
                                        <p className="min-w-0 flex-1 truncate text-sm font-medium text-slate-700">
                                            {slide.judul || 'Tanpa judul'}
                                        </p>
                                        <div className="flex shrink-0 items-center gap-1.5">
                                            <button
                                                type="button"
                                                onClick={() => geserSlide(indeks, -1)}
                                                disabled={indeks === 0}
                                                className="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                                                aria-label="Naikkan urutan"
                                            >
                                                <ArrowUpIcon />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => geserSlide(indeks, 1)}
                                                disabled={indeks === jumlahSlide - 1}
                                                className="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                                                aria-label="Turunkan urutan"
                                            >
                                                <ArrowDownIcon />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => hapusSlide(slide)}
                                                className="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-rose-100 text-rose-600 transition hover:bg-rose-50"
                                                aria-label="Hapus slide"
                                            >
                                                <TrashIcon />
                                            </button>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </Kartu>

                <Kartu judul="Satu TV mau beda sendiri" deskripsi="Tambahin parameter ini di tautan TV yang dibuka di TV itu aja.">
                    <ul className="space-y-3">
                        {TIPS_TV.map((tips) => (
                            <li key={tips.kode} className="flex flex-wrap items-center gap-3 rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3">
                                <code className="rounded-lg bg-white px-2 py-1 font-mono text-xs font-semibold text-emerald-700 ring-1 ring-slate-200">
                                    {tips.kode}
                                </code>
                                <p className="min-w-0 flex-1 text-xs leading-relaxed text-slate-600">{tips.teks}</p>
                            </li>
                        ))}
                    </ul>
                </Kartu>
            </div>
        </>
    );
}

Index.layout = (page) => <AdminLayout title="Layar TV" subtitle="Atur isi dan tampilan layar TV venue kamu.">{page}</AdminLayout>;
