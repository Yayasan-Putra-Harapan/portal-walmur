import { Link, useForm, usePage } from '@inertiajs/react'
import { useState } from 'react'
import Ikon from '@/components/Ikon'
import LayoutMasuk from '@/Layouts/LayoutMasuk'
import { Isian, KELAS_INPUT, TOMBOL_UTAMA } from '@/components/UI'

export default function Wali({ lupaSandi }) {
    const { flash } = usePage().props
    const { data, setData, post, processing, errors, reset } = useForm({ email: '', password: '' })
    const [tampak, setTampak] = useState(false)

    function kirim(e) {
        e.preventDefault()
        post('/masuk', { onFinish: () => reset('password') })
    }

    return (
        <LayoutMasuk
            judul="Masuk wali murid"
            skrip="Selamat datang"
            keterangan="Pantau kabar sekolah anak dari satu tempat."
            poin={['Akun yang sama dengan akun wali di sekolah', 'Kata sandi diperiksa langsung oleh sistem sekolah', 'Data anak hanya untuk walinya sendiri']}
        >
            <span className="flex size-12 items-center justify-center rounded-full bg-biru-muda text-navy">
                <Ikon nama="pengguna" className="size-6" />
            </span>
            <h1 className="mt-5 text-3xl font-extrabold tracking-tight text-navy">Masuk sebagai wali murid</h1>
            <p className="mt-2 text-pudar">Gunakan email dan kata sandi akun wali yang diberikan sekolah.</p>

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
                        autoComplete="username"
                        autoFocus
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        placeholder="nama@email.com"
                        className={KELAS_INPUT}
                    />
                </Isian>

                <Isian id="password" label="Kata sandi" galat={errors.password}>
                    <div className="relative">
                        <input
                            id="password"
                            type={tampak ? 'text' : 'password'}
                            autoComplete="current-password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            className={`${KELAS_INPUT} pr-24`}
                        />
                        <button
                            type="button"
                            onClick={() => setTampak((t) => !t)}
                            className="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-biru"
                        >
                            {tampak ? 'Sembunyikan' : 'Tampilkan'}
                        </button>
                    </div>
                </Isian>

                <div className="flex justify-end text-sm">
                    {lupaSandi ? (
                        <a href={lupaSandi} className="font-semibold text-biru hover:underline">
                            Lupa kata sandi?
                        </a>
                    ) : (
                        <span className="text-pudar">Lupa kata sandi? Hubungi tata usaha sekolah.</span>
                    )}
                </div>

                <button type="submit" disabled={processing} className={`${TOMBOL_UTAMA} w-full py-3`}>
                    {processing ? 'Memeriksa…' : 'Masuk'}
                    <Ikon nama="panah" className="size-4" tebal={2} />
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
