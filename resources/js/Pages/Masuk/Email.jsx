import { Link, useForm, usePage } from '@inertiajs/react'
import Ikon from '@/components/Ikon'
import LayoutMasuk from '@/Layouts/LayoutMasuk'
import { Isian, KELAS_INPUT, TOMBOL_UTAMA } from '@/components/UI'

export default function Email() {
    const { flash } = usePage().props
    const { data, setData, post, processing, errors } = useForm({ email: '' })

    function kirim(e) {
        e.preventDefault()
        post('/masuk/kode')
    }

    return (
        <LayoutMasuk
            judul="Masuk wali murid"
            skrip="Selamat datang"
            keterangan="Pantau kabar sekolah anak tanpa perlu mengingat kata sandi."
            poin={['Kode masuk dikirim ke email Anda', 'Berlaku 10 menit dan hanya sekali pakai', 'Data anak hanya untuk walinya sendiri']}
        >
            <span className="flex size-12 items-center justify-center rounded-full bg-biru-muda text-navy">
                <Ikon nama="pengguna" className="size-6" />
            </span>
            <h1 className="mt-5 text-3xl font-extrabold tracking-tight text-navy">Masuk sebagai wali murid</h1>
            <p className="mt-2 text-pudar">Masukkan email wali yang terdaftar di sekolah. Kami kirimkan kode 6 digit ke email tersebut.</p>

            {flash?.status && (
                <p role="status" className="mt-6 rounded-lg border border-biru/20 bg-biru-muda px-4 py-3 text-sm text-navy">
                    {flash.status}
                </p>
            )}

            <form onSubmit={kirim} className="mt-8 space-y-5" noValidate>
                <Isian id="email" label="Email" galat={errors.email}>
                    <input
                        id="email"
                        type="email"
                        autoComplete="email"
                        autoFocus
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        placeholder="nama@email.com"
                        className={KELAS_INPUT}
                    />
                </Isian>

                <button type="submit" disabled={processing} className={`${TOMBOL_UTAMA} w-full py-3`}>
                    {processing ? 'Mengirim…' : 'Kirim kode masuk'}
                    <Ikon nama="surat" className="size-4" tebal={2} />
                </button>
            </form>

            <p className="mt-8 text-sm text-pudar">
                Admin sekolah?{' '}
                <Link href="/admin/masuk" className="font-semibold text-biru hover:underline">
                    Masuk di sini
                </Link>
            </p>
        </LayoutMasuk>
    )
}