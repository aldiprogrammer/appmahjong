const GAYA_KURSI = [
    {
        avatar: 'bg-emerald-500',
        soft: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        bar: 'bg-emerald-500',
    },
    {
        avatar: 'bg-sky-500',
        soft: 'bg-sky-50 text-sky-700 ring-sky-200',
        bar: 'bg-sky-500',
    },
    {
        avatar: 'bg-cyan-500',
        soft: 'bg-cyan-50 text-cyan-700 ring-cyan-200',
        bar: 'bg-cyan-500',
    },
    {
        avatar: 'bg-violet-500',
        soft: 'bg-violet-50 text-violet-700 ring-violet-200',
        bar: 'bg-violet-500',
    },
];

const NOMOR_KURSI = [0, 1, 2, 3];

function TrophyIcon({ className = 'h-3.5 w-3.5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0" />
        </svg>
    );
}

function ChevronIcon({ className = 'h-3.5 w-3.5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={2.3} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
        </svg>
    );
}

function satuanHand(item) {
    if (item?.satuan) {
        return item.satuan;
    }

    if (item?.mode === 'pb_orama') {
        return 'poin ORAMA';
    }

    if (item?.mode === 'mcr') {
        return 'fan';
    }

    return 'faan';
}

function formatJam(nilai) {
    if (!nilai) {
        return '';
    }

    const tanggal = new Date(nilai);

    if (Number.isNaN(tanggal.getTime())) {
        return '';
    }

    return `${String(tanggal.getHours()).padStart(2, '0')}.${String(tanggal.getMinutes()).padStart(2, '0')}`;
}

function GrafikFaan({ daftar, satuan }) {
    if (daftar.length < 2) {
        return null;
    }

    const nilai = daftar.map((item) => Number(item.faan ?? 0));
    const tertinggi = Math.max(...nilai);
    const terendah = Math.min(...nilai);

    if (tertinggi === terendah && tertinggi === 0) {
        return null;
    }

    const lebar = 320;
    const tinggi = 64;
    const padX = 8;
    const padY = 10;
    const rentang = tertinggi - terendah || 1;
    const titik = nilai.map((angka, index) => {
        const x = padX + (index / (nilai.length - 1)) * (lebar - padX * 2);
        const y = tinggi - padY - ((angka - terendah) / rentang) * (tinggi - padY * 2);

        return { x, y };
    });
    const garis = titik.map(({ x, y }) => `${x.toFixed(1)},${y.toFixed(1)}`).join(' ');
    const area = `${padX},${tinggi} ${garis} ${lebar - padX},${tinggi}`;
    const terakhir = titik[titik.length - 1];

    return (
        <div className="px-4 pt-3">
            <p className="text-[10px] font-bold uppercase tracking-wide text-slate-400">Grafik {satuan} tiap hand</p>
            <svg viewBox={`0 0 ${lebar} ${tinggi}`} className="mt-1 h-auto w-full" role="img" aria-label={`Grafik ${satuan} tiap hand`}>
                <polygon points={area} fill="rgb(16 185 129 / 0.10)" />
                {nilai.map((angka, index) => (
                    <line
                        key={`grid-${index}`}
                        x1={titik[index].x}
                        x2={titik[index].x}
                        y1={padY}
                        y2={tinggi - padY}
                        stroke="rgb(16 185 129 / 0.10)"
                        strokeWidth="1"
                    />
                ))}
                <polyline
                    points={garis}
                    fill="none"
                    stroke="#059669"
                    strokeWidth="2.25"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                />
                {titik.map(({ x, y }, index) => (
                    <circle
                        key={`dot-${index}`}
                        cx={x}
                        cy={y}
                        r={index === titik.length - 1 ? 3.6 : 2.4}
                        fill={index === titik.length - 1 ? '#059669' : '#ffffff'}
                        stroke="#059669"
                        strokeWidth="1.5"
                    />
                ))}
                <circle cx={terakhir.x} cy={terakhir.y} r="7" fill="rgb(5 150 105 / 0.12)" />
            </svg>
        </div>
    );
}

