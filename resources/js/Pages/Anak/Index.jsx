import { Link, router, useForm } from '@inertiajs/react'
import Ikon from '@/components/Ikon'
import LayoutWali from '@/Layouts/LayoutWali'
import { Isian, KELAS_INPUT, KepalaHalaman, Kosong, TOMBOL_UTAMA } from '@/components/UI'

function lepas(a) {
    if (!window.confirm(`Lepas tautan ${a.nama ?? 'anak ini'}? Data di sekolah tidak berubah, dan Anda bisa menautkannya lagi dengan NIK.`)) return
    router.delete(`/anak/${a.id}`, { preserveScroll: true })
}

function KartuAnak({ a }) {
    const inisial = (a.nama ?? 'A').trim().charAt(0).toUpperCase()

    return (
        <li className="flex flex-col rounded-2xl border border-garis bg-white p-5">
            <div className="flex items-center gap-3">
                <span className="flex size-12 items-center justify-center rounded-full bg-biru-muda text-lg font-extrabold text-navy">
                    {inisial}
                </span>
                <div className="min-w-0">
                    <p className="truncate font-bold text-navy">{a.nama ?? 'Nama belum dapat dimuat'}</p>
                    <div className="mt-1 flex flex-wrap gap-1.5">
                        {a.jenjang && <span className="rounded-md bg-navy px-2 py-0.5 text-xs font-semibold text-white">{a.jenjang}</span>}
                        {a.kelas && <span className="rounded-md bg-biru-muda px-2 py-0.5 text-xs font-semibold text-navy">Kelas {a.kelas}</span>}
                        {a.status_asrama && <span className="rounded-md bg-biru-muda px-2 py-0.5 text-xs font-semibold text-navy">Asrama</span>}
                    </div>
                </div>
            </div>

            <div className="mt-5 flex items-center justify-between gap-3 border-t border-garis pt-4">
                <Link href={`/anak/${a.id}/ringkasan`} className={TOMBOL_UTAMA}>
                    Lihat data
                    <Ikon nama="panah" className="size-4" tebal={2} />
                </Link>
                <button type="button" onClick={() => lepas(a)} className="text-sm font-medium text-pudar hover:text-red-700">
                    Lepas tautan
                </button>
            </div>
        </li>
    )
}

export default function Index(props) {
    // nama prop daftar anak dari controller Data Anak
    const anak = props.anak ?? props.daftar ?? props.daftarAnak ?? []
    const { data, setData, post, processing, errors, reset } = useForm({ nik: '' })

    function tautkan(e) {
        e.preventDefault()
        post('/anak/tautkan', { preserveScroll: true, onSuccess: () => reset('nik') })
    }

    return (
        <LayoutWali>
            <KepalaHalaman
                eyebrow="DATA ANAK"
                judul="Anak yang tertaut"
                isi="Tautkan setiap anak dengan NIK sekali saja. Setelah itu data anak bisa dibuka tanpa NIK."
            />

            <div className="grid gap-8 lg:grid-cols-[1fr_22rem]">
                <section>
                    {anak.length === 0 ? (
                        <Kosong
                            ikon="pengguna"
                            judul="Belum ada anak yang tertaut"
                            isi="Masukkan NIK anak di formulir Tambah anak. NIK harus milik anak yang tercatat sebagai anak Anda di sekolah."
                        />
                    ) : (
                        <ul className="grid gap-5 sm:grid-cols-2">
                            {anak.map((a) => (
                                <KartuAnak key={a.id} a={a} />
                            ))}
                        </ul>
                    )}
                </section>

                <aside>
                    <form onSubmit={tautkan} className="rounded-2xl bg-biru-muda/60 p-6 lg:sticky lg:top-24" noValidate>
                        <h2 className="flex items-center gap-2 text-lg font-extrabold text-navy">
                            <Ikon nama="pengguna" className="size-5 text-biru" /> Tambah anak
                        </h2>
                        <p className="mt-1 text-sm text-pudar">NIK tertera di Kartu Keluarga. Portal tidak menyimpan NIK.</p>

                        <div className="mt-5">
                            <Isian id="nik" label="NIK anak" petunjuk="16 digit angka" galat={errors.nik}>
                                <input
                                    id="nik"
                                    inputMode="numeric"
                                    autoComplete="off"
                                    maxLength={16}
                                    value={data.nik}
                                    onChange={(e) => setData('nik', e.target.value.replace(/\D/g, ''))}
                                    placeholder="3302xxxxxxxxxxxx"
                                    className={`${KELAS_INPUT} tracking-widest`}
                                />
                            </Isian>
                        </div>

                        <button type="submit" disabled={processing} className={`${TOMBOL_UTAMA} mt-5 w-full`}>
                            {processing ? 'Mencocokkan…' : 'Tautkan anak'}
                        </button>
                    </form>
                </aside>
            </div>
        </LayoutWali>
    )
}