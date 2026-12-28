const deretGlifJoker = (awal, jumlah, awalan) => Object.fromEntries(
    Array.from({ length: jumlah }, (_, index) => [
        `${awalan}${index + 1}`,
        String.fromCodePoint(awal + index),
    ]),
);

export const GLIF_KARTU_JOKER = {
    ...deretGlifJoker(0x1F000, 4, 'z'),
    z5: String.fromCodePoint(0x1F004),
    z6: String.fromCodePoint(0x1F005),
    z7: String.fromCodePoint(0x1F006),
    ...deretGlifJoker(0x1F007, 9, 'w'),
    ...deretGlifJoker(0x1F010, 9, 'b'),
    ...deretGlifJoker(0x1F019, 9, 't'),
    ...deretGlifJoker(0x1F026, 4, 'f'),
    f5: String.fromCodePoint(0x1F022),
    f6: String.fromCodePoint(0x1F023),
    f7: String.fromCodePoint(0x1F024),
    f8: String.fromCodePoint(0x1F025),
};

const LABEL_JOKER = {
    none: 'Tanpa joker tipe tambahan',
    'se-set': 'Bunga Merah · 4 musim',
    'fl-set': 'Bunga Hitam · 4 bunga',
    z1: 'Angin Timur',
    z2: 'Angin Selatan',
    z3: 'Angin Barat',
    z4: 'Angin Utara',
    z5: 'Naga Merah',
    z6: 'Naga Hijau',
    z7: 'Naga Putih',
    f1: 'Musim Semi',
    f2: 'Musim Panas',
    f3: 'Musim Gugur',
    f4: 'Musim Dingin',
    f5: 'Bunga Plum',
    f6: 'Bunga Anggrek',
    f7: 'Bunga Krisan',
    f8: 'Bunga Bambu',
};

const LABEL_SUIT = {
    w: 'Wan',
    t: 'Dot / Bulat',
    b: 'Bambu',
};

const KARAKTER_SET = {
    'se-set': ['春', '夏', '秋', '冬'],
    'fl-set': ['梅', '蘭', '菊', '竹'],
};

function infoKartuJoker(code) {
    const kode = String(code || '');

    if (kode === 'se-set') {
        return { aksen: 'bg-amber-500', glif: 'text-amber-600' };
    }

    if (kode === 'fl-set') {
        return { aksen: 'bg-fuchsia-600', glif: 'text-fuchsia-600' };
    }

    if (kode === 'z5') {
        return { aksen: 'bg-rose-500', glif: 'text-rose-600' };
    }

    if (kode === 'z6') {
        return { aksen: 'bg-emerald-600', glif: 'text-emerald-600' };
    }

    if (kode === 'z7') {
        return { aksen: 'bg-slate-300', glif: 'text-white drop-shadow-[0_1px_1px_rgba(71,85,105,0.9)]' };
    }

    const grup = [
        { key: 'w', aksen: 'bg-rose-500', glif: 'text-rose-700' },
        { key: 't', aksen: 'bg-sky-500', glif: 'text-sky-700' },
        { key: 'b', aksen: 'bg-emerald-600', glif: 'text-emerald-700' },
        { key: 'z', aksen: 'bg-violet-600', glif: 'text-violet-700' },
        { key: 'f', aksen: 'bg-fuchsia-600', glif: 'text-fuchsia-700' },
    ].find((item) => item.key === kode[0]);

    return grup ?? { aksen: 'bg-slate-400', glif: 'text-slate-700' };
}

function glifKartuJoker(code) {
    const kode = String(code || '');

    if (['w', 't', 'b'].includes(kode[0])) {
        return kode.slice(1);
    }

    const glyph = GLIF_KARTU_JOKER[kode] ?? String.fromCodePoint(0x1F02B);

    // Paksa tampilan teks untuk naga agar warna merah/hijau/putih konsisten.
    return ['z5', 'z6', 'z7'].includes(kode) ? `${glyph}\uFE0E` : glyph;
}

export function labelJokerOrama(value) {
    const kode = String(value || 'none');

    if (LABEL_JOKER[kode]) {
        return LABEL_JOKER[kode];
    }

    const suit = kode[0];
    const nomor = kode.slice(1);

    if (LABEL_SUIT[suit] && /^[1-9]$/.test(nomor)) {
        return `${nomor} ${LABEL_SUIT[suit]}`;
    }

    return kode;
}

