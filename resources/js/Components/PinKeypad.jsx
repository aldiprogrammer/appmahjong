import { useEffect, useRef, useState } from 'react';

function BackspaceIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor" aria-hidden="true">
            <path strokeLinecap="round" strokeLinejoin="round" d="M12 9.75 14.25 12m0 0 2.25 2.25M14.25 12l2.25-2.25M14.25 12 12 14.25m-2.58 4.92-6.374-6.104a1.125 1.125 0 0 1 0-1.632L9.42 4.83A1.125 1.125 0 0 1 10.208 4.5h7.917A1.875 1.875 0 0 1 20 6.375v11.25a1.875 1.875 0 0 1-1.875 1.875h-7.917a1.125 1.125 0 0 1-.788-.33Z" />
        </svg>
    );
}

function CheckIcon() {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={2.4} stroke="currentColor" aria-hidden="true">
            <path strokeLinecap="round" strokeLinejoin="round" d="m4.5 12.75 6 6 9-13.5" />
        </svg>
    );
}

const TOMBOL_ANGKA = ['1', '2', '3', '4', '5', '6', '7', '8', '9'];

export default function PinKeypad({
    value = '',
    onChange,
    length = 6,
    label = 'PIN',
    hint,
    error = null,
    disabled = false,
    onSubmit,
    submitDisabled = true,
    submitLabel = 'Simpan PIN',
    processing = false,
}) {
    const [bergetar, setBergetar] = useState(false);
    const nilaiRef = useRef(value);
    nilaiRef.current = value;

    const onChangeRef = useRef(onChange);
    onChangeRef.current = onChange;

    const submitRef = useRef({ onSubmit, submitDisabled, disabled });
    submitRef.current = { onSubmit, submitDisabled, disabled };

    useEffect(() => {
        if (!error) {
            return undefined;
        }

        setBergetar(true);
        const timer = window.setTimeout(() => setBergetar(false), 420);

        return () => window.clearTimeout(timer);
    }, [error]);

    useEffect(() => {
        const tanganiTombol = (event) => {
            const { onSubmit: kirim, submitDisabled: kirimNonaktif, disabled: nonaktif } = submitRef.current;

            if (nonaktif) {
                return;
            }

            const target = event.target;

            if (
                target instanceof HTMLElement &&
                (['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName) || target.isContentEditable)
            ) {
                return;
            }

            if (/^[0-9]$/.test(event.key)) {
                event.preventDefault();
                onChangeRef.current(nilaiRef.current.length >= length ? nilaiRef.current : nilaiRef.current + event.key);

                return;
            }

            if (event.key === 'Backspace') {
                event.preventDefault();
                onChangeRef.current(nilaiRef.current.slice(0, -1));

                return;
            }

            if (event.key === 'Enter' && kirim && !kirimNonaktif) {
                event.preventDefault();
                kirim();
            }
        };

        window.addEventListener('keydown', tanganiTombol);

        return () => window.removeEventListener('keydown', tanganiTombol);
    }, [length]);

    const tekanAngka = (angka) => {
        if (disabled || processing || value.length >= length) {
            return;
        }

        onChange(value + angka);
    };

    const hapusSatu = () => {
        if (disabled || processing || value.length === 0) {
            return;
        }

        onChange(value.slice(0, -1));
    };

    const tombolDasar =
        'relative flex h-14 select-none items-center justify-center rounded-2xl border text-xl font-bold outline-none transition duration-100 focus-visible:ring-4 focus-visible:ring-emerald-500/20 active:translate-y-[2px] active:shadow-none disabled:cursor-not-allowed disabled:opacity-50 disabled:active:translate-y-0';

    return (
        <div className="rounded-[1.75rem] border border-slate-200/90 bg-gradient-to-b from-slate-50 to-white p-4 shadow-[0_26px_50px_-36px_rgba(15,23,42,0.55)]">
            <div className="mb-3 flex items-baseline justify-between gap-2 px-1">
                <p className="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-600">{label}</p>
                <span className="text-[11px] font-semibold tabular-nums text-slate-400">
                    {value.length}/{length}
                </span>
            </div>

            <div
                className={`mb-4 flex items-center justify-between gap-2 rounded-2xl border bg-white px-3 py-3.5 shadow-[inset_0_2px_6px_rgba(15,23,42,0.05)] ${
                    error ? 'border-rose-300' : 'border-slate-200'
                }`}
                style={bergetar ? { animation: 'pin-shake 0.4s ease-in-out' } : undefined}
                aria-label={`${value.length} dari ${length} angka terisi`}
            >
                {Array.from({ length }).map((_, index) => {
                    const terisi = index < value.length;
                    const aktif = index === value.length && !disabled && !processing;

                    return (
                        <span
                            key={index}
                            className={`flex h-11 w-9 items-center justify-center rounded-xl border transition sm:w-10 ${
                                error && terisi
                                    ? 'border-rose-300 bg-rose-50'
                                    : terisi
                                      ? 'border-emerald-300 bg-emerald-50'
                                      : aktif
                                        ? 'border-emerald-400 bg-white ring-4 ring-emerald-500/10'
                                        : 'border-slate-200 bg-slate-50/80'
                            }`}
                        >
                            {terisi && (
                                <span
                                    className={`h-3 w-3 rounded-full ${
                                        error ? 'bg-rose-500' : 'bg-emerald-700 shadow-[0_0_0_4px_rgba(5,150,105,0.14)]'
                                    }`}
                                    style={{ animation: 'pin-pop 0.16s ease-out' }}
                                />
                            )}
                            {aktif && !terisi && (
                                <span className="h-1.5 w-1.5 rounded-full bg-emerald-400/70" />
                            )}
                        </span>
                    );
                })}
            </div>

            {error && (
                <p className="mb-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-medium leading-relaxed text-rose-700">
                    {error}
                </p>
            )}

            <div className="grid grid-cols-3 gap-2.5">
                {TOMBOL_ANGKA.map((angka) => (
                    <button
                        key={angka}
                        type="button"
                        onClick={() => tekanAngka(angka)}
                        disabled={disabled || processing}
                        aria-label={`Angka ${angka}`}
                        className={`${tombolDasar} border-slate-200 bg-white text-slate-800 shadow-[0_3px_0_rgba(148,163,184,0.35),0_10px_18px_-14px_rgba(15,23,42,0.4)] hover:border-emerald-300 hover:bg-emerald-50/60 hover:text-emerald-900`}
                    >
                        {angka}
                    </button>
                ))}

                <button
                    type="button"
                    onClick={hapusSatu}
                    disabled={disabled || processing || value.length === 0}
                    aria-label="Hapus satu angka"
                    className={`${tombolDasar} border-slate-200 bg-slate-100 text-slate-600 shadow-[0_3px_0_rgba(148,163,184,0.35)] hover:border-slate-300 hover:bg-slate-200/70 hover:text-slate-800`}
                >
                    <BackspaceIcon />
                </button>

                <button
                    type="button"
                    onClick={() => tekanAngka('0')}
                    disabled={disabled || processing}
                    aria-label="Angka 0"
                    className={`${tombolDasar} border-slate-200 bg-white text-slate-800 shadow-[0_3px_0_rgba(148,163,184,0.35),0_10px_18px_-14px_rgba(15,23,42,0.4)] hover:border-emerald-300 hover:bg-emerald-50/60 hover:text-emerald-900`}
                >
                    0
                </button>

                <button
                    type="button"
                    onClick={() => onSubmit?.()}
                    disabled={disabled || processing || submitDisabled}
                    aria-label={submitLabel}
                    title={submitLabel}
                    className={`${tombolDasar} border-transparent ${
                        submitDisabled || disabled || processing
                            ? 'bg-slate-100 text-slate-300 shadow-[0_3px_0_rgba(148,163,184,0.25)]'
                            : 'bg-gradient-to-b from-emerald-600 to-emerald-700 text-white shadow-[0_4px_0_rgba(4,120,87,0.65),0_14px_24px_-14px_rgba(6,78,59,0.8)] hover:from-emerald-500 hover:to-emerald-600'
                    }`}
                >
                    {processing ? (
                        <svg className="h-5 w-5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                            <path className="opacity-80" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                        </svg>
                    ) : (
                        <CheckIcon />
                    )}
                </button>
            </div>

            {hint && (
                <p className="mt-3 px-1 text-center text-[11px] leading-relaxed text-slate-500">{hint}</p>
            )}
        </div>
    );
}
