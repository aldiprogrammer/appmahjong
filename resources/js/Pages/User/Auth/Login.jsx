import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import PinKeypad from '../../../Components/PinKeypad';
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

function LockIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
        </svg>
    );
}

function GoogleIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1Z" />
            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0 0 12 23Z" />
            <path fill="#FBBC05" d="M5.84 14.1a6.6 6.6 0 0 1 0-4.2V7.06H2.18a11 11 0 0 0 0 9.88l3.66-2.84Z" />
            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1A11 11 0 0 0 2.18 7.06l3.66 2.84C6.71 7.31 9.14 5.38 12 5.38Z" />
        </svg>
    );
}

const labelClass = 'mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500';

export default function Login() {
    const { flash } = usePage().props;
    const [showPassword, setShowPassword] = useState(false);
    const { data, setData, post, processing, errors, clearErrors } = useForm({
        login: '',
        password: '',
    });

    const nomorWhatsapp = /^[0-9+\-\s()]+$/.test(data.login.trim()) && /\d/.test(data.login);
    const pinLengkap = nomorWhatsapp && data.password.length === 6;
    const modeSebelumnya = useRef(nomorWhatsapp);
    const pinTerkirim = useRef('');

    // Saat berpindah antara mode nomor WhatsApp dan email, kosongkan kolom rahasia.
    useEffect(() => {
        if (modeSebelumnya.current === nomorWhatsapp) {
            return;
        }

        modeSebelumnya.current = nomorWhatsapp;
        pinTerkirim.current = '';
        setData('password', '');
        clearErrors('password');
    }, [nomorWhatsapp]);

    // Login nomor WhatsApp: begitu 6 angka PIN terisi, langsung kirim.
    useEffect(() => {
        if (!pinLengkap || processing || pinTerkirim.current === data.password) {
            return undefined;
        }

        const timer = window.setTimeout(() => {
            pinTerkirim.current = data.password;
            post('/login');
        }, 180);

        return () => window.clearTimeout(timer);
    }, [pinLengkap, data.password, processing]);

    const inputClass = (field) =>
        `w-full rounded-xl border px-3.5 py-3 text-base text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:bg-white focus:ring-4 focus:ring-emerald-600/10 lg:text-sm ${errors[field] ? 'border-rose-300 bg-rose-50/50' : 'border-slate-200 bg-slate-50/70'
        }`;

    const ubahLogin = (nilai) => {
        pinTerkirim.current = '';
        setData('login', nilai);

        if (errors.login || errors.password) {
            clearErrors('login', 'password');
        }
    };

    const ubahPin = (nilai) => {
        pinTerkirim.current = '';
        setData('password', nilai.replace(/\D/g, '').slice(0, 6));

        if (errors.password || errors.login) {
            clearErrors('password', 'login');
        }
    };

    const submit = (event) => {
        event?.preventDefault?.();

        if (nomorWhatsapp && data.password.length !== 6) {
            return;
        }

        post('/login');
    };

    return (
        <>
            <Head title="Masuk" />

            <AuthLayout
                mode="login"
                title="Halaman Login"
                subtitle="Masuk cepat dengan akun Google, atau gunakan nomor WhatsApp/email dan PIN yang sudah terdaftar."
                footer={
                    <div className="text-center text-sm text-slate-500">
                        Belum punya akun?{' '}
                        <Link
                            href="/register"
                            className="font-semibold text-emerald-700 underline decoration-emerald-300 decoration-2 underline-offset-4 transition hover:text-emerald-900"
                        >
                            Daftar sekarang
                        </Link>
                    </div>
                }
            >
                <a
                    href="/auth/google"
                    className="group flex w-full items-center justify-center gap-3 rounded-xl bg-white px-5 py-3.5 text-sm font-bold text-slate-800 shadow-[0_18px_35px_-20px_rgba(15,23,42,0.5)] ring-1 ring-slate-200 transition hover:ring-emerald-600/40 hover:shadow-[0_18px_35px_-18px_rgba(6,78,59,0.6)]"
                >
                    <span className="flex h-6 w-6 items-center justify-center rounded-full bg-white shadow-sm ring-1 ring-slate-200 transition group-hover:scale-110">
                        <GoogleIcon />
                    </span>
                    Login dengan akun google
                    <span className="text-emerald-700 transition-transform group-hover:translate-x-0.5">
                        <ArrowIcon />
                    </span>
                </a>
                {/* <p className="mt-2 text-center text-[11px] text-slate-500">
                    Sekali klik, langsung masuk tanpa isi form.
                </p> */}

                <div className="my-4 flex items-center gap-3">
                    <span className="h-px flex-1 bg-slate-200" />
                    <span className="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-400">atau masuk dengan nomor WhatsApp + PIN / email + password</span>
                    <span className="h-px flex-1 bg-slate-200" />
                </div>

                <form onSubmit={submit} className="space-y-4">
                    {flash?.error && (
                        <div className="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-xs text-rose-700">
                            <svg xmlns="http://www.w3.org/2000/svg" className="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 9v3.75m0 3h.008v.008H12v-.008ZM12 3.75 2.25 20.25h19.5L12 3.75Z" />
                            </svg>
                            <span className="font-medium leading-relaxed">{flash.error}</span>
                        </div>
                    )}

                    {errors.login && (
                        <div className="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-xs text-rose-700">
                            <svg xmlns="http://www.w3.org/2000/svg" className="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 9v3.75m0 3h.008v.008H12v-.008ZM12 3.75 2.25 20.25h19.5L12 3.75Z" />
                            </svg>
                            <span className="font-medium leading-relaxed">{errors.login}</span>
                        </div>
                    )}

                    <div>
                        <label htmlFor="login" className={labelClass}>
                            No. WhatsApp / Email
                        </label>
                        <input
                            id="login"
                            type="text"
                            value={data.login}
                            onChange={(event) => ubahLogin(event.target.value)}
                            placeholder="08xxxxxxxxxx atau email@contoh.com"
                            autoComplete="username"
                            autoFocus
                            required
                            className={inputClass('login')}
                        />
                    </div>

                    {nomorWhatsapp ? (
                        <PinKeypad
                            value={data.password}
                            onChange={ubahPin}
                            label="Masukkan PIN"
                            error={errors.password || null}
                            disabled={processing}
                            processing={processing}
                            onSubmit={submit}
                            submitDisabled={!pinLengkap}
                            submitLabel="Masuk"
                            hint="Masukkan 6 angka PIN akunmu. Otomatis masuk setelah 6 angka terisi, atau tekan tombol ✓."
                        />
                    ) : (
                        <div>
                            <label htmlFor="password" className={labelClass}>
                                Password
                            </label>
                            <div className="relative">
                                <input
                                    id="password"
                                    type={showPassword ? 'text' : 'password'}
                                    value={data.password}
                                    onChange={(event) => setData('password', event.target.value)}
                                    placeholder="Masukkan password akunmu"
                                    autoComplete="current-password"
                                    required
                                    className={`${inputClass('password')} pr-11`}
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
                            {errors.password && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.password}</p>
                            )}
                        </div>
                    )}

                    <button
                        type="submit"
                        disabled={processing || (nomorWhatsapp && data.password.length !== 6)}
                        className="group flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-700 to-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-[0_18px_35px_-18px_rgba(6,78,59,0.9)] ring-1 ring-emerald-700/20 transition hover:from-emerald-800 hover:to-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {processing ? (
                            <>
                                <svg className="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                    <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                                </svg>
                                Memproses...
                            </>
                        ) : (
                            <>
                                Masuk ke akun
                                <ArrowIcon />
                            </>
                        )}
                    </button>

                    <div className="flex items-start gap-2.5 rounded-xl border border-amber-200/70 bg-amber-50/70 px-3 py-2.5">
                        <span className="mt-0.5 text-amber-600">
                            <LockIcon />
                        </span>
                        <p className="text-[11px] leading-relaxed text-amber-800">
                            Akun nonaktif tidak dapat masuk. Hubungi admin bila akunmu bermasalah.
                        </p>
                    </div>
                </form>
            </AuthLayout>
        </>
    );
}
