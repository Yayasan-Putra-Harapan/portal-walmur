import { router } from '@inertiajs/react'
import { useState } from 'react'
import Ikon from '@/components/Ikon'
import LayoutAdmin from '@/Layouts/LayoutAdmin'
import { bulan, tanggal, waktu } from '@/lib/format'

const angka = (n) => new Intl.NumberFormat('id-ID').format(n ?? 0)

// menit -> '45 menit' / '3 jam 10 menit' / '2 hari 4 jam'
function durasi(menit) {
    if (menit === null || menit === undefined) return '-'
    if (menit < 60) return `${menit} menit`
    const jam = Math.floor(menit / 60)
    if (jam < 24) return menit % 60 ? `${jam} jam ${menit % 60} menit` : `${jam} jam`
    const hari = Math.floor(jam / 24)
    return jam % 24 ? `${hari} hari ${jam % 24} jam` : `${hari} hari`
}

const namaJenjang = (j) => (j === 'SEMUA' ? 'Semua jenjang' : j === 'UMUM' ? 'Tanpa anak' : j)

function Bagian({ judul, keterangan, children }) {
    return (
        <section className="space-y-4">
            <div>
                <h2 className="text-xl font-extrabold text-navy">{judul}</h2>
                {keterangan && <p className="mt-0.5 text-sm text-pudar">{keterangan}</p>}
            </div>
            {children}
        </section>
    )
}

function Kotak({ judul, children, className = '' }) {
    return (
        <div className={`rounded-2xl border border-garis bg-white p-5 ${className}`}>
            {judul && <h3 className="mb-4 font-bold text-navy">{judul}</h3>}
            {children}
        </div>
    )
}

function Angka({ nilai, label, catatan }) {
    return (
        <li className="rounded-2xl border border-garis bg-white p-5">
            <p className="text-3xl font-extrabold tabular-nums text-navy">{nilai}</p>
            <p className="mt-1 text-sm font-semibold text-navy">{label}</p>
            {catatan && <p className="mt-0.5 text-xs text-pudar">{catatan}</p>}
        </li>
    )
}

