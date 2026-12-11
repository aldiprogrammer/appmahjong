export default function PostForm({
    data,
    setData,
    errors,
    processing,
    onSubmit,
    onCancel,
    submitLabel = 'Simpan',
    judulInputRef,
    gambarPreview = null,
    onGambarChange,
    onHapusGambar,
    editing = false,
}) {
    return (
        <form onSubmit={onSubmit} className="space-y-5">
            <div>
                <label htmlFor="judul" className="mb-1.5 block text-sm font-medium text-slate-700">
                    Judul <span className="text-rose-500">*</span>
                </label>
                <input
                    id="judul"
                    ref={judulInputRef}
                    type="text"
                    value={data.judul}
                    onChange={(event) => setData('judul', event.target.value)}
                    placeholder="Contoh: Redaksi"
                    maxLength={150}
                    autoComplete="off"
                    required
                    className={`w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                        errors.judul ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
                    }`}
                />
                {errors.judul && <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.judul}</p>}
            </div>

            <div>
                <label htmlFor="slug" className="mb-1.5 block text-sm font-medium text-slate-700">
                    Slug
                </label>
                <div className="flex items-center gap-2">
                    <span className="text-sm font-semibold text-slate-400">/</span>
                    <input
                        id="slug"
                        type="text"
                        value={data.slug}
                        onChange={(event) => setData('slug', event.target.value)}
                        placeholder="otomatis-dari-judul"
                        maxLength={150}
                        autoComplete="off"
                        className={`w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                            errors.slug ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
                        }`}
                    />
                </div>
                {errors.slug && <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.slug}</p>}
                <p className="mt-1.5 text-xs leading-relaxed text-slate-500">
                    Kosongkan agar slug dibuat otomatis dari judul. Isi <span className="font-semibold text-slate-700">redaksi</span>{' '}
                    (atau gunakan judul &quot;Redaksi&quot;) agar post tampil di halaman /redaksi.
                </p>
            </div>

            <div>
                <label htmlFor="isi" className="mb-1.5 block text-sm font-medium text-slate-700">
                    Isi Tulisan <span className="text-rose-500">*</span>
                </label>
                <textarea
                    id="isi"
                    value={data.isi}
                    onChange={(event) => setData('isi', event.target.value)}
                    placeholder="Tulis isi redaksi di sini. Pisahkan paragraf dengan baris kosong."
                    rows={12}
                    required
                    className={`w-full rounded-xl border px-3.5 py-2.5 text-sm leading-relaxed text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                        errors.isi ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
                    }`}
                />
                {errors.isi && <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.isi}</p>}
            </div>

            <div>
                <label htmlFor="gambar" className="mb-1.5 block text-sm font-medium text-slate-700">
                    Gambar
                </label>
                <input
                    id="gambar"
                    type="file"
                    accept="image/jpeg,image/jpg,image/png,image/webp"
                    onChange={onGambarChange}
                    className={`w-full cursor-pointer rounded-xl border bg-white px-3.5 py-2.5 text-sm text-slate-600 shadow-sm transition file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-emerald-700 hover:file:bg-emerald-100 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                        errors.gambar ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200'
                    }`}
                />
                {errors.gambar && <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.gambar}</p>}
                <p className="mt-1.5 text-xs text-slate-500">Format JPG, PNG, atau WEBP. Ukuran maksimal 5 MB.</p>

                {gambarPreview && (
                    <div className="mt-3 flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <img
                            src={gambarPreview}
                            alt="Pratinjau gambar post"
                            className="h-20 w-28 rounded-lg border border-slate-200 object-cover"
                        />
                        <button
                            type="button"
                            onClick={onHapusGambar}
                            className="inline-flex items-center gap-1.5 rounded-lg border border-rose-100 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" strokeWidth={1.9} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                            </svg>
                            Hapus gambar
                        </button>
                    </div>
                )}

                {!gambarPreview && editing && (
                    <p className="mt-2 text-xs text-slate-500">Post ini belum memiliki gambar.</p>
                )}
            </div>

            <div>
                <label htmlFor="status" className="mb-1.5 block text-sm font-medium text-slate-700">
                    Status <span className="text-rose-500">*</span>
                </label>
                <select
                    id="status"
                    value={data.status}
                    onChange={(event) => setData('status', event.target.value)}
                    required
                    className={`w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                        errors.status ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white'
                    }`}
                >
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
                {errors.status && <p className="mt-1.5 text-xs font-medium text-rose-600">{errors.status}</p>}
                <p className="mt-1.5 text-xs text-slate-500">
                    Halaman /redaksi hanya menampilkan post yang berstatus aktif.
                </p>
            </div>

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
