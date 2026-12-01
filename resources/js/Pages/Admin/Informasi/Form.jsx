import { Link, useForm } from '@inertiajs/react'
import Ikon from '@/components/Ikon'
import LayoutAdmin from '@/Layouts/LayoutAdmin'
import { Galat, Isian, KELAS_INPUT, TautanKembali, TOMBOL_UTAMA, ukuranBerkas } from '@/components/UI'

export default function Form({ informasi, pilihanJenjang, batas }) {
    const ubah = informasi !== null
    const jenjangAwal = informasi?.jenjang_sasaran ?? Object.keys(pilihanJenjang)[0] ?? ''

    const { data, setData, post, transform, processing, errors } = useForm({
        judul: informasi?.judul ?? '',
        isi: informasi?.isi ?? '',
        tanggal: informasi?.tanggal ?? '',
        lokasi: informasi?.lokasi ?? '',
        jenjang_sasaran: jenjangAwal,
        berkas: [],
        hapus_berkas: [],
    })

    const galatBerkas = [...new Set(Object.entries(errors).filter(([k]) => k.startsWith('berkas')).map(([, p]) => p))]

    function tandaiHapus(id, centang) {
        setData('hapus_berkas', centang ? [...data.hapus_berkas, id] : data.hapus_berkas.filter((x) => x !== id))
    }

    function kirim(e) {
        e.preventDefault()

        if (ubah) {
            // unggah berkas lewat PUT harus dikirim sebagai POST + _method
            transform((d) => ({ ...d, _method: 'put' }))
            post(`/admin/informasi/${informasi.id}`, { forceFormData: true })
        } else {
            post('/admin/informasi', { forceFormData: true })
        }
    }

    return (
        <LayoutAdmin judul={ubah ? 'Ubah informasi' : 'Tulis informasi'}>
            <TautanKembali href="/admin/informasi">Semua informasi</TautanKembali>

            <form onSubmit={kirim} className="grid gap-6 xl:grid-cols-[1fr_20rem]" noValidate>
                <div className="space-y-5 rounded-2xl border border-garis bg-white p-6 md:p-8">
                    <Isian id="judul" label="Judul" galat={errors.judul}>
                        <input
                            id="judul"
                            type="text"
                            value={data.judul}
                            onChange={(e) => setData('judul', e.target.value)}
                            maxLength={150}
                            placeholder="Contoh: Rapat wali murid semester ganjil"
                            className={`${KELAS_INPUT} text-base font-semibold`}
                        />
                    </Isian>

                    <Isian id="isi" label="Isi informasi" petunjuk={`${data.isi.length} dari 10.000 karakter`} galat={errors.isi}>
                        <textarea
                            id="isi"
                            rows={14}
                            value={data.isi}
                            onChange={(e) => setData('isi', e.target.value)}
                            maxLength={10000}
                            className={`${KELAS_INPUT} leading-relaxed`}
                        />
                    </Isian>
                </div>

                <aside className="space-y-5">
                    <div className="space-y-5 rounded-2xl border border-garis bg-white p-6">
                        <Isian id="jenjang" label="Jenjang sasaran" galat={errors.jenjang_sasaran}>
                            <select id="jenjang" value={data.jenjang_sasaran} onChange={(e) => setData('jenjang_sasaran', e.target.value)} className={KELAS_INPUT}>
                                {Object.entries(pilihanJenjang).map(([kode, nama]) => (
                                    <option key={kode} value={kode}>
                                        {nama}
                                    </option>
                                ))}
                            </select>
                        </Isian>

                        <Isian id="tanggal" label="Tanggal kegiatan" petunjuk="Opsional. Muncul di agenda wali murid." galat={errors.tanggal}>
                            <input id="tanggal" type="date" value={data.tanggal} onChange={(e) => setData('tanggal', e.target.value)} className={KELAS_INPUT} />
                        </Isian>

                        <Isian id="lokasi" label="Lokasi" petunjuk="Opsional." galat={errors.lokasi}>
                            <input id="lokasi" type="text" value={data.lokasi} onChange={(e) => setData('lokasi', e.target.value)} maxLength={150} className={KELAS_INPUT} />
                        </Isian>
                    </div>

                    <div className="space-y-3 rounded-2xl border border-garis bg-white p-6">
                        <p className="text-sm font-semibold text-navy">Berkas</p>

                        {ubah && informasi.berkas.length > 0 && (
                            <ul className="space-y-2">
                                {informasi.berkas.map((b) => {
                                    const dihapus = data.hapus_berkas.includes(b.id)

                                    return (
                                        <li key={b.id} className={`flex items-center gap-3 rounded-lg px-3 py-2 text-sm ${dihapus ? 'bg-red-50' : 'bg-biru-muda/50'}`}>
                                            <a href={b.unduh} className={`min-w-0 flex-1 truncate font-medium ${dihapus ? 'text-red-700 line-through' : 'text-navy'}`}>
                                                {b.nama}
                                            </a>
                                            <span className="shrink-0 text-xs text-pudar">{ukuranBerkas(b.ukuran)}</span>
                                            <label className="flex shrink-0 items-center gap-1 text-xs font-semibold text-red-700">
                                                <input type="checkbox" checked={dihapus} onChange={(e) => tandaiHapus(b.id, e.target.checked)} />
                                                hapus
                                            </label>
                                        </li>
                                    )
                                })}
                            </ul>
                        )}

                        <label
                            htmlFor="berkas"
                            className="flex cursor-pointer flex-col items-center gap-1.5 rounded-xl border-2 border-dashed border-garis px-4 py-5 text-center transition-colors hover:border-biru hover:bg-biru-muda/40"
                        >
                            <Ikon nama="unduh" className="size-5 rotate-180 text-biru" tebal={2} />
                            <span className="text-sm font-semibold text-navy">{ubah ? 'Tambah berkas' : 'Pilih berkas'}</span>
                            <span className="text-xs text-pudar">
                                Maks. {batas.berkas} berkas, {batas.ukuran_mb} MB per berkas. PDF, JPG, PNG, DOCX.
                            </span>
                        </label>
                        <input
                            id="berkas"
                            type="file"
                            multiple
                            accept=".pdf,.jpg,.jpeg,.png,.docx"
                            onChange={(e) => setData('berkas', Array.from(e.target.files))}
                            className="sr-only"
                        />
                        {data.berkas.length > 0 && (
                            <ul className="space-y-1 text-xs">
                                {data.berkas.map((f) => (
                                    <li key={f.name} className="flex justify-between gap-2 rounded-md bg-biru-muda/50 px-2.5 py-1.5">
                                        <span className="truncate font-medium text-navy">{f.name}</span>
                                        <span className="shrink-0 text-pudar">{ukuranBerkas(f.size)}</span>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {galatBerkas.map((p) => (
                            <Galat key={p} pesan={p} />
                        ))}
                    </div>

                    <div className="flex items-center gap-4">
                        <button type="submit" disabled={processing} className={`${TOMBOL_UTAMA} flex-1 py-3`}>
                            {processing ? 'Menyimpan…' : ubah ? 'Simpan perubahan' : 'Terbitkan'}
                        </button>
                        <Link href="/admin/informasi" className="text-sm font-medium text-pudar hover:text-navy">
                            Batal
                        </Link>
                    </div>
                </aside>
            </form>
        </LayoutAdmin>
    )
}
