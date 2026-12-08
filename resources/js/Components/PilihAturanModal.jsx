import { useEffect, useMemo, useRef, useState } from 'react';

const fokus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40 focus-visible:ring-offset-2';

function CheckIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={2.5} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m5 12.75 4.5 4.5L19 7.5" />
        </svg>
    );
}

function CloseIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
        </svg>
    );
}

function SearchIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m21 21-4.35-4.35m1.35-5.4a6.75 6.75 0 1 1-13.5 0 6.75 6.75 0 0 1 13.5 0Z" />
        </svg>
    );
}

function BookIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.866 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
        </svg>
    );
}

/**
 * @param {string|number} opsi.value
 */
function normalisasiOpsi(opsi) {
    if (typeof opsi === 'string' || typeof opsi === 'number') {
        return { value: opsi, label: String(opsi), kode: null, sistem: null, keterangan: null };
    }

    return {
        value: opsi?.value ?? opsi?.id ?? opsi?.nama ?? opsi?.label ?? '',
        label: String(opsi?.label ?? opsi?.nama ?? opsi?.name ?? opsi?.value ?? opsi?.id ?? ''),
        kode: opsi?.kode ?? opsi?.code ?? null,
        sistem: opsi?.sistem ?? opsi?.sistem_penilaian ?? null,
        keterangan: opsi?.keterangan ?? opsi?.description ?? null,
    };
}

function labelSistem(sistem) {
    if (sistem === 'hk') {
        return 'HK Klasik';
    }

    if (sistem === 'chicken') {
        return 'Chicken Hand';
    }

    if (sistem === 'pb_orama') {
        return 'PB ORAMA';
    }

    return sistem ? String(sistem) : null;
}

