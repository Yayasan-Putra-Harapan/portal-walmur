import { Head, Link, router, usePage } from '@inertiajs/react'
import Ikon from '@/components/Ikon'
import Logo from '@/components/Logo'

const MENU = [
    { href: '/beranda', label: 'Beranda', juga: ['/informasi'] },
    { href: '/anak', label: 'Data Anak' },
    { href: '/keluhan', label: 'Keluhan' },
]

export default function LayoutWali({ judul, children }) {
    const { flash } = usePage().props
    const { url } = usePage()

    const aktif = (m) =>
        [m.href, ...(m.juga ?? [])].some((h) => url === h || url.startsWith(`${h}/`) || url.startsWith(`${h}?`))

    return (
        <div className="min-h-screen bg-white">
            {judul && <Head title={judul} />}

            <header className="sticky top-0 z-20 border-b border-garis bg-white/90 backdrop-blur">
                <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-8 gap-y-3 px-5 py-3.5 md:px-8">
                    <Link href="/beranda">
                        <Logo />
                    </Link>

                    <nav aria-label="Menu utama" className="order-3 flex w-full gap-7 text-sm font-medium sm:order-none sm:w-auto">
                        {MENU.map((m) => (
                            <Link
                                key={m.href}
                                href={m.href}
                                aria-current={aktif(m) ? 'page' : undefined}
                                className={`garis-aktif ${aktif(m) ? 'text-navy' : 'text-pudar hover:text-navy'}`}
                            >
                                {m.label}
                            </Link>
                        ))}
                    </nav>

                    <button
                        type="button"
                        onClick={() => router.post('/keluar')}
                        className="inline-flex items-center gap-2 rounded-lg border border-navy px-4 py-2 text-sm font-semibold text-navy transition-colors hover:bg-navy hover:text-white"
                    >
                        <Ikon nama="keluar" className="size-4" tebal={2} />
                        Keluar
                    </button>
                </div>
            </header>

            <main className="mx-auto max-w-7xl space-y-6 px-5 pb-20 pt-8 md:px-8">
                {judul && <h1 className="text-3xl font-extrabold tracking-tight text-navy">{judul}</h1>}

                {flash?.status && (
                    <p role="status" className="naik flex items-center gap-3 rounded-xl border border-biru/20 bg-biru-muda px-4 py-3 text-sm text-navy">
                        <Ikon nama="perisai" className="size-5 shrink-0" />
                        {flash.status}
                    </p>
                )}

                {children}
            </main>
        </div>
    )
}