/** Grafik batang satu deret (sumbu waktu). Arahkan kursor ke batang untuk melihat angkanya. */
function BatangWaktu({ deret, label, nilai, judulAngka }) {
    const [sorot, setSorot] = useState(null)
    const maks = Math.max(1, ...deret.map(nilai))
    const rapat = deret.length > 40

    return (
        <div>
            <div className="relative h-44" onMouseLeave={() => setSorot(null)}>
                {/* garis bantu atas dan tengah */}
                <div aria-hidden="true" className="absolute inset-x-0 top-0 border-t border-dashed border-garis" />
                <div aria-hidden="true" className="absolute inset-x-0 top-1/2 border-t border-dashed border-garis" />
                <span aria-hidden="true" className="absolute -top-2.5 right-0 bg-white pl-1 text-[11px] tabular-nums text-pudar">{angka(maks)}</span>

                <div aria-hidden="true" className={`absolute inset-0 flex items-end ${rapat ? 'gap-px' : 'gap-0.5'} border-b border-garis pr-8`}>
                    {deret.map((d, i) => (
                        <div
                            key={i}
                            className="flex h-full flex-1 items-end"
                            onMouseEnter={() => setSorot(i)}
                        >
                            <div
                                className={`w-full rounded-t-[4px] transition-colors ${sorot === i ? 'bg-biru' : 'bg-navy'}`}
                                style={{ height: `${(nilai(d) / maks) * 100}%`, minHeight: nilai(d) > 0 ? 2 : 0 }}
                            />
                        </div>
                    ))}
                </div>

                {sorot !== null && (
                    <div
                        className="pointer-events-none absolute -top-1 z-10 -translate-x-1/2 -translate-y-full rounded-lg bg-navy px-3 py-1.5 text-xs whitespace-nowrap text-white shadow-lg"
                        style={{ left: `calc(${((sorot + 0.5) / deret.length) * 100}% - ${((sorot + 0.5) / deret.length) * 2}rem)` }}
                    >
                        <span className="block text-white/70">{label(deret[sorot])}</span>
                        <span className="font-bold tabular-nums">{angka(nilai(deret[sorot]))}</span> {judulAngka}
                    </div>
                )}
            </div>
            <div aria-hidden="true" className="mt-1.5 flex justify-between pr-8 text-[11px] text-pudar">
                <span>{label(deret[0])}</span>
                {deret.length > 2 && <span>{label(deret[Math.floor(deret.length / 2)])}</span>}
                <span>{label(deret[deret.length - 1])}</span>
            </div>

            {/* versi tabel untuk pembaca layar */}
            <table className="sr-only">
                <caption>{judulAngka}</caption>
                <tbody>
                    {deret.map((d, i) => (
                        <tr key={i}>
                            <th>{label(d)}</th>
                            <td>{nilai(d)}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    )
}

/** Daftar batang mendatar: label, batang, angka. */
function BatangMendatar({ baris }) {
    const maks = Math.max(1, ...baris.map((b) => b.jumlah))
    return (
        <ul className="space-y-3">
            {baris.map((b) => (
                <li key={b.label} className="grid grid-cols-[6.5rem_1fr_2.5rem] items-center gap-3 text-sm">
                    <span className="truncate text-navy">{b.label}</span>
                    <span className="h-2.5 overflow-hidden rounded-full bg-biru-muda/60">
                        <span className="block h-full rounded-full bg-navy" style={{ width: `${(b.jumlah / maks) * 100}%` }} />
                    </span>
                    <span className="text-right font-semibold tabular-nums text-navy">{angka(b.jumlah)}</span>
                </li>
            ))}
        </ul>
    )
}

export default function Rekap({ rekap, pilihanPeriode }) {
    const { akun, keluhan, informasi, periode, lingkup } = rekap
    const yayasan = lingkup === 'SEMUA'
    const login = akun.login
    const labelLogin = (d) => (login.satuan === 'bulan' ? bulan(d.waktu) : tanggal(d.waktu))

    const gantiPeriode = (nilai) =>
        router.get('/admin/rekap', { periode: nilai }, { preserveScroll: true, preserveState: true, replace: true })

    const aksi = (
        <div className="flex flex-wrap items-center gap-3">
            <div role="group" aria-label="Periode rekap" className="inline-flex rounded-xl border border-garis bg-white p-1">
                {pilihanPeriode.map((p) => (
                    <button
                        key={p.nilai}
                        type="button"
                        aria-pressed={p.nilai === periode.hari}
                        onClick={() => gantiPeriode(p.nilai)}
                        className={`rounded-lg px-3 py-1.5 text-sm font-semibold transition-colors ${
                            p.nilai === periode.hari ? 'bg-navy text-white' : 'text-pudar hover:text-navy'
                        }`}
                    >
                        {p.label}
                    </button>
                ))}
            </div>
            <a
                href={`/admin/rekap/unduh?periode=${periode.hari}`}
                className="inline-flex items-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white hover:bg-biru"
            >
                <Ikon nama="unduh" className="size-4" tebal={2} />
                Unduh CSV
            </a>
        </div>
    )

    return (
        <LayoutAdmin judul="Rekap portal" aksi={aksi}>
            <p className="-mt-3 text-sm text-pudar">
                {yayasan ? 'Semua jenjang' : `Jenjang ${lingkup}`} · {tanggal(periode.sejak)} sampai {tanggal(periode.sampai)}. Hanya angka gabungan, tanpa data
                pribadi wali.
            </p>

            {/* ---------------- akun dan login ---------------- */}
            <Bagian
                judul="Akun dan login wali"
                keterangan={
                    yayasan
                        ? 'Wali tercatat di portal sejak pertama kali masuk dengan akun Core Platform.'
                        : `Wali yang punya anak aktif di jenjang ${lingkup}.`
                }
            >
                <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <Angka nilai={angka(akun.terdaftar)} label="Wali terdaftar" catatan={`${angka(akun.baru)} baru dalam periode ini`} />
                    <Angka
                        nilai={angka(akun.aktif)}
                        label="Wali aktif"
                        catatan={akun.terdaftar ? `${Math.round((akun.aktif / akun.terdaftar) * 100)}% dari yang terdaftar` : 'Login dalam periode ini'}
                    />
                    <Angka nilai={angka(login.berhasil)} label="Login berhasil" catatan={`Oleh ${angka(login.wali_unik)} wali berbeda`} />
                    {yayasan ? (
                        <Angka
                            nilai={akun.cakupan?.persen !== null && akun.cakupan?.persen !== undefined ? `${String(akun.cakupan.persen).replace('.', ',')}%` : '-'}
                            label="Cakupan wali"
                            catatan={
                                akun.cakupan?.total_mdm
                                    ? `${angka(akun.terdaftar)} dari ${angka(akun.cakupan.total_mdm)} orang tua di MDM`
                                    : 'Total orang tua dari MDM belum tersedia'
                            }
                        />
                    ) : (
                        <Angka
                            nilai={angka(akun.anak_per_jenjang[0]?.anak)}
                            label={`Anak ${lingkup} tertaut`}
                            catatan={`${angka(akun.anak_per_jenjang[0]?.asrama)} di asrama`}
                        />
                    )}
                </ul>

                <div className="grid gap-4 lg:grid-cols-[1.7fr_1fr]">
                    <Kotak judul={login.satuan === 'bulan' ? 'Login berhasil per bulan' : 'Login berhasil per hari'}>
                        <BatangWaktu deret={login.deret} label={labelLogin} nilai={(d) => d.berhasil} judulAngka="login berhasil" />
                        {login.gagal !== null && (
                            <p className="mt-4 flex items-center gap-2 text-sm text-pudar">
                                <Ikon nama="perisai" className="size-4" />
                                {angka(login.gagal)} percobaan login gagal dalam periode ini
                            </p>
                        )}
                    </Kotak>

                    <Kotak judul="Wali baru per bulan">
                        <BatangWaktu deret={akun.baru_per_bulan} label={(d) => bulan(d.bulan)} nilai={(d) => d.jumlah} judulAngka="wali baru" />
                        {akun.belum_tautkan !== null && (
                            <p className="mt-4 text-sm text-pudar">{angka(akun.belum_tautkan)} wali belum menautkan anak.</p>
                        )}
                    </Kotak>
                </div>

                {yayasan && (
                    <Kotak judul="Anak tertaut per jenjang">
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[24rem] text-left text-sm">
                                <thead className="text-pudar">
                                    <tr>
                                        <th className="pb-2 font-semibold">Jenjang</th>
                                        <th className="pb-2 text-right font-semibold">Anak tertaut</th>
                                        <th className="pb-2 text-right font-semibold">Di asrama</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-garis">
                                    {akun.anak_per_jenjang.map((j) => (
                                        <tr key={j.jenjang}>
                                            <td className="py-2.5 font-semibold text-navy">{j.jenjang}</td>
                                            <td className="py-2.5 text-right tabular-nums">{angka(j.anak)}</td>
                                            <td className="py-2.5 text-right tabular-nums text-pudar">{angka(j.asrama)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </Kotak>
                )}
            </Bagian>

            {/* ---------------- keluhan ---------------- */}
            <Bagian judul="Keluhan" keterangan="Keluhan yang dikirim wali dalam periode ini dan tanggapan dari Humas.">
                <ul className="grid gap-4 sm:grid-cols-3">
                    <Angka nilai={angka(keluhan.total)} label="Keluhan masuk" catatan={`${angka(keluhan.tanggapan.belum)} belum ditanggapi`} />
                    <Angka
                        nilai={durasi(keluhan.tanggapan.median_menit)}
                        label="Waktu tanggapan pertama"
                        catatan={keluhan.tanggapan.terjawab ? `Median dari ${angka(keluhan.tanggapan.terjawab)} keluhan, rata-rata ${durasi(keluhan.tanggapan.rata_menit)}` : 'Belum ada tanggapan'}
                    />
                    <Angka
                        nilai={durasi(keluhan.penyelesaian.median_menit)}
                        label="Waktu penyelesaian"
                        catatan={keluhan.penyelesaian.selesai ? `Median dari ${angka(keluhan.penyelesaian.selesai)} keluhan selesai` : 'Belum ada keluhan selesai'}
                    />
                </ul>

                <div className={`grid gap-4 ${keluhan.per_jenjang ? 'lg:grid-cols-3' : 'lg:grid-cols-2'}`}>
                    <Kotak judul="Per status">
                        <BatangMendatar baris={keluhan.status.map((s) => ({ label: s.label, jumlah: s.jumlah }))} />
                    </Kotak>
                    <Kotak judul="Per kategori">
                        <BatangMendatar baris={keluhan.kategori.map((s) => ({ label: s.label, jumlah: s.jumlah }))} />
                    </Kotak>
                    {keluhan.per_jenjang && (
                        <Kotak judul="Per jenjang anak">
                            <BatangMendatar baris={keluhan.per_jenjang.map((j) => ({ label: namaJenjang(j.jenjang), jumlah: j.jumlah }))} />
                        </Kotak>
                    )}
                </div>
            </Bagian>

            {/* ---------------- informasi dibaca ---------------- */}
            <Bagian
                judul="Informasi dibaca"
                keterangan="Wali dihitung sekali per informasi, saat pertama kali membukanya. Wali sasaran adalah wali yang punya anak aktif di jenjang tersebut."
            >
                <ul className="grid gap-4 sm:grid-cols-3">
                    <Angka nilai={angka(informasi.total)} label="Informasi diterbitkan" catatan="Dalam periode ini" />
                    <Angka nilai={angka(informasi.total_dibaca)} label="Kali dibaca" catatan={informasi.ditampilkan < informasi.total ? `Dari ${informasi.ditampilkan} informasi terbaru` : 'Dari semua informasi di atas'} />
                    <Angka
                        nilai={informasi.rata_persen !== null ? `${String(informasi.rata_persen).replace('.', ',')}%` : '-'}
                        label="Rata-rata dibaca"
                        catatan="Persentase wali sasaran yang membuka"
                    />
                </ul>

                {informasi.daftar.length === 0 ? (
                    <Kotak>
                        <p className="text-sm text-pudar">Belum ada informasi yang diterbitkan dalam periode ini.</p>
                    </Kotak>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border border-garis bg-white">
                        <table className="w-full min-w-[44rem] text-left text-sm">
                            <thead className="border-b border-garis bg-biru-muda/40 text-navy">
                                <tr>
                                    <th className="px-5 py-3 font-semibold">Judul</th>
                                    <th className="px-5 py-3 font-semibold">Sasaran</th>
                                    <th className="px-5 py-3 font-semibold">Diterbitkan</th>
                                    <th className="w-64 px-5 py-3 font-semibold">Dibaca wali</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-garis">
                                {informasi.daftar.map((i) => (
                                    <tr key={i.id}>
                                        <td className="px-5 py-3.5 font-semibold text-navy">{i.judul}</td>
                                        <td className="px-5 py-3.5 text-pudar">{namaJenjang(i.jenjang)}</td>
                                        <td className="px-5 py-3.5 text-pudar">{waktu(i.dibuat)}</td>
                                        <td className="px-5 py-3.5">
                                            <div className="flex items-center gap-3">
                                                <span className="h-2 flex-1 overflow-hidden rounded-full bg-biru-muda/60">
                                                    <span className="block h-full rounded-full bg-navy" style={{ width: `${i.persen ?? 0}%` }} />
                                                </span>
                                                <span className="w-24 shrink-0 text-right tabular-nums text-navy">
                                                    {angka(i.dibaca)}/{angka(i.sasaran)}
                                                    {i.persen !== null && <span className="text-pudar"> · {String(Math.round(i.persen))}%</span>}
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                {informasi.ditampilkan < informasi.total && (
                    <p className="text-xs text-pudar">Menampilkan {informasi.ditampilkan} informasi terbaru. Daftar lengkap ada di berkas CSV.</p>
                )}
            </Bagian>
        </LayoutAdmin>
    )
}
