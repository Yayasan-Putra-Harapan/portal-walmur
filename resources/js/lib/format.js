const ZONA = 'Asia/Jakarta';

export function rupiah(angka) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(angka);
}

// ISO 8601 -> '16 Nov 2026 14.30'
export function waktu(iso) {
    if (!iso) {
        return '';
    }

    return new Date(iso).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: ZONA });
}

// 'YYYY-MM-DD' -> '15 Nov 2026'
export function tanggal(ymd) {
    return new Date(`${ymd}T00:00:00`).toLocaleDateString('id-ID', { dateStyle: 'medium' });
}

// 'YYYY-MM' -> 'November 2026'
export function bulan(ym) {
    return new Date(`${ym}-01T00:00:00`).toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
}