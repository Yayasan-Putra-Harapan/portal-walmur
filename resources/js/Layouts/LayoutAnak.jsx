import { Link, router } from '@inertiajs/react'
import Ikon from '@/components/Ikon'
import LayoutWali from '@/Layouts/LayoutWali'
import { TautanKembali } from '@/components/UI'

const IKON_MENU = { ringkasan: 'sekolah', akademik: 'buku', spp: 'dompet', asrama: 'kunci' }

export default function LayoutAnak({ anak, daftarAnak, menu, halaman, children }) {
    const inisial = (anak?.nama ?? 'A').trim().charAt(0).toUpperCase()

    return (
        <LayoutWali>
            <TautanKembali href="/anak">Data Anak</TautanKembali>

            <section className="relative overflow-hidden rounded-3xl bg-navy px-6 py-8 text-white md:px-8">
                <div aria-hidden="true" className="pointer-events-none absolute -right-16 -top-24 size-72 rounded-full bg-biru/40 blur-3xl" />

                <div className="relative flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
                    <div className="flex items-center gap-4">
                        <span className="flex size-16 items-center justify-center rounded-full bg-white text-2xl font-extrabold text-navy">
                            {inisial}
                        </span>
                        <div>
                            <h1 className="naik text-2xl font-extrabold tracking-tight md:text-3xl">{anak?.nama ?? 'Data anak'}</h1>
                            <div className="naik mt-2 flex flex-wrap gap-1.5" style={{ '--jeda': '0.1s' }}>
                                {anak?.jenjang && <span className="rounded-md bg-white/15 px-2 py-0.5 text-xs font-semibold">{anak.jenjang}</span>}
                                {anak?.kelas && <span className="rounded-md bg-white/15 px-2 py-0.5 text-xs font-semibold">Kelas {anak.kelas}</span>}
                                {anak?.status_asrama && <span className="rounded-md bg-white/15 px-2 py-0.5 text-xs font-semibold">Asrama</span>}
                            </div>
                        </div>
                    </div>

                    {daftarAnak.length > 1 && (
                        <label className="relative block">
                            <span className="sr-only">Pilih anak</span>
                            <select
                                className="w-full appearance-none rounded-lg border border-white/20 bg-white/10 py-2.5 pl-4 pr-10 text-sm font-semibold text-white focus:outline-none focus:ring-2 focus:ring-white/40 md:w-64"
                                value={anak?.id ?? ''}
                                onChange={(e) => router.visit(`/anak/${e.target.value}/ringkasan`)}
                            >
                                {daftarAnak.map((a) => (
                                    <option key={a.id} value={a.id} className="text-teks">
                                        {a.nama ?? 'Anak'} ({a.jenjang})
                                    </option>
                                ))}
                            </select>
                            <Ikon nama="bawah" className="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2" tebal={2} />
                        </label>
                    )}
                </div>
            </section>

            <nav aria-label="Menu anak" className="flex gap-2 overflow-x-auto pb-1">
                {menu.map((m) => {
                    const aktif = m.kunci === halaman

                    return (
                        <Link
                            key={m.kunci}
                            href={m.href}
                            aria-current={aktif ? 'page' : undefined}
                            className={`inline-flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition-colors ${
                                aktif ? 'bg-navy text-white' : 'bg-biru-muda/60 text-navy hover:bg-biru-muda'
                            }`}
                        >
                            <Ikon nama={IKON_MENU[m.kunci] ?? 'buku'} className="size-4" />
                            {m.label}
                        </Link>
                    )
                })}
            </nav>

            {children}
        </LayoutWali>
    )
}