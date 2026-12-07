import { Link, useForm } from '@inertiajs/react'
import Ikon from '@/components/Ikon'
import LayoutWali from '@/Layouts/LayoutWali'
import { Galat, Isian, KELAS_INPUT, Kartu, TautanKembali, TOMBOL_UTAMA, ukuranBerkas } from '@/components/UI'

export default function Baru({ kategori, unit, anak, batas }) {
    const { data, setData, post, processing, errors } = useForm({
        kategori: '',
        unit_tujuan: '',
        judul: '',
        isi: '',
        anak_id: '',
        lampiran: [],
    })

    // galat berkas bisa datang per berkas (lampiran.0, lampiran.1, ...)
    const galatBerkas = [...new Set(Object.entries(errors).filter(([k]) => k.startsWith('lampiran')).map(([, p]) => p))]

    // keluhan terkait anak: pilihan unit dibatasi sesuai jenjang anak, yang pertama dipilih otomatis
    const anakDipilih = anak.find((a) => a.id === data.anak_id)
    const opsiUnit = anakDipilih?.unit?.length ? anakDipilih.unit : Object.keys(unit)
    const unitOtomatis = Boolean(anakDipilih) && opsiUnit.length === 1

    function pilihAnak(id) {
        const a = anak.find((x) => x.id === id)
        setData((d) => ({ ...d, anak_id: id, unit_tujuan: a?.unit?.[0] ?? '' }))
    }

    function kirim(e) {
        e.preventDefault()
        post('/keluhan', { forceFormData: true })
    }

    return (
        <LayoutWali>
            <TautanKembali href="/keluhan">Semua keluhan</TautanKembali>

            <div className="grid gap-8 lg:grid-cols-[1fr_20rem]">
                <Kartu className="md:p-8">
                    <h1 className="text-3xl font-extrabold tracking-tight text-navy">Buat keluhan</h1>
                    <p className="mt-2 text-pudar">Keluhan dikirim ke Humas yayasan. Anda akan menerima balasan di halaman keluhan.</p>

                    <form onSubmit={kirim} className="mt-8 space-y-5" noValidate>
                        <div className="grid gap-5 sm:grid-cols-2">
                            <Isian id="kategori" label="Kategori" galat={errors.kategori}>
                                <select id="kategori" value={data.kategori} onChange={(e) => setData('kategori', e.target.value)} className={KELAS_INPUT}>
                                    <option value="">Pilih kategori</option>
                                    {Object.entries(kategori).map(([kode, nama]) => (
                                        <option key={kode} value={kode}>
                                            {nama}
                                        </option>
                                    ))}
                                </select>
                            </Isian>

                            {anak.length > 0 && (
                                <Isian id="anak" label="Terkait anak (opsional)" galat={errors.anak_id}>
                                    <select id="anak" value={data.anak_id} onChange={(e) => pilihAnak(e.target.value)} className={KELAS_INPUT}>
                                        <option value="">Tidak terkait anak tertentu</option>
                                        {anak.map((a) => (
                                            <option key={a.id} value={a.id}>
                                                {a.nama}
                                                {a.kelas ? `, kelas ${a.kelas}` : ''}
                                            </option>
                                        ))}
                                    </select>
                                </Isian>
                            )}

                            <Isian
                                id="unit_tujuan"
                                label="Unit tujuan"
                                petunjuk={
                                    unitOtomatis
                                        ? 'Otomatis dari jenjang anak.'
                                        : anakDipilih
                                          ? 'Disesuaikan dengan jenjang anak.'
                                          : 'Keluhan diteruskan ke Humas unit ini.'
                                }
                                galat={errors.unit_tujuan}
                            >
                                <select
                                    id="unit_tujuan"
                                    value={data.unit_tujuan}
                                    onChange={(e) => setData('unit_tujuan', e.target.value)}
                                    disabled={unitOtomatis}
                                    className={`${KELAS_INPUT} disabled:bg-biru-muda/40 disabled:text-navy`}
                                >
                                    {!anakDipilih && <option value="">Pilih unit tujuan</option>}
                                    {opsiUnit.map((kode) => (
                                        <option key={kode} value={kode}>
                                            {unit[kode] ?? kode}
                                        </option>
                                    ))}
                                </select>
                            </Isian>
                        </div>

                        <Isian id="judul" label="Judul" galat={errors.judul}>
                            <input
                                id="judul"
                                type="text"
                                value={data.judul}
                                onChange={(e) => setData('judul', e.target.value)}
                                maxLength={120}
                                placeholder="Contoh: Nilai UTS belum muncul"
                                className={KELAS_INPUT}
                            />
                        </Isian>

                        <Isian id="isi" label="Isi keluhan" petunjuk={`${data.isi.length} dari 2000 karakter`} galat={errors.isi}>
                            <textarea
                                id="isi"
                                rows={7}
                                value={data.isi}
                                onChange={(e) => setData('isi', e.target.value)}
                                maxLength={2000}
                                placeholder="Ceritakan masalahnya: apa yang terjadi, kapan, dan apa yang Anda harapkan."
                                className={KELAS_INPUT}
                            />
                        </Isian>

                        <div className="space-y-1.5">
                            <span className="block text-sm font-semibold text-navy">Lampiran (opsional)</span>
                            <label
                                htmlFor="lampiran"
                                className="flex cursor-pointer flex-col items-center gap-2 rounded-xl border-2 border-dashed border-garis px-4 py-6 text-center transition-colors hover:border-biru hover:bg-biru-muda/40"
                            >
                                <Ikon nama="surat" className="size-6 text-biru" />
                                <span className="text-sm font-semibold text-navy">Pilih berkas</span>
                                <span className="text-xs text-pudar">
                                    Maksimal {batas.berkas} berkas, masing-masing {batas.ukuran_mb} MB. JPG, PNG, atau PDF.
                                </span>
                            </label>
                            <input
                                id="lampiran"
                                type="file"
                                multiple
                                accept=".jpg,.jpeg,.png,.pdf"
                                onChange={(e) => setData('lampiran', Array.from(e.target.files))}
                                className="sr-only"
                            />
                            {data.lampiran.length > 0 && (
                                <ul className="space-y-1 pt-1 text-sm">
                                    {data.lampiran.map((f) => (
                                        <li key={f.name} className="flex items-center justify-between gap-3 rounded-lg bg-biru-muda/50 px-3 py-2">
                                            <span className="truncate">{f.name}</span>
                                            <span className="shrink-0 text-xs text-pudar">{ukuranBerkas(f.size)}</span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                            {galatBerkas.map((p) => (
                                <Galat key={p} pesan={p} />
                            ))}
                        </div>

                        <div className="flex items-center gap-4 pt-2">
                            <button type="submit" disabled={processing} className={`${TOMBOL_UTAMA} px-6 py-3`}>
                                {processing ? 'Mengirim…' : 'Kirim keluhan'}
                                <Ikon nama="panah" className="size-4" tebal={2} />
                            </button>
                            <Link href="/keluhan" className="text-sm font-medium text-pudar hover:text-navy">
                                Batal
                            </Link>
                        </div>
                    </form>
                </Kartu>

                <aside className="space-y-4">
                    <div className="rounded-2xl bg-biru-muda/60 p-6">
                        <h2 className="flex items-center gap-2 font-extrabold text-navy">
                            <Ikon nama="bantuan" className="size-5 text-biru" /> Supaya cepat ditangani
                        </h2>
                        <ul className="mt-4 space-y-3 text-sm text-pudar">
                            <li>Pilih kategori yang paling sesuai.</li>
                            <li>Sebutkan anak yang terkait bila keluhan menyangkut satu anak.</li>
                            <li>Lampirkan foto atau dokumen pendukung bila ada.</li>
                        </ul>
                    </div>
                </aside>
            </div>
        </LayoutWali>
    )
}