export default function DaftarHand({
    riwayatHand = [],
    kursi = [],
    pratinjau = null,
    onDetail = null,
    catatan = '',
    className = '',
}) {
    const daftarTersimpan = Array.isArray(riwayatHand) ? riwayatHand : [];
    const daftarLengkap = daftarTersimpan.map((item, index) => ({
        ...item,
        nomor: item.nomor ?? index + 1,
    }));

    const handPratinjau = pratinjau
        ? {
            ...pratinjau,
            id: 'pratinjau',
            nomor: daftarLengkap.length + 1,
            dibuat: new Date().toISOString(),
            pratinjau: true,
        }
        : null;

    const semuaHand = handPratinjau ? [...daftarLengkap, handPratinjau] : daftarLengkap;
    const urutanBaruDulu = [...semuaHand].reverse();
    const adaHand = semuaHand.length > 0;
    const satuanTerakhir = satuanHand(semuaHand[semuaHand.length - 1]);

    return (
        <section
            className={`overflow-hidden rounded-2xl border border-emerald-100 bg-white shadow-sm ${className}`}
            aria-label="Riwayat hand di meja ini"
        >
            <div className="flex items-center justify-between gap-2.5 px-4 pt-4">
                <div className="min-w-0">
                    <h2 className="text-sm font-black leading-tight text-slate-800">Daftar Hand</h2>
                    <p className="mt-0.5 text-[10px] font-medium text-slate-500">
                        {adaHand ? `${semuaHand.length} hand · terbaru di atas` : 'Belum ada hand tercatat'}
                    </p>
                </div>
            </div>

            {adaHand && (
                <GrafikFaan daftar={semuaHand} satuan={satuanTerakhir} />
            )}

            {adaHand && (
                <div
                    className="sticky top-0 z-[2] mt-3 grid grid-cols-4 gap-1.5 border-b border-emerald-50 bg-white px-4 pb-2.5 pt-2"
                    aria-hidden="true"
                >
                    {NOMOR_KURSI.map((indeks) => {
                        const pemain = kursi?.[indeks] ?? null;
                        const gaya = GAYA_KURSI[indeks];
                        const nama = (pemain?.nama ?? '').trim();
                        const namaDepan = nama.split(/\s+/)[0] ?? '';
                        const inisial = namaDepan ? namaDepan.charAt(0).toUpperCase() : '–';

                        return (
                            <div key={indeks} className="flex min-w-0 flex-col items-center gap-1 text-center">
                                <span
                                    className={`flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[12px] font-black leading-none text-white ${pemain ? gaya.avatar : 'bg-slate-200 text-slate-400'}`}
                                    title={nama || 'Kursi kosong'}
                                >
                                    {inisial}
                                </span>
                                <span
                                    className={`w-full min-w-0 truncate text-[11px] font-bold leading-tight ${pemain ? 'text-slate-700' : 'text-slate-300'}`}
                                    title={nama || 'Kursi kosong'}
                                >
                                    {namaDepan || 'Kosong'}
                                </span>
                                {pemain?.dealer && (
                                    <span className="rounded-full bg-emerald-50 px-1.5 text-[8px] font-black uppercase leading-4 tracking-wide text-emerald-700 ring-1 ring-emerald-100">
                                        Dealer
                                    </span>
                                )}
                            </div>
                        );
                    })}
                </div>
            )}

            {!adaHand ? (
                <div className="px-4 pb-4 pt-1">
                    <div className="flex flex-col items-center justify-center gap-2 rounded-2xl border border-dashed border-emerald-200 bg-emerald-50/30 px-4 py-6 text-center">
                        <span className="flex h-11 w-11 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                            <TrophyIcon className="h-5 w-5" />
                        </span>
                        <p className="max-w-[28ch] text-[11px] font-semibold leading-snug text-slate-600">
                            Hand pertama muncul di sini setelah kamu menekan Selesai di Siapa yang Menang.
                        </p>
                    </div>
                </div>
            ) : (
                <ol className="flex flex-col">
                    {urutanBaruDulu.map((item, index) => {
                        const gayaPemenang = GAYA_KURSI[item.kursi] ?? GAYA_KURSI[0];
                        const faan = Number(item.faan ?? 0);
                        const points = Number(item.points ?? 0);
                        const satuan = satuanHand(item);
                        const jam = formatJam(item.dibuat);
                        const pemenang = Boolean(item.nama_pemenang);
                        const bisaDetail = Boolean(onDetail) && !item.pratinjau;

                        return (
                            <li
                                key={`${item.id ?? item.nomor ?? index}-${index}`}
                                className={`border-b border-emerald-50 px-4 pb-2.5 pt-3 last:border-b-0 ${item.pratinjau ? 'bg-emerald-50/40' : ''}`}
                                data-testid="hand-row"
                            >
                                <div className="flex items-center gap-2">
                                    <span className="w-7 shrink-0 text-[11px] font-bold text-slate-400 tabular-nums">
                                        #{item.nomor}
                                    </span>
                                    {pemenang ? (
                                        <span
                                            className={`flex h-6 w-6 shrink-0 items-center justify-center rounded-lg ring-1 ${gayaPemenang.soft}`}
                                        >
                                            <TrophyIcon className="h-3.5 w-3.5" />
                                        </span>
                                    ) : (
                                        <span className="h-2.5 w-2.5 shrink-0 rounded-full bg-slate-200" />
                                    )}
                                    <span className="min-w-0 flex-1 truncate text-[13px] leading-snug text-slate-800">
                                        <span className="font-bold">{item.nama_pemenang ?? 'Pemenang'}</span>
                                        <span className="ml-1 text-[11px] font-medium text-slate-500">
                                            menang · {item.concealed ? 'Concealed' : 'Exposed'}
                                        </span>
                                    </span>
                                    {item.pratinjau && (
                                        <span className="shrink-0 rounded-full bg-emerald-600 px-1.5 py-0.5 text-[8px] font-black uppercase tracking-wide text-white">
                                            Saat ini
                                        </span>
                                    )}
                                    <span className="shrink-0 whitespace-nowrap rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-extrabold text-emerald-700 ring-1 ring-emerald-100 tabular-nums">
                                        {faan} {satuan}
                                    </span>
                                </div>

                                <div className="mt-2 grid grid-cols-4 gap-1.5 text-center tabular-nums">
                                    {NOMOR_KURSI.map((indeks) => {
                                        const gaya = GAYA_KURSI[indeks];
                                        const pemenangKursi = item.kursi === indeks;
                                        const poinKursi = Number(item.pembagian?.[indeks] ?? (pemenangKursi ? points : 0));
                                        const dapatPoin = poinKursi > 0;
                                        const pembuangKursi = ! pemenangKursi
                                            && item.kursi_pembuang != null
                                            && Number(item.kursi_pembuang) === indeks;
                                        const labelKursi = pemenangKursi
                                            ? (dapatPoin ? `+${poinKursi}` : 'Menang')
                                            : (dapatPoin ? `+${poinKursi}` : (pembuangKursi ? '0' : '–'));

                                        return (
                                            <span
                                                key={indeks}
                                                title={pembuangKursi ? 'Pembuang: 0 poin' : undefined}
                                                className={`relative grid h-8 place-items-center overflow-hidden rounded-full whitespace-nowrap ${
                                                    pemenangKursi
                                                        ? dapatPoin
                                                            ? 'bg-emerald-600 text-[13px] font-extrabold text-white'
                                                            : 'bg-emerald-50 text-[11px] font-extrabold text-emerald-700'
                                                        : dapatPoin
                                                            ? 'bg-emerald-50 text-[12px] font-extrabold text-emerald-700 ring-1 ring-emerald-100'
                                                            : pembuangKursi
                                                                ? 'bg-slate-100 text-[12px] font-extrabold text-slate-600 ring-1 ring-slate-200'
                                                                : 'bg-slate-50 text-[11px] font-semibold text-slate-300'
                                                }`}
                                            >
                                                {labelKursi}
                                                <i
                                                    aria-hidden="true"
                                                    className={`absolute bottom-0 left-1/2 h-[3px] w-5 -translate-x-1/2 rounded-full ${gaya.bar} ${pemenangKursi || dapatPoin ? 'opacity-90' : pembuangKursi ? 'opacity-50' : 'opacity-25'}`}
                                                />
                                            </span>
                                        );
                                    })}
                                </div>

                                <div className="mt-1.5 flex items-center justify-between gap-2 text-[11px] text-slate-500">
                                    <span className="min-w-0 truncate">
                                        {[jam, item.nama_aturan].filter(Boolean).join(' · ') || 'Hand selesai'}
                                    </span>
                                    {bisaDetail ? (
                                        <button
                                            type="button"
                                            onClick={() => onDetail(item)}
                                            className="inline-flex min-h-8 shrink-0 items-center gap-0.5 font-bold text-emerald-700 transition hover:text-emerald-800"
                                        >
                                            Detail
                                            <ChevronIcon />
                                        </button>
                                    ) : (
                                        <span className="shrink-0 text-[10px] font-medium text-slate-400">
                                            {item.pratinjau ? 'Belum disimpan' : ''}
                                        </span>
                                    )}
                                </div>
                            </li>
                        );
                    })}
                </ol>
            )}

            {catatan && (
                <p className="border-t border-emerald-50 bg-emerald-50/30 px-4 py-2.5 text-[10px] leading-relaxed text-slate-500">
                    {catatan}
                </p>
            )}
        </section>
    );
}
