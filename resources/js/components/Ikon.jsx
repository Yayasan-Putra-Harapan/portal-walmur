// Ikon garis sederhana (24x24, stroke). Dipakai di seluruh portal tanpa paket tambahan.
const JALUR = {
    sekolah: (
        <>
            <path d="M3 10.5 12 5l9 5.5" />
            <path d="M5 9.5V19h14V9.5" />
            <path d="M10 19v-4.5h4V19" />
            <path d="M12 5V2.5h3" />
        </>
    ),
    toga: (
        <>
            <path d="m2 9 10-5 10 5-10 5z" />
            <path d="M6 11v5c0 1.5 2.7 3 6 3s6-1.5 6-3v-5" />
            <path d="M22 9v6" />
        </>
    ),
    perisai: (
        <>
            <path d="M12 3 4.5 6v5.5c0 4.4 3.2 8.1 7.5 9.5 4.3-1.4 7.5-5.1 7.5-9.5V6z" />
            <path d="m8.8 12 2.2 2.2 4.3-4.4" />
        </>
    ),
    bantuan: (
        <>
            <path d="M4 14v-2a8 8 0 0 1 16 0v2" />
            <rect x="3" y="13" width="4" height="6" rx="1.5" />
            <rect x="17" y="13" width="4" height="6" rx="1.5" />
            <path d="M19 19c0 1.7-1.8 2.5-5 2.5" />
        </>
    ),
    buku: (
        <>
            <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z" />
            <path d="M4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5" />
            <path d="M8 7.5h8M8 11h6" />
        </>
    ),
    dompet: (
        <>
            <rect x="3" y="6" width="18" height="14" rx="2.5" />
            <path d="M3 10h18" />
            <path d="M16 15h2" />
            <path d="M6 6V5a2 2 0 0 1 2-2h9" />
        </>
    ),
    pengumuman: (
        <>
            <path d="M3 11v3a1 1 0 0 0 1 1h3l6 4V6L7 10H4a1 1 0 0 0-1 1z" />
            <path d="M16.5 8.5a5 5 0 0 1 0 7" />
            <path d="M19 6a8.5 8.5 0 0 1 0 12" />
        </>
    ),
    pesan: (
        <>
            <path d="M4 5h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H9l-5 4V6a1 1 0 0 1 1-1z" />
            <path d="M8 9.5h8M8 13h5" />
        </>
    ),
    kalender: (
        <>
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M3 10h18M8 3v4M16 3v4" />
        </>
    ),
    pengguna: (
        <>
            <circle cx="9" cy="8" r="3.5" />
            <path d="M2.5 20c.6-3.4 3.3-5.5 6.5-5.5s5.9 2.1 6.5 5.5" />
            <circle cx="17" cy="9" r="2.5" />
            <path d="M17.5 14.5c2.2.4 3.7 2.2 4 4.5" />
        </>
    ),
    kunci: (
        <>
            <rect x="4" y="10" width="16" height="11" rx="2" />
            <path d="M8 10V7a4 4 0 0 1 8 0v3" />
        </>
    ),
    surat: (
        <>
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="m3.5 6.5 8.5 6 8.5-6" />
        </>
    ),
    telepon: (
        <path d="M5 3.5h3.5l1.5 4.5-2 1.5a12 12 0 0 0 6.5 6.5l1.5-2 4.5 1.5V19a2 2 0 0 1-2 2A16.5 16.5 0 0 1 3 5.5a2 2 0 0 1 2-2z" />
    ),
    lokasi: (
        <>
            <path d="M12 21s-7-6.1-7-11.5a7 7 0 0 1 14 0C19 14.9 12 21 12 21z" />
            <circle cx="12" cy="9.5" r="2.5" />
        </>
    ),
    jam: (
        <>
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2" />
        </>
    ),
    tambah: <path d="M12 5v14M5 12h14" />,
    pensil: (
        <>
            <path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16z" />
            <path d="m13.5 6.5 4 4" />
        </>
    ),
    sampah: (
        <>
            <path d="M4 7h16M10 11v6M14 11v6" />
            <path d="M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12" />
            <path d="M9 7V4h6v3" />
        </>
    ),
    unduh: (
        <>
            <path d="M12 4v11m-4.5-4.5L12 15l4.5-4.5" />
            <path d="M5 19h14" />
        </>
    ),
    dasbor: (
        <>
            <rect x="3" y="3" width="7.5" height="9" rx="1.5" />
            <rect x="13.5" y="3" width="7.5" height="5" rx="1.5" />
            <rect x="13.5" y="11" width="7.5" height="10" rx="1.5" />
            <rect x="3" y="15" width="7.5" height="6" rx="1.5" />
        </>
    ),
    grafik: (
        <>
            <path d="M4 4v15a1 1 0 0 0 1 1h15" />
            <path d="M8 16v-4M12 16V8M16 16v-6" />
        </>
    ),
    panah: <path d="M5 12h14m-5-5 5 5-5 5" />,
    bawah: <path d="m6 9 6 6 6-6" />,
    keluar: (
        <>
            <path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3" />
            <path d="M10 8 6 12l4 4M6 12h10" />
        </>
    ),
}

export default function Ikon({ nama, className = 'size-5', tebal = 1.75 }) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth={tebal}
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            className={className}
        >
            {JALUR[nama]}
        </svg>
    )
}
