<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Models\Informasi;
use App\Services\Sumber\MdmAdminClient;
use App\Services\Sumber\SumberTidakTersedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Superadmin menetapkan guru/karyawan MDM sebagai admin portal (plotting).
 * Akun dan kata sandi tetap di MDM; portal hanya menyimpan peran dan jenjangnya.
 * Data guru/karyawan selalu diambil ulang dari MDM, bukan dari isian formulir.
 */
class PlottingAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->izinkan($request, 'plotting', AdminUser::class, 'lihat_plotting', 'admin:-');

        $daftar = AdminUser::query()
            ->whereIn('peran', [AdminUser::YAYASAN, AdminUser::JENJANG])
            ->orderByDesc('aktif')
            ->orderByRaw("case when peran = 'admin_yayasan' then 0 else 1 end")
            ->orderByRaw("case jenjang when 'PAUD' then 1 when 'SD' then 2 when 'SMP' then 3 when 'SMA' then 4 else 5 end")
            ->orderBy('nama')
            ->get()
            ->map(fn (AdminUser $a) => $this->baris($a));

        return Inertia::render('Admin/Plotting/Index', [
            'admin' => $daftar,
            'batas' => AdminUser::BATAS_PER_PERAN,
            'terisi' => $this->terisi(),
        ]);
    }

    public function tambah(Request $request, MdmAdminClient $core): Response
    {
        $this->izinkan($request, 'plotting', AdminUser::class, 'tambah_plotting', 'admin:-');

        $kata = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $halaman = max(1, (int) $request->query('halaman', 1));
        $jenis = in_array($request->query('jenis'), ['guru', 'karyawan'], true) ? $request->query('jenis') : null;
        $hasil = ['data' => [], 'berikutnya' => false];
        $galat = null;

        try {
            $hasil = $core->cariKaryawan($kata, $halaman, $jenis);
        } catch (SumberTidakTersedia) {
            $galat = 'Data guru/karyawan dari MDM sedang tidak dapat diambil. Coba lagi nanti.';
        }

        // Tandai yang sudah menjadi admin agar tidak dipilih dua kali.
        $sudah = AdminUser::whereIn('core_karyawan_id', array_column($hasil['data'], 'id'))
            ->where('aktif', true)
            ->pluck('core_karyawan_id')
            ->all();

        return Inertia::render('Admin/Plotting/Tambah', [
            'kata' => $kata,
            'jenis' => $jenis,
            'halaman' => $halaman,
            'karyawan' => array_map(fn ($k) => $k + ['sudah_admin' => in_array($k['id'], $sudah, true)], $hasil['data']),
            'berikutnya' => $hasil['berikutnya'],
            'galatMdm' => $galat,
            'pilihanJenjang' => Informasi::JENJANG,
            'batas' => AdminUser::BATAS_PER_PERAN,
            'terisi' => $this->terisi(),
        ]);
    }

    public function store(Request $request, MdmAdminClient $core): RedirectResponse
    {
        $this->izinkan($request, 'plotting', AdminUser::class, 'tambah_plotting', 'admin:-');

        $data = $this->validasi($request, ['karyawan_id' => ['required', 'string', 'max:64']]);

        try {
            $karyawan = $core->karyawan($data['karyawan_id']);
        } catch (SumberTidakTersedia) {
            throw ValidationException::withMessages(['karyawan_id' => 'MDM sedang tidak dapat dihubungi. Coba lagi nanti.']);
        }

        if ($karyawan === null) {
            throw ValidationException::withMessages(['karyawan_id' => 'Guru/karyawan tidak ditemukan di MDM.']);
        }

        if (! $karyawan['aktif']) {
            throw ValidationException::withMessages(['karyawan_id' => 'Guru/karyawan ini berstatus nonaktif di MDM.']);
        }

        $admin = AdminUser::where('core_karyawan_id', $karyawan['id'])->first();

        if ($admin?->aktif) {
            throw ValidationException::withMessages(['karyawan_id' => $karyawan['nama'].' sudah menjadi admin portal.']);
        }

        $this->cekKuota($data['peran'], $data['jenjang'], $admin?->id);

        $admin ??= new AdminUser;
        $admin->forceFill([
            'core_karyawan_id' => $karyawan['id'],
            'nama' => $karyawan['nama'],
            'email' => $karyawan['email'] ?? 'karyawan-'.$karyawan['id'].'@mdm.local',
            'nip' => $karyawan['nip'],
            'unit_mdm' => $karyawan['unit'],
            'peran' => $data['peran'],
            'jenjang' => $data['jenjang'],
            'aktif' => true,
            'ditetapkan_oleh' => $request->user('admin')->getKey(),
        ])->save();

        $this->audit($request, 'tambah_plotting', 'admin:'.$admin->id, 'berhasil');

        return redirect()->route('admin.plotting.index')
            ->with('status', $admin->nama.' ditetapkan sebagai '.$this->namaPeran($admin).'.');
    }

    public function ubah(Request $request, AdminUser $admin): Response
    {
        $this->izinkan($request, 'ubahPlot', $admin, 'ubah_plotting', 'admin:'.$admin->id);

        return Inertia::render('Admin/Plotting/Ubah', [
            'sasaran' => $this->baris($admin),
            'pilihanJenjang' => Informasi::JENJANG,
            'batas' => AdminUser::BATAS_PER_PERAN,
            'terisi' => $this->terisi(),
        ]);
    }

    public function update(Request $request, AdminUser $admin): RedirectResponse
    {
        $this->izinkan($request, 'ubahPlot', $admin, 'ubah_plotting', 'admin:'.$admin->id);

        $data = $this->validasi($request);

        if ($admin->aktif) {
            $this->cekKuota($data['peran'], $data['jenjang'], $admin->id);
        }

        $admin->forceFill([
            'peran' => $data['peran'],
            'jenjang' => $data['jenjang'],
            'ditetapkan_oleh' => $request->user('admin')->getKey(),
        ])->save();

        $this->audit($request, 'ubah_plotting', 'admin:'.$admin->id, 'berhasil');

        return redirect()->route('admin.plotting.index')
            ->with('status', 'Peran '.$admin->nama.' diubah menjadi '.$this->namaPeran($admin).'.');
    }

    /** Cabut (aktif = false) atau aktifkan kembali. Data informasi miliknya tetap tersimpan. */
    public function status(Request $request, AdminUser $admin): RedirectResponse
    {
        $this->izinkan($request, 'ubahPlot', $admin, 'status_plotting', 'admin:'.$admin->id);

        $aktif = $request->validate(['aktif' => ['required', 'boolean']])['aktif'];

        if ($aktif && ! $admin->aktif) {
            $this->cekKuota($admin->peran, $admin->jenjang, $admin->id);
        }

        $admin->forceFill(['aktif' => (bool) $aktif, 'ditetapkan_oleh' => $request->user('admin')->getKey()])->save();

        $this->audit($request, $aktif ? 'aktifkan_plotting' : 'cabut_plotting', 'admin:'.$admin->id, 'berhasil');

        return redirect()->route('admin.plotting.index')
            ->with('status', $aktif ? $admin->nama.' kembali menjadi admin.' : $admin->nama.' dicabut dari admin portal.');
    }

    // ---------------------------------------------------------------

    /** @return array{peran: string, jenjang: ?string} */
    private function validasi(Request $request, array $tambahan = []): array
    {
        $data = $request->validate([
            ...$tambahan,
            'peran' => ['required', Rule::in([AdminUser::YAYASAN, AdminUser::JENJANG])],
            'jenjang' => ['nullable', 'required_if:peran,'.AdminUser::JENJANG, Rule::in(Informasi::JENJANG)],
        ], [
            'peran.required' => 'Pilih peran admin.',
            'peran.in' => 'Peran tidak dikenal.',
            'jenjang.required_if' => 'Pilih jenjang untuk admin jenjang.',
            'jenjang.in' => 'Jenjang tidak dikenal.',
        ]);

        // Admin yayasan tidak terikat jenjang.
        $data['jenjang'] = $data['peran'] === AdminUser::YAYASAN ? null : $data['jenjang'];

        return $data;
    }

    private function cekKuota(string $peran, ?string $jenjang, ?string $kecualiId): void
    {
        $jumlah = AdminUser::where('aktif', true)
            ->where('peran', $peran)
            ->when($peran === AdminUser::JENJANG, fn ($q) => $q->where('jenjang', $jenjang))
            ->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId))
            ->count();

        if ($jumlah >= AdminUser::BATAS_PER_PERAN) {
            $nama = $peran === AdminUser::YAYASAN ? 'admin yayasan' : 'admin jenjang '.$jenjang;

            throw ValidationException::withMessages([
                'peran' => 'Sudah ada '.AdminUser::BATAS_PER_PERAN.' '.$nama.' aktif. Cabut salah satu dulu.',
            ]);
        }
    }

    /** Jumlah admin aktif per peran/jenjang, untuk ditampilkan di formulir. */
    private function terisi(): array
    {
        $hasil = ['YAYASAN' => 0] + array_fill_keys(Informasi::JENJANG, 0);

        AdminUser::where('aktif', true)
            ->whereIn('peran', [AdminUser::YAYASAN, AdminUser::JENJANG])
            ->get(['peran', 'jenjang'])
            ->each(function (AdminUser $a) use (&$hasil) {
                $kunci = $a->peran === AdminUser::YAYASAN ? 'YAYASAN' : $a->jenjang;
                if (isset($hasil[$kunci])) {
                    $hasil[$kunci]++;
                }
            });

        return $hasil;
    }

    private function baris(AdminUser $a): array
    {
        return [
            'id' => $a->id,
            'nama' => $a->nama,
            'email' => $a->email,
            'nip' => $a->nip,
            'unit' => $a->unit_mdm,
            'peran' => $a->peran,
            'jenjang' => $a->jenjang,
            'aktif' => (bool) $a->aktif,
            'masuk_terakhir' => $a->last_login_at ? Carbon::parse($a->last_login_at)->toIso8601String() : null,
        ];
    }

    private function namaPeran(AdminUser $a): string
    {
        return $a->peran === AdminUser::YAYASAN ? 'admin yayasan' : 'admin jenjang '.$a->jenjang;
    }

    private function izinkan(Request $request, string $kemampuan, mixed $argumen, string $aksi, string $objek): void
    {
        $hasil = Gate::forUser($request->user('admin'))->inspect($kemampuan, $argumen);

        if ($hasil->denied()) {
            $this->audit($request, $aksi, $objek, 'ditolak');

            abort(403, $hasil->message() ?: 'Anda tidak berhak melakukan tindakan ini.');
        }
    }

    private function audit(Request $request, string $aksi, string $objek, string $hasil): void
    {
        AuditLog::forceCreate([
            'aktor_tipe' => 'admin',
            'aktor_id' => (string) $request->user('admin')->getKey(),
            'aksi' => $aksi,
            'objek' => $objek,
            'hasil' => $hasil,
            'ip' => $request->ip(),
        ]);
    }
}
