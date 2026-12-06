import { Head, Link, router, usePage } from '@inertiajs/react'
import Ikon from '@/components/Ikon'
import Logo from '@/components/Logo'

const MENU = [
    { href: '/admin', label: 'Beranda', ikon: 'dasbor', persis: true, untuk: ['admin_yayasan', 'admin_jenjang'] },
    { href: '/admin/informasi', label: 'Informasi', ikon: 'pengumuman', untuk: ['admin_yayasan', 'admin_jenjang'] },
    { href: '/admin/rekap', label: 'Rekap', ikon: 'grafik', untuk: ['admin_yayasan', 'admin_jenjang'] },
    { href: '/admin/plotting', label: 'Plotting Admin', ikon: 'pengguna', untuk: ['superadmin'] },
]

function namaPeran(peran, jenjang) {
    if (peran === 'superadmin') return 'Superadmin'
    if (peran === 'admin_yayasan') return 'Admin yayasan'
    return jenjang ? `Admin jenjang ${jenjang}` : 'Admin jenjang'
}

export default function LayoutAdmin({ judul, aksi, children }) {
    const { flash, peranAdmin, namaAdmin, jenjangAdmin } = usePage().props
    const { url } = usePage()

    const aktif = (m) => (m.persis ? url === m.href || url.startsWith(`${m.href}?`) : url.startsWith(m.href))
    // menu hanya disembunyikan untuk kenyamanan; hak sebenarnya tetap diperiksa server
    const menu = MENU.filter((m) => m.untuk.includes(peranAdmin))
    const inisial = (namaAdmin ?? 'A').trim().charAt(0).toUpperCase()

    return (
        <div className="min-h-screen bg-[#f6f8fc] lg:grid lg:grid-cols-[16rem_1fr]">
            {judul && <Head title={judul} />}

            {/* bilah samping (layar lebar) / bilah atas (layar kecil) */}
            <aside className="bg-navy text-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col">
                <div className="flex items-center justify-between gap-4 px-5 py-4 lg:block lg:px-6 lg:py-7">
                    <Link href={peranAdmin === 'superadmin' ? '/admin/plotting' : '/admin'}>
                        <Logo terang />
                    </Link>
                    <button
                        type="button"
                        onClick={() => router.post('/admin/keluar')}
                        className="rounded-lg border border-white/30 px-3 py-1.5 text-sm font-semibold lg:hidden"
                    >
                        Keluar
                    </button>
                </div>

                <nav aria-label="Menu admin" className="flex gap-1 overflow-x-auto px-3 pb-3 lg:flex-1 lg:flex-col lg:overflow-visible lg:px-4 lg:pb-0">
                    {menu.map((m) => (
                        <Link
                            key={m.href}
                            href={m.href}
                            aria-current={aktif(m) ? 'page' : undefined}
                            className={`flex shrink-0 items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-semibold transition-colors ${
                                aktif(m) ? 'bg-white text-navy' : 'text-white/75 hover:bg-white/10 hover:text-white'
                            }`}
                        >
                            <Ikon nama={m.ikon} className="size-5" />
                            {m.label}
                        </Link>
                    ))}
                </nav>

                <div className="hidden border-t border-white/10 p-4 lg:block">
                    <div className="flex items-center gap-3 rounded-xl bg-white/5 p-3">
                        <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-white font-extrabold text-navy">{inisial}</span>
                        <div className="min-w-0">
                            <p className="truncate text-sm font-semibold">{namaAdmin ?? 'Admin'}</p>
                            <p className="truncate text-xs text-white/60">{namaPeran(peranAdmin, jenjangAdmin)}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={() => router.post('/admin/keluar')}
                        className="mt-3 flex w-full items-center justify-center gap-2 rounded-xl border border-white/20 px-4 py-2 text-sm font-semibold text-white/85 transition-colors hover:bg-white hover:text-navy"
                    >
                        <Ikon nama="keluar" className="size-4" tebal={2} />
                        Keluar
                    </button>
                </div>
            </aside>

            <main className="min-w-0 space-y-6 px-5 py-8 md:px-10">
                {(judul || aksi) && (
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        {judul && <h1 className="text-3xl font-extrabold tracking-tight text-navy">{judul}</h1>}
                        {aksi}
                    </div>
                )}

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
