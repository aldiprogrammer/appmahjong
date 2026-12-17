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

const polaTitik = {
    1: { baris: 3, kolom: 3, posisi: [[2, 2]] },
    2: { baris: 3, kolom: 3, posisi: [[1, 2], [3, 2]] },
    3: { baris: 3, kolom: 3, posisi: [[1, 1], [2, 2], [3, 3]] },
    4: { baris: 3, kolom: 3, posisi: [[1, 1], [1, 3], [3, 1], [3, 3]] },
    5: { baris: 3, kolom: 3, posisi: [[1, 1], [1, 3], [2, 2], [3, 1], [3, 3]] },
    6: { baris: 3, kolom: 3, posisi: [[1, 1], [2, 1], [3, 1], [1, 3], [2, 3], [3, 3]] },
    7: { baris: 3, kolom: 3, posisi: [[1, 2], [2, 1], [2, 2], [2, 3], [3, 1], [3, 2], [3, 3]] },
    8: { baris: 2, kolom: 4, posisi: [[1, 1], [1, 2], [1, 3], [1, 4], [2, 1], [2, 2], [2, 3], [2, 4]] },
    9: { baris: 3, kolom: 3, posisi: [[1, 1], [1, 2], [1, 3], [2, 1], [2, 2], [2, 3], [3, 1], [3, 2], [3, 3]] },
};

const polaBambu = {
    2: { baris: 2, kolom: 3, posisi: [[1, 2], [2, 2]] },
    3: { baris: 2, kolom: 3, posisi: [[1, 2], [2, 1], [2, 3]] },
    4: { baris: 2, kolom: 2, posisi: [[1, 1], [1, 2], [2, 1], [2, 2]] },
    5: { baris: 3, kolom: 3, posisi: [[1, 1], [1, 3], [2, 2], [3, 1], [3, 3]] },
    6: { baris: 2, kolom: 3, posisi: [[1, 1], [1, 2], [1, 3], [2, 1], [2, 2], [2, 3]] },
    7: { baris: 3, kolom: 3, posisi: [[1, 2], [2, 1], [2, 2], [2, 3], [3, 1], [3, 2], [3, 3]] },
    8: { baris: 2, kolom: 4, posisi: [[1, 1], [1, 2], [1, 3], [1, 4], [2, 1], [2, 2], [2, 3], [2, 4]] },
    9: { baris: 3, kolom: 3, posisi: [[1, 1], [1, 2], [1, 3], [2, 1], [2, 2], [2, 3], [3, 1], [3, 2], [3, 3]] },
};

const angkaHanzi = ['', '一', '二', '三', '四', '五', '六', '七', '八', '九'];
const warnaTitik = ['#1d4ed8', '#15803d', '#dc2626'];
const karakterMusim = ['春', '夏', '秋', '冬'];
const karakterBunga = ['梅', '蘭', '菊', '竹'];

const ubinAnginDanNaga = {
    z1: { karakter: '東', tone: 'text-sky-700' },
    z2: { karakter: '南', tone: 'text-sky-700' },
    z3: { karakter: '西', tone: 'text-sky-700' },
    z4: { karakter: '北', tone: 'text-sky-700' },
    z5: { karakter: '中', tone: 'text-rose-600' },
    z6: { karakter: '發', tone: 'text-emerald-600' },
    z7: { karakter: '', tone: 'text-slate-700' },
};

function BurungBambu() {
    return (
        <svg viewBox="0 0 32 32" className="h-7 w-7" fill="none">
            <ellipse cx="16" cy="19" rx="8" ry="5.5" fill="#15803d" />
            <circle cx="21.5" cy="12" r="4" fill="#15803d" />
            <path d="M25.5 11.5 31 13.5l-5.5 2z" fill="#dc2626" />
            <circle cx="22.6" cy="11" r="0.9" fill="#ffffff" />
            <path d="M9 17c-3 .8-5 3-5.8 6 4-.2 7-1.4 9-3.4" fill="#16a34a" />
            <path d="M13 24.5 11 29M18.5 24.5 20.5 29" stroke="#dc2626" strokeWidth="1.4" strokeLinecap="round" />
        </svg>
    );
}

