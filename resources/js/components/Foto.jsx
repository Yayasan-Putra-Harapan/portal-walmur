import { useState } from 'react'
import Ikon from '@/components/Ikon'

/**
 * Foto dari public/images. Bila berkasnya belum ada, tampil latar biru
 * dengan ikon, sehingga halaman tetap rapi sebelum foto yayasan dipasang.
 */
export default function Foto({ src, alt = '', className = '', ikon = 'sekolah' }) {
    const [gagal, setGagal] = useState(false)

    if (gagal || !src) {
        return (
            <div
                role="img"
                aria-label={alt}
                className={`flex items-center justify-center bg-gradient-to-br from-biru-muda to-[#c9d9ff] text-navy/40 ${className}`}
            >
                <Ikon nama={ikon} className="size-16" tebal={1.25} />
            </div>
        )
    }

    return <img src={src} alt={alt} onError={() => setGagal(true)} className={`object-cover ${className}`} />
}