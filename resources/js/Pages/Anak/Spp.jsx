import { Head } from '@inertiajs/react'
import KartuSumber from '@/components/KartuSumber'
import LayoutAnak from '@/Layouts/LayoutAnak'
import { bulan, rupiah, tanggal } from '@/lib/format'

export default function Spp({ hasil, ...layout }) {
    return (
        <LayoutAnak {...layout} halaman="spp">
            <Head title="SPP" />

            <KartuSumber judul="SPP" ikon="dompet" hasil={hasil}>
                {(data) => {
                    const belum = data.tagihan.filter((t) => t.status !== 'lunas').length

                    return (
                        <div className="space-y-6">
                            <div className="grid gap-3 sm:grid-cols-3">
                                <div className={`rounded-xl px-4 py-4 ${data.total_tunggakan > 0 ? 'bg-red-50' : 'bg-green-50'}`}>
                                    <p className="text-xs text-pudar">Total belum dibayar</p>
                                    <p className={`mt-1 text-2xl font-extrabold ${data.total_tunggakan > 0 ? 'text-red-700' : 'text-green-700'}`}>
                                        {rupiah(data.total_tunggakan)}
                                    </p>
                                </div>
                                <div className="rounded-xl bg-biru-muda/50 px-4 py-4">
                                    <p className="text-xs text-pudar">Bulan belum lunas</p>
                                    <p className="mt-1 text-2xl font-extrabold text-navy">{belum}</p>
                                </div>
                                <div className="rounded-xl bg-biru-muda/50 px-4 py-4">
                                    <p className="text-xs text-pudar">Tagihan tercatat</p>
                                    <p className="mt-1 text-2xl font-extrabold text-navy">{data.tagihan.length}</p>
                                </div>
                            </div>

                            <div className="overflow-x-auto rounded-xl border border-garis">
                                <table className="w-full min-w-[32rem] text-left text-sm">
                                    <thead className="bg-biru-muda/60 text-navy">
                                        <tr>
                                            <th className="px-4 py-2.5 font-semibold">Periode</th>
                                            <th className="px-4 py-2.5 font-semibold">Jumlah</th>
                                            <th className="px-4 py-2.5 font-semibold">Jatuh tempo</th>
                                            <th className="px-4 py-2.5 font-semibold">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-garis">
                                        {data.tagihan.map((t) => (
                                            <tr key={t.periode}>
                                                <td className="px-4 py-2.5 font-medium">{bulan(t.periode)}</td>
                                                <td className="px-4 py-2.5">{rupiah(t.jumlah)}</td>
                                                <td className="px-4 py-2.5">{tanggal(t.jatuh_tempo)}</td>
                                                <td className="px-4 py-2.5">
                                                    <span
                                                        className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                                            t.status === 'lunas' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700'
                                                        }`}
                                                    >
                                                        {t.status === 'lunas' ? 'Lunas' : 'Belum lunas'}
                                                    </span>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )
                }}
            </KartuSumber>
        </LayoutAnak>
    )
}