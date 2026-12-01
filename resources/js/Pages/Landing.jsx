import { Head, Link, useForm } from '@inertiajs/react'
import { useState } from 'react'
import Foto from '@/components/Foto'
import Ikon from '@/components/Ikon'
import Logo from '@/components/Logo'
import MenuMasuk from '@/components/MenuMasuk'
import { YAYASAN } from '@/lib/yayasan'

const NAV = [
    { href: '#tentang', label: 'Tentang' },
    { href: '#jenjang', label: 'Jenjang' },
    { href: '#cara-mulai', label: 'Cara mulai' },
    { href: '#kontak', label: 'Kontak' },
]

const INPUT =
    'w-full rounded-lg border border-garis bg-white px-3 py-2.5 text-sm text-teks placeholder:text-pudar/70 focus:border-biru focus:outline-none focus:ring-2 focus:ring-biru/20'

function Eyebrow({ children, terang = false }) {
    return (
        <p className={`text-xs font-bold tracking-[0.2em] ${terang ? 'text-white/70' : 'text-biru'}`}>{children}</p>
    )
}

function JudulBagian({ eyebrow, judul, isi, tengah = false }) {
    return (
        <div className={tengah ? 'mx-auto max-w-2xl text-center' : ''}>
            <Eyebrow>{eyebrow}</Eyebrow>
            <h2 className="mt-2 text-3xl font-extrabold tracking-tight text-navy md:text-4xl">{judul}</h2>
            {tengah && <span className="mx-auto mt-4 block h-0.5 w-12 rounded bg-biru" />}
            {isi && <p className="mt-4 text-pudar">{isi}</p>}
        </div>
    )
}

// ---------- panel masuk cepat (pengganti kotak pencarian pada referensi) ----------

function PanelMasuk({ sesi }) {
    const [tab, setTab] = useState('wali')
    const wali = useForm({ email: '', password: '' })
    const admin = useForm({ email: '', password: '' })

    if (sesi.wali || sesi.admin) {
        return (
            <div className="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                <p className="text-sm text-pudar">
                    Anda sudah masuk sebagai <span className="font-semibold text-navy">{sesi.wali ? 'wali murid' : 'admin'}</span>.
                </p>
                <Link
                    href={sesi.wali ? '/beranda' : '/admin'}
                    className="inline-flex items-center gap-2 rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy-tua"
                >
                    {sesi.wali ? 'Buka beranda' : 'Buka panel admin'}
                    <Ikon nama="panah" className="size-4" tebal={2} />
                </Link>
            </div>
        )
    }

    const tabKelas = (aktif) =>
        `rounded-md px-4 py-1.5 text-sm font-semibold transition-colors ${
            aktif ? 'bg-navy text-white' : 'text-pudar hover:text-navy'
        }`

    return (
        <div>
            <div role="tablist" aria-label="Masuk sebagai" className="flex gap-1">
                <button type="button" role="tab" aria-selected={tab === 'wali'} onClick={() => setTab('wali')} className={tabKelas(tab === 'wali')}>
                    Wali murid
                </button>
                <button type="button" role="tab" aria-selected={tab === 'admin'} onClick={() => setTab('admin')} className={tabKelas(tab === 'admin')}>
                    Admin sekolah
                </button>
            </div>

            {tab === 'wali' ? (
                <form
                    onSubmit={(e) => {
                        e.preventDefault()
                        wali.post('/masuk', { onFinish: () => wali.reset('password') })
                    }}
                    className="mt-4 grid gap-3 md:grid-cols-[1fr_1fr_auto] md:items-end"
                >
                    <label className="block">
                        <span className="mb-1 block text-xs font-medium text-pudar">Email wali</span>
                        <input
                            type="email"
                            autoComplete="username"
                            value={wali.data.email}
                            onChange={(e) => wali.setData('email', e.target.value)}
                            placeholder="nama@email.com"
                            className={INPUT}
                        />
                    </label>
                    <label className="block">
                        <span className="mb-1 block text-xs font-medium text-pudar">Kata sandi</span>
                        <input
                            type="password"
                            autoComplete="current-password"
                            value={wali.data.password}
                            onChange={(e) => wali.setData('password', e.target.value)}
                            className={INPUT}
                        />
                    </label>
                    <button
                        type="submit"
                        disabled={wali.processing}
                        className="inline-flex items-center justify-center gap-2 rounded-lg bg-navy px-6 py-2.5 text-sm font-semibold text-white hover:bg-navy-tua disabled:opacity-60"
                    >
                        {wali.processing ? 'Memeriksa…' : 'Masuk'}
                        <Ikon nama="kunci" className="size-4" tebal={2} />
                    </button>
                    {(wali.errors.email || wali.errors.password) && (
                        <p className="text-sm text-red-700 md:col-span-3">{wali.errors.email ?? wali.errors.password}</p>
                    )}
                </form>
            ) : (
                <form
                    onSubmit={(e) => {
                        e.preventDefault()
                        admin.post('/admin/masuk', { onFinish: () => admin.reset('password') })
                    }}
                    className="mt-4 grid gap-3 md:grid-cols-[1fr_1fr_auto] md:items-end"
                >
                    <label className="block">
                        <span className="mb-1 block text-xs font-medium text-pudar">Email admin</span>
                        <input
                            type="email"
                            autoComplete="username"
                            value={admin.data.email}
                            onChange={(e) => admin.setData('email', e.target.value)}
                            className={INPUT}
                        />
                    </label>
                    <label className="block">
                        <span className="mb-1 block text-xs font-medium text-pudar">Kata sandi</span>
                        <input
                            type="password"
                            autoComplete="current-password"
                            value={admin.data.password}
                            onChange={(e) => admin.setData('password', e.target.value)}
                            className={INPUT}
                        />
                    </label>
                    <button
                        type="submit"
                        disabled={admin.processing}
                        className="inline-flex items-center justify-center gap-2 rounded-lg bg-navy px-6 py-2.5 text-sm font-semibold text-white hover:bg-navy-tua disabled:opacity-60"
                    >
                        {admin.processing ? 'Memeriksa…' : 'Masuk'}
                        <Ikon nama="kunci" className="size-4" tebal={2} />
                    </button>
                    {admin.errors.email && <p className="text-sm text-red-700 md:col-span-3">{admin.errors.email}</p>}
                </form>
            )}
        </div>
    )
}

