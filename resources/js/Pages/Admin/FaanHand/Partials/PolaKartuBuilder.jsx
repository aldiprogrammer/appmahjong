import { useHttp } from '@inertiajs/react';
import { useState } from 'react';

const LANGKAH = [
    { label: 'Nama & faan', deskripsi: 'Beri nama combo dan tentukan nilainya.' },
    { label: 'Syarat', deskripsi: 'Pilih syarat yang harus terpenuhi dari ubin.' },
    { label: 'Coba', deskripsi: 'Uji combo dengan susunan ubin contoh.' },
];

const GRUP_KARTU = [
    { key: 'w', label: 'Wan', aksen: 'bg-rose-50', glif: 'text-rose-700' },
    { key: 't', label: 'Tong', aksen: 'bg-amber-50', glif: 'text-amber-700' },
    { key: 'b', label: 'Bambu', aksen: 'bg-emerald-50', glif: 'text-emerald-700' },
    { key: 'z', label: 'Angin & naga', aksen: 'bg-slate-50', glif: 'text-slate-700' },
    { key: 'f', label: 'Bunga & musim', aksen: 'bg-fuchsia-50', glif: 'text-fuchsia-700' },
    { key: 'j', label: 'Joker', aksen: 'bg-slate-50', glif: 'text-slate-700' },
];

function deretGlif(awal, jumlah, prefiks) {
    return Object.fromEntries(
        Array.from({ length: jumlah }, (_, indeks) => [
            `${prefiks}${indeks + 1}`,
            String.fromCodePoint(awal + indeks),
        ]),
    );
}

const GLIF_KARTU = {
    ...deretGlif(0x1f000, 4, 'z'),
    z5: String.fromCodePoint(0x1f004),
    z6: String.fromCodePoint(0x1f005),
    z7: String.fromCodePoint(0x1f006),
    ...deretGlif(0x1f007, 9, 'w'),
    ...deretGlif(0x1f010, 9, 'b'),
    ...deretGlif(0x1f019, 9, 't'),
    ...deretGlif(0x1f026, 4, 'f'),
    f5: String.fromCodePoint(0x1f022),
    f6: String.fromCodePoint(0x1f023),
    f7: String.fromCodePoint(0x1f024),
    f8: String.fromCodePoint(0x1f025),
    joker: String.fromCodePoint(0x1f02a),
};

function glifKartu(code) {
    const glif = GLIF_KARTU[code] ?? String.fromCodePoint(0x1f02b);

    return code === 'z5' ? `${glif}\uFE0E` : glif;
}

function infoKartu(code) {
    return GRUP_KARTU.find((grup) => grup.key === code?.[0])
        ?? { aksen: 'bg-slate-50', glif: 'text-slate-700' };
}

function klon(value) {
    return JSON.parse(JSON.stringify(value ?? []));
}

function cariPreset(presetSyarat, kunci) {
    for (const kategori of presetSyarat ?? []) {
        const item = (kategori.daftar ?? []).find((syarat) => syarat.kunci === kunci);

        if (item) {
            return { ...item, grup: kategori.kunci };
        }
    }

    return null;
}

function opsiAwal(item) {
    return Object.fromEntries(
        (item.opsi ?? []).map((field) => [
            field.kunci,
            field.tipe === 'syarat' ? [] : field.default,
        ]),
    );
}

function buatSyarat(item) {
    return {
        grup: item.grup,
        kunci: item.kunci,
        opsi: opsiAwal(item),
    };
}

function KartuUji({ code, label, aktif = false, onClick }) {
    const gaya = infoKartu(code);

    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={aktif}
            title={label}
            className={`relative flex h-11 w-8 shrink-0 flex-col items-center justify-center rounded-md border border-[#d8cfb6] bg-gradient-to-b from-[#fffef8] via-[#f7f1de] to-[#e4d9bd] shadow-[inset_0_1px_0_rgba(255,255,255,0.95),0_2px_0_#bfb395] transition hover:-translate-y-0.5 ${aktif ? 'ring-2 ring-emerald-500 ring-offset-1' : ''}`}
        >
            <span className={`text-base leading-none ${gaya.glif}`}>{glifKartu(code)}</span>
            <span className="mt-0.5 text-[8px] font-bold uppercase leading-none text-slate-500">
                {label?.split(' ').pop()}
            </span>
        </button>
    );
}

const PILIHAN_UBIN_TERTENTU = '__ubin_tertentu';

