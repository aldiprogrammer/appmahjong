import { useEffect } from 'react';
import { createPortal } from 'react-dom';

const fokus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40 focus-visible:ring-offset-2';

function CloseIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
        </svg>
    );
}

function TrophyIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0" />
        </svg>
    );
}

export default function ModalSelesaiMain({ open, ringkasan = null, modeOrma = false, memproses = false, onLanjut, onSelesai }) {
    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const saatTombol = (event) => {
            if (event.key === 'Escape' && !memproses) {
                onLanjut?.();
            }
        };

        document.addEventListener('keydown', saatTombol);
        const overflowSebelumnya = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        return () => {
            document.removeEventListener('keydown', saatTombol);
            document.body.style.overflow = overflowSebelumnya;
        };
    }, [open, memproses, onLanjut]);

    if (!open || typeof document === 'undefined') {
        return null;
    }

    const totalHand = Number(ringkasan?.total_hand ?? 0);
    const pemain = Array.isArray(ringkasan?.pemain) ? ringkasan.pemain : [];
    const juara = totalHand > 0 ? pemain[0] ?? null : null;
    const poinTertinggi = ringkasan?.tertinggi_points ?? null;
    const faanTertinggi = ringkasan?.tertinggi_faan ?? null;

    return createPortal(
        <div
            className="fixed inset-0 z-[70] flex items-end justify-center bg-slate-950/55 p-3 backdrop-blur-sm sm:items-center"
            onClick={() => {
                if (!memproses) {
                    onLanjut?.();
                }
            }}
            role="presentation"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-label="Selesai Main"
                onClick={(event) => event.stopPropagation()}
                className="w-full max-w-md overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl"
            >
                <div className="relative overflow-hidden bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-700 px-5 py-4 text-white">
                    <div className="pointer-events-none absolute -right-8 -top-8 h-28 w-28 rounded-full bg-white/10 blur-sm" />
                    <div className="relative flex items-start justify-between gap-3">
                        <div className="flex min-w-0 items-center gap-3">
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/25">
                                <TrophyIcon />
                            </span>
                            <div className="min-w-0">
                                <p className="text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-50/85">Sesi Main</p>
                                <h2 className="text-base font-black leading-tight">Selesai Main?</h2>
                            </div>
                        </div>
                        <button
                            type="button"
                            onClick={onLanjut}
                            disabled={memproses}
                            aria-label="Tutup"
                            className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25 disabled:opacity-50"
                        >
                            <CloseIcon />
                        </button>
                    </div>
                    <p className="relative mt-2 text-[11px] leading-relaxed text-emerald-50/90">
                        {totalHand > 0
                            ? `${totalHand} hand tercatat di sesi ini.`
                            : 'Belum ada hand yang tercatat di sesi ini.'}
                    </p>
                </div>

                <div className="space-y-3 p-4">
                    {juara ? (
                        <div className="rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50 via-yellow-50 to-orange-50 p-3.5">
                            <div className="flex items-center gap-2">
                                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-400 text-white shadow-sm">
                                    <TrophyIcon className="h-4 w-4" />
                                </span>
                                <div className="min-w-0">
                                    <p className="text-[10px] font-bold uppercase tracking-wide text-amber-700">
                                        Point tertinggi sesi ini
                                    </p>
                                    <p className="truncate text-sm font-black text-slate-800">{juara.nama}</p>
                                </div>
                            </div>
                            <div className="mt-3 grid grid-cols-3 gap-2 text-center">
                                <div className="rounded-xl bg-white/80 px-2 py-2 ring-1 ring-amber-100">
                                    <p className="text-[9px] font-semibold uppercase tracking-wide text-slate-500">Poin</p>
                                    <p className="mt-0.5 text-sm font-black tabular-nums text-emerald-700">{Number(juara.total_points ?? 0)}</p>
                                </div>
                                <div className="rounded-xl bg-white/80 px-2 py-2 ring-1 ring-amber-100">
                                    <p className="text-[9px] font-semibold uppercase tracking-wide text-slate-500">{modeOrma ? 'Poin Dasar' : 'Faan'}</p>
                                    <p className="mt-0.5 text-sm font-black tabular-nums text-slate-800">{Number(juara.total_faan ?? 0)}</p>
                                </div>
                                <div className="rounded-xl bg-white/80 px-2 py-2 ring-1 ring-amber-100">
                                    <p className="text-[9px] font-semibold uppercase tracking-wide text-slate-500">Menang</p>
                                    <p className="mt-0.5 text-sm font-black tabular-nums text-slate-800">{Number(juara.menang ?? 0)}x</p>
                                </div>
                            </div>
                        </div>
                    ) : (
                        <div className="rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-3 py-4 text-center text-xs text-slate-500">
                            Belum ada pemenang atau point tertinggi di sesi ini.
                        </div>
                    )}

                    {(poinTertinggi || faanTertinggi) && (
                        <div className="grid grid-cols-2 gap-2">
                            {poinTertinggi && (
                                <div className="rounded-xl border border-emerald-100 bg-emerald-50/60 px-3 py-2">
                                    <p className="text-[9px] font-semibold uppercase tracking-wide text-emerald-700">Point tertinggi 1 hand</p>
                                    <p className="mt-0.5 text-xs font-black text-slate-800">{Number(poinTertinggi.nilai ?? 0)} poin</p>
                                    <p className="truncate text-[10px] text-slate-500">{poinTertinggi.nama_pemenang}</p>
                                </div>
                            )}
                            {faanTertinggi && (
                                <div className="rounded-xl border border-sky-100 bg-sky-50/60 px-3 py-2">
                                    <p className="text-[9px] font-semibold uppercase tracking-wide text-sky-700">
                                        {modeOrma ? 'Poin dasar tertinggi 1 hand' : 'Faan tertinggi 1 hand'}
                                    </p>
                                    <p className="mt-0.5 text-xs font-black text-slate-800">
                                        {Number(faanTertinggi.nilai ?? 0)} {modeOrma ? 'poin' : 'faan'}
                                    </p>
                                    <p className="truncate text-[10px] text-slate-500">{faanTertinggi.nama_pemenang}</p>
                                </div>
                            )}
                        </div>
                    )}

                    <p className="rounded-xl bg-slate-50 px-3 py-2 text-[10px] leading-relaxed text-slate-500">
                        Pilih <span className="font-bold text-slate-700">Ya, Selesai</span> untuk menghapus daftar hand dari tampilan sesi
                        dan mengosongkan susunan meja. Data hand tetap tersimpan di database.
                    </p>

                    <div className="flex gap-2 pt-1">
                        <button
                            type="button"
                            onClick={onLanjut}
                            disabled={memproses}
                            className={`flex-1 rounded-xl border border-emerald-200 bg-white px-3 py-2.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-50 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50 ${fokus}`}
                        >
                            Lanjut Main
                        </button>
                        <button
                            type="button"
                            onClick={onSelesai}
                            disabled={memproses}
                            className={`flex-1 rounded-xl bg-gradient-to-r from-rose-500 to-orange-500 px-3 py-2.5 text-xs font-black text-white shadow-md shadow-rose-500/25 transition hover:from-rose-600 hover:to-orange-600 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60 ${fokus}`}
                        >
                            {memproses ? 'Memproses...' : 'Ya, Selesai'}
                        </button>
                    </div>
                </div>
            </div>
        </div>,
        document.body,
    );
}
