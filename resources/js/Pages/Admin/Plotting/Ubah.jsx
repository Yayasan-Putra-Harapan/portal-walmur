import { Link, useForm } from '@inertiajs/react'
import LayoutAdmin from '@/Layouts/LayoutAdmin'
import { TautanKembali, TOMBOL_UTAMA } from '@/components/UI'
import PilihPeran from '@/components/PilihPeranAdmin'

export default function Ubah({ sasaran, pilihanJenjang, batas, terisi }) {
    const form = useForm({ peran: sasaran.peran, jenjang: sasaran.jenjang ?? '' })
    const kursiSendiri = sasaran.aktif ? (sasaran.peran === 'admin_yayasan' ? 'YAYASAN' : sasaran.jenjang) : null

    function simpan(e) {
        e.preventDefault()
        form.put(`/admin/plotting/${sasaran.id}`)
    }

    return (
        <LayoutAdmin judul="Ubah peran admin">
            <TautanKembali href="/admin/plotting">Plotting admin</TautanKembali>

            <form onSubmit={simpan} className="max-w-2xl space-y-6 rounded-2xl border border-garis bg-white p-6 md:p-8" noValidate>
                <div>
                    <p className="text-lg font-extrabold text-navy">{sasaran.nama}</p>
                    <p className="text-sm text-pudar">
                        {[sasaran.email, sasaran.unit, sasaran.nip ? `NIP ${sasaran.nip}` : null].filter(Boolean).join(' · ')}
                    </p>
                </div>

                <PilihPeran form={form} pilihanJenjang={pilihanJenjang} batas={batas} terisi={terisi} kecuali={kursiSendiri} />

                <div className="flex items-center gap-4">
                    <button type="submit" disabled={form.processing} className={TOMBOL_UTAMA}>
                        {form.processing ? 'Menyimpan…' : 'Simpan perubahan'}
                    </button>
                    <Link href="/admin/plotting" className="text-sm font-medium text-pudar hover:text-navy">
                        Batal
                    </Link>
                </div>
            </form>
        </LayoutAdmin>
    )
}