function FieldOpsi({ field, value, onChange, daftarKartu }) {
    const nilai = value ?? field.default;
    const inputClass = 'w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20';
    const pilihan = field.pilihan ?? [];
    const nilaiTeks = nilai === null || nilai === undefined ? '' : String(nilai);
    const daftarPilihan = pilihan.some((item) => String(item.nilai) === nilaiTeks);

    if (field.tipe === 'tile' && pilihan.length > 0) {
        return (
            <div className="block">
                <span className="mb-1 block text-[11px] font-semibold text-slate-600">{field.label}</span>
                <select
                    value={daftarPilihan ? nilaiTeks : PILIHAN_UBIN_TERTENTU}
                    onChange={(event) => onChange(event.target.value === PILIHAN_UBIN_TERTENTU ? (daftarKartu?.[0]?.code ?? '') : event.target.value)}
                    className={inputClass}
                >
                    {pilihan.map((item) => (
                        <option key={String(item.nilai)} value={String(item.nilai)}>{item.label}</option>
                    ))}
                    <option value={PILIHAN_UBIN_TERTENTU}>Ubin tertentu...</option>
                </select>
                {! daftarPilihan && (
                    <select value={nilaiTeks} onChange={(event) => onChange(event.target.value)} className={`${inputClass} mt-1.5`}>
                        {(daftarKartu ?? []).map((kartu) => (
                            <option key={kartu.code} value={kartu.code}>{kartu.label}</option>
                        ))}
                    </select>
                )}
            </div>
        );
    }

    if (field.tipe === 'tile') {
        return (
            <label className="block">
                <span className="mb-1 block text-[11px] font-semibold text-slate-600">{field.label}</span>
                <select value={nilaiTeks} onChange={(event) => onChange(event.target.value)} className={inputClass}>
                    <option value="">Pilih ubin</option>
                    {field.bolehSemua && <option value="any">Semua ubin</option>}
                    {(daftarKartu ?? []).map((kartu) => (
                        <option key={kartu.code} value={kartu.code}>{kartu.label}</option>
                    ))}
                </select>
            </label>
        );
    }

    if (field.tipe === 'select') {
        return (
            <label className="block">
                <span className="mb-1 block text-[11px] font-semibold text-slate-600">{field.label}</span>
                <select value={nilaiTeks} onChange={(event) => onChange(event.target.value)} className={inputClass}>
                    {pilihan.map((item) => (
                        <option key={String(item.nilai)} value={String(item.nilai)}>{item.label}</option>
                    ))}
                </select>
            </label>
        );
    }

    if (field.tipe === 'number') {
        return (
            <label className="block">
                <span className="mb-1 block text-[11px] font-semibold text-slate-600">{field.label}</span>
                <input
                    type="number"
                    min={0}
                    max={field.maks ?? 20}
                    value={nilaiTeks === '' ? 0 : nilaiTeks}
                    onChange={(event) => onChange(event.target.value)}
                    className={inputClass}
                />
            </label>
        );
    }

    if (field.tipe === 'checkbox') {
        return (
            <label className="flex items-center gap-2 text-[11px] font-semibold text-slate-600">
                <input
                    type="checkbox"
                    checked={Boolean(nilai)}
                    onChange={(event) => onChange(event.target.checked)}
                    className="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                />
                {field.label}
            </label>
        );
    }

    return null;
}