function KartuJokerTile({ value, label, aktif = false, onPilih, disabled = false }) {
    const judul = aktif ? `${label} — kartu ini dianggap JOKER (J)` : `${label} — pilih jadi JOKER (J)`;
    const info = infoKartuJoker(value);
    const karakterSet = KARAKTER_SET[value] ?? null;

    return (
        <button
            type="button"
            onClick={() => onPilih(value)}
            disabled={disabled}
            title={judul}
            aria-label={judul}
            aria-pressed={aktif}
            className={`group relative flex min-w-0 select-none flex-col items-center justify-center overflow-hidden rounded-[7px] border border-[#d8cfb6] bg-gradient-to-b from-[#fffef8] via-[#f7f1de] to-[#e4d9bd] px-1 py-1.5 shadow-[inset_0_1px_0_rgba(255,255,255,0.95),0_3px_0_#bfb395,0_6px_12px_-6px_rgba(15,23,42,0.55)] transition hover:-translate-y-0.5 active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-60 ${aktif ? 'ring-2 ring-amber-500 ring-offset-1' : ''}`}
        >
            <span className={`pointer-events-none absolute inset-x-1 top-1 h-1 rounded-full ${info.aksen} opacity-80`} />
            <span className="pointer-events-none absolute inset-[3px] rounded-[4px] border border-white/70 ring-1 ring-[#d8cfb6]/70" />
            <span className="pointer-events-none relative mt-1.5 flex h-8 w-full items-center justify-center">
                {aktif ? (
                    <span className="font-sans text-[25px] font-black leading-none text-amber-600">J</span>
                ) : karakterSet ? (
                    <span
                        className={`grid h-full w-full max-w-[30px] grid-cols-2 place-items-center text-[10px] font-black leading-none ${info.glif}`}
                        style={{ fontFamily: 'serif' }}
                    >
                        {karakterSet.map((kar) => (
                            <span key={kar}>{kar}</span>
                        ))}
                    </span>
                ) : (
                    <span className={`font-sans leading-none ${info.glif} text-[26px] ${['w', 't', 'b'].includes(String(value)[0]) ? 'font-black tracking-tight' : ''}`}>
                        {glifKartuJoker(value)}
                    </span>
                )}
            </span>
            <span className="relative mt-auto w-full truncate text-center text-[8px] font-bold leading-tight text-slate-500">{label}</span>
            {aktif && (
                <span className="absolute right-1 top-1 rounded bg-amber-500 px-1 py-0.5 text-[7px] font-black uppercase text-white shadow-sm">
                    J
                </span>
            )}
        </button>
    );
}

