import { Link } from '@inertiajs/react'
import Ikon from '@/components/Ikon'
import LayoutWali from '@/Layouts/LayoutWali'
import LencanaStatus from '@/components/LencanaStatus'
import { KepalaHalaman, Kosong, TOMBOL_UTAMA } from '@/components/UI'
import { waktu } from '@/lib/format'

export default function Index({ tiket }) {
    const tombolBaru = (
        <Link href="/keluhan/baru" className={TOMBOL_UTAMA}>
            <Ikon nama="pesan" className="size-4" tebal={2} />
            Buat keluhan
        </Link>
    )

    return (
        <LayoutWali>
            <KepalaHalaman
                eyebrow="KELUHAN"
                judul="Keluhan ke Humas"
                isi="Sampaikan keluhan atau pertanyaan. Balasan Humas muncul langsung di halaman keluhan."
                aksi={tombolBaru}
            />

            {tiket.data.length === 0 ? (
                <Kosong
                    ikon="pesan"
                    judul="Belum ada keluhan"
                    isi="Ada yang ingin disampaikan ke sekolah? Buat keluhan dan Humas akan membalas di sini."
                    aksi={tombolBaru}
                />
            ) : (
                <ul className="space-y-3">
                    {tiket.data.map((t) => (
                        <li key={t.id}>
                            <Link
                                href={`/keluhan/${t.id}`}
                                className="group flex items-center gap-4 rounded-2xl border border-garis bg-white p-5 transition-shadow hover:shadow-[0_18px_40px_-24px_rgba(11,31,75,0.45)]"
                            >
                                <span className="hidden size-12 shrink-0 items-center justify-center rounded-full bg-biru-muda text-navy sm:flex">
                                    <Ikon nama="pesan" className="size-5" />
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="flex flex-wrap items-center gap-2">
                                        <span className="font-bold text-navy group-hover:text-biru">{t.judul}</span>
                                        <LencanaStatus status={t.status} label={t.status_label} />
                                    </span>
                                    <span className="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-pudar">
                                        <span>{t.kategori}</span>
                                        <span>{t.jumlah_pesan} pesan</span>
                                        <span>Diperbarui {waktu(t.diperbarui)}</span>
                                    </span>
                                </span>
                                <Ikon nama="panah" className="size-5 shrink-0 text-pudar transition-transform group-hover:translate-x-1 group-hover:text-navy" tebal={2} />
                            </Link>
                        </li>
                    ))}
                </ul>
            )}

            {(tiket.prev_page_url || tiket.next_page_url) && (
                <div className="flex justify-between text-sm font-semibold text-navy">
                    {tiket.prev_page_url ? <Link href={tiket.prev_page_url}>Sebelumnya</Link> : <span />}
                    {tiket.next_page_url ? <Link href={tiket.next_page_url}>Berikutnya</Link> : <span />}
                </div>
            )}
        </LayoutWali>
    )
}