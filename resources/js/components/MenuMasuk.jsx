import { Link } from '@inertiajs/react'
import { useEffect, useRef, useState } from 'react'
import Ikon from '@/components/Ikon'

const PILIHAN = [
    { href: '/masuk', ikon: 'pengguna', judul: 'Sebagai wali murid', isi: 'Masuk dengan email yang terdaftar' },
    { href: '/admin/masuk', ikon: 'kunci', judul: 'Sebagai admin sekolah', isi: 'Kelola pengumuman dan akun admin' },
]

export default function MenuMasuk() {
    const [terbuka, setTerbuka] = useState(false)
    const wadah = useRef(null)

    useEffect(() => {
        if (!terbuka) return

        const klikLuar = (e) => {
            if (wadah.current && !wadah.current.contains(e.target)) setTerbuka(false)
        }
        const tombolEsc = (e) => {
            if (e.key === 'Escape') setTerbuka(false)
        }

        document.addEventListener('mousedown', klikLuar)
        document.addEventListener('keydown', tombolEsc)

        return () => {
            document.removeEventListener('mousedown', klikLuar)
            document.removeEventListener('keydown', tombolEsc)
        }
    }, [terbuka])

    return (
        <div ref={wadah} className="relative">
            <button
                type="button"
                aria-haspopup="menu"
                aria-expanded={terbuka}
                onClick={() => setTerbuka((t) => !t)}
                className="inline-flex items-center gap-2 rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-tua"
            >
                Masuk
                <Ikon nama="bawah" className={`size-4 transition-transform ${terbuka ? 'rotate-180' : ''}`} tebal={2} />
            </button>

            {terbuka && (
                <div
                    role="menu"
                    className="buka-menu absolute right-0 z-30 mt-2 w-80 rounded-xl border border-garis bg-white p-2 shadow-[0_18px_40px_-16px_rgba(11,31,75,0.35)]"
                >
                    {PILIHAN.map((p) => (
                        <Link
                            key={p.href}
                            href={p.href}
                            role="menuitem"
                            className="flex items-center gap-3 rounded-lg px-3 py-3 transition-colors hover:bg-biru-muda focus-visible:bg-biru-muda"
                        >
                            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-biru-muda text-navy">
                                <Ikon nama={p.ikon} />
                            </span>
                            <span>
                                <span className="block text-sm font-semibold text-navy">{p.judul}</span>
                                <span className="block text-xs text-pudar">{p.isi}</span>
                            </span>
                        </Link>
                    ))}
                </div>
            )}
        </div>
    )
}