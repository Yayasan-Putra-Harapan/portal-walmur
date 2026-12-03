<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Services\Sumber\MdmAdminClient;
use App\Services\Sumber\SumberTidakTersedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Masuk admin dengan akun MDM. Kata sandi diperiksa MDM; portal hanya menentukan
 * wewenang: superadmin (role di MDM) atau guru/karyawan yang di-plot sebagai admin.
 */
class MasukAdminController extends Controller
{
    private const BATAS_AKUN = 5;  // kegagalan per login + IP
    private const BATAS_IP = 20;   // kegagalan per IP (semua akun)
    private const JEDA = 900;      // 15 menit

    public function form(): Response
    {
        return Inertia::render('Admin/Masuk');
    }

    public function masuk(Request $request, MdmAdminClient $core): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'email.required' => 'Email atau NIP wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $login = Str::lower(trim($data['email']));
        $kunciAkun = 'masuk-admin:'.sha1($login.'|'.$request->ip());
        $kunciIp = 'masuk-admin-ip:'.sha1((string) $request->ip());

        // Kunci memuat IP agar penyerang tidak bisa mengunci admin asli dari tempat lain.
        foreach ([$kunciAkun => self::BATAS_AKUN, $kunciIp => self::BATAS_IP] as $kunci => $batas) {
            if (RateLimiter::tooManyAttempts($kunci, $batas)) {
                $menit = max(1, (int) ceil(RateLimiter::availableIn($kunci) / 60));

                throw ValidationException::withMessages([
                    'email' => "Terlalu banyak percobaan. Coba lagi dalam {$menit} menit.",
                ]);
            }
        }

        try {
            $akun = $core->autentikasi($login, $data['password']);
        } catch (SumberTidakTersedia) {
            // Gangguan MDM bukan kesalahan pengguna: tidak dihitung sebagai percobaan gagal.
            throw ValidationException::withMessages([
                'email' => 'Layanan akun sedang tidak dapat dihubungi. Silakan coba lagi nanti.',
            ]);
        }

        if ($akun === null || ! $akun['aktif']) {
            RateLimiter::hit($kunciAkun, self::JEDA);
            RateLimiter::hit($kunciIp, self::JEDA);
            $this->audit($request, null, 'masuk_admin', 'gagal');

            // Pesan sama untuk akun tak dikenal, kata sandi salah, maupun akun nonaktif.
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }

        RateLimiter::clear($kunciAkun);

        $roleSuperadmin = array_map(fn ($r) => Str::lower(trim($r)), explode(',', (string) config('portal.role_superadmin')));

        $admin = in_array($akun['role'], $roleSuperadmin, true)
            ? $this->superadmin($akun)
            : $this->adminPlotting($akun);

        if ($admin === null) {
            $this->audit($request, null, 'masuk_admin', 'ditolak');

            throw ValidationException::withMessages([
                'email' => 'Akun Anda belum ditetapkan sebagai admin portal. Hubungi superadmin.',
            ]);
        }

        Auth::guard('admin')->login($admin);
        $request->session()->regenerate();
        $this->audit($request, $admin->id, 'masuk_admin', 'berhasil');

        return redirect()->route($admin->isSuperadmin() ? 'admin.plotting.index' : 'admin.beranda');
    }

    public function keluar(Request $request): RedirectResponse
    {
        $id = (string) Auth::guard('admin')->id();

        Auth::guard('admin')->logout();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        $this->audit($request, $id ?: null, 'keluar_admin', 'berhasil');

        return redirect()->route('admin.masuk');
    }

    /** Superadmin MDM: dicatat di portal hanya sebagai identitas sesi, perannya hanya plotting. */
    private function superadmin(array $akun): AdminUser
    {
        $admin = AdminUser::firstOrNew(['core_user_id' => $akun['user_id']]);

        $admin->forceFill([
            'nama' => $akun['nama'] !== '' ? $akun['nama'] : 'Superadmin',
            'email' => $akun['email'] ?? 'superadmin-'.$akun['user_id'].'@mdm.local',
            'peran' => AdminUser::SUPERADMIN,
            'jenjang' => null,
            'aktif' => true,
            'last_login_at' => now(),
        ])->save();

        return $admin;
    }

    /** Guru/karyawan MDM yang sudah di-plot dan masih aktif. */
    private function adminPlotting(array $akun): ?AdminUser
    {
        if ($akun['karyawan_id'] === null || ! $akun['karyawan_aktif']) {
            return null;
        }

        $admin = AdminUser::where('core_karyawan_id', $akun['karyawan_id'])
            ->whereIn('peran', [AdminUser::YAYASAN, AdminUser::JENJANG])
            ->where('aktif', true)
            ->first();

        if ($admin === null) {
            return null;
        }

        // Salinan nama/email diperbarui dari MDM setiap masuk.
        $admin->forceFill(array_filter([
            'core_user_id' => $akun['user_id'],
            'nama' => $akun['nama'] !== '' ? $akun['nama'] : null,
            'email' => $akun['email'],
            'nip' => $akun['nip'],
            'unit_mdm' => $akun['unit'],
        ], fn ($v) => $v !== null) + ['last_login_at' => now()])->save();

        return $admin;
    }

    private function audit(Request $request, ?string $adminId, string $aksi, string $hasil): void
    {
        AuditLog::create([
            'aktor_tipe' => 'admin',
            'aktor_id' => $adminId,
            'aksi' => $aksi,
            'objek' => null,
            'hasil' => $hasil,
            'ip' => $request->ip(),
        ]);
    }
}
