import { Head, Link } from '@inertiajs/react'
import Ikon from '@/components/Ikon'
import KartuSumber from '@/components/KartuSumber'
import LayoutAnak from '@/Layouts/LayoutAnak'
import { Kosong } from '@/components/UI'
import { rupiah, tanggal } from '@/lib/format'

const JUDUL = { akademik: 'Akademik', perkembangan: 'Perkembangan', spp: 'SPP', asrama: 'Asrama' }
const IKON = { akademik: 'buku', perkembangan: 'buku', spp: 'dompet', asrama: 'kunci' }
const KE_MENU = { akademik: 'akademik', perkembangan: 'akademik', spp: 'spp', asrama: 'asrama' }

function Angka({ nilai, label, merah = false }) {
    return (
        <div className="rounded-xl bg-biru-muda/50 px-3 py-3 text-center">
            <p className={`text-2xl font-extrabold ${merah ? 'text-red-700' : 'text-navy'}`}>{nilai}</p>
            <p className="text-xs text-pudar">{label}</p>
        </div>
    )
}

function Ringkas({ jenis, data }) {
    if (jenis === 'akademik') {
        const p = data.presensi

        return (
            <div className="space-y-4">
                <div className="grid grid-cols-4 gap-2">
                    <Angka nilai={p.hadir} label="Hadir" />
                    <Angka nilai={p.izin} label="Izin" />
                    <Angka nilai={p.sakit} label="Sakit" />
                    <Angka nilai={p.alpa} label="Alpa" merah={p.alpa > 0} />
                </div>
                <p className="text-sm text-pudar">
                    Poin kedisiplinan <span className="font-semibold text-navy">{data.kedisiplinan.poin}</span>
                </p>
            </div>
        )
    }

    if (jenis === 'perkembangan') {
        return (
            <div className="space-y-3 text-sm">
                <p className="text-pudar">{data.periode}</p>
                <ul className="space-y-2">
                    {data.capaian.slice(0, 3).map((c) => (
                        <li key={c.aspek} className="flex items-center justify-between gap-3 rounded-lg bg-biru-muda/50 px-3 py-2">
                            <span className="font-semibold text-navy">{c.aspek}</span>
                            <span className="text-right text-xs text-pudar">{c.tingkat}</span>
                        </li>
                    ))}
                </ul>
            </div>
        )
    }

    if (jenis === 'spp') {
        return data.total_tunggakan > 0 ? (
            <div>
                <p className="text-sm text-pudar">Belum dibayar</p>
                <p className="mt-1 text-3xl font-extrabold text-red-700">{rupiah(data.total_tunggakan)}</p>
            </div>
        ) : (
            <div className="flex items-center gap-3">
                <span className="flex size-10 items-center justify-center rounded-full bg-green-50 text-green-700">
                    <Ikon nama="perisai" className="size-5" />
                </span>
                <p className="font-semibold text-green-700">Semua tagihan lunas</p>
            </div>
        )
    }

    const terakhir = data.aktivitas[0]

    return (
        <div className="space-y-3 text-sm">
            {data.kamar && (
                <p>
                    Kamar <span className="font-semibold text-navy">{data.kamar}</span>
                </p>
            )}
            {terakhir ? (
                <div className="rounded-lg bg-biru-muda/50 px-3 py-2">
                    <p className="text-xs text-pudar">{tanggal(terakhir.tanggal)}</p>
                    <p className="font-medium text-navy">{terakhir.keterangan}</p>
                </div>
            ) : (
                <p className="text-pudar">Belum ada aktivitas tercatat.</p>
            )}
        </div>
    )
}

export default function Ringkasan({ sumber, ...layout }) {
    const daftarJenis = Object.keys(sumber)

    return (
        <LayoutAnak {...layout} halaman="ringkasan">
            <Head title="Ringkasan" />

            {daftarJenis.length === 0 ? (
                <Kosong ikon="buku" judul="Belum ada data" isi="Data anak dari sekolah belum tersedia untuk ditampilkan." />
            ) : (
                <div className="grid gap-5 md:grid-cols-2">
                    {daftarJenis.map((jenis) => {
                        const tujuan = layout.menu.find((m) => m.kunci === KE_MENU[jenis])

                        return (
                            <KartuSumber
                                key={jenis}
                                judul={JUDUL[jenis]}
                                ikon={IKON[jenis]}
                                hasil={sumber[jenis]}
                                aksi={
                                    tujuan && (
                                        <Link href={tujuan.href} className="inline-flex items-center gap-1.5 text-sm font-semibold text-biru">
                                            Lihat detail
                                            <Ikon nama="panah" className="size-4" tebal={2} />
                                        </Link>
                                    )
                                }
                            >
                                {(data) => <Ringkas jenis={jenis} data={data} />}
                            </KartuSumber>
                        )
                    })}
                </div>
            )}
        </LayoutAnak>
    )
}