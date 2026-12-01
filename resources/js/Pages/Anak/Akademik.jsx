import { Head } from '@inertiajs/react'
import KartuSumber from '@/components/KartuSumber'
import LayoutAnak from '@/Layouts/LayoutAnak'

function SubJudul({ children }) {
    return <h3 className="mb-3 text-sm font-bold text-navy">{children}</h3>
}

function warnaNilai(n) {
    if (n === null || n === undefined) return 'text-pudar'
    if (n >= 85) return 'text-green-700'
    if (n < 70) return 'text-red-700'
    return 'text-navy'
}

// Data dari SIA (SD sampai SMA).
function TampilanSia({ data }) {
    const p = data.presensi
    const presensi = [
        ['Hadir', p.hadir],
        ['Izin', p.izin],
        ['Sakit', p.sakit],
        ['Alpa', p.alpa],
    ]

    return (
        <div className="space-y-8">
            <p className="inline-block rounded-md bg-biru-muda px-2.5 py-1 text-xs font-semibold text-navy">{data.periode}</p>

            <div>
                <SubJudul>Nilai</SubJudul>
                <div className="overflow-hidden rounded-xl border border-garis">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-biru-muda/60 text-navy">
                            <tr>
                                <th className="px-4 py-2.5 font-semibold">Mata pelajaran</th>
                                <th className="w-20 px-4 py-2.5 text-center font-semibold">UTS</th>
                                <th className="w-20 px-4 py-2.5 text-center font-semibold">UAS</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-garis">
                            {data.nilai.map((n, i) => (
                                <tr key={`${n.mapel}-${i}`}>
                                    <td className="px-4 py-2.5">{n.mapel}</td>
                                    <td className={`px-4 py-2.5 text-center font-bold ${warnaNilai(n.uts)}`}>{n.uts ?? '-'}</td>
                                    <td className={`px-4 py-2.5 text-center font-bold ${warnaNilai(n.uas)}`}>{n.uas ?? '-'}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            <div className="grid gap-8 md:grid-cols-2">
                <div>
                    <SubJudul>Kehadiran</SubJudul>
                    <div className="grid grid-cols-4 gap-2">
                        {presensi.map(([label, nilai]) => (
                            <div key={label} className="rounded-xl bg-biru-muda/50 px-2 py-3 text-center">
                                <p className={`text-2xl font-extrabold ${label === 'Alpa' && nilai > 0 ? 'text-red-700' : 'text-navy'}`}>{nilai}</p>
                                <p className="text-xs text-pudar">{label}</p>
                            </div>
                        ))}
                    </div>
                </div>

                <div>
                    <SubJudul>Kedisiplinan</SubJudul>
                    <p className="text-sm">
                        Poin <span className="text-2xl font-extrabold text-navy">{data.kedisiplinan.poin}</span>
                    </p>
                    {data.kedisiplinan.catatan.length > 0 && (
                        <ul className="mt-3 space-y-2 text-sm">
                            {data.kedisiplinan.catatan.map((c, i) => (
                                <li key={i} className="rounded-lg border-l-4 border-amber-400 bg-amber-50 px-3 py-2">
                                    {c}
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>

            <div>
                <SubJudul>Rapor</SubJudul>
                <ul className="flex flex-wrap gap-2 text-sm">
                    {data.rapor.map((r) => (
                        <li
                            key={r.tahun_ajaran}
                            className={`rounded-lg px-3 py-2 font-medium ${r.tersedia ? 'bg-green-50 text-green-700' : 'bg-gray-50 text-pudar'}`}
                        >
                            {r.tahun_ajaran}: {r.tersedia ? 'tersedia' : 'belum tersedia'}
                        </li>
                    ))}
                </ul>
            </div>
        </div>
    )
}

// Data dari LMS (PAUD).
function TampilanLms({ data }) {
    return (
        <div className="space-y-8">
            <p className="inline-block rounded-md bg-biru-muda px-2.5 py-1 text-xs font-semibold text-navy">{data.periode}</p>

            <div>
                <SubJudul>Capaian perkembangan</SubJudul>
                <ul className="grid gap-3 md:grid-cols-2">
                    {data.capaian.map((c, i) => (
                        <li key={`${c.aspek}-${i}`} className="rounded-xl border border-garis p-4">
                            <p className="font-bold text-navy">{c.aspek}</p>
                            <p className="mt-1 inline-block rounded-md bg-biru-muda px-2 py-0.5 text-xs font-semibold text-navy">{c.tingkat}</p>
                            {c.catatan && <p className="mt-2 text-sm text-pudar">{c.catatan}</p>}
                        </li>
                    ))}
                </ul>
            </div>

            <div>
                <SubJudul>Jadwal kegiatan mingguan</SubJudul>
                <ul className="divide-y divide-garis overflow-hidden rounded-xl border border-garis text-sm">
                    {data.jadwal.map((j, i) => (
                        <li key={`${j.hari}-${i}`} className="flex gap-4 px-4 py-2.5">
                            <span className="w-24 shrink-0 font-semibold text-navy">{j.hari}</span>
                            <span>{j.kegiatan}</span>
                        </li>
                    ))}
                </ul>
            </div>
        </div>
    )
}

export default function Akademik({ jenis, hasil, ...layout }) {
    const judul = jenis === 'perkembangan' ? 'Perkembangan' : 'Akademik'

    return (
        <LayoutAnak {...layout} halaman="akademik">
            <Head title={judul} />

            <KartuSumber judul={judul} ikon="buku" hasil={hasil}>
                {(data) => (jenis === 'perkembangan' ? <TampilanLms data={data} /> : <TampilanSia data={data} />)}
            </KartuSumber>
        </LayoutAnak>
    )
}