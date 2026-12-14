import { Head, Link } from '@inertiajs/react';

function formatTanggal(value) {
    return value ?? null;
}

export default function Redaksi({ pengguna, post }) {
    const paragraf = (post?.isi ?? '')
        .split(/\n{2,}/)
        .map((bagian) => bagian.trim())
        .filter(Boolean);

    return (
        <>
            <Head title="Redaksi" />

            <div className="flex min-h-screen flex-col bg-[#f6faf7]">
                <header className="sticky top-0 z-40 border-b border-emerald-900/10 bg-emerald-950/95 shadow-lg shadow-emerald-950/20 backdrop-blur-md">
                    <nav className="mx-auto flex max-w-4xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
                        <Link href="/" className="flex items-center gap-2.5 text-white">
                            <img
                                src="/images/landing/logo.jpg"
                                alt="Logo 789 Mahjong Society"
                                className="h-10 w-10 rounded-lg object-cover shadow-md"
                            />
                            <span className="text-sm font-black tracking-tight sm:text-base">789 Mahjong Society</span>
                        </Link>

                        <Link
                            href={pengguna ? '/home' : '/'}
                            className="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-4 py-2 text-xs font-bold text-white ring-1 ring-white/20 transition hover:bg-white/20"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                            </svg>
                            {pengguna ? 'Buka Aplikasi' : 'Beranda'}
                        </Link>
                    </nav>
                </header>

                <main className="mx-auto w-full max-w-4xl flex-1 px-4 py-10 sm:px-6 sm:py-14">
                    <p className="text-xs font-black uppercase tracking-[0.2em] text-emerald-600">Redaksi</p>
                    <h1 className="mt-3 text-3xl font-black leading-tight text-slate-900 sm:text-4xl">
                        {post?.judul ?? 'Redaksi'}
                    </h1>

                    {post?.diperbarui_pada && (
                        <p className="mt-2 text-xs font-medium text-slate-500">
                            Diperbarui {formatTanggal(post.diperbarui_pada)}
                        </p>
                    )}

                    {post?.gambar_url && (
                        <div className="mt-7 overflow-hidden rounded-[2rem] border border-emerald-100 shadow-xl shadow-emerald-900/10">
                            <img
                                src={post.gambar_url}
                                alt={post.judul ?? 'Gambar redaksi'}
                                className="aspect-[16/9] w-full object-cover"
                            />
                        </div>
                    )}

                    <article className="mt-8 rounded-[2rem] border border-emerald-100 bg-white p-6 shadow-sm sm:p-9">
                        {paragraf.length > 0 ? (
                            <div className="space-y-5">
                                {paragraf.map((bagian, index) => (
                                    <p key={index} className="whitespace-pre-line text-sm leading-relaxed text-slate-700 sm:text-base">
                                        {bagian}
                                    </p>
                                ))}
                            </div>
                        ) : (
                            <div className="py-6 text-center">
                                <span className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-500">
                                    <svg xmlns="http://www.w3.org/2000/svg" className="h-7 w-7" fill="none" viewBox="0 0 24 24" strokeWidth={1.6} stroke="currentColor">
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5A3.375 3.375 0 0 0 10.125 2.25H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625A1.875 1.875 0 0 0 3.75 4.125v15.75a1.875 1.875 0 0 0 1.875 1.875h12.75a1.875 1.875 0 0 0 1.875-1.875V7.5l-5.25-5.25Z" />
                                    </svg>
                                </span>
                                <h2 className="mt-4 text-sm font-bold text-slate-800">Konten redaksi belum tersedia</h2>
                                <p className="mx-auto mt-1 max-w-md text-sm leading-relaxed text-slate-500">
                                    Tulisan dan gambar redaksi dapat diisi melalui panel admin pada menu Post Blog,
                                    menggunakan judul atau slug &quot;redaksi&quot;.
                                </p>
                            </div>
                        )}
                    </article>

                    <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
                        <Link
                            href="/"
                            className="inline-flex items-center gap-2 rounded-full bg-emerald-600 px-6 py-3 text-sm font-black text-white shadow-lg shadow-emerald-600/30 transition hover:bg-emerald-700"
                        >
                            Kembali ke Beranda
                        </Link>
                        {!pengguna && (
                            <Link
                                href="/booking"
                                className="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white px-6 py-3 text-sm font-bold text-emerald-700 transition hover:bg-emerald-50"
                            >
                                Booking Sekarang
                            </Link>
                        )}
                    </div>
                </main>

                <footer className="border-t border-emerald-100 bg-white py-6">
                    <p className="text-center text-[11px] text-slate-500">
                        789 Mahjong Society &middot; Booking mudah, main nyaman &middot; &copy; {new Date().getFullYear()}
                    </p>
                </footer>
            </div>
        </>
    );
}