export default function PolaKartuBuilder({
    data,
    setData,
    errors,
    aturanMahjongs = [],
    aturanSelectRef,
    kategoriFaans = [],
    presetSyarat = [],
    presetFaan = [],
    daftarKartu = [],
    menggantikanPilihan = [],
}) {
    const [langkahAktif, setLangkahAktif] = useState(0);
    const [kategoriAktif, setKategoriAktif] = useState(presetSyarat[0]?.kunci ?? 'ubin');
    const [ujiTiles, setUjiTiles] = useState([]);
    const [ujiHasil, setUjiHasil] = useState(null);
    const [ujiOpsi, setUjiOpsi] = useState({
        seat_wind: 'z1',
        round_wind: 'z1',
        winning_tile: '',
        self_draw: false,
        concealed: true,
        robbing_kong: false,
        kong_replacement: false,
        last_tile: false,
        double_kong: false,
        bonus_replacement: false,
        heavenly: false,
        earthly: false,
        blessing: false,
    });

    const uji = useHttp({
        tiles: [],
        pola_kartu: '',
        syarat: [],
        opsi: {},
    });

    const daftarSyarat = data.syarat ?? [];
    const kategori = presetSyarat.find((item) => item.kunci === kategoriAktif) ?? presetSyarat[0] ?? { daftar: [] };
    const kategoriTerpilih = kategoriFaans.find((item) => String(item.id) === String(data.id_kategorifaan));
    const adalahLimit = String(kategoriTerpilih?.nama ?? '').toLowerCase().includes('limit');
    const aturanTerpilih = (aturanMahjongs ?? []).find(
        (aturan) => String(aturan.id) === String(data.id_aturanmahjong),
    );
    const adalahPbOrama = aturanTerpilih?.sistem_penilaian === 'pb_orama';

    const ubahPointTanpaJoker = (nilai) => {
        setData('faan', nilai);
        setData('faan_asli', nilai);
    };
    const labelKartu = Object.fromEntries(daftarKartu.map((kartu) => [kartu.code, kartu.label]));

    const pilihPresetFaan = (kode) => {
        const preset = presetFaan.find((item) => item.kode === kode);
        if (! preset) {
            return;
        }

        const kategoriCocok = kategoriFaans.find(
            (item) => String(item.nama ?? '').toLowerCase() === String(preset.kategori ?? '').toLowerCase(),
        );

        setData('nama_faan', preset.nama);
        setData('inggris', preset.inggris);
        setData('kode', preset.kode);
        setData('label_hasil', preset.label_hasil);
        setData('faan', preset.faan);
        setData('faan_asli', preset.faan);
        setData('point_pakai_joker', '');
        setData('pola_kartu', '');
        setData('syarat', preset.syarat ?? []);

        if (kategoriCocok) {
            setData('id_kategorifaan', String(kategoriCocok.id));
        }
    };

    const tambahSyarat = (item, induk = null) => {
        const preset = cariPreset(presetSyarat, item.kunci);

        if (! preset) {
            return;
        }

        const salinan = klon(daftarSyarat);
        const syaratBaru = buatSyarat(preset);

        if (induk === null) {
            salinan.push(syaratBaru);
        } else if (salinan[induk]?.opsi) {
            salinan[induk].opsi.syarat = [...(salinan[induk].opsi.syarat ?? []), syaratBaru];
        }

        setData('syarat', salinan);
    };

    const ubahOpsi = (indeks, kunciField, nilai, induk = null) => {
        const salinan = klon(daftarSyarat);
        const sasaran = induk === null
            ? salinan[indeks]
            : salinan[induk]?.opsi?.syarat?.[indeks];

        if (! sasaran) {
            return;
        }

        sasaran.opsi = { ...(sasaran.opsi ?? {}), [kunciField]: nilai };
        setData('syarat', salinan);
    };

    const hapusSyarat = (indeks, induk = null) => {
        const salinan = klon(daftarSyarat);

        if (induk === null) {
            salinan.splice(indeks, 1);
        } else {
            salinan[induk]?.opsi?.syarat?.splice(indeks, 1);
        }

        setData('syarat', salinan);
    };

    const tambahUbin = (code) => {
        if (ujiTiles.length >= 18) {
            return;
        }

        setUjiTiles([...ujiTiles, code]);
        setUjiHasil(null);
    };

    const jalankanUji = async () => {
        setUjiHasil(null);
        uji.setData('tiles', ujiTiles);
        uji.setData('pola_kartu', data.pola_kartu ?? '');
        uji.setData('syarat', daftarSyarat);
        uji.setData('opsi', ujiOpsi);

        await uji.post('/admin/faan-hands/coba-kombinasi', {
            onSuccess: (hasil) => setUjiHasil(hasil),
            onError: (errs) => setUjiHasil({
                cocok: false,
                message: Object.values(errs)[0] ?? 'Data uji tidak valid.',
            }),
            onNetworkError: () => setUjiHasil({
                cocok: false,
                message: 'Gagal menghubungi server. Coba lagi.',
            }),
        });
    };

    const renderDaftarSyarat = (syarat, induk = null, izinkanBertingkat = true) => (
        <div className="space-y-2">
            {syarat.map((item, indeks) => {
                const preset = cariPreset(presetSyarat, item.kunci);

                return (
                    <div key={`${induk ?? 'utama'}-${indeks}-${item.kunci}`} className="rounded-xl border border-emerald-100 bg-emerald-50/40 p-3">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <p className="text-sm font-semibold text-emerald-900">{preset?.label ?? item.kunci}</p>
                                <p className="mt-0.5 text-xs text-emerald-700/80">{preset?.deskripsi}</p>
                            </div>
                            <button
                                type="button"
                                onClick={() => hapusSyarat(indeks, induk)}
                                className="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg text-rose-500 transition hover:bg-rose-50"
                                aria-label={`Hapus syarat ${preset?.label ?? item.kunci}`}
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        {(preset?.opsi ?? []).length > 0 && (
                            <div className="mt-3 grid gap-2 sm:grid-cols-2">
                                {preset.opsi.map((field) => {
                                    if (field.tipe === 'syarat') {
                                        const anak = item.opsi?.syarat ?? [];
                                        const kategoriAnak = presetSyarat.filter((grup) => grup.kunci !== 'gabungan');

                                        return (
                                            <div key={field.kunci} className="sm:col-span-2">
                                                <p className="mb-1.5 text-[11px] font-semibold text-slate-600">{field.label}</p>
                                                <div className="flex flex-wrap gap-1.5">
                                                    {kategoriAnak.map((grup) => (
                                                        <button
                                                            key={grup.kunci}
                                                            type="button"
                                                            onClick={() => setKategoriAktif(grup.kunci)}
                                                            className="rounded-lg border border-emerald-200 bg-white px-2 py-1 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-50"
                                                        >
                                                            {grup.label}
                                                        </button>
                                                    ))}
                                                </div>
                                                <div className="mt-2 flex flex-wrap gap-1.5">
                                                    {kategoriAnak.flatMap((grup) => (grup.daftar ?? [])
                                                        .filter((opsi) => opsi.kunci !== 'salah_satu')
                                                        .map((opsi) => ({ ...opsi, kategori: grup.label })))
                                                        .map((opsi) => (
                                                            <button
                                                                key={`${opsi.kategori}-${opsi.kunci}`}
                                                                type="button"
                                                                onClick={() => tambahSyarat(opsi, indeks)}
                                                                title={`${opsi.kategori}: ${opsi.label}`}
                                                                className="rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-medium text-slate-600 transition hover:border-emerald-300 hover:text-emerald-700"
                                                            >
                                                                + {opsi.label}
                                                            </button>
                                                        ))}
                                                </div>
                                                {anak.length > 0 && (
                                                    <div className="mt-3">
                                                        {renderDaftarSyarat(anak, indeks, false)}
                                                    </div>
                                                )}
                                            </div>
                                        );
                                    }

                                    return (
                                        <FieldOpsi
                                            key={field.kunci}
                                            field={field}
                                            value={item.opsi?.[field.kunci]}
                                            daftarKartu={daftarKartu}
                                            onChange={(nilai) => ubahOpsi(indeks, field.kunci, nilai, induk)}
                                        />
                                    );
                                })}
                            </div>
                        )}
                    </div>
                );
            })}
        </div>
    );

    const inputClass = (nama) => `w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
        errors[nama] ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
    }`;

    return (
        <div className="space-y-5">
            <div className="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 className="text-sm font-bold text-emerald-900">Buat combo sendiri</h3>
                        <p className="mt-1 text-xs leading-relaxed text-emerald-800/80">
                            Tentukan syaratnya, lalu aplikasi yang menghitung combo ini dari ubin. Ikuti tiga langkah di bawah.
                        </p>
                    </div>
                    <span className="inline-flex w-fit items-center rounded-lg bg-white px-2.5 py-1 text-[11px] font-semibold text-emerald-700 shadow-sm">
                        {daftarSyarat.length} syarat aktif
                    </span>
                </div>

                {presetFaan.length > 0 && (
                    <div className="mt-4">
                        <label htmlFor="preset_faan" className="mb-1.5 block text-xs font-semibold text-emerald-900">
                            Isi otomatis dari daftar standar
                        </label>
                        <select
                            id="preset_faan"
                            value=""
                            onChange={(event) => pilihPresetFaan(event.target.value)}
                            className="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm text-emerald-900 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                        >
                            <option value="">Pilih kondisi tangan — nama, kode, faan, dan syarat terisi otomatis</option>
                            {presetFaan.map((item) => (
                                <option key={item.kode} value={item.kode}>
                                    {item.nama} — {item.inggris}
                                </option>
                            ))}
                        </select>
                        <p className="mt-1.5 text-[11px] leading-relaxed text-emerald-800/70">
                            Tidak perlu mengetik kode. Pilih dari daftar, lalu sesuaikan bila perlu.
                        </p>
                    </div>
                )}

                <div className="mt-4 grid gap-2 sm:grid-cols-3">
                    {LANGKAH.map((langkah, indeks) => (
                        <button
                            key={langkah.label}
                            type="button"
                            onClick={() => setLangkahAktif(indeks)}
                            className={`flex items-center gap-2 rounded-xl border px-3 py-2.5 text-left transition ${
                                langkahAktif === indeks
                                    ? 'border-emerald-600 bg-emerald-600 text-white shadow-sm'
                                    : 'border-emerald-100 bg-white text-emerald-800 hover:bg-emerald-50'
                            }`}
                        >
                            <span className={`flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold ${
                                langkahAktif === indeks ? 'bg-white text-emerald-700' : 'bg-emerald-100 text-emerald-700'
                            }`}>
                                {indeks + 1}
                            </span>
                            <span className="min-w-0">
                                <span className="block truncate text-xs font-bold">{langkah.label}</span>
                                <span className={`block truncate text-[10px] ${langkahAktif === indeks ? 'text-emerald-100' : 'text-emerald-700/70'}`}>
                                    {langkah.deskripsi}
                                </span>
                            </span>
                        </button>
                    ))}
                </div>
            </div>

            {langkahAktif === 0 && (
                <div className="space-y-5">
                    <div className="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label htmlFor="id_aturanmahjong" className="mb-1.5 block text-sm font-medium text-slate-700">
                                Aturan Mahjong <span className="text-rose-500">*</span>
                            </label>
                            <select
                                id="id_aturanmahjong"
                                ref={aturanSelectRef}
                                value={data.id_aturanmahjong}
                                onChange={(event) => setData('id_aturanmahjong', event.target.value)}
                                required
                                className={inputClass('id_aturanmahjong')}
                            >
                                <option value="">Pilih aturan mahjong</option>
                                {aturanMahjongs.map((aturan) => (
                                    <option key={aturan.id} value={aturan.id}>
                                        {aturan.kode} — {aturan.nama_aturan}
                                    </option>
                                ))}
                            </select>
                            {aturanMahjongs.length === 0 && (
                                <p className="mt-1.5 text-xs text-amber-600">
                                    Belum ada Aturan Mahjong. Tambahkan terlebih dahulu di menu Aturan Mahjong.
                                </p>
                            )}
                            {errors.id_aturanmahjong && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.id_aturanmahjong}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="id_kategorifaan" className="mb-1.5 block text-sm font-medium text-slate-700">
                                Kategori Faan <span className="text-rose-500">*</span>
                            </label>
                            <select
                                id="id_kategorifaan"
                                value={data.id_kategorifaan}
                                onChange={(event) => setData('id_kategorifaan', event.target.value)}
                                required
                                className={inputClass('id_kategorifaan')}
                            >
                                <option value="">Pilih kategori faan</option>
                                {kategoriFaans.map((kategoriFaan) => (
                                    <option key={kategoriFaan.id} value={kategoriFaan.id}>
                                        {kategoriFaan.nama}
                                    </option>
                                ))}
                            </select>
                            {kategoriFaans.length === 0 && (
                                <p className="mt-1.5 text-xs text-amber-600">
                                    Belum ada Kategori Faan. Tambahkan terlebih dahulu di menu Kategori Faan.
                                </p>
                            )}
                            {errors.id_kategorifaan && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.id_kategorifaan}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="nama_faan" className="mb-1.5 block text-sm font-medium text-slate-700">
                                Nama Combo <span className="text-rose-500">*</span>
                            </label>
                            <input
                                id="nama_faan"
                                type="text"
                                value={data.nama_faan}
                                onChange={(event) => setData('nama_faan', event.target.value)}
                                placeholder="Misal: Naga Kembar"
                                autoComplete="off"
                                required
                                className={inputClass('nama_faan')}
                            />
                            {errors.nama_faan && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.nama_faan}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="inggris" className="mb-1.5 block text-sm font-medium text-slate-700">
                                Nama Inggris <span className="text-rose-500">*</span>
                            </label>
                            <input
                                id="inggris"
                                type="text"
                                value={data.inggris}
                                onChange={(event) => setData('inggris', event.target.value)}
                                placeholder="Misal: Twin Dragons"
                                autoComplete="off"
                                required
                                className={inputClass('inggris')}
                            />
                            {errors.inggris && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.inggris}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="faan" className="mb-1.5 block text-sm font-medium text-slate-700">
                                {adalahPbOrama ? 'Point tanpa joker' : adalahLimit ? 'Batas faan' : 'Faan'} <span className="text-rose-500">*</span>
                            </label>
                            <input
                                id="faan"
                                type="number"
                                min={0}
                                value={data.faan}
                                onChange={(event) => (
                                    adalahPbOrama
                                        ? ubahPointTanpaJoker(event.target.value)
                                        : setData('faan', event.target.value)
                                )}
                                placeholder={adalahPbOrama ? 'Contoh: 3' : 'Contoh: 8'}
                                required
                                className={inputClass('faan')}
                            />
                            {adalahLimit && ! adalahPbOrama && (
                                <p className="mt-1.5 text-xs text-amber-600">
                                    Kategori Limit hand: nilai ini menjadi batas, bukan tambahan faan.
                                </p>
                            )}
                            {adalahPbOrama && (
                                <p className="mt-1.5 text-xs text-slate-500">
                                    Nilai point saat tangan tidak memakai joker.
                                </p>
                            )}
                            {errors.faan && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.faan}</p>
                            )}
                        </div>

                        {adalahPbOrama && (
                            <div>
                                <label htmlFor="point_pakai_joker" className="mb-1.5 block text-sm font-medium text-slate-700">
                                    Point pakai joker
                                </label>
                                <input
                                    id="point_pakai_joker"
                                    type="number"
                                    min={0}
                                    value={data.point_pakai_joker ?? ''}
                                    onChange={(event) => setData('point_pakai_joker', event.target.value)}
                                    placeholder="Kosongkan = ikut tanpa joker"
                                    className={inputClass('point_pakai_joker')}
                                />
                                <p className="mt-1.5 text-xs text-slate-500">
                                    Nilai point saat tangan memakai joker. Jika dikosongkan, dipakai nilai tanpa joker.
                                </p>
                                {errors.point_pakai_joker && (
                                    <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.point_pakai_joker}</p>
                                )}
                            </div>
                        )}

                        {! adalahPbOrama && (
                            <div>
                                <label htmlFor="faan_asli" className="mb-1.5 block text-sm font-medium text-slate-700">
                                    Faan Asli <span className="text-rose-500">*</span>
                                </label>
                                <input
                                    id="faan_asli"
                                    type="number"
                                    min={0}
                                    value={data.faan_asli}
                                    onChange={(event) => setData('faan_asli', event.target.value)}
                                    placeholder="Contoh: 8"
                                    required
                                    className={inputClass('faan_asli')}
                                />
                                {errors.faan_asli && (
                                    <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.faan_asli}</p>
                                )}
                            </div>
                        )}
                    </div>

                    <div className="grid gap-5 rounded-2xl border border-slate-200 bg-slate-50/60 p-4 sm:grid-cols-2">
                        <div>
                            <label htmlFor="kode" className="mb-1.5 block text-sm font-medium text-slate-700">
                                Kode Aturan
                            </label>
                            <input
                                id="kode"
                                type="text"
                                value={data.kode ?? ''}
                                onChange={(event) => setData('kode', event.target.value)}
                                placeholder="Misal: full flush"
                                autoComplete="off"
                                className={inputClass('kode')}
                            />
                            {errors.kode && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.kode}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="label_hasil" className="mb-1.5 block text-sm font-medium text-slate-700">
                                Label Hasil
                            </label>
                            <input
                                id="label_hasil"
                                type="text"
                                value={data.label_hasil ?? ''}
                                onChange={(event) => setData('label_hasil', event.target.value)}
                                placeholder="Misal: 清一色 (Full Flush)"
                                autoComplete="off"
                                className={inputClass('label_hasil')}
                            />
                            {errors.label_hasil && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.label_hasil}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="kelompok_eksklusif" className="mb-1.5 block text-sm font-medium text-slate-700">
                                Kelompok Eksklusif
                            </label>
                            <input
                                id="kelompok_eksklusif"
                                type="text"
                                value={data.kelompok_eksklusif ?? ''}
                                onChange={(event) => setData('kelompok_eksklusif', event.target.value)}
                                placeholder="Misal: warna"
                                autoComplete="off"
                                className={inputClass('kelompok_eksklusif')}
                            />
                        </div>

                        <div className="sm:col-span-2">
                            <label className="mb-1.5 block text-sm font-medium text-slate-700">
                                Menggantikan <span className="font-normal text-slate-400">(centang aturan lain yang tidak boleh dihitung lagi kalau aturan ini match)</span>
                            </label>
                            {menggantikanPilihan.length === 0 ? (
                                <p className="rounded-lg border border-dashed border-slate-200 bg-white px-3 py-2 text-xs text-slate-400">
                                    Belum ada aturan lain untuk dipilih.
                                </p>
                            ) : (
                                <div className="grid max-h-44 gap-1 overflow-y-auto rounded-lg border border-slate-200 bg-white p-2 sm:grid-cols-2">
                                    {menggantikanPilihan
                                        .filter((pilihan) =>
                                            pilihan.id_aturanmahjong === String(data.id_aturanmahjong ?? '') &&
                                            pilihan.kode !== (data.kode ?? '')
                                        )
                                        .map((pilihan) => {
                                            const terpilih = (Array.isArray(data.menggantikan) ? data.menggantikan : []).includes(pilihan.kode);

                                            return (
                                                <label
                                                    key={pilihan.kode}
                                                    className={`flex items-start gap-2 rounded-md px-2 py-1.5 text-xs transition ${terpilih ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-50'}`}
                                                >
                                                    <input
                                                        type="checkbox"
                                                        checked={terpilih}
                                                        onChange={(event) => {
                                                            const sekarang = Array.isArray(data.menggantikan) ? data.menggantikan : [];
                                                            const nilai = event.target.checked
                                                                ? [...sekarang, pilihan.kode]
                                                                : sekarang.filter((kode) => kode !== pilihan.kode);

                                                            setData('menggantikan', nilai);
                                                        }}
                                                        className="mt-0.5 h-3.5 w-3.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                    />
                                                    <span className="min-w-0">
                                                        <span className="block font-medium">{pilihan.nama}</span>
                                                        <span className="block truncate text-[10px] text-slate-400">{pilihan.kode}</span>
                                                    </span>
                                                </label>
                                            );
                                        })}
                                </div>
                            )}
                            {errors.menggantikan && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.menggantikan}</p>
                            )}
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-6 rounded-2xl border border-slate-200 bg-slate-50/60 p-4">
                        <label className="flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input
                                type="checkbox"
                                checked={Boolean(data.is_active ?? true)}
                                onChange={(event) => setData('is_active', event.target.checked)}
                                className="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                            />
                            Aturan aktif
                        </label>
                        <label className="flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input
                                type="checkbox"
                                checked={Boolean(data.per_kejadian ?? false)}
                                onChange={(event) => setData('per_kejadian', event.target.checked)}
                                className="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                            />
                            Per kejadian
                        </label>
                    </div>

                    <div className="flex justify-end">
                        <button
                            type="button"
                            onClick={() => setLangkahAktif(1)}
                            className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"
                        >
                            Lanjut ke syarat
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="m9 5 7 7-7 7" />
                            </svg>
                        </button>
                    </div>
                </div>
            )}

            {langkahAktif === 1 && (
                <div className="space-y-5">
                    <div className="flex flex-wrap gap-2">
                        {presetSyarat.map((grup) => (
                            <button
                                key={grup.kunci}
                                type="button"
                                onClick={() => setKategoriAktif(grup.kunci)}
                                className={`rounded-xl border px-3 py-2 text-xs font-semibold transition ${
                                    kategoriAktif === grup.kunci
                                        ? 'border-emerald-600 bg-emerald-600 text-white'
                                        : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-300 hover:text-emerald-700'
                                }`}
                            >
                                {grup.label}
                            </button>
                        ))}
                    </div>

                    <div>
                        <p className="mb-2 text-xs text-slate-500">{kategori.deskripsi}</p>
                        <div className="grid gap-2 sm:grid-cols-2">
                            {(kategori.daftar ?? []).map((item) => (
                                <button
                                    key={item.kunci}
                                    type="button"
                                    onClick={() => tambahSyarat(item)}
                                    className="flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-3 text-left transition hover:border-emerald-300 hover:bg-emerald-50/40"
                                >
                                    <span className="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                        <svg xmlns="http://www.w3.org/2000/svg" className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" strokeWidth={2.4} stroke="currentColor">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M12 5v14M5 12h14" />
                                        </svg>
                                    </span>
                                    <span className="min-w-0">
                                        <span className="block text-sm font-semibold text-slate-800">{item.label}</span>
                                        <span className="mt-0.5 block text-xs leading-relaxed text-slate-500">{item.deskripsi}</span>
                                    </span>
                                </button>
                            ))}
                        </div>
                    </div>

                    <div>
                        <div className="mb-2 flex items-center justify-between gap-3">
                            <h4 className="text-sm font-semibold text-slate-800">Syarat dipilih</h4>
                            <span className="text-[11px] text-slate-500">Semua syarat harus terpenuhi</span>
                        </div>
                        {daftarSyarat.length === 0 ? (
                            <div className="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center">
                                <p className="text-sm font-medium text-slate-600">Belum ada syarat dipilih.</p>
                                <p className="mt-1 text-xs text-slate-500">Klik salah satu syarat di atas, atau isi susunan kartu di bawah.</p>
                            </div>
                        ) : (
                            renderDaftarSyarat(daftarSyarat)
                        )}
                        {errors.syarat && (
                            <p className="mt-2 text-xs font-medium text-rose-600">{errors.syarat}</p>
                        )}
                    </div>

                    <div>
                        <label htmlFor="pola_kartu" className="mb-1.5 block text-sm font-medium text-slate-700">
                            Susunan kartu tertentu <span className="font-normal text-slate-400">(opsional)</span>
                        </label>
                        <input
                            id="pola_kartu"
                            type="text"
                            value={data.pola_kartu ?? ''}
                            onChange={(event) => setData('pola_kartu', event.target.value)}
                            placeholder="Contoh: pung:z1, chow:w3, chow:w7, pair:t2"
                            autoComplete="off"
                            className={inputClass('pola_kartu')}
                        />
                        <p className="mt-1.5 text-xs leading-relaxed text-slate-500">
                            Bisa digabung dengan syarat di atas. Token: <code>chow</code>, <code>pung</code>, <code>kong</code>, <code>pair</code>. Kode ubin setelah titik dua, misalnya <code>pung:z5</code>.
                        </p>
                        {errors.pola_kartu && (
                            <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.pola_kartu}</p>
                        )}
                    </div>

                    <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                        <button
                            type="button"
                            onClick={() => setLangkahAktif(0)}
                            className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                        >
                            Kembali
                        </button>
                        <button
                            type="button"
                            onClick={() => setLangkahAktif(2)}
                            className="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"
                        >
                            Lanjut ke coba
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="m9 5 7 7-7 7" />
                            </svg>
                        </button>
                    </div>
                </div>
            )}

            {langkahAktif === 2 && (
                <div className="space-y-5">
                    <div className="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <p className="text-xs font-semibold text-slate-700">
                                Susun contoh tangan ({ujiTiles.length}/18 ubin)
                            </p>
                            {ujiTiles.length > 0 && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setUjiTiles([]);
                                        setUjiHasil(null);
                                    }}
                                    className="text-xs font-semibold text-rose-600 transition hover:text-rose-700"
                                >
                                    Kosongkan
                                </button>
                            )}
                        </div>
                        <div className="mt-2 flex min-h-12 flex-wrap gap-1.5">
                            {ujiTiles.length === 0 ? (
                                <span className="text-xs text-slate-500">Ketuk ubin di bawah untuk menambah contoh tangan.</span>
                            ) : (
                                ujiTiles.map((code, indeks) => (
                                    <button
                                        key={`${code}-${indeks}`}
                                        type="button"
                                        onClick={() => {
                                            const salinan = [...ujiTiles];
                                            salinan.splice(indeks, 1);
                                            setUjiTiles(salinan);
                                            setUjiHasil(null);
                                        }}
                                        title={`Hapus ${labelKartu[code] ?? code}`}
                                    >
                                        <KartuUji code={code} label={labelKartu[code] ?? code} />
                                    </button>
                                ))
                            )}
                        </div>
                    </div>

                    <div className="space-y-3">
                        {GRUP_KARTU.map((grup) => {
                            const kartuGrup = daftarKartu.filter((kartu) => kartu.code?.[0] === grup.key);

                            if (kartuGrup.length === 0) {
                                return null;
                            }

                            return (
                                <div key={grup.key}>
                                    <p className="mb-1.5 text-[11px] font-bold uppercase tracking-wide text-slate-500">{grup.label}</p>
                                    <div className="flex flex-wrap gap-1.5">
                                        {kartuGrup.map((kartu) => (
                                            <KartuUji
                                                key={kartu.code}
                                                code={kartu.code}
                                                label={kartu.label}
                                                onClick={() => tambahUbin(kartu.code)}
                                            />
                                        ))}
                                    </div>
                                </div>
                            );
                        })}
                    </div>

                    <div className="grid gap-3 rounded-xl border border-slate-200 bg-white p-3 sm:grid-cols-2">
                        <label className="block">
                            <span className="mb-1 block text-[11px] font-semibold text-slate-600">Angin duduk</span>
                            <select
                                value={ujiOpsi.seat_wind}
                                onChange={(event) => setUjiOpsi({ ...ujiOpsi, seat_wind: event.target.value })}
                                className="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            >
                                <option value="z1">Timur</option>
                                <option value="z2">Selatan</option>
                                <option value="z3">Barat</option>
                                <option value="z4">Utara</option>
                            </select>
                        </label>

                        <label className="block">
                            <span className="mb-1 block text-[11px] font-semibold text-slate-600">Angin putaran</span>
                            <select
                                value={ujiOpsi.round_wind}
                                onChange={(event) => setUjiOpsi({ ...ujiOpsi, round_wind: event.target.value })}
                                className="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            >
                                <option value="z1">Timur</option>
                                <option value="z2">Selatan</option>
                                <option value="z3">Barat</option>
                                <option value="z4">Utara</option>
                            </select>
                        </label>

                        <label className="block">
                            <span className="mb-1 block text-[11px] font-semibold text-slate-600">Ubin kemenangan</span>
                            <select
                                value={ujiOpsi.winning_tile}
                                onChange={(event) => setUjiOpsi({ ...ujiOpsi, winning_tile: event.target.value })}
                                className="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            >
                                <option value="">Tidak ditentukan</option>
                                {daftarKartu.map((kartu) => (
                                    <option key={kartu.code} value={kartu.code}>{kartu.label}</option>
                                ))}
                            </select>
                        </label>

                        {[
                            ['self_draw', 'Tarik sendiri'],
                            ['concealed', 'Tertutup'],
                            ['robbing_kong', 'Rebut Kong'],
                            ['kong_replacement', 'Ganti Kong'],
                            ['last_tile', 'Kartu terakhir'],
                            ['double_kong', 'Kong ganda'],
                            ['bonus_replacement', 'Ganti bunga'],
                            ['heavenly', 'Menang dari tangan awal'],
                            ['earthly', 'Menang di giliran pertama'],
                            ['blessing', 'Menang buangan putaran pertama'],
                        ].map(([kunci, label]) => (
                            <label key={kunci} className="flex items-center gap-2 text-xs font-medium text-slate-700">
                                <input
                                    type="checkbox"
                                    checked={ujiOpsi[kunci]}
                                    onChange={(event) => setUjiOpsi({ ...ujiOpsi, [kunci]: event.target.checked })}
                                    className="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                />
                                {label}
                            </label>
                        ))}
                    </div>

                    <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                        <button
                            type="button"
                            onClick={() => setLangkahAktif(1)}
                            className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                        >
                            Kembali
                        </button>
                        <button
                            type="button"
                            onClick={jalankanUji}
                            disabled={uji.processing || ujiTiles.length === 0}
                            className="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {uji.processing && (
                                <svg className="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                    <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                                </svg>
                            )}
                            {uji.processing ? 'Menguji...' : 'Coba combo'}
                        </button>
                    </div>

                    {ujiHasil && (
                        <div className={`rounded-xl border p-4 ${
                            ujiHasil.cocok
                                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                : 'border-amber-200 bg-amber-50 text-amber-800'
                        }`}>
                            <p className="text-sm font-semibold">
                                {ujiHasil.cocok ? 'Combo kena.' : 'Combo belum kena.'}
                            </p>
                            <p className="mt-1 text-xs leading-relaxed">{ujiHasil.message}</p>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}
