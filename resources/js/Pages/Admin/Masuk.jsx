import { Link, useForm } from '@inertiajs/react'
import { useState } from 'react'
import Ikon from '@/components/Ikon'
import LayoutMasuk from '@/Layouts/LayoutMasuk'
import { Isian, KELAS_INPUT, TOMBOL_UTAMA } from '@/components/UI'

export default function Masuk() {
    const { data, setData, post, processing, errors, reset } = useForm({ email: '', password: '' })
    const [tampak, setTampak] = useState(false)

    function kirim(e) {
        e.preventDefault()
        post('/admin/masuk', { onFinish: () => reset('password') })
    }

    return (
        <LayoutMasuk
            judul="Masuk admin"
            skrip="Panel admin"
            keterangan="Kelola pengumuman sekolah dan akun admin jenjang."
            poin={['Admin jenjang mengelola jenjangnya sendiri', 'Admin yayasan mengelola semua jenjang', 'Setiap perubahan tercatat di audit']}
        >
            <span className="flex size-12 items-center justify-center rounded-full bg-biru-muda text-navy">
                <Ikon nama="kunci" className="size-6" />
            </span>
            <h1 className="mt-5 text-3xl font-extrabold tracking-tight text-navy">Masuk sebagai admin</h1>
            <p className="mt-2 text-pudar">Gunakan email dan kata sandi akun admin sekolah.</p>

            <form onSubmit={kirim} className="mt-8 space-y-5" noValidate>
                <Isian id="email" label="Email" galat={errors.email}>
                    <input
                        id="email"
                        type="email"
                        autoComplete="username"
                        autoFocus
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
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
                            className={`${KELAS_INPUT} pr-20`}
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

                <button type="submit" disabled={processing} className={`${TOMBOL_UTAMA} w-full py-3`}>
                    {processing ? 'Memeriksa…' : 'Masuk'}
                    <Ikon nama="panah" className="size-4" tebal={2} />
                </button>
            </form>

            <p className="mt-8 text-sm text-pudar">
                Wali murid?{' '}
                <Link href="/masuk" className="font-semibold text-biru hover:underline">
                    Masuk dengan email
                </Link>
            </p>
        </LayoutMasuk>
    )
}