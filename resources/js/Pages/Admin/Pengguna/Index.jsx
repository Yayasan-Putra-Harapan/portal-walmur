import { Link } from '@inertiajs/react'
import Ikon from '@/components/Ikon'
import LayoutAdmin from '@/Layouts/LayoutAdmin'
import { TOMBOL_UTAMA } from '@/components/UI'
import { waktu } from '@/lib/format'

export default function Index({ pengguna }) {
    return (
        <LayoutAdmin
            judul="Kelola admin"
            aksi={
                <Link href="/admin/pengguna-admin/baru" className={TOMBOL_UTAMA}>
                    <Ikon nama="tambah" className="size-4" tebal={2} />
                    Tambah admin jenjang
                </Link>
            }
        >
            <p className="flex items-center gap-2 text-sm text-pudar">
                <Ikon nama="perisai" className="size-4 text-biru" />
                Admin yayasan membuat dan mengatur akun admin jenjang. Akun admin yayasan tidak diubah dari sini.
            </p>

            <div className="overflow-x-auto rounded-2xl border border-garis bg-white">
                <table className="w-full min-w-[44rem] text-left text-sm">
                    <thead className="border-b border-garis bg-biru-muda/40 text-navy">
                        <tr>
                            <th className="px-5 py-3 font-semibold">Admin</th>
                            <th className="px-5 py-3 font-semibold">Peran</th>
                            <th className="px-5 py-3 font-semibold">Status</th>
                            <th className="px-5 py-3 font-semibold">Masuk terakhir</th>
                            <th className="px-5 py-3" />
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-garis">
                        {pengguna.map((p) => (
                            <tr key={p.id} className="transition-colors hover:bg-biru-muda/20">
                                <td className="px-5 py-3.5">
                                    <div className="flex items-center gap-3">
                                        <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-biru-muda font-bold text-navy">
                                            {(p.nama ?? 'A').charAt(0).toUpperCase()}
                                        </span>
                                        <div className="min-w-0">
                                            <p className="truncate font-semibold text-navy">{p.nama}</p>
                                            <p className="truncate text-xs text-pudar">{p.email}</p>
                                        </div>
                                    </div>
                                </td>
                                <td className="px-5 py-3.5">
                                    <span className={`rounded-md px-2 py-0.5 text-xs font-semibold ${p.peran === 'admin_yayasan' ? 'bg-navy text-white' : 'bg-biru-muda text-navy'}`}>
                                        {p.peran === 'admin_yayasan' ? 'Admin yayasan' : `Jenjang ${p.jenjang}`}
                                    </span>
                                </td>
                                <td className="px-5 py-3.5">
                                    <span
                                        className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${
                                            p.aktif ? 'bg-green-50 text-green-700 ring-green-600/20' : 'bg-red-50 text-red-700 ring-red-600/20'
                                        }`}
                                    >
                                        <span className="size-1.5 rounded-full bg-current" />
                                        {p.aktif ? 'Aktif' : 'Nonaktif'}
                                    </span>
                                </td>
                                <td className="px-5 py-3.5 text-pudar">{p.masuk_terakhir ? waktu(p.masuk_terakhir) : 'Belum pernah'}</td>
                                <td className="px-5 py-3.5 text-right">
                                    {p.bisa_diubah ? (
                                        <Link
                                            href={`/admin/pengguna-admin/${p.id}/ubah`}
                                            className="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-semibold text-navy hover:bg-biru-muda"
                                        >
                                            <Ikon nama="pensil" className="size-4" /> Ubah
                                        </Link>
                                    ) : (
                                        <span className="text-xs text-pudar">-</span>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </LayoutAdmin>
    )
}
