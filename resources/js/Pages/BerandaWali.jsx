import { Link } from '@inertiajs/react'
import { useMemo } from 'react'
import Ikon from '@/components/Ikon'
import LayoutWali from '@/Layouts/LayoutWali'
import LencanaStatus from '@/components/LencanaStatus'
import { rupiah, waktu } from '@/lib/format'

const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']

function sapaan(jam) {
    if (jam < 11) return 'Selamat pagi'
    if (jam < 15) return 'Selamat siang'
    if (jam < 18) return 'Selamat sore'
    return 'Selamat malam'
}

function namaJenjang(j) {
    return j === 'SEMUA' ? 'Semua jenjang' : j
}

function JudulBagian({ eyebrow, judul, aksi }) {
    return (
        <div className="mb-6 flex items-end justify-between gap-4">
            <div>
                <p className="text-xs font-bold tracking-[0.2em] text-biru">{eyebrow}</p>
                <h2 className="mt-1 text-2xl font-extrabold tracking-tight text-navy">{judul}</h2>
            </div>
            {aksi}
        </div>
    )
}

function TautanAksi({ href, children }) {
    return (
        <Link
            href={href}
            className="inline-flex shrink-0 items-center gap-2 rounded-lg border border-navy px-4 py-2 text-sm font-semibold text-navy transition-colors hover:bg-navy hover:text-white"
        >
            {children}
            <Ikon nama="panah" className="size-4" tebal={2} />
        </Link>
    )
}

// ---------- sapaan ----------

