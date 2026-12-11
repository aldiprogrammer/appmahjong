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
}) {
    const aturanDipilih = aturanMahjongs.find(
        (aturan) => String(aturan.id) === String(data.id_aturanmahjong),
    );
    const adalahOrma = aturanDipilih?.sistem_penilaian === 'pb_orama';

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
                {aturanMahjongs.length === 0 && (
                    <p className="mt-1.5 text-xs text-amber-600">
                        Belum ada Aturan Mahjong. Tambahkan terlebih dahulu di menu Aturan Mahjong.
                    </p>
                )}
                {errors.id_aturanmahjong && (
                    <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.id_aturanmahjong}</p>
                )}
            </div>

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
            <label className="flex cursor-pointer items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/50 px-3.5 py-3 transition hover:bg-emerald-50">
                <input
                    id="hitung_kelipatan"
                    type="checkbox"
                    checked={Boolean(data.hitung_kelipatan)}
                    onChange={(event) => setData('hitung_kelipatan', event.target.checked)}
                    className="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 accent-emerald-600"
                />
                <span className="min-w-0">
                    <span className="block text-sm font-semibold text-slate-800">
                        Hitung dengan kelipatan HK klasik
                    </span>
                    <span className="mt-0.5 block text-xs leading-relaxed text-slate-600">
                        Aktif: 3 faan = 8 poin, 4 faan = 16, 5 faan = 32, dan seterusnya berlipat dua.
                        Nonaktif: poin sama dengan jumlah faan.
                    </span>
                </span>
            </label>
            )}
            {!adalahOrma && errors.hitung_kelipatan && (
                <p className="text-xs font-medium text-rose-600">{errors.hitung_kelipatan}</p>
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