export default function PilihanJokerOrama({
    nilai = 'none',
    onPilih,
    disabled = false,
    judul = 'Ubin joker hand ini — pilih dulu',
    className = '',
}) {
    const pilih = (value) => {
        if (!disabled) {
            onPilih?.(value);
        }
    };

    return (
        <section className={`rounded-xl border border-amber-200 bg-amber-50/60 p-3 ${className}`}>
            <p className="text-[11px] font-bold uppercase tracking-wide text-amber-800">{judul}</p>
            <p className="mt-1 text-[10px] leading-relaxed text-amber-800/80">
                Kalau memilih satu kartu, keempat kartu jenis itu menjadi joker. Kartu JOKER / huruf J printed tetap dihitung. Maksimal 4 joker per hand. Kalau tidak ada joker tipe ini, pilih <strong>Tanpa joker</strong>.
            </p>
            <div className="mt-2 space-y-3">
                <button
                    type="button"
                    onClick={() => pilih('none')}
                    disabled={disabled}
                    aria-pressed={nilai === 'none'}
                    className={`flex w-full items-center gap-3 rounded-xl border px-3 py-2.5 text-left transition disabled:cursor-not-allowed disabled:opacity-60 ${nilai === 'none' ? 'border-amber-400 bg-amber-100' : 'border-amber-200 bg-white hover:bg-amber-50'}`}
                >
                    <span className="flex h-12 w-9 shrink-0 items-center justify-center rounded-[7px] border border-[#d8cfb6] bg-[#fffef8] text-xl font-black text-amber-600 shadow-sm">J</span>
                    <span className="min-w-0">
                        <span className="block text-xs font-bold text-slate-800">Tanpa joker tipe tambahan</span>
                        <span className="mt-0.5 block text-[9px] leading-relaxed text-slate-500">Kartu printed <strong>JOKER</strong> / huruf <strong>J</strong> tetap dihitung.</span>
                    </span>
                </button>

                <p className="rounded-lg bg-white/60 px-2 py-1.5 text-[9px] leading-relaxed text-amber-800/80">
                    Kartu yang dipilih tampil sebagai <strong>J</strong>; keempat kartu jenis itu dianggap JOKER. Kartu printed JOKER tidak perlu dipilih di sini.
                </p>

                <section>
                    <p className="mb-1.5 text-[10px] font-bold uppercase tracking-wide text-amber-800">Karakter (Wan)</p>
                    <div className="grid grid-cols-5 gap-1.5 sm:grid-cols-9">
                        {Array.from({ length: 9 }, (_, i) => i + 1).map((n) => (
                            <KartuJokerTile key={`w${n}`} value={`w${n}`} label={`${n} Wan`} aktif={nilai === `w${n}`} onPilih={pilih} disabled={disabled} />
                        ))}
                    </div>
                </section>
                <section>
                    <p className="mb-1.5 text-[10px] font-bold uppercase tracking-wide text-amber-800">Bulat / Dot (Tong)</p>
                    <div className="grid grid-cols-5 gap-1.5 sm:grid-cols-9">
                        {Array.from({ length: 9 }, (_, i) => i + 1).map((n) => (
                            <KartuJokerTile key={`t${n}`} value={`t${n}`} label={`${n} Dot / Bulat`} aktif={nilai === `t${n}`} onPilih={pilih} disabled={disabled} />
                        ))}
                    </div>
                </section>
                <section>
                    <p className="mb-1.5 text-[10px] font-bold uppercase tracking-wide text-amber-800">Bambu</p>
                    <div className="grid grid-cols-5 gap-1.5 sm:grid-cols-9">
                        {Array.from({ length: 9 }, (_, i) => i + 1).map((n) => (
                            <KartuJokerTile key={`b${n}`} value={`b${n}`} label={`${n} Bambu`} aktif={nilai === `b${n}`} onPilih={pilih} disabled={disabled} />
                        ))}
                    </div>
                </section>
                <section>
                    <p className="mb-1.5 text-[10px] font-bold uppercase tracking-wide text-amber-800">Angin</p>
                    <div className="grid grid-cols-4 gap-1.5">
                        <KartuJokerTile value="z1" label="Angin Timur" aktif={nilai === 'z1'} onPilih={pilih} disabled={disabled} />
                        <KartuJokerTile value="z2" label="Angin Selatan" aktif={nilai === 'z2'} onPilih={pilih} disabled={disabled} />
                        <KartuJokerTile value="z3" label="Angin Barat" aktif={nilai === 'z3'} onPilih={pilih} disabled={disabled} />
                        <KartuJokerTile value="z4" label="Angin Utara" aktif={nilai === 'z4'} onPilih={pilih} disabled={disabled} />
                    </div>
                </section>
                <section>
                    <p className="mb-1.5 text-[10px] font-bold uppercase tracking-wide text-amber-800">Naga</p>
                    <div className="grid grid-cols-3 gap-1.5">
                        <KartuJokerTile value="z5" label="Naga Merah" aktif={nilai === 'z5'} onPilih={pilih} disabled={disabled} />
                        <KartuJokerTile value="z6" label="Naga Hijau" aktif={nilai === 'z6'} onPilih={pilih} disabled={disabled} />
                        <KartuJokerTile value="z7" label="Naga Putih" aktif={nilai === 'z7'} onPilih={pilih} disabled={disabled} />
                    </div>
                </section>
                <section>
                    <p className="mb-1.5 text-[10px] font-bold uppercase tracking-wide text-amber-800">Satu set bunga</p>
                    <div className="grid grid-cols-2 gap-1.5">
                        <KartuJokerTile value="se-set" label="Bunga Merah · 4 musim" aktif={nilai === 'se-set'} onPilih={pilih} disabled={disabled} />
                        <KartuJokerTile value="fl-set" label="Bunga Hitam · 4 bunga" aktif={nilai === 'fl-set'} onPilih={pilih} disabled={disabled} />
                    </div>
                </section>
                <section>
                    <p className="mb-1.5 text-[10px] font-bold uppercase tracking-wide text-amber-800">Bunga spesifik</p>
                    <div className="grid grid-cols-4 gap-1.5 sm:grid-cols-8">
                        <KartuJokerTile value="f1" label="Musim Semi" aktif={nilai === 'f1'} onPilih={pilih} disabled={disabled} />
                        <KartuJokerTile value="f2" label="Musim Panas" aktif={nilai === 'f2'} onPilih={pilih} disabled={disabled} />
                        <KartuJokerTile value="f3" label="Musim Gugur" aktif={nilai === 'f3'} onPilih={pilih} disabled={disabled} />
                        <KartuJokerTile value="f4" label="Musim Dingin" aktif={nilai === 'f4'} onPilih={pilih} disabled={disabled} />
                        <KartuJokerTile value="f5" label="Bunga Plum" aktif={nilai === 'f5'} onPilih={pilih} disabled={disabled} />
                        <KartuJokerTile value="f6" label="Bunga Anggrek" aktif={nilai === 'f6'} onPilih={pilih} disabled={disabled} />
                        <KartuJokerTile value="f7" label="Bunga Krisan" aktif={nilai === 'f7'} onPilih={pilih} disabled={disabled} />
                        <KartuJokerTile value="f8" label="Bunga Bambu" aktif={nilai === 'f8'} onPilih={pilih} disabled={disabled} />
                    </div>
                </section>
            </div>
            <p className="mt-1.5 text-[10px] leading-relaxed text-amber-800/70">
                <strong>Bunga Merah</strong> = keempat musim (春夏秋冬); <strong>Bunga Hitam</strong> = keempat bunga (梅蘭菊竹). Bunga yang jadi joker tidak dihitung poin bunga.
            </p>
        </section>
    );
}
