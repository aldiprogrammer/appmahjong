export default function AturanDasarFaanForm({
    data,
    setData,
    errors,
    processing,
    onSubmit,
    onCancel,
    submitLabel = 'Simpan',
    aturanMahjongs = [],
    aturanSelectRef,
    kunciAturan = false,
}) {
    const aturanDipilih = aturanMahjongs.find(
        (aturan) => String(aturan.id) === String(data.id_aturanmahjong),
    );
    const adalahOrma = aturanDipilih?.sistem_penilaian === 'pb_orama';
    const menggunakanPoint = Boolean(data.hitung_kelipatan);
    const faanDasar = Math.max(0, Number(data.faan_dasar) || 0);
    const poinDasar = Math.max(1, Number(data.poin_dasar) || 1);
    const pangkat = Math.max(1, Number(data.pangkat) || 1);
    const batasFaan = Math.max(0, Number(data.batas_faan) || 0);
    const hitungPoint = (faan) => Math.round(poinDasar * (pangkat ** Math.max(0, faan - faanDasar)));
    const contohFaan = [...new Set([faanDasar, faanDasar + 1, faanDasar + 2, batasFaan])]
        .filter((faan) => faan >= 0 && faan <= Math.max(faanDasar + 2, batasFaan))
        .sort((a, b) => a - b);

    return (
        <form onSubmit={onSubmit} className="space-y-5">
            {kunciAturan ? (
                <div>
                    <p className="mb-1.5 block text-sm font-medium text-slate-700">Aturan Mahjong</p>
                    <div className="flex items-center gap-2 rounded-xl border border-emerald-100 bg-emerald-50/60 px-3.5 py-2.5">
                        <code className="rounded bg-white px-2 py-0.5 font-mono text-xs font-semibold text-emerald-700 ring-1 ring-emerald-100">
                            {aturanDipilih?.kode ?? '-'}
                        </code>
                        <span className="text-sm font-semibold text-slate-800">
                            {aturanDipilih?.nama_aturan ?? 'Aturan terpilih'}
                        </span>
                    </div>
                </div>
            ) : (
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
                {aturanMahjongs.length === 0 && (
                    <p className="mt-1.5 text-xs text-amber-600">
                        Belum ada Aturan Mahjong. Tambahkan terlebih dahulu di menu Aturan Mahjong.
                    </p>
                )}
                {errors.id_aturanmahjong && (
                    <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.id_aturanmahjong}</p>
                )}
            </div>
            )}

            {!adalahOrma && (
            <div className="grid gap-5 sm:grid-cols-2">
                <div>
                    <label htmlFor="minimal_faan" className="mb-1.5 block text-sm font-medium text-slate-700">
                        Minimal Faan <span className="text-rose-500">*</span>
                    </label>
                    <input
                        id="minimal_faan"
                        type="number"
                        min={0}
                        value={data.minimal_faan}
                        onChange={(event) => setData('minimal_faan', event.target.value)}
                        placeholder="Contoh: 1"
                        required
                        className={`w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                            errors.minimal_faan ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
                        }`}
                    />
                    {errors.minimal_faan && (
                        <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.minimal_faan}</p>
                    )}
                </div>

                <div>
                    <label htmlFor="batas_faan" className="mb-1.5 block text-sm font-medium text-slate-700">
                        Batas Faan <span className="text-rose-500">*</span>
                    </label>
                    <input
                        id="batas_faan"
                        type="number"
                        min={0}
                        value={data.batas_faan}
                        onChange={(event) => setData('batas_faan', event.target.value)}
                        placeholder="Contoh: 5"
                        required
                        className={`w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                            errors.batas_faan ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
                        }`}
                    />
                    {errors.batas_faan && (
                        <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.batas_faan}</p>
                    )}
                </div>
            </div>
            )}

            {adalahOrma && (
                <section className="space-y-4 rounded-xl border border-amber-200 bg-amber-50/60 p-4">
                    <div>
                        <h3 className="text-sm font-semibold text-amber-950">Poin Minimal &amp; Maksimal ORAMA</h3>
                        <p className="mt-1 text-xs leading-relaxed text-amber-800">
                            Ini poin kombinasi ORAMA, bukan faan HK. <strong>Minimal Poin</strong> wajib diisi. Maksimal Poin kosong atau <strong>0 = tanpa batas</strong>.
                        </p>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label htmlFor="minimal_point" className="mb-1.5 block text-sm font-medium text-slate-700">
                                Minimal Poin <span className="text-rose-500">*</span>
                            </label>
                            <input
                                id="minimal_point"
                                type="number"
                                min={0}
                                step={1}
                                value={data.minimal_point}
                                onChange={(event) => setData('minimal_point', event.target.value)}
                                placeholder="Contoh: 5"
                                required
                                className={`w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                                    errors.minimal_point ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
                                }`}
                            />
                            {errors.minimal_point && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.minimal_point}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="maksimal_point" className="mb-1.5 block text-sm font-medium text-slate-700">
                                Maksimal Poin <span className="font-normal text-slate-400">(0 atau kosong = tanpa batas)</span>
                            </label>
                            <input
                                id="maksimal_point"
                                type="number"
                                min={0}
                                step={1}
                                value={data.maksimal_point}
                                onChange={(event) => setData('maksimal_point', event.target.value)}
                                placeholder="Contoh: 108"
                                className={`w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                                    errors.maksimal_point ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
                                }`}
                            />
                            {errors.maksimal_point && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.maksimal_point}</p>
                            )}
                            {(data.maksimal_point === 0 || data.maksimal_point === '0') && (
                                <p className="mt-1.5 text-xs text-emerald-600">Maksimal Poin <strong>0 = tanpa batas</strong>.</p>
                            )}
                        </div>
                    </div>
                </section>
            )}

            {!adalahOrma && (
                <div>
                    <p className="mb-2 text-sm font-medium text-slate-700">Cara Menghitung Point</p>
                    <div className="grid gap-3 sm:grid-cols-2">
                        <label
                            className={`flex cursor-pointer items-start gap-3 rounded-xl border px-3.5 py-3 transition ${
                                !menggunakanPoint
                                    ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-500/20'
                                    : 'border-slate-200 bg-white hover:border-emerald-200 hover:bg-emerald-50/40'
                            }`}
                        >
                            <input
                                id="hitung_kelipatan_faan"
                                type="radio"
                                name="cara_point"
                                checked={!menggunakanPoint}
                                onChange={() => setData('hitung_kelipatan', false)}
                                className="mt-0.5 h-4 w-4 shrink-0 border-slate-300 accent-emerald-600"
                            />
                            <span className="min-w-0">
                                <span className="block text-sm font-semibold text-slate-800">
                                    Point sesuai Faan
                                </span>
                                <span className="mt-0.5 block text-xs leading-relaxed text-slate-600">
                                    Poin sama dengan jumlah faan. Contoh 3 faan = 3 point.
                                </span>
                            </span>
                        </label>

                        <label
                            className={`flex cursor-pointer items-start gap-3 rounded-xl border px-3.5 py-3 transition ${
                                menggunakanPoint
                                    ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-500/20'
                                    : 'border-slate-200 bg-white hover:border-emerald-200 hover:bg-emerald-50/40'
                            }`}
                        >
                            <input
                                id="hitung_kelipatan_pangkat"
                                type="radio"
                                name="cara_point"
                                checked={menggunakanPoint}
                                onChange={() => setData('hitung_kelipatan', true)}
                                className="mt-0.5 h-4 w-4 shrink-0 border-slate-300 accent-emerald-600"
                            />
                            <span className="min-w-0">
                                <span className="block text-sm font-semibold text-slate-800">
                                    Point dengan Pangkat
                                </span>
                                <span className="mt-0.5 block text-xs leading-relaxed text-slate-600">
                                    Poin dihitung dari poin dasar yang dipangkatkan sesuai selisih faan.
                                    Contoh 8 × 2 pangkat faan.
                                </span>
                            </span>
                        </label>
                    </div>
                    {errors.hitung_kelipatan && (
                        <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.hitung_kelipatan}</p>
                    )}
                </div>
            )}

            {!adalahOrma && menggunakanPoint && (
                <div className="space-y-4 rounded-xl border border-emerald-100 bg-emerald-50/30 p-4">
                    <div className="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label htmlFor="poin_dasar" className="mb-1.5 block text-sm font-medium text-slate-700">
                                Poin Dasar <span className="text-rose-500">*</span>
                            </label>
                            <input
                                id="poin_dasar"
                                type="number"
                                min={1}
                                value={data.poin_dasar}
                                onChange={(event) => setData('poin_dasar', event.target.value)}
                                placeholder="Contoh: 8"
                                className={`w-full rounded-xl border px-3 py-2 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                                    errors.poin_dasar ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
                                }`}
                            />
                            {errors.poin_dasar && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.poin_dasar}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="pangkat" className="mb-1.5 block text-sm font-medium text-slate-700">
                                Pangkat (×) <span className="text-rose-500">*</span>
                            </label>
                            <input
                                id="pangkat"
                                type="number"
                                min={1}
                                step="0.01"
                                value={data.pangkat}
                                onChange={(event) => setData('pangkat', event.target.value)}
                                placeholder="Contoh: 2"
                                className={`w-full rounded-xl border px-3 py-2 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                                    errors.pangkat ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
                                }`}
                            />
                            {errors.pangkat && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.pangkat}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="faan_dasar" className="mb-1.5 block text-sm font-medium text-slate-700">
                                Faan Dasar <span className="text-rose-500">*</span>
                            </label>
                            <input
                                id="faan_dasar"
                                type="number"
                                min={0}
                                value={data.faan_dasar}
                                onChange={(event) => setData('faan_dasar', event.target.value)}
                                placeholder="Contoh: 1"
                                className={`w-full rounded-xl border px-3 py-2 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                                    errors.faan_dasar ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
                                }`}
                            />
                            {errors.faan_dasar && (
                                <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.faan_dasar}</p>
                            )}
                        </div>
                    </div>

                    <div className="rounded-lg border border-emerald-100 bg-white p-3">
                        <p className="text-xs font-semibold text-slate-700">
                            Rumus: poin = {poinDasar} × {pangkat}^(faan − {faanDasar})
                        </p>
                        <div className="mt-2 flex flex-wrap gap-2">
                            {contohFaan.map((faan) => (
                                <span key={faan} className="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-100">
                                    {faan} faan
                                    <span className="text-emerald-400">→</span>
                                    {hitungPoint(faan)} point
                                </span>
                            ))}
                        </div>
                        <p className="mt-2 text-[11px] leading-relaxed text-slate-500">
                            Contoh: {faanDasar} faan = {hitungPoint(faanDasar)} point, {faanDasar + 1} faan = {hitungPoint(faanDasar + 1)} point, dan seterusnya sampai batas faan.
                        </p>
                    </div>
                </div>
            )}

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
                    className="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {processing && (
                        <svg className="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                            <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                        </svg>
                    )}
                    {processing ? 'Menyimpan...' : submitLabel}
                </button>
            </div>
        </form>
    );
}
