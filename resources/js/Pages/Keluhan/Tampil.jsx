import { router, useForm, usePoll } from '@inertiajs/react'
import { useEffect, useRef, useState } from 'react'
import Ikon from '@/components/Ikon'
import LayoutWali from '@/Layouts/LayoutWali'
import LencanaStatus from '@/components/LencanaStatus'
import { Galat, TautanKembali, ukuranBerkas } from '@/components/UI'
import { dapatkanEcho } from '@/lib/echo'
import { waktu } from '@/lib/format'

const STATUS_KIRIM = {
    menunggu: 'Menunggu dikirim',
    terkirim: 'Terkirim ke Humas',
    gagal: 'Gagal terkirim',
}

function hariDari(iso) {
    return new Date(iso).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
}

function jamDari(iso) {
    return new Date(iso).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
}

function Gelembung({ p }) {
    const dariWali = p.pengirim === 'wali'

    return (
        <li className={`flex items-end gap-2 ${dariWali ? 'justify-end' : 'justify-start'}`}>
            {!dariWali && (
                <span className="mb-5 flex size-8 shrink-0 items-center justify-center rounded-full bg-navy text-xs font-bold text-white">H</span>
            )}

            <div className={`max-w-[85%] sm:max-w-[70%] ${dariWali ? 'items-end' : 'items-start'} flex flex-col`}>
                <div
                    className={`naik rounded-2xl px-4 py-3 text-sm leading-relaxed ${
                        dariWali ? 'rounded-br-md bg-navy text-white' : 'rounded-bl-md border border-garis bg-white text-teks'
                    }`}
                >
                    {!dariWali && <p className="mb-1 text-xs font-bold text-biru">Humas</p>}
                    <p className="whitespace-pre-wrap break-words">{p.isi}</p>

                    {p.lampiran.length > 0 && (
                        <ul className="mt-3 space-y-1.5">
                            {p.lampiran.map((l) => (
                                <li key={l.id}>
                                    <a
                                        href={l.unduh}
                                        className={`flex items-center gap-2 rounded-lg px-3 py-2 text-xs ${
                                            dariWali ? 'bg-white/10 hover:bg-white/20' : 'bg-biru-muda hover:bg-biru-muda/70'
                                        }`}
                                    >
                                        <Ikon nama="surat" className="size-4 shrink-0" />
                                        <span className="truncate font-semibold">{l.nama}</span>
                                        <span className="shrink-0 opacity-70">{ukuranBerkas(l.ukuran)}</span>
                                    </a>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <p className="mt-1 flex items-center gap-1.5 px-1 text-[0.7rem] text-pudar">
                    {jamDari(p.dibuat)}
                    {p.status_kirim && (
                        <span className={p.status_kirim === 'gagal' ? 'text-red-700' : p.status_kirim === 'terkirim' ? 'text-biru' : ''}>
                            {STATUS_KIRIM[p.status_kirim] ?? p.status_kirim}
                        </span>
                    )}
                </p>
            </div>
        </li>
    )
}

export default function Tampil({ tiket, pesan, batas }) {
    const { data, setData, post, processing, errors, reset } = useForm({ isi: '', lampiran: [] })
    const [kunci, setKunci] = useState(0)
    const bawah = useRef(null)

    const galatBerkas = [...new Set(Object.entries(errors).filter(([k]) => k.startsWith('lampiran')).map(([, p]) => p))]

    // Real-time: server hanya mengirim sinyal "tiket berubah"; data diambil ulang
    // lewat HTTP biasa sehingga tetap melewati Policy pemilik.
    useEffect(() => {
        const echo = dapatkanEcho()
        if (!echo) return

        const nama = `tiket.${tiket.id}`
        echo.private(nama).listen('.tiket.diperbarui', () => {
            router.reload({ only: ['tiket', 'pesan'] })
        })

        return () => echo.leave(nama)
    }, [tiket.id])

    // Cadangan bila WebSocket mati: muat ulang data keluhan tiap 2 menit.
    usePoll(120000, { only: ['tiket', 'pesan'] })

    // gulir ke pesan terbaru setiap ada pesan baru
    useEffect(() => {
        bawah.current?.scrollIntoView({ behavior: 'smooth', block: 'end' })
    }, [pesan.length])

    function balas(e) {
        e.preventDefault()
        post(`/keluhan/${tiket.id}/pesan`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset()
                setKunci((k) => k + 1)
            },
        })
    }

    function tekanTombol(e) {
        // Ctrl+Enter atau Cmd+Enter mengirim
        if (e.key === 'Enter' && (e.ctrlKey || e.metaKey) && data.isi.trim()) balas(e)
    }

    // kelompokkan pesan per hari
    let hariSebelumnya = null

    return (
        <LayoutWali>
            <TautanKembali href="/keluhan">Semua keluhan</TautanKembali>

            <div className="overflow-hidden rounded-3xl border border-garis">
                {/* kepala percakapan */}
                <header className="flex flex-col gap-3 border-b border-garis bg-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between md:px-6">
                    <div className="flex items-center gap-3">
                        <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-navy text-white">
                            <Ikon nama="pesan" className="size-5" />
                        </span>
                        <div>
                            <h1 className="text-lg font-extrabold text-navy md:text-xl">{tiket.judul}</h1>
                            <p className="mt-0.5 flex flex-wrap gap-x-3 text-xs text-pudar">
                                <span>{tiket.kategori}</span>
                                {tiket.unit && <span>{tiket.unit}</span>}
                                {tiket.anak && <span>{tiket.anak}</span>}
                                <span>Dibuat {waktu(tiket.dibuat)}</span>
                            </p>
                        </div>
                    </div>
                    <LencanaStatus status={tiket.status} label={tiket.status_label} />
                </header>

                {/* isi percakapan */}
                <ul className="max-h-[60vh] min-h-[20rem] space-y-4 overflow-y-auto bg-biru-muda/30 px-4 py-6 md:px-6">
                    {pesan.map((p) => {
                        const hari = hariDari(p.dibuat)
                        const pemisah = hari !== hariSebelumnya
                        hariSebelumnya = hari

                        return [
                            pemisah && (
                                <li key={`hari-${p.id}`} className="flex justify-center">
                                    <span className="rounded-full bg-white px-3 py-1 text-[0.7rem] font-semibold text-pudar shadow-sm">{hari}</span>
                                </li>
                            ),
                            <Gelembung key={p.id} p={p} />,
                        ]
                    })}
                    <li ref={bawah} aria-hidden="true" />
                </ul>

                {/* kolom balas */}
                {tiket.bisa_dibalas ? (
                    <form onSubmit={balas} className="border-t border-garis bg-white px-4 py-4 md:px-6" noValidate>
                        {data.lampiran.length > 0 && (
                            <ul className="mb-3 flex flex-wrap gap-2">
                                {data.lampiran.map((f) => (
                                    <li key={f.name} className="flex items-center gap-2 rounded-lg bg-biru-muda px-3 py-1.5 text-xs">
                                        <Ikon nama="surat" className="size-3.5" />
                                        <span className="max-w-[12rem] truncate font-semibold text-navy">{f.name}</span>
                                    </li>
                                ))}
                            </ul>
                        )}

                        <div className="flex items-end gap-2">
                            <label
                                title={`Lampirkan berkas (maks. ${batas.berkas}, ${batas.ukuran_mb} MB, JPG/PNG/PDF)`}
                                className="flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-full border border-garis text-navy transition-colors hover:bg-biru-muda"
                            >
                                <span className="sr-only">Lampirkan berkas</span>
                                <Ikon nama="surat" className="size-5" />
                                <input
                                    key={kunci}
                                    type="file"
                                    multiple
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    onChange={(e) => setData('lampiran', Array.from(e.target.files))}
                                    className="sr-only"
                                />
                            </label>

                            <label className="flex-1">
                                <span className="sr-only">Tulis balasan</span>
                                <textarea
                                    rows={1}
                                    value={data.isi}
                                    onChange={(e) => setData('isi', e.target.value)}
                                    onKeyDown={tekanTombol}
                                    maxLength={2000}
                                    placeholder="Tulis balasan…"
                                    className="max-h-40 min-h-11 w-full resize-y rounded-2xl border border-garis bg-white px-4 py-2.5 text-sm focus:border-biru focus:outline-none focus:ring-2 focus:ring-biru/20"
                                />
                            </label>

                            <button
                                type="submit"
                                disabled={processing || !data.isi.trim()}
                                className="flex size-11 shrink-0 items-center justify-center rounded-full bg-navy text-white transition-colors hover:bg-navy-tua disabled:opacity-40"
                            >
                                <span className="sr-only">Kirim</span>
                                <Ikon nama="panah" className="size-5" tebal={2} />
                            </button>
                        </div>

                        <div className="mt-2 space-y-1 px-1">
                            <Galat pesan={errors.isi} />
                            {galatBerkas.map((p) => (
                                <Galat key={p} pesan={p} />
                            ))}
                            <p className="text-[0.7rem] text-pudar">Tekan Ctrl+Enter untuk mengirim.</p>
                        </div>
                    </form>
                ) : (
                    <div className="flex items-center gap-3 border-t border-garis bg-white px-6 py-4 text-sm text-pudar">
                        <Ikon nama="perisai" className="size-5 text-green-700" />
                        Keluhan ini sudah selesai. Untuk masalah baru, silakan buat keluhan baru.
                    </div>
                )}
            </div>
        </LayoutWali>
    )
}