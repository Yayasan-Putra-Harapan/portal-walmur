import { Head } from '@inertiajs/react'
import Ikon from '@/components/Ikon'
import LayoutWali from '@/Layouts/LayoutWali'
import { TautanKembali, ukuranBerkas } from '@/components/UI'
import { tanggal, waktu } from '@/lib/format'

function Keterangan({ ikon, label, isi }) {
    return (
        <div className="flex items-center gap-3 rounded-xl bg-white/10 px-4 py-3">
            <Ikon nama={ikon} className="size-5 shrink-0 text-[#9cc0ff]" />
            <div>
                <p className="text-xs text-white/70">{label}</p>
                <p className="text-sm font-semibold">{isi}</p>
            </div>
        </div>
    )
}

export default function Tampil({ informasi }) {
    return (
        <LayoutWali>
            <Head title={informasi.judul} />
            <TautanKembali href="/informasi">Semua pengumuman</TautanKembali>

            <header className="relative overflow-hidden rounded-3xl bg-navy px-6 py-10 text-white md:px-10">
                <div aria-hidden="true" className="pointer-events-none absolute -right-16 -top-24 size-72 rounded-full bg-biru/40 blur-3xl" />

                <div className="relative">
                    <span className="naik inline-block rounded-md bg-white/15 px-2.5 py-1 text-xs font-semibold">
                        {informasi.jenjang === 'SEMUA' ? 'Semua jenjang' : `Jenjang ${informasi.jenjang}`}
                    </span>
                    <h1 className="naik mt-4 max-w-3xl text-3xl font-extrabold leading-tight tracking-tight md:text-4xl" style={{ '--jeda': '0.1s' }}>
                        {informasi.judul}
                    </h1>

                    <div className="naik mt-8 grid gap-3 sm:grid-cols-3" style={{ '--jeda': '0.2s' }}>
                        <Keterangan ikon="jam" label="Diterbitkan" isi={waktu(informasi.dibuat)} />
                        {informasi.tanggal && <Keterangan ikon="kalender" label="Tanggal kegiatan" isi={tanggal(informasi.tanggal)} />}
                        {informasi.lokasi && <Keterangan ikon="lokasi" label="Lokasi" isi={informasi.lokasi} />}
                    </div>
                </div>
            </header>

            <div className="grid gap-8 lg:grid-cols-[1fr_20rem]">
                <article className="rounded-2xl border border-garis bg-white p-6 md:p-8">
                    {/* teks biasa, bukan HTML: React meloloskan karakter khusus sehingga aman dari XSS */}
                    <p className="max-w-prose whitespace-pre-wrap break-words leading-relaxed text-teks">{informasi.isi}</p>
                </article>

                <aside>
                    <section className="rounded-2xl bg-biru-muda/60 p-6 lg:sticky lg:top-24">
                        <h2 className="flex items-center gap-2 text-lg font-extrabold text-navy">
                            <Ikon nama="surat" className="size-5 text-biru" /> Berkas
                        </h2>

                        {informasi.berkas.length === 0 ? (
                            <p className="mt-3 text-sm text-pudar">Tidak ada berkas pada pengumuman ini.</p>
                        ) : (
                            <ul className="mt-4 space-y-2">
                                {informasi.berkas.map((b) => (
                                    <li key={b.id}>
                                        <a href={b.unduh} className="group flex items-center gap-3 rounded-xl bg-white px-4 py-3 transition-shadow hover:shadow-md">
                                            <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-biru-muda text-navy">
                                                <Ikon nama="unduh" className="size-4" tebal={2} />
                                            </span>
                                            <span className="min-w-0">
                                                <span className="block truncate text-sm font-semibold text-navy group-hover:text-biru">{b.nama}</span>
                                                <span className="block text-xs text-pudar">{ukuranBerkas(b.ukuran)}</span>
                                            </span>
                                        </a>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </aside>
            </div>
        </LayoutWali>
    )
}
