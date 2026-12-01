import { Link } from '@inertiajs/react'
import { useMemo, useState } from 'react'
import Ikon from '@/components/Ikon'
import LayoutWali from '@/Layouts/LayoutWali'
import { KepalaHalaman, Kosong } from '@/components/UI'
import { waktu } from '@/lib/format'

const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']

function namaJenjang(j) {
    return j === 'SEMUA' ? 'Semua jenjang' : j
}

function Tanggal({ iso }) {
    const [, bln, hari] = iso.split('-')

    return (
        <span className="flex w-14 shrink-0 flex-col items-center rounded-xl bg-navy py-2 leading-none text-white">
            <span className="text-xl font-extrabold">{Number(hari)}</span>
            <span className="mt-1 text-[0.7rem] text-white/75">{BULAN[Number(bln) - 1]}</span>
        </span>
    )
}

function KartuInformasi({ i }) {
    return (
        <li>
            <Link
                href={`/informasi/${i.id}`}
                className="group flex h-full flex-col rounded-2xl border border-garis bg-white p-6 transition-shadow hover:shadow-[0_18px_40px_-24px_rgba(11,31,75,0.45)]"
            >
                <div className="flex items-start gap-4">
                    {i.tanggal ? (
                        <Tanggal iso={i.tanggal} />
                    ) : (
                        <span className="flex size-14 shrink-0 items-center justify-center rounded-xl bg-biru-muda text-navy">
                            <Ikon nama="pengumuman" className="size-6" />
                        </span>
                    )}
                    <div className="min-w-0">
                        <span className="inline-block rounded-md bg-biru-muda px-2 py-0.5 text-xs font-semibold text-navy">
                            {namaJenjang(i.jenjang)}
                        </span>
                        <h2 className="mt-2 text-lg font-extrabold leading-snug tracking-tight text-navy group-hover:text-biru">{i.judul}</h2>
                    </div>
                </div>

                <p className="mt-4 line-clamp-3 text-sm leading-relaxed text-pudar">{i.ringkas}</p>

                <div className="mt-auto flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-garis pt-4 text-xs text-pudar">
                    {i.lokasi && (
                        <span className="inline-flex items-center gap-1">
                            <Ikon nama="lokasi" className="size-3.5" /> {i.lokasi}
                        </span>
                    )}
                    {i.jumlah_berkas > 0 && (
                        <span className="inline-flex items-center gap-1">
                            <Ikon nama="surat" className="size-3.5" /> {i.jumlah_berkas} berkas
                        </span>
                    )}
                    <span className="inline-flex items-center gap-1">
                        <Ikon nama="jam" className="size-3.5" /> {waktu(i.dibuat)}
                    </span>
                </div>
            </Link>
        </li>
    )
}

export default function Index({ informasi }) {
    const [saring, setSaring] = useState('semua')

    // pilihan saring dari jenjang yang ada di halaman ini
    const pilihan = useMemo(() => ['semua', ...new Set(informasi.data.map((i) => i.jenjang))], [informasi.data])
    const tampil = saring === 'semua' ? informasi.data : informasi.data.filter((i) => i.jenjang === saring)

    return (
        <LayoutWali>
            <KepalaHalaman
                eyebrow="PENGUMUMAN"
                judul="Informasi umum"
                isi="Pengumuman dari yayasan dan sekolah sesuai jenjang anak yang tertaut."
            />

            {informasi.data.length === 0 ? (
                <Kosong ikon="pengumuman" judul="Belum ada pengumuman" isi="Pengumuman dari sekolah akan muncul di sini." />
            ) : (
                <>
                    {pilihan.length > 2 && (
                        <div role="group" aria-label="Saring jenjang" className="flex flex-wrap gap-2">
                            {pilihan.map((p) => (
                                <button
                                    key={p}
                                    type="button"
                                    aria-pressed={saring === p}
                                    onClick={() => setSaring(p)}
                                    className={`rounded-full px-4 py-1.5 text-sm font-semibold transition-colors ${
                                        saring === p ? 'bg-navy text-white' : 'bg-biru-muda/60 text-navy hover:bg-biru-muda'
                                    }`}
                                >
                                    {p === 'semua' ? 'Semua' : namaJenjang(p)}
                                </button>
                            ))}
                        </div>
                    )}

                    <ul className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {tampil.map((i) => (
                            <KartuInformasi key={i.id} i={i} />
                        ))}
                    </ul>
                </>
            )}

            {(informasi.prev_page_url || informasi.next_page_url) && (
                <div className="flex justify-between text-sm font-semibold text-navy">
                    {informasi.prev_page_url ? <Link href={informasi.prev_page_url}>Sebelumnya</Link> : <span />}
                    {informasi.next_page_url ? <Link href={informasi.next_page_url}>Berikutnya</Link> : <span />}
                </div>
            )}
        </LayoutWali>
    )
}
