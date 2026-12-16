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
    kunciAturan = false,
}) {
    const aturanMahjongDipilih = aturanMahjongs.find((item) => String(item.id) === String(data.id_aturanmahjong));
    const adalahOrma = aturanMahjongDipilih?.sistem_penilaian === 'pb_orama';
    const adalahChicken = aturanMahjongDipilih?.sistem_penilaian === 'chicken';
    const modePembayaran = adalahOrma ? 'pb_orama' : adalahChicken ? 'chicken' : 'hk_klasik';
    const adaAturanHkKlasik = aturanMahjongs.some((item) => item.sistem_penilaian === 'hk');
    const adaAturanChicken = aturanMahjongs.some((item) => item.sistem_penilaian === 'chicken');
    const adaAturanOrma = aturanMahjongs.some((item) => item.sistem_penilaian === 'pb_orama');

    const ubahAturan = (id) => {
        const target = aturanMahjongs.find((item) => String(item.id) === String(id));
        const chicken = target?.sistem_penilaian === 'chicken';

        setData({
            ...data,
            id_aturanmahjong: id,
            mode_chicken: chicken,
            ...(chicken
                ? {
                    kali_tarik_sendiri: 0,
                    kali_pembuang: 0,
                    kali_lainnya: 0,
                    tetap_tarik_sendiri: Number(data.tetap_tarik_sendiri) || 6,
                    tetap_pembuang: Number(data.tetap_pembuang) || 6,
                    tetap_lainnya: Number(data.tetap_lainnya) || 4,
                }
                : {}),
        });
    };

    const pilihMode = (mode) => {
        const aturanTujuan = aturanMahjongs.find((item) => (
            mode === 'pb_orama'
                ? item.sistem_penilaian === 'pb_orama'
                : mode === 'chicken'
                    ? item.sistem_penilaian === 'chicken'
                    : item.sistem_penilaian === 'hk'
        ));

        if (aturanTujuan) {
            ubahAturan(String(aturanTujuan.id));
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
            {!kunciAturan && (
            <div>
                <label htmlFor="id_aturanmahjong" className="mb-1.5 block text-sm font-medium text-slate-700">
                    Aturan Mahjong <span className="text-rose-500">*</span>
                </label>
                <select
                    id="id_aturanmahjong"
                    ref={aturanSelectRef}
                    value={data.id_aturanmahjong}
                    onChange={(event) => ubahAturan(event.target.value)}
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
            )}

            <div>
                <label htmlFor="mode_pembayaran" className="mb-1.5 block text-sm font-medium text-slate-700">
                    Jenis aturan pembayaran <span className="text-rose-500">*</span>
                </label>
                <select
                    id="mode_pembayaran"
                    value={modePembayaran}
                    onChange={(event) => pilihMode(event.target.value)}
                    disabled={kunciAturan}
                    className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 disabled:bg-slate-50 disabled:text-slate-500"
                >
                    <option value="hk_klasik" disabled={!adaAturanHkKlasik}>HK Klasik</option>
                    <option value="chicken" disabled={!adaAturanChicken}>Chicken Hand</option>
                    <option value="pb_orama" disabled={!adaAturanOrma}>ORAMA</option>
                </select>
                <p className="mt-1 text-xs text-slate-500">
                    {adalahOrma
                        ? 'Pengaturan khusus ORAMA. Kartu tidak dikurangi dari pemain lain.'
                        : adalahChicken
                            ? 'Chicken Hand: faan tidak dihitung, pembayaran memakai nilai tetap.'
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

            {adalahChicken ? (
                <section className="rounded-xl border border-emerald-100 bg-emerald-50/50 p-4">
                    <p className="text-xs font-bold uppercase tracking-wide text-emerald-800">Pengaturan pembayaran Chicken Hand</p>
                    <p className="mt-1 text-xs leading-relaxed text-slate-600">
                        Faan tidak dihitung. Kemenangan ditentukan oleh susunan kartu; nominal pembayaran mengikuti aturan di bawah ini.
                    </p>

                    <div className="mt-3 grid gap-2 sm:grid-cols-2">
                        <label className={`cursor-pointer rounded-xl border px-3.5 py-3 transition ${
                            data.mode_pembayaran !== 'additive'
                                ? 'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-500/30'
                                : 'border-slate-200 bg-white hover:bg-emerald-50/30'
                        }`}
                        >
                            <input
                                type="radio"
                                name="mode_pembayaran"
                                value="transfer"
                                checked={data.mode_pembayaran !== 'additive'}
                                onChange={() => setData('mode_pembayaran', 'transfer')}
                                className="mr-2 accent-emerald-600"
                            />
                            <span className="text-sm font-bold text-slate-800">Pembayaran antar pemain</span>
                            <span className="mt-1 block pl-6 text-[11px] leading-relaxed text-slate-500">Pemenang +X, pemain yang membayar −X.</span>
                        </label>
                        <label className={`cursor-pointer rounded-xl border px-3.5 py-3 transition ${
                            data.mode_pembayaran === 'additive'
                                ? 'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-500/30'
                                : 'border-slate-200 bg-white hover:bg-emerald-50/30'
                        }`}
                        >
                            <input
                                type="radio"
                                name="mode_pembayaran"
                                value="additive"
                                checked={data.mode_pembayaran === 'additive'}
                                onChange={() => setData('mode_pembayaran', 'additive')}
                                className="mr-2 accent-emerald-600"
                            />
                            <span className="text-sm font-bold text-slate-800">Tambah point tanpa minus</span>
                            <span className="mt-1 block pl-6 text-[11px] leading-relaxed text-slate-500">Pemenang +X; pemain lain tidak berubah.</span>
                        </label>
                    </div>

                    {errors.mode_pembayaran && <p className="mt-2 text-xs font-medium text-rose-600">{errors.mode_pembayaran}</p>}

                    {data.mode_pembayaran === 'additive' ? (
                        <div className="mt-3 grid gap-4 sm:grid-cols-2">
                            <FieldAngka
                                label="Zimo total"
                                name="tetap_tarik_sendiri"
                                data={data}
                                setData={setData}
                                errors={errors}
                                min={0}
                                help="Total point untuk pemenang; tidak ada pemotongan ke lawan."
                            />
                            <FieldAngka
                                label="HU total"
                                name="tetap_pembuang"
                                data={data}
                                setData={setData}
                                errors={errors}
                                min={0}
                                help="Total point untuk pemenang; pembuang/pemain lain tidak minus."
                            />
                            <div className="sm:col-span-2 rounded-lg border border-emerald-100 bg-white/80 p-3 text-xs leading-relaxed text-slate-600">
                                <p><strong>Zimo + HU:</strong> total point bisa diatur sendiri.</p>
                                <p className="mt-1"><strong>Pembuang / pemain lain:</strong> tidak relevan karena tidak ada minus; pemenang langsung menerima point.</p>
                            </div>
                        </div>
                    ) : (
                        <>
                            <div className="mt-3 grid gap-4 sm:grid-cols-3">
                                <FieldAngka
                                    label="Zimo per lawan"
                                    name="tetap_tarik_sendiri"
                                    data={data}
                                    setData={setData}
                                    errors={errors}
                                    min={0}
                                    help="Tiap lawan membayar nilai ini saat pemenang zimo."
                                />
                                <FieldAngka
                                    label="HU — pembuang"
                                    name="tetap_pembuang"
                                    data={data}
                                    setData={setData}
                                    errors={errors}
                                    min={0}
                                    help="Pemain yang membuang kartu membayar nilai ini."
                                />
                                <FieldAngka
                                    label="HU — pemain lain"
                                    name="tetap_lainnya"
                                    data={data}
                                    setData={setData}
                                    errors={errors}
                                    min={0}
                                    help="Pemain lain masing-masing membayar nilai ini."
                                />
                            </div>
                            <div className="mt-3 rounded-lg bg-white/70 p-3 text-xs leading-relaxed text-slate-600">
                                <p><strong>Zimo:</strong> pemenang menerima nilai zimo dari tiap lawan.</p>
                                <p className="mt-1"><strong>Makan Buangan (HU):</strong> pembuang membayar nilai pembuang, pemain lain membayar nilai lainnya.</p>
                            </div>
                        </>
                    )}
                </section>
            ) : adalahOrma ? (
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
