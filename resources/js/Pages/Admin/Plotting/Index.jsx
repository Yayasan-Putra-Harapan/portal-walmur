import { Link, router } from '@inertiajs/react'
import Ikon from '@/components/Ikon'
import LayoutAdmin from '@/Layouts/LayoutAdmin'
import { Kosong, TOMBOL_UTAMA } from '@/components/UI'
import { waktu } from '@/lib/format'

function namaPeran(a) {
    return a.peran === 'admin_yayasan' ? 'Admin yayasan' : `Jenjang ${a.jenjang}`
}

function ubahStatus(a, aktif) {
    const tanya = aktif
        ? `Aktifkan kembali ${a.nama} sebagai ${namaPeran(a).toLowerCase()}?`
        : `Cabut ${a.nama} dari admin portal? Informasi yang pernah dibuatnya tetap tersimpan.`
    if (!window.confirm(tanya)) return
    router.put(`/admin/plotting/${a.id}/status`, { aktif }, { preserveScroll: true })
}

export default function Index({ admin, batas, terisi }) {
    const tombolTambah = (
        <Link href="/admin/plotting/tambah" className={TOMBOL_UTAMA}>
            <Ikon nama="tambah" className="size-4" tebal={2} />
            Tetapkan admin
        </Link>
    )

    return (
        <LayoutAdmin judul="Plotting admin" aksi={tombolTambah}>
            <p className="flex items-center gap-2 text-sm text-pudar">
                <Ikon nama="perisai" className="size-4 text-biru" />
                Akun dan kata sandi dikelola di MDM. Di sini Anda menetapkan guru/karyawan mana yang menjadi admin portal.
            </p>

            <div className="grid grid-cols-2 gap-3 sm:grid-cols-5">
                {[['YAYASAN', 'Yayasan'], ['PAUD', 'PAUD'], ['SD', 'SD'], ['SMP', 'SMP'], ['SMA', 'SMA']].map(([kunci, label]) => (
                    <div key={kunci} className="rounded-xl border border-garis bg-white px-4 py-3">
                        <p className="text-xs font-semibold text-pudar">{label}</p>
                        <p className="mt-1 text-xl font-extrabold text-navy">
                            {terisi[kunci] ?? 0}
                            <span className="text-sm font-semibold text-pudar"> / {batas}</span>
                        </p>
                    </div>
                ))}
            </div>

            {admin.length === 0 ? (
                <Kosong ikon="pengguna" judul="Belum ada admin" isi="Tetapkan guru/karyawan dari MDM sebagai admin yayasan atau admin jenjang." aksi={tombolTambah} />
            ) : (
                <div className="overflow-x-auto rounded-2xl border border-garis bg-white">
                    <table className="w-full min-w-[46rem] text-left text-sm">
                        <thead className="border-b border-garis bg-biru-muda/40 text-navy">
                            <tr>
                                <th className="px-5 py-3 font-semibold">Guru / karyawan</th>
                                <th className="px-5 py-3 font-semibold">Unit di MDM</th>
                                <th className="px-5 py-3 font-semibold">Peran portal</th>
                                <th className="px-5 py-3 font-semibold">Status</th>
                                <th className="px-5 py-3 font-semibold">Masuk terakhir</th>
                                <th className="px-5 py-3" />
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-garis">
                            {admin.map((a) => (
                                <tr key={a.id} className={a.aktif ? '' : 'bg-[#fafbfd] text-pudar'}>
                                    <td className="px-5 py-3.5">
                                        <div className="flex items-center gap-3">
                                            <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-biru-muda font-bold text-navy">
                                                {(a.nama ?? 'A').charAt(0).toUpperCase()}
                                            </span>
                                            <div className="min-w-0">
                                                <p className="truncate font-semibold text-navy">{a.nama}</p>
                                                <p className="truncate text-xs text-pudar">
                                                    {a.email}
                                                    {a.nip ? ` · NIP ${a.nip}` : ''}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td className="px-5 py-3.5 text-pudar">{a.unit ?? '-'}</td>
                                    <td className="px-5 py-3.5">
                                        <span className={`rounded-md px-2 py-0.5 text-xs font-semibold ${a.peran === 'admin_yayasan' ? 'bg-navy text-white' : 'bg-biru-muda text-navy'}`}>
                                            {namaPeran(a)}
                                        </span>
                                    </td>
                                    <td className="px-5 py-3.5">
                                        <span
                                            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${
                                                a.aktif ? 'bg-green-50 text-green-700 ring-green-600/20' : 'bg-gray-100 text-gray-600 ring-gray-400/20'
                                            }`}
                                        >
                                            <span className="size-1.5 rounded-full bg-current" />
                                            {a.aktif ? 'Aktif' : 'Dicabut'}
                                        </span>
                                    </td>
                                    <td className="px-5 py-3.5 text-pudar">{a.masuk_terakhir ? waktu(a.masuk_terakhir) : 'Belum pernah'}</td>
                                    <td className="whitespace-nowrap px-5 py-3.5 text-right">
                                        <span className="inline-flex gap-1">
                                            <Link
                                                href={`/admin/plotting/${a.id}/ubah`}
                                                className="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-semibold text-navy hover:bg-biru-muda"
                                            >
                                                <Ikon nama="pensil" className="size-4" /> Ubah
                                            </Link>
                                            {a.aktif ? (
                                                <button
                                                    type="button"
                                                    onClick={() => ubahStatus(a, false)}
                                                    className="rounded-lg px-3 py-1.5 text-sm font-semibold text-red-700 hover:bg-red-50"
                                                >
                                                    Cabut
                                                </button>
                                            ) : (
                                                <button
                                                    type="button"
                                                    onClick={() => ubahStatus(a, true)}
                                                    className="rounded-lg px-3 py-1.5 text-sm font-semibold text-green-700 hover:bg-green-50"
                                                >
                                                    Aktifkan
                                                </button>
                                            )}
                                        </span>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </LayoutAdmin>
    )
}
