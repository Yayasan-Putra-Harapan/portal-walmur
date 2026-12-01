import { Link, useForm } from '@inertiajs/react'
import Ikon from '@/components/Ikon'
import LayoutAdmin from '@/Layouts/LayoutAdmin'
import { Isian, KELAS_INPUT, TautanKembali, TOMBOL_UTAMA } from '@/components/UI'

function IsianSandi({ form }) {
    return (
        <div className="grid gap-5 sm:grid-cols-2">
            <Isian id="password" label="Kata sandi" galat={form.errors.password}>
                <input
                    id="password"
                    type="password"
                    autoComplete="new-password"
                    value={form.data.password}
                    onChange={(e) => form.setData('password', e.target.value)}
                    className={KELAS_INPUT}
                />
            </Isian>
            <Isian id="password_confirmation" label="Ulangi kata sandi">
                <input
                    id="password_confirmation"
                    type="password"
                    autoComplete="new-password"
                    value={form.data.password_confirmation}
                    onChange={(e) => form.setData('password_confirmation', e.target.value)}
                    className={KELAS_INPUT}
                />
            </Isian>
            <p className="text-xs text-pudar sm:col-span-2">Minimal 12 karakter, memuat huruf dan angka.</p>
        </div>
    )
}

export default function Form({ pengguna, pilihanJenjang }) {
    const ubah = pengguna !== null

    const akun = useForm({
        nama: pengguna?.nama ?? '',
        email: pengguna?.email ?? '',
        jenjang: pengguna?.jenjang ?? pilihanJenjang[0],
        aktif: pengguna?.aktif ?? true,
        password: '',
        password_confirmation: '',
    })

    const sandi = useForm({ password: '', password_confirmation: '' })

    function simpan(e) {
        e.preventDefault()
        if (ubah) {
            akun.put(`/admin/pengguna-admin/${pengguna.id}`)
        } else {
            akun.post('/admin/pengguna-admin', { onFinish: () => akun.reset('password', 'password_confirmation') })
        }
    }

    function aturSandi(e) {
        e.preventDefault()
        sandi.put(`/admin/pengguna-admin/${pengguna.id}/sandi`, { onFinish: () => sandi.reset() })
    }

    return (
        <LayoutAdmin judul={ubah ? 'Ubah akun admin' : 'Tambah admin jenjang'}>
            <TautanKembali href="/admin/pengguna-admin">Kelola admin</TautanKembali>

            <div className="grid max-w-5xl gap-6 lg:grid-cols-2">
                <form onSubmit={simpan} className="space-y-5 rounded-2xl border border-garis bg-white p-6 md:p-8" noValidate>
                    <h2 className="flex items-center gap-2 text-lg font-extrabold text-navy">
                        <Ikon nama="pengguna" className="size-5 text-biru" /> Data akun
                    </h2>

                    <Isian id="nama" label="Nama" galat={akun.errors.nama}>
                        <input id="nama" type="text" value={akun.data.nama} onChange={(e) => akun.setData('nama', e.target.value)} maxLength={100} className={KELAS_INPUT} />
                    </Isian>

                    <Isian id="email" label="Email" galat={akun.errors.email}>
                        <input id="email" type="email" value={akun.data.email} onChange={(e) => akun.setData('email', e.target.value)} maxLength={150} className={KELAS_INPUT} />
                    </Isian>

                    <Isian id="jenjang" label="Jenjang" galat={akun.errors.jenjang}>
                        <select id="jenjang" value={akun.data.jenjang} onChange={(e) => akun.setData('jenjang', e.target.value)} className={KELAS_INPUT}>
                            {pilihanJenjang.map((j) => (
                                <option key={j} value={j}>
                                    {j}
                                </option>
                            ))}
                        </select>
                    </Isian>

                    {ubah ? (
                        <label className="flex items-start gap-3 rounded-xl bg-biru-muda/50 p-4 text-sm">
                            <input type="checkbox" className="mt-0.5" checked={akun.data.aktif} onChange={(e) => akun.setData('aktif', e.target.checked)} />
                            <span>
                                <span className="block font-semibold text-navy">Akun aktif</span>
                                <span className="block text-pudar">Hapus centang untuk menonaktifkan. Admin langsung dikeluarkan dari sesinya.</span>
                            </span>
                        </label>
                    ) : (
                        <IsianSandi form={akun} />
                    )}

                    <div className="flex items-center gap-4 pt-2">
                        <button type="submit" disabled={akun.processing} className={TOMBOL_UTAMA}>
                            {akun.processing ? 'Menyimpan…' : ubah ? 'Simpan perubahan' : 'Buat akun'}
                        </button>
                        <Link href="/admin/pengguna-admin" className="text-sm font-medium text-pudar hover:text-navy">
                            Batal
                        </Link>
                    </div>
                </form>

                {ubah && (
                    <form onSubmit={aturSandi} className="space-y-5 self-start rounded-2xl border border-garis bg-white p-6 md:p-8" noValidate>
                        <h2 className="flex items-center gap-2 text-lg font-extrabold text-navy">
                            <Ikon nama="kunci" className="size-5 text-biru" /> Atur ulang kata sandi
                        </h2>
                        <p className="text-sm text-pudar">Sampaikan kata sandi baru kepada admin lewat jalur yang aman.</p>
                        <IsianSandi form={sandi} />
                        <button type="submit" disabled={sandi.processing} className={TOMBOL_UTAMA}>
                            {sandi.processing ? 'Menyimpan…' : 'Atur kata sandi'}
                        </button>
                    </form>
                )}
            </div>
        </LayoutAdmin>
    )
}
