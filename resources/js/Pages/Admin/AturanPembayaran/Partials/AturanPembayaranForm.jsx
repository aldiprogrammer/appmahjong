function FieldAngka({ label, name, data, setData, errors, help, min = 1 }) {
    return (
        <div>
            <label htmlFor={name} className="mb-1.5 block text-sm font-medium text-slate-700">
                {label} <span className="text-rose-500">*</span>
            </label>
            <input
                id={name}
                type="number"
                min={min}
                value={data[name] ?? ''}
                onChange={(event) => setData(name, event.target.value)}
                required
                className={`w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                    errors[name] ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
                }`}
            />
            {help && <p className="mt-1 text-xs text-slate-500">{help}</p>}
            {errors[name] && <p className="mt-1 text-xs font-medium text-rose-600">{errors[name]}</p>}
        </div>
    );
}

function PilihanPola({ judul, pertanyaan, nama, opsi = [], value, onChange, error }) {
    const daftarOpsi = opsi.filter((item) => item.value !== 'manual' || value === 'manual');

    return (
        <div className="rounded-xl border border-slate-200 bg-white p-4">
            <div className="flex flex-wrap items-baseline justify-between gap-2">
                <p className="text-sm font-bold text-slate-800">{judul}</p>
                <p className="text-xs font-medium text-emerald-700">{pertanyaan}</p>
            </div>

            <div className="mt-3 grid gap-2">
                {daftarOpsi.map((item) => {
                    const dipilih = value === item.value;

                    return (
                        <label
                            key={item.value}
                            className={`flex cursor-pointer gap-3 rounded-xl border px-3.5 py-3 transition ${
                                dipilih
                                    ? 'border-emerald-500 bg-emerald-50/70 ring-2 ring-emerald-500/20'
                                    : 'border-slate-200 bg-white hover:border-emerald-200 hover:bg-emerald-50/30'
                            }`}
                        >
                            <input
                                type="radio"
                                name={nama}
                                value={item.value}
                                checked={dipilih}
                                onChange={() => onChange(item)}
                                className="mt-0.5 h-4 w-4 shrink-0 accent-emerald-600"
                            />
                            <span className="min-w-0">
                                <span className="block text-sm font-semibold text-slate-800">{item.label}</span>
                                <span className="mt-1 block text-xs leading-relaxed text-slate-500">{item.deskripsi}</span>
                            </span>
                        </label>
                    );
                })}
            </div>

            {error && <p className="mt-2 text-xs font-medium text-rose-600">{error}</p>}
        </div>
    );
}