// ---------- halaman ----------

export default function Landing({ sesi }) {
    return (
        <>
            <Head title={YAYASAN.nama} />

            {/* Navigasi */}
            <header className="sticky top-0 z-20 border-b border-garis bg-white/90 backdrop-blur">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-6 px-5 py-3.5 md:px-8">
                    <a href="#">
                        <Logo />
                    </a>
                    <nav aria-label="Navigasi halaman" className="hidden gap-8 text-sm font-medium text-teks md:flex">
                        {NAV.map((n) => (
                            <a key={n.href} href={n.href} className="garis-aktif hover:text-navy">
                                {n.label}
                            </a>
                        ))}
                    </nav>
                    {sesi.wali || sesi.admin ? (
                        <Link
                            href={sesi.wali ? '/beranda' : '/admin'}
                            className="rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy-tua"
                        >
                            {sesi.wali ? 'Buka beranda' : 'Buka panel admin'}
                        </Link>
                    ) : (
                        <MenuMasuk />
                    )}
                </div>
            </header>

            <main>
                {/* Hero: teks di kiri, foto sekolah di kanan dengan pudar ke putih */}
                <section className="relative overflow-hidden">
                    <div className="absolute inset-0 lg:left-[38%]">
                        <Foto src={YAYASAN.fotoHero} alt="Lingkungan sekolah Yayasan Putra Harapan" className="perbesar size-full" />
                        <div className="absolute inset-0 bg-gradient-to-r from-white via-white/85 to-white/10 lg:via-white/30" />
                    </div>

                    <div className="relative mx-auto max-w-7xl px-5 pb-36 pt-16 md:px-8 md:pb-44 md:pt-24">
                        <h1 className="naik max-w-2xl text-4xl font-extrabold leading-[1.1] tracking-tight text-navy md:text-6xl">
                            {YAYASAN.judul.map((b) => (
                                <span key={b} className="block">
                                    {b}
                                </span>
                            ))}
                        </h1>
                        <p className="naik mt-2 font-skrip text-4xl text-biru md:text-5xl" style={{ '--jeda': '0.15s' }}>
                            {YAYASAN.skrip}
                        </p>
                        <p className="naik mt-6 max-w-md text-pudar md:text-lg" style={{ '--jeda': '0.3s' }}>
                            {YAYASAN.deskripsi}
                        </p>
                        <div className="naik mt-8" style={{ '--jeda': '0.45s' }}>
                            <a
                                href="#cara-mulai"
                                className="inline-flex items-center gap-2 rounded-lg bg-navy px-6 py-3 text-sm font-semibold text-white transition-transform hover:-translate-y-0.5 hover:bg-navy-tua"
                            >
                                Lihat cara mulai
                                <Ikon nama="panah" className="size-4" tebal={2} />
                            </a>
                        </div>

                        <ul className="naik mt-12 flex max-w-lg divide-x divide-garis" style={{ '--jeda': '0.6s' }}>
                            {YAYASAN.sorotan.map((s) => (
                                <li key={s.judul} className="flex-1 px-4 first:pl-0">
                                    <Ikon nama={s.ikon} className="size-7 text-navy" />
                                    <p className="mt-2 text-sm font-semibold text-navy">{s.judul}</p>
                                    <p className="text-xs text-pudar">{s.isi}</p>
                                </li>
                            ))}
                        </ul>
                    </div>
                </section>

                {/* Panel masuk cepat yang menumpang di bawah hero */}
                <div className="relative z-10 mx-auto -mt-24 max-w-6xl px-5 md:px-8">
                    <div className="naik rounded-2xl border border-garis bg-white p-5 shadow-[0_24px_60px_-28px_rgba(11,31,75,0.45)] md:p-6" style={{ '--jeda': '0.75s' }}>
                        <PanelMasuk sesi={sesi} />
                    </div>
                </div>

                {/* Keunggulan */}
                <section id="tentang" className="mx-auto max-w-7xl scroll-mt-20 px-5 py-24 md:px-8">
                    <JudulBagian
                        tengah
                        eyebrow="KENAPA PORTAL INI"
                        judul="Resmi. Ringkas. Terhubung."
                        isi="Satu tempat untuk semua kabar sekolah anak, langsung dari sistem sekolah."
                    />
                    <ul className="mt-14 grid gap-10 sm:grid-cols-2 lg:grid-cols-4 lg:divide-x lg:divide-garis">
                        {YAYASAN.keunggulan.map((k) => (
                            <li key={k.judul} className="lg:px-6 lg:first:pl-0">
                                <span className="flex size-14 items-center justify-center rounded-full bg-biru-muda text-navy">
                                    <Ikon nama={k.ikon} className="size-6" />
                                </span>
                                <h3 className="mt-5 font-bold text-navy">{k.judul}</h3>
                                <p className="mt-2 text-sm leading-relaxed text-pudar">{k.isi}</p>
                            </li>
                        ))}
                    </ul>
                </section>

                {/* Jenjang */}
                <section id="jenjang" className="mx-auto max-w-7xl scroll-mt-20 px-5 pb-24 md:px-8">
                    <JudulBagian eyebrow="JENJANG PENDIDIKAN" judul="Dari PAUD sampai SMA" />
                    <ul className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        {YAYASAN.jenjang.map((j) => (
                            <li key={j.nama} className="group overflow-hidden rounded-xl border border-garis bg-white transition-shadow hover:shadow-[0_18px_40px_-24px_rgba(11,31,75,0.45)]">
                                <div className="relative h-44 overflow-hidden">
                                    <Foto src={j.foto} alt={`Siswa jenjang ${j.nama}`} ikon="toga" className="size-full transition-transform duration-500 group-hover:scale-105" />
                                    <span className="absolute left-3 top-3 rounded-md bg-navy px-2 py-1 text-xs font-semibold text-white">
                                        {j.label}
                                    </span>
                                </div>
                                <div className="p-5">
                                    <h3 className="text-2xl font-extrabold text-navy">{j.nama}</h3>
                                    <p className="mt-2 text-sm leading-relaxed text-pudar">{j.isi}</p>
                                </div>
                            </li>
                        ))}
                    </ul>
                </section>

                {/* Cara mulai */}
                <section id="cara-mulai" className="scroll-mt-20 px-5 md:px-8">
                    <div className="mx-auto max-w-7xl rounded-3xl bg-biru-muda/60 px-6 py-16 md:px-12">
                        <JudulBagian tengah eyebrow="CARA MULAI" judul="Tiga langkah untuk masuk" />
                        <ol className="mt-12 grid gap-6 md:grid-cols-3">
                            {YAYASAN.langkah.map((l, i) => (
                                <li key={l.judul} className="rounded-xl bg-white p-6 shadow-[0_12px_30px_-24px_rgba(11,31,75,0.5)]">
                                    <span className="flex size-10 items-center justify-center rounded-full bg-navy text-sm font-bold text-white">
                                        {i + 1}
                                    </span>
                                    <h3 className="mt-4 font-bold text-navy">{l.judul}</h3>
                                    <p className="mt-2 text-sm leading-relaxed text-pudar">{l.isi}</p>
                                </li>
                            ))}
                        </ol>
                    </div>
                </section>

                {/* Ajakan */}
                <section className="relative mt-24 overflow-hidden bg-navy">
                    <div className="absolute inset-y-0 right-0 hidden w-1/2 md:block">
                        <Foto src={YAYASAN.fotoAjakan} alt="" className="size-full opacity-40" />
                        <div className="absolute inset-0 bg-gradient-to-r from-navy to-navy/30" />
                    </div>
                    <div className="relative mx-auto flex max-w-7xl flex-col gap-6 px-5 py-14 md:px-8">
                        <h2 className="max-w-xl text-2xl font-extrabold text-white md:text-3xl">Email Anda belum terdaftar?</h2>
                        <p className="max-w-xl text-white/75">
                            Hubungi tata usaha sekolah untuk memperbarui email wali. Setelah terdaftar, Anda bisa langsung masuk ke portal.
                        </p>
                        <div className="flex flex-wrap items-center gap-6">
                            <Link href="/masuk" className="inline-flex items-center gap-2 rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-navy hover:bg-biru-muda">
                                Masuk sebagai wali murid
                                <Ikon nama="panah" className="size-4" tebal={2} />
                            </Link>
                            <a href={`tel:${YAYASAN.telepon.replace(/[^0-9+]/g, '')}`} className="inline-flex items-center gap-2 text-sm font-semibold text-white">
                                <Ikon nama="telepon" className="size-4" />
                                {YAYASAN.telepon}
                            </a>
                        </div>
                    </div>
                </section>
            </main>

            {/* Kaki halaman */}
            <footer id="kontak" className="bg-navy-tua text-white/75">
                <div className="mx-auto grid max-w-7xl gap-10 px-5 py-14 md:grid-cols-[1.4fr_1fr_1.4fr] md:px-8">
                    <div>
                        <Logo terang />
                        <p className="mt-4 max-w-xs text-sm leading-relaxed">
                            Portal wali murid {YAYASAN.nama} untuk jenjang PAUD, SD, SMP, dan SMA.
                        </p>
                    </div>
                    <div>
                        <h3 className="font-semibold text-white">Tautan</h3>
                        <ul className="mt-4 space-y-2 text-sm">
                            {NAV.map((n) => (
                                <li key={n.href}>
                                    <a href={n.href} className="hover:text-white">
                                        {n.label}
                                    </a>
                                </li>
                            ))}
                            <li>
                                <Link href="/masuk" className="hover:text-white">
                                    Masuk wali murid
                                </Link>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h3 className="font-semibold text-white">Kontak</h3>
                        <ul className="mt-4 space-y-3 text-sm">
                            <li className="flex gap-3">
                                <Ikon nama="lokasi" className="mt-0.5 size-4 shrink-0" />
                                {YAYASAN.alamat}
                            </li>
                            <li className="flex gap-3">
                                <Ikon nama="telepon" className="mt-0.5 size-4 shrink-0" />
                                {YAYASAN.telepon}
                            </li>
                            <li className="flex gap-3">
                                <Ikon nama="surat" className="mt-0.5 size-4 shrink-0" />
                                {YAYASAN.email}
                            </li>
                            <li className="flex gap-3">
                                <Ikon nama="jam" className="mt-0.5 size-4 shrink-0" />
                                {YAYASAN.jamLayanan}
                            </li>
                        </ul>
                    </div>
                </div>
                <div className="border-t border-white/10">
                    <p className="mx-auto max-w-7xl px-5 py-5 text-xs md:px-8">
                        © {new Date().getFullYear()} {YAYASAN.nama}. Hak cipta dilindungi.
                    </p>
                </div>
            </footer>
        </>
    )
}