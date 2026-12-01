import { Head, Link } from '@inertiajs/react'
import Foto from '@/components/Foto'
import Ikon from '@/components/Ikon'
import Logo from '@/components/Logo'
import { YAYASAN } from '@/lib/yayasan'

/**
 * Tata letak halaman masuk (wali dan admin): panel biru tua berfoto di kiri,
 * formulir di kanan. Di layar kecil panel kiri disembunyikan.
 */
export default function LayoutMasuk({ judul, skrip, keterangan, poin = [], children }) {
    return (
        <div className="grid min-h-screen bg-white lg:grid-cols-[1.05fr_1fr]">
            <Head title={judul} />

            <aside className="relative hidden overflow-hidden bg-navy text-white lg:block">
                <Foto src={YAYASAN.fotoHero} alt="" className="perbesar absolute inset-0 size-full opacity-30" />
                <div className="absolute inset-0 bg-gradient-to-br from-navy via-navy/90 to-navy/60" />
                <div aria-hidden="true" className="pointer-events-none absolute -bottom-24 -right-24 size-96 rounded-full bg-biru/40 blur-3xl" />

                <div className="relative flex h-full flex-col justify-between p-12">
                    <Link href="/">
                        <Logo terang />
                    </Link>

                    <div>
                        <p className="naik font-skrip text-4xl text-[#9cc0ff]">{skrip}</p>
                        <p className="naik mt-3 max-w-md text-3xl font-extrabold leading-tight" style={{ '--jeda': '0.1s' }}>
                            {keterangan}
                        </p>
                        {poin.length > 0 && (
                            <ul className="naik mt-8 space-y-3 text-sm text-white/80" style={{ '--jeda': '0.25s' }}>
                                {poin.map((p) => (
                                    <li key={p} className="flex items-center gap-3">
                                        <span className="flex size-7 items-center justify-center rounded-full bg-white/10">
                                            <Ikon nama="perisai" className="size-4" />
                                        </span>
                                        {p}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>

                    <p className="text-xs text-white/50">
                        © {new Date().getFullYear()} {YAYASAN.nama}
                    </p>
                </div>
            </aside>

            <main className="flex flex-col px-5 py-8 md:px-12">
                <div className="flex items-center justify-between">
                    <Link href="/" className="lg:invisible">
                        <Logo />
                    </Link>
                    <Link href="/" className="inline-flex items-center gap-1.5 text-sm font-medium text-pudar hover:text-navy">
                        <Ikon nama="panah" className="size-4 rotate-180" tebal={2} />
                        Halaman depan
                    </Link>
                </div>

                <div className="naik mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-12" style={{ '--jeda': '0.15s' }}>
                    {children}
                </div>
            </main>
        </div>
    )
}