import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AdminLayout from '../../../Layouts/AdminLayout';

const PROVIDERS = [
    {
        key: 'gemini',
        label: 'Google Gemini',
        env: 'GEMINI_API_KEY',
        fieldTambah: 'tambah_gemini_api_keys',
        fieldHapus: 'hapus_gemini_api_keys',
        placeholder: 'AIza...',
        hint: 'Dapatkan API key di Google AI Studio (aistudio.google.com/app/apikey).',
    },
    {
        key: 'openai',
        label: 'OpenAI',
        env: 'OPENAI_API_KEY',
        fieldTambah: 'tambah_openai_api_keys',
        fieldHapus: 'hapus_openai_api_keys',
        placeholder: 'sk-...',
        hint: 'Dapatkan API key di platform.openai.com/api-keys.',
    },
];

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

function SparkIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-6 w-6" fill="none" viewBox="0 0 24 24" strokeWidth={1.7} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
            <path strokeLinecap="round" strokeLinejoin="round" d="M18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z" />
        </svg>
    );
}

function KartuApiKey({ provider, ringkasan, form, menguji, onUji }) {
    const { key, label, env, fieldTambah, fieldHapus, placeholder, hint } = provider;
    const teksBaru = form.data[fieldTambah] ?? '';
    const daftarHapus = Array.isArray(form.data[fieldHapus]) ? form.data[fieldHapus] : [];
    const daftarTersimpan = ringkasan?.daftar ?? [];
    const error = form.errors[fieldTambah] ?? form.errors[fieldHapus];
    const sedangMenguji = menguji === key;
    const jumlahAktif = ringkasan?.jumlah_aktif ?? 0;

    const toggleHapus = (indeks) => {
        form.setData(
            fieldHapus,
            daftarHapus.includes(indeks)
                ? daftarHapus.filter((item) => item !== indeks)
                : [...daftarHapus, indeks],
        );
    };

    const labelStatus = () => {
        if (!ringkasan?.aktif) {
            return 'Belum diatur';
        }

        if (ringkasan.sumber === 'database') {
            return `${ringkasan.jumlah_tersimpan} key dari Database`;
        }

        return 'Aktif dari .env (1 key)';
    };

    return (
        <div className="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 className="text-base font-bold text-slate-900">{label}</h2>
                    <p className="mt-0.5 text-xs leading-relaxed text-slate-500">{hint}</p>
                </div>
                <span
                    className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ${
                        ringkasan?.aktif
                            ? 'bg-emerald-50 text-emerald-700 ring-emerald-100'
                            : 'bg-amber-50 text-amber-700 ring-amber-100'
                    }`}
                >
                    <span className={`h-1.5 w-1.5 rounded-full ${ringkasan?.aktif ? 'bg-emerald-500' : 'bg-amber-500'}`} />
                    {labelStatus()}
                </span>
            </div>

            <div className="mt-4 rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3 text-xs leading-relaxed text-slate-600">
                {ringkasan?.jumlah_tersimpan > 0 ? (
                    <p>
                        Ada <span className="font-semibold text-slate-800">{ringkasan.jumlah_tersimpan} API key</span> tersimpan di
                        database. Key dicoba berurutan dari atas; key yang kuota habis atau gagal akan dilewati.
                    </p>
                ) : ringkasan?.env_terisi ? (
                    <p>
                        Belum ada key di database. Saat ini sistem memakai{' '}
                        <code className="rounded bg-white px-1.5 py-0.5 font-mono text-slate-800 ring-1 ring-slate-200">{ringkasan.env_masked}</code> dari{' '}
                        <code className="rounded bg-white px-1.5 py-0.5 font-mono text-slate-800 ring-1 ring-slate-200">{env}</code>.
                    </p>
                ) : (
                    <p>
                        Belum ada API key. Tambahkan di bawah atau isi{' '}
                        <code className="rounded bg-white px-1.5 py-0.5 font-mono text-slate-800 ring-1 ring-slate-200">{env}</code> di file{' '}
                        <code className="rounded bg-white px-1.5 py-0.5 font-mono text-slate-800 ring-1 ring-slate-200">.env</code>.
                    </p>
                )}
            </div>

            {daftarTersimpan.length > 0 && (
                <div className="mt-4">
                    <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Key tersimpan (urut prioritas)</p>
                    <div className="mt-2 space-y-2">
                        {daftarTersimpan.map((item, indeks) => {
                            const ditandai = daftarHapus.includes(indeks);

                            return (
                                <div
                                    key={indeks}
                                    className={`flex items-center gap-3 rounded-xl border px-3.5 py-2.5 transition ${
                                        ditandai ? 'border-rose-200 bg-rose-50/60' : 'border-slate-200 bg-white'
                                    }`}
                                >
                                    <span
                                        className={`inline-flex h-6 min-w-6 items-center justify-center rounded-lg px-1.5 text-[11px] font-bold ${
                                            ditandai ? 'bg-rose-100 text-rose-600' : 'bg-emerald-50 text-emerald-700'
                                        }`}
                                    >
                                        #{indeks + 1}
                                    </span>
                                    <code
                                        className={`min-w-0 flex-1 truncate font-mono text-xs ${
                                            ditandai ? 'text-rose-500 line-through' : 'text-slate-700'
                                        }`}
                                    >
                                        {item.masked}
                                    </code>
                                    <button
                                        type="button"
                                        onClick={() => toggleHapus(indeks)}
                                        className={`shrink-0 rounded-lg border px-2.5 py-1 text-xs font-semibold transition ${
                                            ditandai
                                                ? 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                                : 'border-rose-100 bg-white text-rose-600 hover:bg-rose-50'
                                        }`}
                                    >
                                        {ditandai ? 'Batal hapus' : 'Hapus'}
                                    </button>
                                </div>
                            );
                        })}
                    </div>
                    {daftarHapus.length > 0 && (
                        <p className="mt-1.5 text-xs font-medium text-rose-600">
                            {daftarHapus.length} key ditandai akan dihapus saat Anda menekan Simpan Pengaturan.
                        </p>
                    )}
                </div>
            )}

            <div className="mt-4">
                <label htmlFor={fieldTambah} className="mb-1.5 block text-sm font-medium text-slate-700">
                    Tambah API key {label} baru
                </label>
                <textarea
                    id={fieldTambah}
                    rows={3}
                    value={teksBaru}
                    onChange={(event) => form.setData(fieldTambah, event.target.value)}
                    placeholder={`Satu API key per baris, contoh:\n${placeholder}`}
                    autoComplete="off"
                    spellCheck={false}
                    className={`w-full rounded-xl border px-3.5 py-2.5 font-mono text-sm text-slate-800 shadow-sm transition placeholder:font-sans placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                        error ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white focus:border-emerald-500'
                    }`}
                />
                {error && <p className="mt-1.5 text-xs font-medium text-rose-600">{error}</p>}
                <p className="mt-1.5 text-xs leading-relaxed text-slate-500">
                    Satu API key per baris. Key baru ditambahkan setelah key tersimpan dan dicoba berurutan. Key disimpan terenkripsi
                    di database dan ditampilkan tersamar; nilai database diutamakan daripada <code>{env}</code>.
                </p>
            </div>

            <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                <p className="text-xs text-slate-500">
                    Uji koneksi memeriksa {jumlahAktif > 0 ? `${jumlahAktif} key aktif` : 'key aktif'} berurutan
                    {ringkasan?.sumber === 'env' ? ' dari .env' : ''}. Simpan perubahan dulu bila baru menambah atau menghapus key.
                </p>
                <button
                    type="button"
                    onClick={() => onUji(key)}
                    disabled={menguji !== null || !ringkasan?.aktif}
                    className="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {sedangMenguji && (
                        <span className="h-4 w-4 animate-spin rounded-full border-2 border-emerald-600 border-t-transparent" />
                    )}
                    {sedangMenguji ? 'Menguji...' : `Uji koneksi ${label}`}
                </button>
            </div>
        </div>
    );
}

export default function Index({ pengaturan, gemini, openai, pilihanDetektor = [] }) {
    const { flash } = usePage().props;
    const [successMessage, setSuccessMessage] = useState(flash?.success ?? null);
    const [errorMessage, setErrorMessage] = useState(flash?.error ?? null);
    const [menguji, setMenguji] = useState(null);

    const form = useForm({
        tambah_gemini_api_keys: '',
        tambah_openai_api_keys: '',
        hapus_gemini_api_keys: [],
        hapus_openai_api_keys: [],
        detektor_aktif: pengaturan?.detektor_aktif ?? 'auto',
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

    const simpan = (event) => {
        event.preventDefault();

        form.put('/admin/pengaturan-ai', {
            preserveScroll: true,
            onSuccess: () => {
                form.setData((data) => ({
                    ...data,
                    tambah_gemini_api_keys: '',
                    tambah_openai_api_keys: '',
                    hapus_gemini_api_keys: [],
                    hapus_openai_api_keys: [],
                }));
            },
        });
    };

    const ujiKoneksi = (provider) => {
        setMenguji(provider);

        router.post(
            '/admin/pengaturan-ai/uji-koneksi',
            { provider },
            {
                preserveScroll: true,
                onFinish: () => setMenguji(null),
            },
        );
    };

    const ringkasanProvider = { gemini, openai };

    return (
        <>
            <Head title="Pengaturan AI" />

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
                            <CloseIcon />
                        </button>
                    </div>
                )}

                {errorMessage && (
                    <div className="flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-rose-600 text-xs font-bold text-white">!</span>
                        <p className="font-medium">{errorMessage}</p>
                        <button
                            type="button"
                            onClick={() => setErrorMessage(null)}
                            className="ml-auto inline-flex h-7 w-7 items-center justify-center rounded-lg text-rose-600 transition hover:bg-rose-100"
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
                            <SparkIcon />
                        </span>
                        <div>
                            <h1 className="text-2xl font-black tracking-tight">Pengaturan AI</h1>
                            <p className="mt-1.5 max-w-2xl text-sm leading-relaxed text-emerald-100/80">
                                Kelola banyak API key Gemini dan OpenAI untuk deteksi kartu mahjong, pilih detektor utama, dan uji
                                koneksi tanpa perlu mengedit file <code className="rounded bg-white/10 px-1.5 py-0.5 text-xs">.env</code>.
                                Setiap key dicoba berurutan; bila semua key penyedia utama habis kuota atau gagal, scan otomatis
                                dialihkan ke penyedia lain.
                            </p>
                        </div>
                    </div>
                </div>

                <form onSubmit={simpan} className="space-y-6">
                    <div className="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm sm:p-6">
                        <p className="text-sm font-bold text-slate-800">Detektor Aktif</p>
                        <p className="mt-0.5 text-xs text-slate-500">
                            Tentukan layanan AI utama saat pengguna memindai foto kartu mahjong. Bila semua API key layanan utama
                            kehabisan kuota atau gagal, sistem otomatis mencoba layanan lain yang API key-nya tersedia.
                        </p>

                        <div className="mt-3 grid gap-3 md:grid-cols-3">
                            {pilihanDetektor.map((pilihan) => {
                                const dipilih = form.data.detektor_aktif === pilihan.value;

                                return (
                                    <button
                                        key={pilihan.value}
                                        type="button"
                                        onClick={() => form.setData('detektor_aktif', pilihan.value)}
                                        className={`rounded-xl border p-4 text-left transition ${
                                            dipilih
                                                ? 'border-emerald-500 bg-emerald-50/70 ring-2 ring-emerald-500/20'
                                                : 'border-slate-200 bg-white hover:border-emerald-200'
                                        }`}
                                    >
                                        <span className={`inline-flex items-center gap-2 text-sm font-bold ${dipilih ? 'text-emerald-700' : 'text-slate-700'}`}>
                                            <span
                                                className={`flex h-4 w-4 items-center justify-center rounded-full border-2 ${
                                                    dipilih ? 'border-emerald-600' : 'border-slate-300'
                                                }`}
                                            >
                                                {dipilih && <span className="h-2 w-2 rounded-full bg-emerald-600" />}
                                            </span>
                                            {pilihan.label}
                                        </span>
                                        <p className="mt-1.5 text-xs leading-relaxed text-slate-500">{pilihan.deskripsi}</p>
                                    </button>
                                );
                            })}
                        </div>
                        {form.errors.detektor_aktif && (
                            <p className="mt-1.5 text-xs font-medium text-rose-600">{form.errors.detektor_aktif}</p>
                        )}
                    </div>

                    <div className="grid gap-5 lg:grid-cols-2">
                        {PROVIDERS.map((provider) => (
                            <KartuApiKey
                                key={provider.key}
                                provider={provider}
                                ringkasan={ringkasanProvider[provider.key]}
                                form={form}
                                menguji={menguji}
                                onUji={ujiKoneksi}
                            />
                        ))}
                    </div>

                    <div className="flex flex-col-reverse gap-3 rounded-2xl border border-slate-100 bg-white px-5 py-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                        <p className="text-xs leading-relaxed text-slate-500">
                            Menu ini hanya dapat diakses Super Admin. Perubahan langsung berlaku untuk scan berikutnya tanpa mengubah{' '}
                            <code className="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-slate-700">.env</code>.
                        </p>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="inline-flex shrink-0 items-center justify-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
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
    <AdminLayout title="Pengaturan AI" subtitle="API key Gemini dan OpenAI untuk deteksi kartu">
        {page}
    </AdminLayout>
);
