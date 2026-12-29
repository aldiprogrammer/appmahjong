import { useEffect } from 'react';
import { createPortal } from 'react-dom';
import { KartuMahjong, LABEL_KARTU, WARNA_TIPE } from './ModalSiapaMenang';

const ARAH_KURSI = ['Utara', 'Barat', 'Timur', 'Selatan'];

const fokus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40 focus-visible:ring-offset-2';

function CloseIcon({ className = 'h-4 w-4' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
        </svg>
    );
}

function satuanHand(hand) {
    if (hand?.satuan) {
        return hand.satuan;
    }

    if (hand?.mode === 'pb_orama') {
        return 'poin ORAMA';
    }

    if (hand?.mode === 'mcr') {
        return 'fan';
    }

    return 'faan';
}

function formatWaktu(nilai) {
    if (!nilai) {
        return '';
    }

    const tanggal = new Date(nilai);

    if (Number.isNaN(tanggal.getTime())) {
        return '';
    }

    return tanggal.toLocaleString('id-ID', {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
}

export default function ModalDetailHand({ hand, onClose }) {
    useEffect(() => {
        if (!hand) {
            return undefined;
        }

        const saatTombol = (event) => {
            if (event.key === 'Escape') {
                onClose?.();
            }
        };

        document.addEventListener('keydown', saatTombol);
        const overflowSebelumnya = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        return () => {
            document.removeEventListener('keydown', saatTombol);
            document.body.style.overflow = overflowSebelumnya;
        };
    }, [hand, onClose]);

    if (!hand || typeof document === 'undefined') {
        return null;
    }

    const satuan = satuanHand(hand);
    const tiles = Array.isArray(hand.tiles) ? hand.tiles : [];
    const daftarFaan = Array.isArray(hand.faan_details) ? hand.faan_details : [];
    const daftarKombinasi = Array.isArray(hand.combinations) ? hand.combinations : [];
    const arah = ARAH_KURSI[hand.kursi] ?? '';
    const waktu = formatWaktu(hand.dibuat);
    const faan = Number(hand.faan ?? 0);
    const points = Number(hand.points ?? 0);
    const modeOrama = hand.mode === 'pb_orama' || hand.satuan === 'poin ORAMA';
    const detailPunyaMetaJoker = daftarFaan.some((detail) => typeof detail?.memakai_joker === 'boolean');
    const memakaiJokerOrama = modeOrama && (
        daftarFaan.some((detail) => detail?.memakai_joker === true)
        || hand.memakai_joker === true
        || (!detailPunyaMetaJoker && hand.joker_kind && hand.joker_kind !== 'none')
    );
    const totalPakaiJokerOrama = daftarFaan.reduce(
        (total, detail) => total + Number(detail?.faan_pakai_joker ?? detail?.faan ?? 0),
        0,
    );
    const totalTanpaJokerOrama = daftarFaan.reduce(
        (total, detail) => total + Number(detail?.faan_tanpa_joker ?? detail?.faan ?? 0),
        0,
    );
    const tampilkanJokerOrama = modeOrama && daftarFaan.length > 0;

    return createPortal(
        <div
            className="fixed inset-0 z-[60] flex items-end justify-center bg-slate-950/55 p-3 backdrop-blur-sm sm:items-center"
            onClick={() => onClose?.()}
            role="presentation"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-label={`Detail Hand ${hand.nomor}`}
                onClick={(event) => event.stopPropagation()}
                className="max-h-[88vh] w-full max-w-md overflow-y-auto rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl"
            >
                <div className="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-emerald-50 bg-white/95 px-4 py-3 backdrop-blur">
                    <div className="min-w-0">
                        <p className="text-[10px] font-black uppercase tracking-[0.14em] text-emerald-600">Detail Hand</p>
                        <h2 className="truncate text-base font-black leading-tight text-slate-800">Hand #{hand.nomor}</h2>
                    </div>
                    <button
                        type="button"
                        onClick={() => onClose?.()}
                        aria-label="Tutup detail hand"
                        className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 transition hover:bg-slate-200 ${fokus}`}
                    >
                        <CloseIcon />
                    </button>
                </div>

                <div className="p-4">
                    <div className="relative overflow-hidden rounded-2xl border border-emerald-400/20 bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-700 p-4 text-white shadow-[0_16px_36px_-20px_rgba(5,150,105,0.75)]">
                        <div className="pointer-events-none absolute -right-8 -top-8 h-32 w-32 rounded-full bg-white/10 blur-sm" />
                        <div className="relative">
                            <div className="flex items-center justify-between gap-2">
                                <p className="truncate text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-50/85">
                                    {hand.nama_pemenang}
                                    {arah ? ` · ${arah}` : ''}
                                </p>
                                <span className="shrink-0 rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-bold text-white ring-1 ring-white/20">
                                    {hand.concealed ? 'Concealed' : 'Exposed'}
                                </span>
                            </div>
                            <div className="mt-2 flex items-end gap-2">
                                <span className="text-4xl font-black leading-none tracking-tight text-white">{faan}</span>
                                <span className="mb-1 text-sm font-semibold text-emerald-50/90">{satuan}</span>
                            </div>
                            <p className="mt-2 text-[10px] leading-relaxed text-emerald-50/85">
                                {[hand.nama_aturan, points > 0 ? `${points} point` : null, waktu].filter(Boolean).join(' · ')}
                            </p>
                        </div>
                    </div>

                    {tiles.length > 0 && (
                        <section className="mt-3 rounded-2xl border border-slate-200 bg-white p-3">
                            <h3 className="text-xs font-bold text-slate-800">Ubin pemenang</h3>
                            <div className="mt-2 flex flex-wrap gap-1.5">
                                {tiles.map((code, index) => (
                                    <div key={`${code}-${index}`} className="w-9">
                                        <KartuMahjong code={code} label={LABEL_KARTU[code] ?? code} ringkas />
                                    </div>
                                ))}
                            </div>
                        </section>
                    )}

                    {daftarFaan.length > 0 && (
                        <section className="mt-3 overflow-hidden rounded-2xl border border-slate-200 bg-white">
                            <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                                <h3 className="text-xs font-bold text-slate-800">
                                    {modeOrama ? 'Item poin terhitung' : 'Item faan terhitung'}
                                </h3>
                                <span className={`rounded-lg px-2.5 py-1 text-[10px] font-bold ring-1 ${memakaiJokerOrama
                                    ? 'bg-amber-50 text-amber-700 ring-amber-200'
                                    : 'bg-slate-100 text-slate-600 ring-slate-200'
                                    }`}>
                                    Total {faan}{tampilkanJokerOrama ? ` · ${memakaiJokerOrama ? 'Pakai joker' : 'Tanpa joker'}` : ''}
                                </span>
                            </div>
                            <div className="divide-y divide-slate-100">
                                {daftarFaan.map((detail, index) => {
                                    const pakaiJoker = Number(detail.faan_pakai_joker ?? detail.faan ?? 0);
                                    const tanpaJoker = Number(detail.faan_tanpa_joker ?? detail.faan ?? 0);
                                    const nilaiBerbedaJoker = modeOrama && pakaiJoker !== tanpaJoker;
                                    const detailPakaiJoker = modeOrama
                                        && (typeof detail.memakai_joker === 'boolean'
                                            ? detail.memakai_joker
                                            : memakaiJokerOrama);

                                    return (
                                        <div key={`${detail.label}-${index}`} className="flex items-start justify-between gap-4 px-4 py-2.5">
                                            <div className="flex min-w-0 items-start gap-2.5">
                                                <span className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[9px] font-bold text-slate-500">
                                                    {index + 1}
                                                </span>
                                                <div className="min-w-0">
                                                    <p className="text-[12px] font-semibold leading-5 text-slate-800">
                                                        {detail.nama_faan ?? detail.label}
                                                    </p>
                                                    {nilaiBerbedaJoker && (
                                                        <div className="mt-1 flex flex-wrap items-center gap-1.5">
                                                            <span className={`rounded px-1.5 py-0.5 text-[10px] font-bold ring-1 ${detailPakaiJoker
                                                                ? 'bg-amber-50 text-amber-700 ring-amber-200'
                                                                : 'bg-slate-100 text-slate-600 ring-slate-200'
                                                                }`}>
                                                                {detailPakaiJoker ? 'Pakai joker' : 'Tanpa joker'}
                                                            </span>
                                                            <span className="text-[10px] font-medium text-slate-500">
                                                                Pakai joker +{pakaiJoker} · Tanpa joker +{tanpaJoker}
                                                            </span>
                                                        </div>
                                                    )}
                                                    {detail.nama_faan && detail.nama_faan !== detail.label && (
                                                        <p className="text-[10px] leading-4 text-slate-500">{detail.label}</p>
                                                    )}
                                                </div>
                                            </div>
                                            <p className="shrink-0 text-[12px] font-bold tabular-nums text-slate-900">+{detail.faan}</p>
                                        </div>
                                    );
                                })}
                            </div>
                            <div className="space-y-2 border-t border-slate-200 bg-slate-50 px-4 py-2.5">
                                <div className="flex items-center justify-between gap-3">
                                    <span className="text-[11px] font-semibold text-slate-700">Total {satuan}</span>
                                    <span className="text-sm font-black tabular-nums text-slate-900">{faan}</span>
                                </div>
                                {tampilkanJokerOrama && (
                                    <div className="grid grid-cols-2 gap-2">
                                        <div className={`rounded-xl px-2.5 py-2 ring-1 ${memakaiJokerOrama
                                            ? 'bg-amber-50 text-amber-800 ring-amber-200'
                                            : 'bg-white text-slate-600 ring-slate-200'
                                            }`}>
                                            <p className="text-[9px] font-bold uppercase tracking-wide">Pakai joker</p>
                                            <p className="mt-0.5 text-sm font-black tabular-nums">+{totalPakaiJokerOrama}</p>
                                        </div>
                                        <div className={`rounded-xl px-2.5 py-2 ring-1 ${!memakaiJokerOrama
                                            ? 'bg-emerald-50 text-emerald-800 ring-emerald-200'
                                            : 'bg-white text-slate-600 ring-slate-200'
                                            }`}>
                                            <p className="text-[9px] font-bold uppercase tracking-wide">Tanpa joker</p>
                                            <p className="mt-0.5 text-sm font-black tabular-nums">+{totalTanpaJokerOrama}</p>
                                        </div>
                                    </div>
                                )}
                            </div>
                        </section>
                    )}

                    {daftarKombinasi.length > 0 && (
                        <section className="mt-3 rounded-2xl border border-slate-200 bg-white p-3">
                            <h3 className="text-xs font-bold text-slate-800">Kombinasi terbentuk</h3>
                            <div className="mt-2 space-y-1.5">
                                {daftarKombinasi.map((kombinasi, index) => (
                                    <div key={`${kombinasi.type}-${index}`} className="flex items-center justify-between gap-2 rounded-xl bg-slate-50/70 px-3 py-2">
                                        <span className={`rounded-full px-2 py-0.5 text-[9px] font-black uppercase tracking-wide ring-1 ${WARNA_TIPE[kombinasi.type] ?? 'bg-slate-100 text-slate-600 ring-slate-200'}`}>
                                            {kombinasi.type}
                                        </span>
                                        <span className="text-right text-[10px] font-semibold text-slate-700">{kombinasi.label}</span>
                                    </div>
                                ))}
                            </div>
                        </section>
                    )}

                    {tiles.length === 0 && daftarFaan.length === 0 && daftarKombinasi.length === 0 && (
                        <p className="mt-3 rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-5 text-center text-[11px] text-slate-500">
                            Detail ubin dan rincian {modeOrama ? 'poin' : 'faan'} tidak tersimpan untuk hand ini.
                        </p>
                    )}

                    {hand.message && (
                        <p className="mt-3 text-[10px] leading-relaxed text-slate-500">{hand.message}</p>
                    )}

                    <button
                        type="button"
                        onClick={() => onClose?.()}
                        className={`mt-4 w-full rounded-2xl bg-emerald-600 px-4 py-3 text-[11px] font-bold text-white transition hover:bg-emerald-700 ${fokus}`}
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>,
        document.body,
    );
}