export default function PilihAturanModal({
    open,
    onClose,
    title = 'Pilih aturan main',
    subtitle = 'Pilih aturan main yang berlaku.',
    options = [],
    value = null,
    onSelect,
    allowCustom = false,
    customPlaceholder = 'Tulis aturan main...',
    customLabel = 'Aturan main',
}) {
    const [kataKunci, setKataKunci] = useState('');
    const [nilaiKustom, setNilaiKustom] = useState('');

    const onCloseRef = useRef(onClose);

    useEffect(() => {
        onCloseRef.current = onClose;
    });

    const opsiNormal = useMemo(() => (options ?? []).map(normalisasiOpsi).filter((item) => item.label !== ''), [options]);

    const opsiTersaring = useMemo(() => {
        const kunci = kataKunci.trim().toLowerCase();

        if (!kunci) {
            return opsiNormal;
        }

        return opsiNormal.filter((item) => (
            item.label.toLowerCase().includes(kunci)
            || String(item.kode ?? '').toLowerCase().includes(kunci)
            || String(item.keterangan ?? '').toLowerCase().includes(kunci)
        ));
    }, [kataKunci, opsiNormal]);

    const nilaiAktif = value === null || value === undefined ? '' : String(value);
    const pakaiKustom = allowCustom && opsiNormal.length === 0;
    const tampilkanPencarian = opsiNormal.length > 5;

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const saatTombol = (event) => {
            if (event.key === 'Escape') {
                onCloseRef.current?.();
            }
        };

        document.addEventListener('keydown', saatTombol);

        const overflowSebelumnya = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        const fokusSebelumnya = document.activeElement;

        return () => {
            document.removeEventListener('keydown', saatTombol);
            document.body.style.overflow = overflowSebelumnya;

            if (fokusSebelumnya instanceof HTMLElement) {
                fokusSebelumnya.focus();
            }
        };
    }, [open]);

    useEffect(() => {
        if (open) {
            setKataKunci('');
            setNilaiKustom('');
        }
    }, [open]);

    if (!open) {
        return null;
    }

    const pilih = (nilai) => {
        onSelect?.(nilai);
        onClose?.();
    };

    const judulId = 'judul-pilih-aturan-modal';

    return (
        <div
            className="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/55 p-3 backdrop-blur-sm sm:items-center"
            onClick={() => onClose?.()}
            role="presentation"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby={judulId}
                onClick={(event) => event.stopPropagation()}
                className="w-full max-w-md overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-[0_24px_64px_-24px_rgba(15,23,42,0.45)]"
            >
                <div className="mx-auto mt-2 h-1.5 w-10 rounded-full bg-slate-200 sm:hidden" />

                <div className="flex items-start justify-between gap-3 border-b border-slate-100 px-5 pb-4 pt-4">
                    <div className="flex min-w-0 items-start gap-3">
                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                            <BookIcon />
                        </span>
                        <div className="min-w-0">
                            <h2 id={judulId} className="text-sm font-bold text-slate-900">
                                {title}
                            </h2>
                            {subtitle && <p className="mt-1 text-xs leading-relaxed text-slate-500">{subtitle}</p>}
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={() => onClose?.()}
                        aria-label="Tutup"
                        autoFocus={!pakaiKustom && !tampilkanPencarian}
                        className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 ${fokus}`}
                    >
                        <CloseIcon />
                    </button>
                </div>

                {pakaiKustom ? (
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();

                            const nilai = nilaiKustom.trim();

                            if (nilai === '') {
                                return;
                            }

                            pilih(nilai);
                        }}
                        className="px-5 py-4"
                    >
                        <label htmlFor="aturan-kustom" className="mb-1.5 block text-[11px] font-bold uppercase tracking-wide text-slate-500">
                            {customLabel}
                        </label>
                        <input
                            id="aturan-kustom"
                            type="text"
                            value={nilaiKustom}
                            onChange={(event) => setNilaiKustom(event.target.value)}
                            maxLength={255}
                            placeholder={customPlaceholder}
                            autoComplete="off"
                            autoFocus
                            className={`w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 ${fokus}`}
                        />
                        <p className="mt-1.5 text-[10px] leading-relaxed text-slate-400">
                            Ketik nama aturan main yang berlaku untuk sesi ini.
                        </p>

                        <div className="mt-5 flex gap-2">
                            <button
                                type="button"
                                onClick={() => onClose?.()}
                                className={`flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 ${fokus}`}
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={nilaiKustom.trim() === ''}
                                className={`flex-[1.2] rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300 ${fokus}`}
                            >
                                Pilih
                            </button>
                        </div>
                    </form>
                ) : (
                    <>
                        {tampilkanPencarian && (
                            <div className="border-b border-slate-100 px-4 py-3">
                                <label className={`flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 shadow-sm transition focus-within:border-emerald-400 focus-within:bg-white focus-within:ring-4 focus-within:ring-emerald-500/10`}>
                                    <SearchIcon className="h-4 w-4 shrink-0 text-slate-400" />
                                    <input
                                        type="text"
                                        value={kataKunci}
                                        onChange={(event) => setKataKunci(event.target.value)}
                                        placeholder="Cari aturan main..."
                                        className="w-full bg-transparent text-xs font-medium text-slate-700 placeholder:text-slate-400 focus:outline-none"
                                        autoFocus
                                    />
                                    {kataKunci && (
                                        <button
                                            type="button"
                                            onClick={() => setKataKunci('')}
                                            aria-label="Hapus pencarian"
                                            className={`rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 ${fokus}`}
                                        >
                                            <CloseIcon className="h-3.5 w-3.5" />
                                        </button>
                                    )}
                                </label>
                            </div>
                        )}

                        <div className="max-h-[50vh] space-y-1.5 overflow-y-auto px-3 py-3">
                            {opsiTersaring.length > 0 ? (
                                opsiTersaring.map((item, indeks) => {
                                    const dipilih = nilaiAktif === String(item.value);
                                    const sistem = labelSistem(item.sistem);

                                    return (
                                        <button
                                            key={`${String(item.value)}-${indeks}`}
                                            type="button"
                                            aria-pressed={dipilih}
                                            onClick={() => pilih(item.value)}
                                            className={`flex w-full items-start gap-3 rounded-xl border px-3 py-2.5 text-left transition ${fokus} ${dipilih
                                                ? 'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-500/40'
                                                : 'border-slate-200 bg-white hover:border-emerald-200 hover:bg-slate-50'
                                                }`}
                                        >
                                            <span className={`mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border ${dipilih
                                                ? 'border-emerald-600 bg-emerald-600 text-white'
                                                : 'border-slate-300 bg-white text-transparent'
                                                }`}
                                            >
                                                <CheckIcon className="h-3 w-3" />
                                            </span>
                                            <span className="min-w-0 flex-1">
                                                <span className="flex flex-wrap items-center gap-1.5">
                                                    <span className={`truncate text-xs font-bold ${dipilih ? 'text-emerald-800' : 'text-slate-700'}`}>
                                                        {item.label}
                                                    </span>
                                                    {item.kode && (
                                                        <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[8px] font-bold uppercase tracking-wide text-slate-500">
                                                            {item.kode}
                                                        </span>
                                                    )}
                                                    {sistem && (
                                                        <span className="rounded bg-violet-50 px-1.5 py-0.5 text-[8px] font-bold uppercase tracking-wide text-violet-600 ring-1 ring-violet-100">
                                                            {sistem}
                                                        </span>
                                                    )}
                                                </span>
                                                {item.keterangan && (
                                                    <span className="mt-1.5 block whitespace-pre-line text-[10px] leading-relaxed text-slate-500">{item.keterangan}</span>
                                                )}
                                            </span>
                                            {dipilih && (
                                                <span className="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-[9px] font-black uppercase tracking-wide text-emerald-700">
                                                    Aktif
                                                </span>
                                            )}
                                        </button>
                                    );
                                })
                            ) : (
                                <div className="px-4 py-8 text-center">
                                    <SearchIcon className="mx-auto h-6 w-6 text-slate-300" />
                                    <p className="mt-2 text-xs font-semibold text-slate-500">
                                        {opsiNormal.length === 0 ? 'Belum ada pilihan aturan.' : 'Tidak ada aturan yang cocok.'}
                                    </p>
                                </div>
                            )}
                        </div>

                        <div className="flex items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-3">
                            <p className="text-[10px] font-medium text-slate-400">
                                {opsiNormal.length} aturan tersedia
                            </p>
                            <button
                                type="button"
                                onClick={() => onClose?.()}
                                className={`rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50 ${fokus}`}
                            >
                                Batal
                            </button>
                        </div>
                    </>
                )}
            </div>
        </div>
    );
}
