// Potongan antarmuka yang dipakai berulang supaya semua halaman seragam.
import { Link } from '@inertiajs/react'
import Ikon from '@/components/Ikon'

export const KELAS_INPUT =
    'w-full rounded-lg border border-garis bg-white px-3.5 py-2.5 text-sm text-teks placeholder:text-pudar/70 transition focus:border-biru focus:outline-none focus:ring-2 focus:ring-biru/20'

export const TOMBOL_UTAMA =
    'inline-flex items-center justify-center gap-2 rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-tua disabled:opacity-60'

export const TOMBOL_GARIS =
    'inline-flex items-center justify-center gap-2 rounded-lg border border-navy px-4 py-2 text-sm font-semibold text-navy transition-colors hover:bg-navy hover:text-white'

export function Galat({ pesan }) {
    return pesan ? <p className="text-sm text-red-700">{pesan}</p> : null
}

export function Isian({ id, label, petunjuk, galat, children }) {
    return (
        <div className="space-y-1.5">
            <label htmlFor={id} className="block text-sm font-semibold text-navy">
                {label}
            </label>
            {children}
            {petunjuk && <p className="text-xs text-pudar">{petunjuk}</p>}
            <Galat pesan={galat} />
        </div>
    )
}

export function Kartu({ className = '', children }) {
    return <div className={`rounded-2xl border border-garis bg-white p-6 ${className}`}>{children}</div>
}

export function Eyebrow({ children }) {
    return <p className="text-xs font-bold tracking-[0.2em] text-biru">{children}</p>
}

export function KepalaHalaman({ eyebrow, judul, isi, aksi }) {
    return (
        <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                {eyebrow && <Eyebrow>{eyebrow}</Eyebrow>}
                <h1 className="mt-1 text-3xl font-extrabold tracking-tight text-navy">{judul}</h1>
                {isi && <p className="mt-2 max-w-2xl text-pudar">{isi}</p>}
            </div>
            {aksi}
        </div>
    )
}

export function TautanKembali({ href, children }) {
    return (
        <Link href={href} className="inline-flex items-center gap-1.5 text-sm font-medium text-pudar hover:text-navy">
            <Ikon nama="panah" className="size-4 rotate-180" tebal={2} />
            {children}
        </Link>
    )
}

export function Kosong({ ikon = 'pesan', judul, isi, aksi }) {
    return (
        <div className="flex flex-col items-center rounded-2xl border border-dashed border-biru/40 bg-biru-muda/40 px-6 py-12 text-center">
            <span className="flex size-14 items-center justify-center rounded-full bg-white text-navy">
                <Ikon nama={ikon} className="size-6" />
            </span>
            <p className="mt-4 text-lg font-bold text-navy">{judul}</p>
            {isi && <p className="mt-1 max-w-md text-sm text-pudar">{isi}</p>}
            {aksi && <div className="mt-5">{aksi}</div>}
        </div>
    )
}

export function ukuranBerkas(byte) {
    return byte < 1024 * 1024 ? `${Math.max(1, Math.round(byte / 1024))} KB` : `${(byte / 1048576).toFixed(1)} MB`
}