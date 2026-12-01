import { Link, useForm, usePage } from '@inertiajs/react'
import { useRef } from 'react'
import Ikon from '@/components/Ikon'
import LayoutMasuk from '@/Layouts/LayoutMasuk'
import { Galat, TOMBOL_UTAMA } from '@/components/UI'

const PANJANG = 6

export default function Kode({ email = null }) {
    const { flash } = usePage().props
    const { data, setData, post, processing, errors } = useForm({ kode: '' })
    const kotak = useRef([])

    const angka = Array.from({ length: PANJANG }, (_, i) => data.kode[i] ?? '')

    function ubah(i, nilai) {
        const bersih = nilai.replace(/\D/g, '')

        // menempel 6 digit sekaligus
        if (bersih.length > 1) {
            const isi = bersih.slice(0, PANJANG)
            setData('kode', isi)
            kotak.current[Math.min(isi.length, PANJANG - 1)]?.focus()

            return
        }

        const baru = [...angka]
        baru[i] = bersih
        setData('kode', baru.join(''))

        if (bersih && i < PANJANG - 1) kotak.current[i + 1]?.focus()
    }

    function tombol(i, e) {
        if (e.key === 'Backspace' && !angka[i] && i > 0) kotak.current[i - 1]?.focus()
        if (e.key === 'ArrowLeft' && i > 0) kotak.current[i - 1]?.focus()
        if (e.key === 'ArrowRight' && i < PANJANG - 1) kotak.current[i + 1]?.focus()
    }

    function kirim(e) {
        e.preventDefault()
        post('/masuk/verifikasi')
    }

    return (
        <LayoutMasuk
            judul="Masukkan kode"
            skrip="Satu langkah lagi"
            keterangan="Buka email Anda dan ketik kode 6 digit yang kami kirimkan."
            poin={['Periksa juga folder spam', 'Kode berlaku 10 menit', 'Lima kali salah, kode hangus']}
        >
            <span className="flex size-12 items-center justify-center rounded-full bg-biru-muda text-navy">
                <Ikon nama="surat" className="size-6" />
            </span>
            <h1 className="mt-5 text-3xl font-extrabold tracking-tight text-navy">Masukkan kode masuk</h1>
            <p className="mt-2 text-pudar">
                {email ? (
                    <>
                        Kode dikirim ke <span className="font-semibold text-navy">{email}</span> bila email itu terdaftar.
                    </>
                ) : (
                    'Jika email Anda terdaftar, kode 6 digit sudah dikirim ke email tersebut.'
                )}
            </p>

            {flash?.status && (
                <p role="status" className="mt-6 rounded-lg border border-biru/20 bg-biru-muda px-4 py-3 text-sm text-navy">
                    {flash.status}
                </p>
            )}

            <form onSubmit={kirim} className="mt-8 space-y-5" noValidate>
                <fieldset>
                    <legend className="mb-2 text-sm font-semibold text-navy">Kode 6 digit</legend>
                    <div className="flex gap-2 sm:gap-3">
                        {angka.map((a, i) => (
                            <input
                                key={i}
                                ref={(el) => (kotak.current[i] = el)}
                                type="text"
                                inputMode="numeric"
                                autoComplete={i === 0 ? 'one-time-code' : 'off'}
                                autoFocus={i === 0}
                                aria-label={`Digit ke-${i + 1}`}
                                maxLength={i === 0 ? PANJANG : 1}
                                value={a}
                                onChange={(e) => ubah(i, e.target.value)}
                                onKeyDown={(e) => tombol(i, e)}
                                onFocus={(e) => e.target.select()}
                                className={`size-12 rounded-xl border text-center text-xl font-bold text-navy transition focus:border-biru focus:outline-none focus:ring-2 focus:ring-biru/20 sm:size-14 ${
                                    a ? 'border-navy bg-biru-muda/50' : 'border-garis'
                                }`}
                            />
                        ))}
                    </div>
                    <div className="mt-2">
                        <Galat pesan={errors.kode} />
                    </div>
                </fieldset>

                <button type="submit" disabled={processing || data.kode.length < PANJANG} className={`${TOMBOL_UTAMA} w-full py-3`}>
                    {processing ? 'Memeriksa…' : 'Masuk'}
                    <Ikon nama="panah" className="size-4" tebal={2} />
                </button>
            </form>

            <p className="mt-8 text-sm text-pudar">
                Tidak menerima kode?{' '}
                <Link href="/masuk" className="font-semibold text-biru hover:underline">
                    Minta kode baru
                </Link>
            </p>
        </LayoutMasuk>
    )
}