function Sapaan({ jumlahAnak, keluhan, agenda }) {
    const sekarang = useMemo(() => new Date(), [])
    const hariIni = sekarang.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })

    const ringkas = [
        { ikon: 'pengguna', angka: jumlahAnak, label: 'anak tertaut' },
        { ikon: 'pesan', angka: keluhan, label: 'keluhan berjalan' },
        { ikon: 'kalender', angka: agenda, label: 'agenda terdekat' },
    ]

    return (
        <section className="relative overflow-hidden rounded-3xl bg-navy px-6 py-10 text-white md:px-10">
            <div aria-hidden="true" className="pointer-events-none absolute -right-16 -top-20 size-72 rounded-full bg-biru/40 blur-3xl" />
            <div aria-hidden="true" className="pointer-events-none absolute -bottom-24 right-40 size-60 rounded-full bg-white/10 blur-3xl" />

            <div className="relative grid gap-8 lg:grid-cols-[1.4fr_1fr] lg:items-end">
                <div>
                    <p className="naik text-sm text-white/70">{hariIni}</p>
                    <h1 className="naik mt-2 text-3xl font-extrabold tracking-tight md:text-5xl" style={{ '--jeda': '0.1s' }}>
                        {sapaan(sekarang.getHours())}, Bapak/Ibu
                    </h1>
                    <p className="naik mt-1 font-skrip text-3xl text-[#9cc0ff] md:text-4xl" style={{ '--jeda': '0.2s' }}>
                        Berikut kabar sekolah hari ini
                    </p>
                </div>

                <ul className="naik grid grid-cols-3 gap-3" style={{ '--jeda': '0.35s' }}>
                    {ringkas.map((r) => (
                        <li key={r.label} className="rounded-2xl bg-white/10 px-4 py-4 backdrop-blur">
                            <Ikon nama={r.ikon} className="size-5 text-[#9cc0ff]" />
                            <p className="mt-2 text-3xl font-extrabold">{r.angka}</p>
                            <p className="text-xs text-white/70">{r.label}</p>
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    )
}

// ---------- anak ----------

function KartuAnak({ a }) {
    const inisial = (a.nama ?? 'A').trim().charAt(0).toUpperCase()

    return (
        <li>
            <Link
                href={a.href}
                className="group flex h-full flex-col rounded-2xl border border-garis bg-white p-5 transition-shadow hover:shadow-[0_18px_40px_-24px_rgba(11,31,75,0.45)]"
            >
                <div className="flex items-center gap-3">
                    <span className="flex size-12 items-center justify-center rounded-full bg-biru-muda text-lg font-extrabold text-navy">
                        {inisial}
                    </span>
                    <div>
                        <p className="font-bold text-navy">{a.nama ?? 'Anak'}</p>
                        <p className="text-xs text-pudar">
                            {a.jenjang}
                            {a.kelas ? `, kelas ${a.kelas}` : ''}
                        </p>
                    </div>
                </div>

                <dl className="mt-5 grid grid-cols-2 gap-3 border-t border-garis pt-4 text-sm">
                    <div>
                        <dt className="flex items-center gap-1.5 text-xs text-pudar">
                            <Ikon nama="dompet" className="size-4" /> SPP
                        </dt>
                        <dd className="mt-1 font-semibold">
                            {a.spp.status === 'error' ? (
                                <span className="font-normal text-pudar">Belum dapat dimuat</span>
                            ) : a.spp.tunggakan > 0 ? (
                                <span className="text-red-700">{rupiah(a.spp.tunggakan)}</span>
                            ) : (
                                <span className="text-green-700">Lunas</span>
                            )}
                        </dd>
                    </div>
                    {a.presensi && (
                        <div>
                            <dt className="flex items-center gap-1.5 text-xs text-pudar">
                                <Ikon nama="kalender" className="size-4" /> Presensi
                            </dt>
                            <dd className="mt-1 font-semibold">
                                {a.presensi.status === 'error' ? (
                                    <span className="font-normal text-pudar">Belum dapat dimuat</span>
                                ) : (
                                    <>
                                        {a.presensi.hadir} hadir
                                        {a.presensi.alpa > 0 && <span className="text-red-700">, {a.presensi.alpa} alpa</span>}
                                    </>
                                )}
                            </dd>
                        </div>
                    )}
                </dl>

                <span className="mt-auto inline-flex items-center gap-1.5 pt-4 text-sm font-semibold text-biru">
                    Lihat rincian
                    <Ikon nama="panah" className="size-4 transition-transform group-hover:translate-x-1" tebal={2} />
                </span>
            </Link>
        </li>
    )
}

function DaftarAnak({ anak }) {
    if (anak.length === 0) {
        return (
            <div className="flex flex-col items-start gap-4 rounded-2xl border border-dashed border-biru/40 bg-biru-muda/50 p-8 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p className="text-lg font-bold text-navy">Belum ada anak yang tertaut</p>
                    <p className="mt-1 text-sm text-pudar">Tautkan anak dengan NIK untuk melihat nilai, presensi, dan SPP.</p>
                </div>
                <Link href="/anak" className="rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy-tua">
                    Tautkan anak
                </Link>
            </div>
        )
    }

    return (
        <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {anak.map((a) => (
                <KartuAnak key={a.id} a={a} />
            ))}
        </ul>
    )
}

// ---------- pengumuman ----------

function KartuPengumuman({ i, utama = false }) {
    return (
        <li className={utama ? 'md:col-span-2' : ''}>
            <Link
                href={`/informasi/${i.id}`}
                className={`group flex h-full flex-col rounded-2xl border border-garis p-6 transition-shadow hover:shadow-[0_18px_40px_-24px_rgba(11,31,75,0.45)] ${
                    utama ? 'bg-gradient-to-br from-biru-muda to-white' : 'bg-white'
                }`}
            >
                <div className="flex items-center justify-between gap-3">
                    <span className="rounded-md bg-navy px-2 py-1 text-xs font-semibold text-white">{namaJenjang(i.jenjang)}</span>
                    {utama && <span className="text-xs font-semibold text-biru">Terbaru</span>}
                </div>
                <h3 className={`mt-4 font-extrabold tracking-tight text-navy ${utama ? 'text-2xl md:text-3xl' : 'text-lg'}`}>{i.judul}</h3>
                <p className={`mt-2 leading-relaxed text-pudar ${utama ? '' : 'line-clamp-3 text-sm'}`}>{i.ringkas}</p>
                <p className="mt-auto flex items-center gap-1.5 pt-4 text-xs text-pudar">
                    <Ikon nama="jam" className="size-4" />
                    {waktu(i.dibuat)}
                </p>
            </Link>
        </li>
    )
}

function PapanPengumuman({ informasi }) {
    if (informasi.length === 0) {
        return <p className="rounded-2xl border border-garis p-8 text-sm text-pudar">Belum ada pengumuman dari sekolah.</p>
    }

    return (
        <ul className="grid gap-5 md:grid-cols-2">
            {informasi.map((i, n) => (
                <KartuPengumuman key={i.id} i={i} utama={n === 0} />
            ))}
        </ul>
    )
}

// ---------- samping ----------

function Agenda({ agenda }) {
    return (
        <section className="rounded-2xl border border-garis p-6">
            <h2 className="flex items-center gap-2 text-lg font-extrabold text-navy">
                <Ikon nama="kalender" className="size-5 text-biru" /> Agenda terdekat
            </h2>

            {agenda.length === 0 ? (
                <p className="mt-4 text-sm text-pudar">Tidak ada kegiatan terjadwal dalam waktu dekat.</p>
            ) : (
                <ol className="mt-5 space-y-4">
                    {agenda.map((a) => {
                        const [, bln, hari] = a.tanggal.split('-')

                        return (
                            <li key={a.id}>
                                <Link href={`/informasi/${a.id}`} className="group flex items-center gap-4">
                                    <span className="flex w-14 shrink-0 flex-col items-center rounded-xl bg-navy py-2 leading-none text-white">
                                        <span className="text-xl font-extrabold">{Number(hari)}</span>
                                        <span className="mt-1 text-[0.7rem] text-white/75">{BULAN[Number(bln) - 1]}</span>
                                    </span>
                                    <span>
                                        <span className="block text-sm font-semibold text-navy group-hover:text-biru">{a.judul}</span>
                                        {a.lokasi && (
                                            <span className="mt-0.5 flex items-center gap-1 text-xs text-pudar">
                                                <Ikon nama="lokasi" className="size-3.5" /> {a.lokasi}
                                            </span>
                                        )}
                                    </span>
                                </Link>
                            </li>
                        )
                    })}
                </ol>
            )}
        </section>
    )
}

function Keluhan({ keluhan }) {
    return (
        <section className="rounded-2xl bg-biru-muda/60 p-6">
            <h2 className="flex items-center gap-2 text-lg font-extrabold text-navy">
                <Ikon nama="pesan" className="size-5 text-biru" /> Keluhan
            </h2>
            <p className="mt-2 text-sm text-pudar">
                {keluhan.jumlah === 0 ? 'Tidak ada keluhan yang sedang diproses.' : `${keluhan.jumlah} keluhan sedang ditangani Humas.`}
            </p>

            {keluhan.terbaru.length > 0 && (
                <ul className="mt-4 space-y-2">
                    {keluhan.terbaru.map((t) => (
                        <li key={t.id}>
                            <Link href={`/keluhan/${t.id}`} className="flex items-start justify-between gap-3 rounded-xl bg-white px-4 py-3 text-sm hover:text-biru">
                                <span className="font-medium">{t.judul}</span>
                                <LencanaStatus status={t.status} label={t.status_label} />
                            </Link>
                        </li>
                    ))}
                </ul>
            )}

            <div className="mt-5 flex flex-wrap gap-3">
                <Link href="/keluhan/baru" className="rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white hover:bg-navy-tua">
                    Buat keluhan
                </Link>
                <Link href="/keluhan" className="rounded-lg px-2 py-2 text-sm font-semibold text-navy hover:text-biru">
                    Lihat semua
                </Link>
            </div>
        </section>
    )
}

// ---------- halaman ----------

export default function BerandaWali({ anak, keluhan, informasi, agenda }) {
    return (
        <LayoutWali>
            <Sapaan jumlahAnak={anak.length} keluhan={keluhan.jumlah} agenda={agenda.length} />

            <section className="pt-6">
                <JudulBagian eyebrow="ANAK ANDA" judul="Ringkasan anak" aksi={<TautanAksi href="/anak">Kelola data anak</TautanAksi>} />
                <DaftarAnak anak={anak} />
            </section>

            <div className="grid gap-8 pt-6 lg:grid-cols-[2fr_1fr]">
                <section>
                    <JudulBagian eyebrow="PENGUMUMAN" judul="Kabar dari sekolah" aksi={<TautanAksi href="/informasi">Semua pengumuman</TautanAksi>} />
                    <PapanPengumuman informasi={informasi} />
                </section>

                <aside className="space-y-6 lg:pt-[4.25rem]">
                    <Agenda agenda={agenda} />
                    <Keluhan keluhan={keluhan} />
                </aside>
            </div>
        </LayoutWali>
    )
}