function WajahUbin({ code }) {
    const kode = String(code || '');
    const suit = kode[0];
    const angka = Number(kode.slice(1));

    if (kode === 'se-set' || kode === 'fl-set') {
        const karakter = kode === 'se-set' ? karakterMusim : karakterBunga;
        const tone = kode === 'se-set' ? 'text-amber-600' : 'text-fuchsia-600';

        return (
            <span
                className={`grid h-full w-full max-w-[30px] grid-cols-2 place-items-center text-[10px] font-black leading-none ${tone}`}
                style={{ fontFamily: 'serif' }}
            >
                {karakter.map((kar) => (
                    <span key={kar}>{kar}</span>
                ))}
            </span>
        );
    }

    if (suit === 'w' && angka >= 1 && angka <= 9) {
        return (
            <span className="flex flex-col items-center leading-none" style={{ fontFamily: 'serif' }}>
                <span className="text-[14px] font-black text-rose-600">{angkaHanzi[angka]}</span>
                <span className="mt-0.5 text-[8px] font-bold text-rose-500">萬</span>
            </span>
        );
    }

    if (suit === 't' && polaTitik[angka]) {
        const pola = polaTitik[angka];

        return (
            <span
                className="grid h-8 w-full max-w-[28px] place-items-center p-0.5"
                style={{
                    gridTemplateColumns: `repeat(${pola.kolom}, minmax(0, 1fr))`,
                    gridTemplateRows: `repeat(${pola.baris}, minmax(0, 1fr))`,
                }}
            >
                {pola.posisi.map(([baris, kolom], index) => (
                    <span
                        key={`${baris}-${kolom}`}
                        className="flex items-center justify-center"
                        style={{ gridArea: `${baris} / ${kolom}` }}
                    >
                        <span
                            className={`rounded-full ${angka === 1 ? 'h-3 w-3' : 'h-1.5 w-1.5'}`}
                            style={{ backgroundColor: warnaTitik[index % warnaTitik.length] }}
                        />
                    </span>
                ))}
            </span>
        );
    }

    if (suit === 'b' && angka >= 1 && angka <= 9) {
        if (angka === 1) {
            return <BurungBambu />;
        }

        const pola = polaBambu[angka];

        return (
            <span
                className="grid h-8 w-full max-w-[28px] place-items-center p-0.5"
                style={{
                    gridTemplateColumns: `repeat(${pola.kolom}, minmax(0, 1fr))`,
                    gridTemplateRows: `repeat(${pola.baris}, minmax(0, 1fr))`,
                }}
            >
                {pola.posisi.map(([baris, kolom], index) => (
                    <span
                        key={`${baris}-${kolom}`}
                        className="flex items-center justify-center"
                        style={{ gridArea: `${baris} / ${kolom}` }}
                    >
                        <span className="relative h-3.5 w-[2.5px] rounded-full bg-gradient-to-b from-emerald-500 via-emerald-600 to-emerald-700 shadow-sm">
                            <span
                                className={`absolute inset-x-0 top-1/2 h-[1px] -translate-y-1/2 ${index % 3 === 1 ? 'bg-rose-300' : 'bg-emerald-200'}`}
                            />
                        </span>
                    </span>
                ))}
            </span>
        );
    }

    if (suit === 'z' && ubinAnginDanNaga[kode]) {
        const { karakter, tone } = ubinAnginDanNaga[kode];

        if (kode === 'z7') {
            return (
                <span className="flex h-8 w-full items-center justify-center">
                    <span className="h-6 w-5 rounded-[3px] border-2 border-sky-700/80" />
                </span>
            );
        }

        return (
            <span
                className={`flex h-8 w-full items-center justify-center text-[20px] font-black leading-none ${tone}`}
                style={{ fontFamily: 'serif' }}
            >
                {karakter}
            </span>
        );
    }

    if (suit === 'f' && angka >= 1 && angka <= 8) {
        const musim = angka <= 4;
        const karakter = musim ? karakterMusim[angka - 1] : karakterBunga[angka - 5];
        const tone = musim ? 'text-amber-600' : 'text-fuchsia-600';

        return (
            <span className="flex flex-col items-center leading-none">
                <span className={`text-[17px] font-black ${tone}`} style={{ fontFamily: 'serif' }}>
                    {karakter}
                </span>
            </span>
        );
    }

    return <span className="text-[18px] font-bold text-slate-700">{kode}</span>;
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
            <span className="pointer-events-none absolute inset-[3px] rounded-[4px] border border-white/70 ring-1 ring-[#d8cfb6]/70" />
            <span className="pointer-events-none relative flex h-8 w-full items-center justify-center">
                {aktif ? (
                    <span className="font-sans text-[25px] font-black leading-none text-amber-600">J</span>
                ) : (
                    <WajahUbin code={value} />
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
