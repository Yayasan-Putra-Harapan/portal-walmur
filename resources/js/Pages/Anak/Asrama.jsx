import { Head } from '@inertiajs/react'
import KartuSumber from '@/components/KartuSumber'
import LayoutAnak from '@/Layouts/LayoutAnak'
import { tanggal } from '@/lib/format'

export default function Asrama({ hasil, ...layout }) {
    return (
        <LayoutAnak {...layout} halaman="asrama">
            <Head title="Asrama" />

            <KartuSumber judul="Asrama" ikon="kunci" hasil={hasil}>
                {(data) => (
                    <div className="space-y-6">
                        {data.kamar && (
                            <div className="inline-flex items-center gap-3 rounded-xl bg-biru-muda/50 px-4 py-3">
                                <span className="text-xs text-pudar">Kamar</span>
                                <span className="font-extrabold text-navy">{data.kamar}</span>
                            </div>
                        )}

                        {data.aktivitas.length === 0 ? (
                            <p className="text-sm text-pudar">Belum ada aktivitas tercatat.</p>
                        ) : (
                            <ol className="relative space-y-5 border-l-2 border-biru-muda pl-6">
                                {data.aktivitas.map((a, i) => (
                                    <li key={`${a.tanggal}-${i}`} className="relative">
                                        <span className="absolute -left-[1.95rem] top-1 size-3.5 rounded-full border-2 border-white bg-navy" />
                                        <p className="text-xs text-pudar">{tanggal(a.tanggal)}</p>
                                        <p className="mt-0.5 font-semibold text-navy">{a.keterangan}</p>
                                        <span className="mt-1 inline-block rounded-md bg-biru-muda px-2 py-0.5 text-xs font-semibold text-navy">{a.jenis}</span>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </div>
                )}
            </KartuSumber>
        </LayoutAnak>
    )
}