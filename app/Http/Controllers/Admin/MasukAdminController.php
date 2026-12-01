<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MasukAdminController extends Controller
{
    private const BATAS_AKUN = 5;  // kegagalan per email + IP
    private const BATAS_IP = 20;   // kegagalan per IP (semua email)
    private const JEDA = 900;      // 15 menit

    public function form(): Response
    {
        return Inertia::render('Admin/Masuk');
    }

    public function masuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $email = Str::lower($data['email']);
        $kunciAkun = 'masuk-admin:'.sha1($email.'|'.$request->ip());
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

        if (! Auth::guard('admin')->attempt(['email' => $email, 'password' => $data['password']])) {
            RateLimiter::hit($kunciAkun, self::JEDA);
            RateLimiter::hit($kunciIp, self::JEDA);

            // Hanya akun yang ada yang dicatat. Email tak dikenal tidak disimpan di mana pun.
            if ($id = AdminUser::where('email', $email)->value('id')) {
                $this->audit($request, $id, 'masuk_admin', 'gagal');
            }

            // Pesan sama untuk email tak dikenal maupun kata sandi salah.
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }

        RateLimiter::clear($kunciAkun);
        $request->session()->regenerate();
        $this->audit($request, (string) Auth::guard('admin')->id(), 'masuk_admin', 'berhasil');

        return redirect()->route('admin.beranda');
    }

    public function keluar(Request $request): RedirectResponse
    {
        $id = (string) Auth::guard('admin')->id();

        Auth::guard('admin')->logout();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        $this->audit($request, $id, 'keluar_admin', 'berhasil');

        return redirect()->route('admin.masuk');
    }

    private function audit(Request $request, string $adminId, string $aksi, string $hasil): void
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