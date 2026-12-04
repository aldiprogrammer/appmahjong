import PolaKartuBuilder from './PolaKartuBuilder';

export default function FaanHandForm({
    data,
    setData,
    errors,
    processing,
    onSubmit,
    onCancel,
    submitLabel = 'Simpan',
    aturanMahjongs = [],
    aturanSelectRef,
    kategoriFaans = [],
    presetSyarat = [],
    presetFaan = [],
    daftarKartu = [],
    menggantikanPilihan = [],
}) {
    return (
        <form onSubmit={onSubmit} className="space-y-5">
            <PolaKartuBuilder
                data={data}
                setData={setData}
                errors={errors}
                aturanMahjongs={aturanMahjongs}
                aturanSelectRef={aturanSelectRef}
                kategoriFaans={kategoriFaans}
                presetSyarat={presetSyarat}
                presetFaan={presetFaan}
                daftarKartu={daftarKartu}
                menggantikanPilihan={menggantikanPilihan}
            />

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
