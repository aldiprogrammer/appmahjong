import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AuthLayout from '../../../Layouts/AuthLayout';

function EyeIcon({ open }) {
    if (open) {
        return (
            <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                <path strokeLinecap="round" strokeLinejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            </svg>
        );
    }

    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
        </svg>
    );
}

function ArrowIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
        </svg>
    );
}

function WhatsAppIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" />
        </svg>
    );
}

function CheckIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2.4} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m4.5 12.75 6 6 9-13.5" />
        </svg>
    );
}

const labelClass = 'mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500';

export default function Register({ verifikasi = null }) {
    const { errors: pageErrors } = usePage().props;
    const [showPassword, setShowPassword] = useState(false);
    const [disalin, setDisalin] = useState(false);
    const [mengecek, setMengecek] = useState(false);

    const formNomor = useForm({ nowa: verifikasi?.nowa ?? '' });
    const formAkun = useForm({
        nama_depan: '',
        nama_balakang: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const step = !verifikasi
        ? 'nomor'
        : verifikasi.status === 'terverifikasi' && !verifikasi.kedaluwarsa
            ? 'akun'
            : 'verifikasi';

    // Selama menunggu pesan WhatsApp masuk, cek status ke server secara berkala.
    useEffect(() => {
        if (step !== 'verifikasi' || verifikasi?.kedaluwarsa) {
            return undefined;
        }

        const cek = () => {
            fetch('/register/verifikasi/status', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            })
                .then((response) => (response.ok ? response.json() : null))
                .then((hasil) => {
                    if (hasil?.status === 'terverifikasi') {
                        router.reload();
                    }
                })
                .catch(() => {});
        };

        cek();
        const timer = window.setInterval(cek, 3000);

        return () => window.clearInterval(timer);
    }, [step, verifikasi?.kedaluwarsa]);

    const inputClass = (errorsBag, field) =>
        `w-full rounded-xl border px-3.5 py-3 text-base text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:bg-white focus:ring-4 focus:ring-emerald-600/10 lg:text-sm ${errorsBag[field] ? 'border-rose-300 bg-rose-50/50' : 'border-slate-200 bg-slate-50/70'
        }`;

    const lanjutNomor = (event) => {
        event.preventDefault();
        formNomor.post('/register/verifikasi', { preserveScroll: true });
    };

    const gantiNomor = () => {
        router.post('/register/verifikasi/batal');
    };

    const kirimKodeLagi = () => {
        router.post('/register/verifikasi', { nowa: verifikasi.nowa }, { preserveScroll: true });
    };

    const cekSekarang = () => {
        setMengecek(true);
        fetch('/register/verifikasi/status', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        })
            .then((response) => (response.ok ? response.json() : null))
            .then((hasil) => {
                if (hasil?.status === 'terverifikasi') {
                    router.reload();
                }
            })
            .finally(() => setMengecek(false));
    };

    const salinKode = () => {
        if (!navigator.clipboard) {
            return;
        }

        navigator.clipboard.writeText(verifikasi.kode).then(() => {
            setDisalin(true);
            window.setTimeout(() => setDisalin(false), 2000);
        });
    };

    const simpanAkun = (event) => {
        event.preventDefault();
        formAkun.post('/register');
    };

    const normalisasi = (nomor) => {
        const digit = String(nomor || '').replace(/\D/g, '');

        if (digit.startsWith('0')) {
            return `62${digit.slice(1)}`;
        }

        return digit.startsWith('8') ? `62${digit}` : digit;
    };

    const nomorTerverifikasi = verifikasi?.nowa_pengirim || verifikasi?.nowa || '';
    const nomorPengirimBerbeda =
        Boolean(verifikasi?.nowa_pengirim) &&
        normalisasi(verifikasi.nowa_pengirim) !== normalisasi(verifikasi.nowa);

    return (
        <>
            <Head title="Daftar" />

            <AuthLayout
                mode="register"
                title="Halaman Register"
                subtitle="Satu akun untuk booking meja, memilih jam main, dan dapatkan point."
                footer={
                    <div className="text-center text-sm text-slate-500">
                        Sudah punya akun?{' '}
                        <Link
                            href="/login"
                            className="font-semibold text-emerald-700 underline decoration-emerald-300 decoration-2 underline-offset-4 transition hover:text-emerald-900"
                        >
                            Masuk di sini
                        </Link>
                    </div>
                }
            >
                {step === 'nomor' && (
                    <form onSubmit={lanjutNomor} className="space-y-4">
                        <div>
                            <label htmlFor="nowa" className={labelClass}>
                                Nomor WhatsApp
                            </label>
                            <input
                                id="nowa"
                                type="tel"
                                value={formNomor.data.nowa}
                                onChange={(event) => formNomor.setData('nowa', event.target.value)}
                                placeholder="08xxxxxxxxxx"
                                autoComplete="tel"
                                autoFocus
                                required
                                className={inputClass(formNomor.errors, 'nowa')}
                            />
                            {formNomor.errors.nowa && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{formNomor.errors.nowa}</p>
                            )}
                            <p className="mt-1.5 text-[11px] leading-relaxed text-slate-500">
                                Masukkan nomor WhatsApp aktif. Setelah lanjut, kamu akan mengirim kode unik dari nomor ini ke WhatsApp admin untuk verifikasi.
                            </p>
                        </div>

                        <button
                            type="submit"
                            disabled={formNomor.processing}
                            className="group flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-700 to-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-[0_18px_35px_-18px_rgba(6,78,59,0.9)] ring-1 ring-emerald-700/20 transition hover:from-emerald-800 hover:to-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {formNomor.processing ? 'Memproses...' : 'Lanjut'}
                            {!formNomor.processing && <ArrowIcon />}
                        </button>
                    </form>
                )}

                {step === 'verifikasi' && (
                    <div className="space-y-4">
                        <div className="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-3">
                            <div>
                                <p className="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500">Nomor WhatsApp</p>
                                <p className="text-sm font-bold text-slate-800">{verifikasi.nowa}</p>
                            </div>
                            <button
                                type="button"
                                onClick={gantiNomor}
                                className="text-xs font-bold text-emerald-700 underline decoration-emerald-300 decoration-2 underline-offset-4 transition hover:text-emerald-900"
                            >
                                Ganti nomor
                            </button>
                        </div>

                        <div className="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4">
                            <p className="text-xs font-semibold text-emerald-900">
                                Kirim kode di bawah ini dari WhatsApp nomor <span className="font-bold">{verifikasi.nowa}</span> ke WhatsApp Admin.
                            </p>
                            <div className="mt-3 flex items-center justify-between gap-2 rounded-xl border border-dashed border-emerald-400 bg-white px-4 py-3">
                                <span className="font-mono text-2xl font-black tracking-[0.35em] text-emerald-800">
                                    {verifikasi.kode}
                                </span>
                                <button
                                    type="button"
                                    onClick={salinKode}
                                    className="shrink-0 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-100"
                                >
                                    {disalin ? 'Tersalin' : 'Salin'}
                                </button>
                            </div>
                            <p className="mt-2 text-[11px] leading-relaxed text-emerald-800/80">
                                Nomor pengirim pesan itulah yang jadi nomor akun kamu. WhatsApp Admin: <span className="font-bold">+{verifikasi.wa_admin}</span>
                            </p>
                        </div>

                        {verifikasi.kedaluwarsa ? (
                            <div className="space-y-3">
                                <p className="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-medium text-amber-800">
                                    Kode sudah kedaluwarsa. Minta kode baru untuk melanjutkan verifikasi.
                                </p>
                                <button
                                    type="button"
                                    onClick={kirimKodeLagi}
                                    className="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-700 to-emerald-600 px-5 py-3 text-sm font-bold text-white transition hover:from-emerald-800 hover:to-emerald-700"
                                >
                                    Kirim kode baru
                                </button>
                            </div>
                        ) : (
                            <div className="space-y-2.5">
                                {verifikasi.wa_link && (
                                    <a
                                        href={verifikasi.wa_link}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="group flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-700 to-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-[0_18px_35px_-18px_rgba(6,78,59,0.9)] ring-1 ring-emerald-700/20 transition hover:from-emerald-800 hover:to-emerald-700"
                                    >
                                        <WhatsAppIcon />
                                        Kirim ke WhatsApp Admin
                                    </a>
                                )}

                                <div className="flex items-center justify-center gap-2 text-[11px] font-medium text-slate-500">
                                    <svg className="h-3.5 w-3.5 animate-spin text-emerald-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                        <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                                    </svg>
                                    Menunggu pesan WhatsApp kamu masuk ke admin...
                                </div>

                                <button
                                    type="button"
                                    onClick={cekSekarang}
                                    disabled={mengecek}
                                    className="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:border-emerald-300 hover:text-emerald-700 disabled:opacity-60"
                                >
                                    {mengecek ? 'Mengecek...' : 'Sudah kirim? Cek status sekarang'}
                                </button>
                            </div>
                        )}
                    </div>
                )}

                {step === 'akun' && (
                    <form onSubmit={simpanAkun} className="space-y-4">
                        <div className="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5">
                            <span className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                                <CheckIcon />
                            </span>
                            <div className="text-[11px] leading-relaxed text-emerald-900">
                                <p className="font-bold">WhatsApp terverifikasi: {nomorTerverifikasi}</p>
                                {nomorPengirimBerbeda && (
                                    <p className="mt-0.5 text-emerald-800/80">
                                        Kode dikirim dari nomor {verifikasi.nowa_pengirim}, jadi nomor itu yang dipakai untuk akun kamu.
                                    </p>
                                )}
                            </div>
                        </div>

                        {(formAkun.errors.nowa || pageErrors?.nowa) && (
                            <p className="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">
                                {formAkun.errors.nowa || pageErrors?.nowa}
                            </p>
                        )}

                        <div className="grid grid-cols-2 gap-3">
                            <div>
                                <label htmlFor="nama_depan" className={labelClass}>
                                    Nama Depan
                                </label>
                                <input
                                    id="nama_depan"
                                    type="text"
                                    value={formAkun.data.nama_depan}
                                    onChange={(event) => formAkun.setData('nama_depan', event.target.value)}
                                    placeholder="Nama depan"
                                    autoComplete="given-name"
                                    required
                                    className={inputClass(formAkun.errors, 'nama_depan')}
                                />
                                {formAkun.errors.nama_depan && (
                                    <p className="mt-1.5 text-xs font-medium text-rose-600">{formAkun.errors.nama_depan}</p>
                                )}
                            </div>

                            <div>
                                <label htmlFor="nama_balakang" className={labelClass}>
                                    Nama Belakang
                                </label>
                                <input
                                    id="nama_balakang"
                                    type="text"
                                    value={formAkun.data.nama_balakang}
                                    onChange={(event) => formAkun.setData('nama_balakang', event.target.value)}
                                    placeholder="Opsional"
                                    autoComplete="family-name"
                                    className={inputClass(formAkun.errors, 'nama_balakang')}
                                />
                                {formAkun.errors.nama_balakang && (
                                    <p className="mt-1.5 text-xs font-medium text-rose-600">{formAkun.errors.nama_balakang}</p>
                                )}
                            </div>
                        </div>

                        <div>
                            <label htmlFor="email" className={labelClass}>
                                Email
                            </label>
                            <input
                                id="email"
                                type="email"
                                value={formAkun.data.email}
                                onChange={(event) => formAkun.setData('email', event.target.value)}
                                placeholder="email@contoh.com"
                                autoComplete="email"
                                required
                                className={inputClass(formAkun.errors, 'email')}
                            />
                            {formAkun.errors.email && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{formAkun.errors.email}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="password" className={labelClass}>
                                Password
                            </label>
                            <div className="relative">
                                <input
                                    id="password"
                                    type={showPassword ? 'text' : 'password'}
                                    value={formAkun.data.password}
                                    onChange={(event) => formAkun.setData('password', event.target.value)}
                                    placeholder="Minimal 8 karakter"
                                    autoComplete="new-password"
                                    required
                                    className={`${inputClass(formAkun.errors, 'password')} pr-11`}
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowPassword((value) => !value)}
                                    className="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-slate-400 transition hover:text-emerald-700"
                                    aria-label={showPassword ? 'Sembunyikan password' : 'Tampilkan password'}
                                >
                                    <EyeIcon open={showPassword} />
                                </button>
                            </div>
                            {formAkun.errors.password && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{formAkun.errors.password}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="password_confirmation" className={labelClass}>
                                Konfirmasi Password
                            </label>
                            <input
                                id="password_confirmation"
                                type={showPassword ? 'text' : 'password'}
                                value={formAkun.data.password_confirmation}
                                onChange={(event) => formAkun.setData('password_confirmation', event.target.value)}
                                placeholder="Ulangi password"
                                autoComplete="new-password"
                                required
                                className={inputClass(formAkun.errors, 'password_confirmation')}
                            />
                            {formAkun.errors.password_confirmation && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{formAkun.errors.password_confirmation}</p>
                            )}
                        </div>

                        <button
                            type="submit"
                            disabled={formAkun.processing}
                            className="group flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-700 to-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-[0_18px_35px_-18px_rgba(6,78,59,0.9)] ring-1 ring-emerald-700/20 transition hover:from-emerald-800 hover:to-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {formAkun.processing ? 'Mendaftar...' : 'Buat akun'}
                            {!formAkun.processing && <ArrowIcon />}
                        </button>
                    </form>
                )}
            </AuthLayout>
        </>
    );
}
