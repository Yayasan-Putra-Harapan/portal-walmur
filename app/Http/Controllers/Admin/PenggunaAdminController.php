<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Models\Informasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin yayasan mengelola akun admin jenjang: membuat, mengubah jenjang,
 * menonaktifkan, dan mengatur ulang kata sandi. Peran akun baru selalu
 * admin_jenjang; nilai peran dari formulir diabaikan.
 */
class PenggunaAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->izinkan($request, 'kelolaAdmin', AdminUser::class, 'lihat_admin', 'admin:-');

        $daftar = AdminUser::query()
            ->orderByRaw("case when peran = 'admin_yayasan' then 0 else 1 end")
            ->orderBy('jenjang')
            ->orderBy('nama')
            ->get()
            ->map(fn (AdminUser $a) => [
                'id' => $a->id,
                'nama' => $a->nama,
                'email' => $a->email,
                'peran' => $a->peran,
                'jenjang' => $a->jenjang,
                'aktif' => (bool) $a->aktif,
                'masuk_terakhir' => $a->last_login_at ? Carbon::parse($a->last_login_at)->toIso8601String() : null,
                'bisa_diubah' => $a->peran === 'admin_jenjang',
            ]);

        return Inertia::render('Admin/Pengguna/Index', ['pengguna' => $daftar]);
    }

    public function baru(Request $request): Response
    {
        $this->izinkan($request, 'kelolaAdmin', AdminUser::class, 'buat_admin', 'admin:-');

        return Inertia::render('Admin/Pengguna/Form', [
            'pengguna' => null,
            'pilihanJenjang' => Informasi::JENJANG,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->izinkan($request, 'kelolaAdmin', AdminUser::class, 'buat_admin', 'admin:-');

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('admin_users', 'email')],
            'jenjang' => ['required', Rule::in(Informasi::JENJANG)],
            ...$this->aturanSandi(),
        ], $this->pesanGalat());

        $baru = new AdminUser;
        $baru->forceFill([
            'nama' => $data['nama'],
            'email' => Str::lower($data['email']),
            'password' => Hash::make($data['password']),
            'peran' => 'admin_jenjang',
            'jenjang' => $data['jenjang'],
            'aktif' => true,
        ])->save();

        $this->audit($request, 'buat_admin', 'admin:'.$baru->id, 'berhasil');

        return redirect()
            ->route('admin.pengguna.index')
            ->with('status', 'Akun '.$baru->email.' (admin jenjang '.$baru->jenjang.') berhasil dibuat.');
    }

    public function ubah(Request $request, AdminUser $pengguna): Response
    {
        $this->izinkan($request, 'ubahAdmin', $pengguna, 'ubah_admin', 'admin:'.$pengguna->id);

        return Inertia::render('Admin/Pengguna/Form', [
            'pengguna' => [
                'id' => $pengguna->id,
                'nama' => $pengguna->nama,
                'email' => $pengguna->email,
                'jenjang' => $pengguna->jenjang,
                'aktif' => (bool) $pengguna->aktif,
            ],
            'pilihanJenjang' => Informasi::JENJANG,
        ]);
    }

    public function update(Request $request, AdminUser $pengguna): RedirectResponse
    {
        $this->izinkan($request, 'ubahAdmin', $pengguna, 'ubah_admin', 'admin:'.$pengguna->id);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('admin_users', 'email')->ignore($pengguna->getKey())],
            'jenjang' => ['required', Rule::in(Informasi::JENJANG)],
            'aktif' => ['required', 'boolean'],
        ], $this->pesanGalat());

        $pengguna->forceFill([
            'nama' => $data['nama'],
            'email' => Str::lower($data['email']),
            'jenjang' => $data['jenjang'],
            'aktif' => (bool) $data['aktif'],
        ])->save();

        $this->audit($request, 'ubah_admin', 'admin:'.$pengguna->id, 'berhasil');

        return redirect()
            ->route('admin.pengguna.index')
            ->with('status', 'Akun '.$pengguna->email.' berhasil diperbarui.');
    }

    public function aturSandi(Request $request, AdminUser $pengguna): RedirectResponse
    {
        $this->izinkan($request, 'ubahAdmin', $pengguna, 'atur_sandi_admin', 'admin:'.$pengguna->id);

        $data = $request->validate($this->aturanSandi(), $this->pesanGalat());

        $pengguna->forceFill(['password' => Hash::make($data['password'])])->save();

        $this->audit($request, 'atur_sandi_admin', 'admin:'.$pengguna->id, 'berhasil');

        return redirect()
            ->route('admin.pengguna.index')
            ->with('status', 'Kata sandi '.$pengguna->email.' berhasil diatur ulang.');
    }

    // ---------------------------------------------------------------

    private function izinkan(Request $request, string $kemampuan, mixed $argumen, string $aksi, string $objek): void
    {
        $hasil = Gate::forUser($request->user('admin'))->inspect($kemampuan, $argumen);

        if ($hasil->denied()) {
            $this->audit($request, $aksi, $objek, 'ditolak');

            abort(403, $hasil->message() ?: 'Anda tidak berhak melakukan tindakan ini.');
        }
    }

    private function aturanSandi(): array
    {
        return [
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],
        ];
    }

    private function pesanGalat(): array
    {
        return [
            'nama.required' => 'Nama wajib diisi.',
            'nama.max' => 'Nama maksimal :max karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai akun admin lain.',
            'jenjang.required' => 'Pilih jenjang.',
            'jenjang.in' => 'Jenjang tidak dikenal.',
            'aktif.boolean' => 'Status aktif tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'password.max' => 'Kata sandi maksimal :max karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.regex' => 'Kata sandi harus memuat huruf dan angka.',
        ];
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