export default function AturanPembayaranForm({
    data,
    setData,
    errors,
    processing,
    onSubmit,
    onCancel,
    submitLabel = 'Simpan',
    aturanMahjongs = [],
    aturanSelectRef,
    opsiBuangan = [],
    opsiZimo = [],
}) {
    const aturanMahjongDipilih = aturanMahjongs.find((item) => String(item.id) === String(data.id_aturanmahjong));
    const adalahOrma = aturanMahjongDipilih?.sistem_penilaian === 'pb_orama';
    const modePembayaran = adalahOrma ? 'pb_orama' : 'hk_klasik';
    const adaAturanHkKlasik = aturanMahjongs.some((item) => item.sistem_penilaian === 'hk');
    const adaAturanOrma = aturanMahjongs.some((item) => item.sistem_penilaian === 'pb_orama');

    const pilihMode = (mode) => {
        const aturanTujuan = aturanMahjongs.find((item) => (
            mode === 'pb_orama'
                ? item.sistem_penilaian === 'pb_orama'
                : item.sistem_penilaian === 'hk'
        ));

        if (aturanTujuan) {
            setData('id_aturanmahjong', String(aturanTujuan.id));
        }
    };

    const pilihPola = (item, namaPola) => {
        if (!item.nilai) {
            setData(namaPola, item.value);

            return;
        }

        setData({
            ...data,
            [namaPola]: item.value,
            ...item.nilai,
        });
    };

    return (
        <form onSubmit={onSubmit} className="space-y-5">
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
                    className={`w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                        errors.id_aturanmahjong ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
                    }`}
                >
                    <option value="">Pilih aturan mahjong</option>
                    {aturanMahjongs.map((aturan) => (
                        <option key={aturan.id} value={aturan.id}>
                            {aturan.kode} — {aturan.nama_aturan}
                        </option>
                    ))}
                </select>
                {errors.id_aturanmahjong && (
                    <p className="mt-1 text-xs font-medium text-rose-600">{errors.id_aturanmahjong}</p>
                )}
            </div>

            <div>
                <label htmlFor="mode_pembayaran" className="mb-1.5 block text-sm font-medium text-slate-700">
                    Jenis aturan pembayaran <span className="text-rose-500">*</span>
                </label>
                <select
                    id="mode_pembayaran"
                    value={modePembayaran}
                    onChange={(event) => pilihMode(event.target.value)}
                    className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                >
                    <option value="hk_klasik" disabled={!adaAturanHkKlasik}>HK Klasik</option>
                    <option value="pb_orama" disabled={!adaAturanOrma}>ORAMA</option>
                </select>
                <p className="mt-1 text-xs text-slate-500">
                    {adalahOrma
                        ? 'Pengaturan khusus ORAMA. Kartu tidak dikurangi dari pemain lain.'
                        : 'Pengaturan pembayaran klasik HK.'}
                </p>
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <div>
                    <label htmlFor="nama" className="mb-1.5 block text-sm font-medium text-slate-700">
                        Nama Aturan <span className="text-rose-500">*</span>
                    </label>
                    <input
                        id="nama"
                        type="text"
                        value={data.nama}
                        onChange={(event) => setData('nama', event.target.value)}
                        required
                        placeholder="Contoh: HK klasik pembuang 2×"
                        className={`w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                            errors.nama ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
                        }`}
                    />
                    {errors.nama && <p className="mt-1 text-xs font-medium text-rose-600">{errors.nama}</p>}
                </div>
                <div>
                    <label htmlFor="kode" className="mb-1.5 block text-sm font-medium text-slate-700">
                        Kode <span className="text-xs font-normal text-slate-400">(opsional)</span>
                    </label>
                    <input
                        id="kode"
                        type="text"
                        value={data.kode}
                        onChange={(event) => setData('kode', event.target.value)}
                        placeholder="Contoh: hk-klasik"
                        className={`w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                            errors.kode ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
                        }`}
                    />
                    {errors.kode && <p className="mt-1 text-xs font-medium text-rose-600">{errors.kode}</p>}
                </div>
            </div>

            {adalahOrma ? (
                <section className="rounded-xl border border-emerald-100 bg-emerald-50/50 p-4">
                    <p className="text-xs font-bold uppercase tracking-wide text-emerald-800">Pengaturan pembayaran ORAMA</p>
                    <p className="mt-1 text-xs leading-relaxed text-slate-600">
                        Isi berapa kali poin ORAMA. Contoh printed ORAMA standar: <strong>Zimo 8, HU 6, Lainnya 1</strong>.
                    </p>
                    <div className="mt-3 grid gap-4 sm:grid-cols-3">
                        <FieldAngka
                            label="Zimo x"
                            name="orama_kali_zimo"
                            data={data}
                            setData={setData}
                            errors={errors}
                            min={0}
                            help="Pemenang +x × poin ORAMA."
                        />
                        <FieldAngka
                            label="Makan Buangan (HU) x"
                            name="orama_kali_makan_buangan"
                            data={data}
                            setData={setData}
                            errors={errors}
                            min={0}
                            help="Pemenang +x × poin ORAMA."
                        />
                        <FieldAngka
                            label="Lainnya x"
                            name="orama_kali_lainnya"
                            data={data}
                            setData={setData}
                            errors={errors}
                            min={0}
                            help="Dua pemain lain +x × poin ORAMA."
                        />
                    </div>
                    <div className="mt-3 rounded-lg bg-white/70 p-3 text-xs leading-relaxed text-slate-600">
                        <p><strong>Zimo:</strong> pemenang +poin ORAMA × Zimo x; lawan tidak bertambah atau berkurang.</p>
                        <p className="mt-1"><strong>Makan Buangan (HU):</strong> pemenang +poin ORAMA × HU x; pembuang 0; dua pemain lain +poin ORAMA × Lainnya x.</p>
                        <p className="mt-1">Tidak ada pengurangan.</p>
                    </div>
                </section>
            ) : (
                <>
                    <div className="rounded-xl border border-emerald-100 bg-emerald-50/50 p-4">
                        <p className="text-xs font-bold uppercase tracking-wide text-emerald-800">Nilai dasar</p>
                        <p className="mt-1 text-xs leading-relaxed text-slate-600">
                            Satu nilai = poin hasil scan × pengali nilai. Biasanya cukup isi <strong>1</strong>.
                        </p>
                        <div className="mt-3 max-w-xs">
                            <FieldAngka
                                label="Pengali nilai"
                                name="pengali_nilai"
                                data={data}
                                setData={setData}
                                errors={errors}
                                help="Contoh: 5 faan × pengali 1 = nilai 5."
                            />
                        </div>
                    </div>

                    <div className="space-y-3">
                        <PilihanPola
                            judul="Makan buangan"
                            pertanyaan="Siapa yang minus?"
                            nama="pola_buangan"
                            opsi={opsiBuangan}
                            value={data.pola_buangan}
                            onChange={(item) => pilihPola(item, 'pola_buangan')}
                            error={errors.pola_buangan}
                        />
                        <PilihanPola
                            judul="Zimo (tarik sendiri)"
                            pertanyaan="Siapa yang minus?"
                            nama="pola_zimo"
                            opsi={opsiZimo}
                            value={data.pola_zimo}
                            onChange={(item) => pilihPola(item, 'pola_zimo')}
                            error={errors.pola_zimo}
                        />
                    </div>
                </>
            )}

            <label className="flex cursor-pointer items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/50 px-3.5 py-3 transition hover:bg-emerald-50">
                <input
                    id="is_active"
                    type="checkbox"
                    checked={Boolean(data.is_active)}
                    onChange={(event) => setData('is_active', event.target.checked)}
                    className="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 accent-emerald-600"
                />
                <span className="min-w-0">
                    <span className="block text-sm font-semibold text-slate-800">Aktifkan aturan ini</span>
                    <span className="mt-0.5 block text-xs leading-relaxed text-slate-600">
                        Hanya satu aturan aktif per aturan mahjong. Saat diaktifkan, aturan lain untuk aturan mahjong yang sama otomatis nonaktif.
                    </span>
                </span>
            </label>
            {errors.is_active && <p className="text-xs font-medium text-rose-600">{errors.is_active}</p>}

            <div className="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    onClick={onCancel}
                    disabled={processing}
                    className="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-60"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    disabled={processing}
                    className="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {processing ? 'Menyimpan...' : submitLabel}
                </button>
            </div>
        </form>
    );
}
