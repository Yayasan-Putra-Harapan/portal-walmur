import Ikon from '@/components/Ikon'
import { waktu } from '@/lib/format'

/**
 * Satu kartu untuk satu sumber data. hasil = { status: ok|stale|error, data, diambil_pada, pesan }.
 * children adalah fungsi yang menerima data dan mengembalikan tampilannya.
 */
export default function KartuSumber({ judul, ikon = 'buku', hasil, aksi = null, children }) {
    return (
        <section className="flex flex-col rounded-2xl border border-garis bg-white p-6">
            <h2 className="flex items-center gap-2.5 text-lg font-extrabold text-navy">
                <span className="flex size-9 items-center justify-center rounded-full bg-biru-muda text-navy">
                    <Ikon nama={ikon} className="size-5" />
                </span>
                {judul}
            </h2>

            <div className="mt-5 flex-1 space-y-4">
                {hasil.status === 'stale' && (
                    <p className="flex gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        <Ikon nama="jam" className="size-4 shrink-0" />
                        Sumber data sedang tidak dapat dihubungi. Menampilkan data terakhir pada {waktu(hasil.diambil_pada)}.
                    </p>
                )}

                {hasil.status === 'error' ? (
                    <p className="rounded-lg bg-red-50 px-3 py-3 text-sm text-red-700">{hasil.pesan}</p>
                ) : (
                    children(hasil.data)
                )}
            </div>

            {(hasil.status === 'ok' || aksi) && (
                <div className="mt-5 flex items-center justify-between gap-3 border-t border-garis pt-4">
                    {hasil.status === 'ok' ? (
                        <p className="text-xs text-pudar">Diperbarui {waktu(hasil.diambil_pada)}</p>
                    ) : (
                        <span />
                    )}
                    {aksi}
                </div>
            )}
        </section>
    )
}