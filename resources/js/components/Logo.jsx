import { useState } from 'react'
import Ikon from '@/components/Ikon'
import { YAYASAN } from '@/lib/yayasan'

/**
 * Logo yayasan + nama. Memakai gambar dari public/images bila ada;
 * di latar gelap (terang) dipakai logoPutih, lalu logo biasa, lalu ikon bawaan.
 */
export default function Logo({ terang = false }) {
    const pilihan = (terang ? [YAYASAN.logoPutih, YAYASAN.logo] : [YAYASAN.logo]).filter(Boolean)
    const [urutan, setUrutan] = useState(0)
    const src = pilihan[urutan]

    return (
        <span className="flex items-center gap-2.5">
            {src ? (
                <img
                    src={src}
                    alt=""
                    onError={() => setUrutan((u) => u + 1)}
                    className="size-9 shrink-0 object-contain"
                />
            ) : (
                <Ikon nama="sekolah" className={`size-8 ${terang ? 'text-white' : 'text-navy'}`} tebal={2} />
            )}
            <span className="leading-none">
                <span className={`block text-lg font-extrabold tracking-tight ${terang ? 'text-white' : 'text-navy'}`}>
                    {YAYASAN.namaPendek}
                </span>
                <span className={`block text-[0.6rem] font-semibold tracking-[0.3em] ${terang ? 'text-white/70' : 'text-biru'}`}>
                    YAYASAN
                </span>
            </span>
        </span>
    )
}