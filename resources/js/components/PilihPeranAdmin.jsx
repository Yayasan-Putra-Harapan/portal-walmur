import { Galat, KELAS_INPUT } from '@/components/UI'

/**
 * Pilihan peran + jenjang beserta sisa kuota (maks. per peran/jenjang).
 * Dipakai di halaman Tambah dan Ubah plotting.
 */
export default function PilihPeran({ form, pilihanJenjang, batas, terisi, kecuali = null }) {
    const { data, setData, errors } = form

    // kursi yang sedang dipakai orang ini tidak dihitung terisi
    const sisa = (kunci) => batas - (terisi[kunci] ?? 0) + (kecuali === kunci ? 1 : 0)

    return (
        <div className="space-y-4">
            <fieldset>
                <legend className="mb-2 text-sm font-semibold text-navy">Peran</legend>
                <div className="grid gap-3 sm:grid-cols-2">
                    {[
                        { nilai: 'admin_yayasan', judul: 'Admin yayasan', isi: 'Informasi semua jenjang, dan bisa mengubah informasi admin jenjang.', kunci: 'YAYASAN' },
                        { nilai: 'admin_jenjang', judul: 'Admin jenjang', isi: 'Informasi untuk jenjangnya sendiri saja.', kunci: null },
                    ].map((p) => (
                        <label
                            key={p.nilai}
                            className={`flex cursor-pointer gap-3 rounded-xl border p-4 text-sm transition-colors ${
                                data.peran === p.nilai ? 'border-biru bg-biru-muda/50' : 'border-garis hover:bg-biru-muda/20'
                            }`}
                        >
                            <input type="radio" name="peran" className="mt-1" checked={data.peran === p.nilai} onChange={() => setData('peran', p.nilai)} />
                            <span>
                                <span className="block font-semibold text-navy">{p.judul}</span>
                                <span className="block text-pudar">{p.isi}</span>
                                {p.kunci && <span className="mt-1 block text-xs text-pudar">Sisa kursi: {Math.max(0, sisa(p.kunci))} dari {batas}</span>}
                            </span>
                        </label>
                    ))}
                </div>
                <Galat pesan={errors.peran} />
            </fieldset>

            {data.peran === 'admin_jenjang' && (
                <div>
                    <label htmlFor="jenjang" className="mb-1.5 block text-sm font-semibold text-navy">
                        Jenjang
                    </label>
                    <select id="jenjang" value={data.jenjang ?? ''} onChange={(e) => setData('jenjang', e.target.value)} className={KELAS_INPUT}>
                        <option value="">Pilih jenjang</option>
                        {pilihanJenjang.map((j) => (
                            <option key={j} value={j} disabled={sisa(j) <= 0}>
                                {j} (sisa {Math.max(0, sisa(j))} dari {batas})
                            </option>
                        ))}
                    </select>
                    <Galat pesan={errors.jenjang} />
                </div>
            )}
        </div>
    )
}
