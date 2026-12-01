import { Link } from '@inertiajs/react'
import { useMemo } from 'react'
import Ikon from '@/components/Ikon'
import LayoutAdmin from '@/Layouts/LayoutAdmin'
import { waktu } from '@/lib/format'

function sapaan(jam) {
    if (jam < 11) return 'Selamat pagi'
    if (jam < 15) return 'Selamat siang'
    if (jam < 18) return 'Selamat sore'
    return 'Selamat malam'
}

function Angka({ ikon, nilai, label }) {
    return (
        <li className="rounded-2xl border border-garis bg-white p-5">
            <span className="flex size-10 items-center justify-center rounded-full bg-biru-muda text-navy">
                <Ikon nama={ikon} className="size-5" />
            </span>
            <p className="mt-4 text-3xl font-extrabold text-navy">{nilai}</p>
            <p className="text-sm text-pudar">{label}</p>
        </li>
    )
}

function Pintasan({ href, ikon, judul, isi }) {
    return (
        <Link href={href} className="group flex items-center gap-4 rounded-2xl border border-garis bg-white p-5 transition-shadow hover:shadow-[0_18px_40px_-24px_rgba(11,31,75,0.45)]">
            <span className="flex size-12 shrink-0 items-center justify-center rounded-xl bg-navy text-white">
                <Ikon nama={ikon} className="size-5" />
            </span>
            <span className="flex-1">
                <span className="block font-bold text-navy group-hover:text-biru">{judul}</span>
                <span className="block text-sm text-pudar">{isi}</span>
            </span>
            <Ikon nama="panah" className="size-5 text-pudar transition-transform group-hover:translate-x-1" tebal={2} />
        </Link>
    )
}

export default function Beranda({ admin, ringkasan, terbaru }) {
    const sekarang = useMemo(() => new Date(), [])
    const yayasan = admin.peran === 'admin_yayasan'
    const peran = yayasan ? 'Admin yayasan' : `Admin jenjang ${admin.jenjang}`

    return (
        <LayoutAdmin judul={null}>
            <section className="relative overflow-hidden rounded-3xl bg-navy px-6 py-9 text-white md:px-10">
                <div aria-hidden="true" className="pointer-events-none absolute -right-16 -top-24 size-72 rounded-full bg-biru/40 blur-3xl" />
                <div className="relative flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
                    <div>
                        <p className="naik text-sm text-white/70">{peran}</p>
                        <h1 className="naik mt-1 text-3xl font-extrabold tracking-tight md:text-4xl" style={{ '--jeda': '0.1s' }}>
                            {sapaan(sekarang.getHours())}, {admin.nama}
                        </h1>
                        <p className="naik mt-1 font-skrip text-3xl text-[#9cc0ff]" style={{ '--jeda': '0.2s' }}>
                            Ada kabar baru untuk wali murid?
                        </p>
                    </div>
                    <Link href="/admin/informasi/baru" className="naik inline-flex items-center gap-2 self-start rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-navy hover:bg-biru-muda md:self-auto" style={{ '--jeda': '0.3s' }}>
                        <Ikon nama="tambah" className="size-4" tebal={2} />
                        Tulis informasi
                    </Link>
                </div>
            </section>

            <ul className={`grid gap-4 sm:grid-cols-2 ${yayasan ? 'xl:grid-cols-4' : 'xl:grid-cols-3'}`}>
                <Angka ikon="pengumuman" nilai={ringkasan.informasi} label={yayasan ? 'Informasi di semua jenjang' : `Informasi ${admin.jenjang} dan semua jenjang`} />
                <Angka ikon="pensil" nilai={ringkasan.milik_saya} label="Informasi yang Anda tulis" />
                <Angka ikon="kalender" nilai={ringkasan.agenda} label="Kegiatan akan datang" />
                {yayasan && <Angka ikon="pengguna" nilai={ringkasan.admin_aktif} label="Akun admin aktif" />}
            </ul>

            <div className="grid gap-6 lg:grid-cols-[1.6fr_1fr]">
                <section className="rounded-2xl border border-garis bg-white p-6">
                    <div className="flex items-center justify-between gap-3">
                        <h2 className="text-lg font-extrabold text-navy">Informasi terbaru</h2>
                        <Link href="/admin/informasi" className="text-sm font-semibold text-biru hover:underline">
                            Lihat semua
                        </Link>
                    </div>

                    {terbaru.length === 0 ? (
                        <p className="mt-4 text-sm text-pudar">Belum ada informasi.</p>
                    ) : (
                        <ul className="mt-4 divide-y divide-garis">
                            {terbaru.map((i) => (
                                <li key={i.id} className="flex items-center justify-between gap-4 py-3">
                                    <div className="min-w-0">
                                        <p className="truncate font-semibold text-navy">{i.judul}</p>
                                        <p className="mt-0.5 flex gap-3 text-xs text-pudar">
                                            <span>{i.jenjang === 'SEMUA' ? 'Semua jenjang' : i.jenjang}</span>
                                            <span>{waktu(i.dibuat)}</span>
                                        </p>
                                    </div>
                                    {i.bisa_kelola && (
                                        <Link href={`/admin/informasi/${i.id}/ubah`} className="inline-flex shrink-0 items-center gap-1.5 text-sm font-semibold text-biru">
                                            <Ikon nama="pensil" className="size-4" /> Ubah
                                        </Link>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section className="space-y-4">
                    <h2 className="text-lg font-extrabold text-navy">Pintasan</h2>
                    <Pintasan href="/admin/informasi/baru" ikon="tambah" judul="Tulis informasi" isi="Pengumuman baru untuk wali murid" />
                    <Pintasan href="/admin/informasi" ikon="pengumuman" judul="Kelola informasi" isi="Ubah atau hapus informasi" />
                    {yayasan && <Pintasan href="/admin/pengguna-admin" ikon="pengguna" judul="Kelola admin" isi="Akun admin jenjang" />}
                </section>
            </div>
        </LayoutAdmin>
    )
}
