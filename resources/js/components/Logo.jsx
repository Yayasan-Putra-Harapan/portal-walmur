import Ikon from '@/components/Ikon'
import { YAYASAN } from '@/lib/yayasan'

export default function Logo({ terang = false }) {
    return (
        <span className="flex items-center gap-2.5">
            <Ikon nama="sekolah" className={`size-8 ${terang ? 'text-white' : 'text-navy'}`} tebal={2} />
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