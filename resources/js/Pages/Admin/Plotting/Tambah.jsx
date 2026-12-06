import { Link, router, useForm } from '@inertiajs/react'
import { useState } from 'react'
import Ikon from '@/components/Ikon'
import LayoutAdmin from '@/Layouts/LayoutAdmin'
import { Galat, KELAS_INPUT, TautanKembali, TOMBOL_GARIS, TOMBOL_UTAMA } from '@/components/UI'
import PilihPeran from '@/components/PilihPeranAdmin'

export default function Tambah({ kata, jenis, halaman, karyawan, berikutnya, galatMdm, pilihanJenjang, batas, terisi }) {
    const [cari, setCari] = useState(kata ?? '')
    const [dipilih, setDipilih] = useState(null)
    const form = useForm({ karyawan_id: '', peran: 'admin_jenjang', jenjang: '' })

    function jalankanCari(e, hal = 1, jenisBaru = jenis) {
        e?.preventDefault()
        setDipilih(null)
        router.get(
            '/admin/plotting/tambah',
            { q: cari || undefined, jenis: jenisBaru || undefined, halaman: hal },
            { preserveState: true, replace: true },
        )
    }

    function pilih(k) {
        setDipilih(k)
        form.clearErrors()
        form.setData({ karyawan_id: k.id, peran: 'admin_jenjang', jenjang: k.saran_jenjang ?? '' })
    }

    function simpan(e) {
        e.preventDefault()
        form.post('/admin/plotting')
    }

    return (
        <LayoutAdmin judul="Tetapkan admin">
            <TautanKembali href="/admin/plotting">Plotting admin</TautanKembali>

            <div className="grid gap-6 xl:grid-cols-[1fr_24rem]">
                <section className="space-y-4 rounded-2xl border border-garis bg-white p-6">
                    <h2 className="text-lg font-extrabold text-navy">1. Pilih guru atau karyawan dari MDM</h2>

                    <form onSubmit={jalankanCari} className="flex gap-2">
                        <input
                            type="search"
                            value={cari}
                            onChange={(e) => setCari(e.target.value)}
                            placeholder="Cari nama, NIP, atau email"
                            className={KELAS_INPUT}
                        />
                        <button type="submit" className={TOMBOL_GARIS}>
                            Cari
                        </button>
                    </form>

                    <div className="flex gap-1 rounded-lg bg-biru-muda/50 p-1 text-sm">
                        {[
                            [null, 'Semua'],
                            ['guru', 'Guru'],
                            ['karyawan', 'Karyawan'],
                        ].map(([nilai, label]) => (
                            <button
                                key={label}
                                type="button"
                                onClick={() => jalankanCari(null, 1, nilai)}
                                className={`flex-1 rounded-md px-3 py-1.5 font-semibold ${
                                    (jenis ?? null) === nilai ? 'bg-white text-navy shadow-sm' : 'text-pudar hover:text-navy'
                                }`}
                            >
                                {label}
                            </button>
                        ))}
                    </div>

                    {galatMdm && <p className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{galatMdm}</p>}

                    {!galatMdm && karyawan.length === 0 && (
                        <p className="py-6 text-center text-sm text-pudar">Tidak ada guru/karyawan yang cocok.</p>
                    )}

                    <ul className="divide-y divide-garis">
                        {karyawan.map((k) => (
                            <li key={k.id} className={`flex items-center gap-3 py-3 ${dipilih?.id === k.id ? 'rounded-lg bg-biru-muda/50 px-3' : ''}`}>
                                <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-biru-muda font-bold text-navy">
                                    {k.nama.charAt(0).toUpperCase()}
                                </span>
                                <div className="min-w-0 flex-1">
                                    <p className="flex items-center gap-2 truncate font-semibold text-navy">
                                        {k.nama}
                                        <span
                                            className={`shrink-0 rounded px-1.5 py-0.5 text-[0.65rem] font-semibold ${
                                                k.jenis === 'guru' ? 'bg-biru-muda text-navy' : 'bg-gray-100 text-gray-600'
                                            }`}
                                        >
                                            {k.jenis === 'guru' ? 'Guru' : 'Karyawan'}
                                        </span>
                                    </p>
                                    <p className="truncate text-xs text-pudar">
                                        {[k.unit, k.jabatan, k.nip ? `NIP ${k.nip}` : null].filter(Boolean).join(' · ')}
                                    </p>
                                </div>
                                {k.sudah_admin ? (
                                    <span className="text-xs font-semibold text-pudar">Sudah admin</span>
                                ) : !k.aktif ? (
                                    <span className="text-xs font-semibold text-pudar">Nonaktif di MDM</span>
                                ) : (
                                    <button type="button" onClick={() => pilih(k)} className="rounded-lg px-3 py-1.5 text-sm font-semibold text-biru hover:bg-biru-muda">
                                        {dipilih?.id === k.id ? 'Dipilih' : 'Pilih'}
                                    </button>
                                )}
                            </li>
                        ))}
                    </ul>

                    {(halaman > 1 || berikutnya) && (
                        <div className="flex justify-between text-sm font-semibold text-navy">
                            {halaman > 1 ? (
                                <button type="button" onClick={() => jalankanCari(null, halaman - 1)}>
                                    Sebelumnya
                                </button>
                            ) : (
                                <span />
                            )}
                            {berikutnya && (
                                <button type="button" onClick={() => jalankanCari(null, halaman + 1)}>
                                    Berikutnya
                                </button>
                            )}
                        </div>
                    )}
                </section>

                <section className="space-y-5 self-start rounded-2xl border border-garis bg-white p-6">
                    <h2 className="text-lg font-extrabold text-navy">2. Tentukan perannya</h2>

                    {dipilih ? (
                        <form onSubmit={simpan} className="space-y-5" noValidate>
                            <div className="flex items-center gap-3 rounded-xl bg-biru-muda/50 p-4">
                                <Ikon nama="pengguna" className="size-5 text-biru" />
                                <div className="min-w-0">
                                    <p className="truncate font-semibold text-navy">{dipilih.nama}</p>
                                    <p className="truncate text-xs text-pudar">{dipilih.email ?? 'Email belum ada di MDM'}</p>
                                </div>
                            </div>
                            <Galat pesan={form.errors.karyawan_id} />

                            <PilihPeran form={form} pilihanJenjang={pilihanJenjang} batas={batas} terisi={terisi} />

                            <div className="flex items-center gap-4">
                                <button type="submit" disabled={form.processing} className={`${TOMBOL_UTAMA} flex-1`}>
                                    {form.processing ? 'Menyimpan…' : 'Tetapkan sebagai admin'}
                                </button>
                                <Link href="/admin/plotting" className="text-sm font-medium text-pudar hover:text-navy">
                                    Batal
                                </Link>
                            </div>
                        </form>
                    ) : (
                        <p className="text-sm text-pudar">Pilih satu guru/karyawan di sebelah kiri terlebih dahulu.</p>
                    )}
                </section>
            </div>
        </LayoutAdmin>
    )
}
