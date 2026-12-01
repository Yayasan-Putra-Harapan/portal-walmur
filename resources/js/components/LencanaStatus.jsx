const WARNA = {
    baru: 'bg-biru-muda text-biru ring-biru/20',
    diproses: 'bg-amber-50 text-amber-700 ring-amber-600/20',
    selesai: 'bg-green-50 text-green-700 ring-green-600/20',
}

export default function LencanaStatus({ status, label }) {
    return (
        <span
            className={`inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${
                WARNA[status] ?? 'bg-gray-50 text-pudar ring-gray-300'
            }`}
        >
            <span className="size-1.5 rounded-full bg-current" />
            {label}
        </span>
    )
}