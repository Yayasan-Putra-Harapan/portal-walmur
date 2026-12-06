import { Link, router } from '@inertiajs/react'
import Ikon from '@/components/Ikon'
import LayoutAdmin from '@/Layouts/LayoutAdmin'
import { Kosong, TOMBOL_UTAMA } from '@/components/UI'
import { tanggal } from '@/lib/format'

function hapus(item) {
    if (!window.confirm(`Hapus informasi "${item.judul}" beserta berkasnya?`)) return
    router.delete(`/admin/informasi/${item.id}`, { preserveScroll: true })
}

export default function Index({ informasi, admin }) {
    const keterangan =
        admin.peran === 'admin_yayasan'
            ? 'Anda admin yayasan: dapat mengelola informasi semua jenjang.'
            : `Anda admin jenjang ${admin.jenjang}: dapat membuat informasi ${admin.jenjang} dan mengubah informasi milik Anda.`

    const tombolBaru = (
        <Link href="/admin/informasi/baru" className={TOMBOL_UTAMA}>
            <Ikon nama="tambah" className="size-4" tebal={2} />
            Tulis informasi
        </Link>
    )

    return (
        <LayoutAdmin judul="Informasi umum" aksi={tombolBaru}>
            <p className="flex items-center gap-2 text-sm text-pudar">
                <Ikon nama="perisai" className="size-4 text-biru" />
                {keterangan}
            </p>

            {informasi.data.length === 0 ? (
                <Kosong ikon="pengumuman" judul="Belum ada informasi" isi="Tulis pengumuman pertama untuk wali murid." aksi={tombolBaru} />
            ) : (
                <div className="overflow-x-auto rounded-2xl border border-garis bg-white">
                    <table className="w-full min-w-[50rem] text-left text-sm">
                        <thead className="border-b border-garis bg-biru-muda/40 text-navy">
                            <tr>
                                <th className="px-5 py-3 font-semibold">Judul</th>
                                <th className="px-5 py-3 font-semibold">Jenjang</th>
                                <th className="px-5 py-3 font-semibold">Tanggal kegiatan</th>
                                <th className="px-5 py-3 font-semibold">Pembuat</th>
                                <th className="px-5 py-3 text-center font-semibold">Berkas</th>
                                <th className="px-5 py-3 text-center font-semibold">Dibaca</th>
                                <th className="px-5 py-3" />
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-garis">
                            {informasi.data.map((i) => (
                                <tr key={i.id} className="transition-colors hover:bg-biru-muda/20">
                                    <td className="px-5 py-3.5 font-semibold text-navy">{i.judul}</td>
                                    <td className="px-5 py-3.5">
                                        <span className={`rounded-md px-2 py-0.5 text-xs font-semibold ${i.jenjang === 'SEMUA' ? 'bg-navy text-white' : 'bg-biru-muda text-navy'}`}>
                                            {i.jenjang === 'SEMUA' ? 'Semua' : i.jenjang}
                                        </span>
                                    </td>
                                    <td className="px-5 py-3.5 text-pudar">{i.tanggal ? tanggal(i.tanggal) : '-'}</td>
                                    <td className="px-5 py-3.5 text-pudar">{i.pemilik ?? '-'}</td>
                                    <td className="px-5 py-3.5 text-center text-pudar">{i.jumlah_berkas}</td>
                                    <td className="px-5 py-3.5 text-center text-pudar" title="Jumlah wali yang sudah membuka informasi ini">{i.dibaca} wali</td>
                                    <td className="whitespace-nowrap px-5 py-3.5 text-right">
                                        {i.bisa_kelola ? (
                                            <span className="inline-flex gap-1">
                                                <Link
                                                    href={`/admin/informasi/${i.id}/ubah`}
                                                    title="Ubah"
                                                    className="inline-flex size-8 items-center justify-center rounded-lg text-navy hover:bg-biru-muda"
                                                >
                                                    <Ikon nama="pensil" className="size-4" />
                                                    <span className="sr-only">Ubah</span>
                                                </Link>
                                                <button
                                                    type="button"
                                                    title="Hapus"
                                                    onClick={() => hapus(i)}
                                                    className="inline-flex size-8 items-center justify-center rounded-lg text-red-700 hover:bg-red-50"
                                                >
                                                    <Ikon nama="sampah" className="size-4" />
                                                    <span className="sr-only">Hapus</span>
                                                </button>
                                            </span>
                                        ) : (
                                            <span className="text-xs text-pudar">Hanya baca</span>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            {(informasi.prev_page_url || informasi.next_page_url) && (
                <div className="flex justify-between text-sm font-semibold text-navy">
                    {informasi.prev_page_url ? <Link href={informasi.prev_page_url}>Sebelumnya</Link> : <span />}
                    {informasi.next_page_url ? <Link href={informasi.next_page_url}>Berikutnya</Link> : <span />}
                </div>
            )}
        </LayoutAdmin>
    )
}
