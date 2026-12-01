<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\WaliUser;
use App\Services\DataAnakService;
use App\Services\Sumber\CoreClient;
use App\Services\Sumber\SumberTidakTersedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Masuk wali dengan email + kata sandi. Kata sandi diperiksa oleh Core Platform;
 * portal hanya meneruskannya dan tidak menyimpan atau mencatatnya.
 */
class MasukWaliController extends Controller
{
    private const BATAS_AKUN = 5;  // kegagalan per email + IP
    private const BATAS_IP = 20;   // kegagalan per IP (semua email)
    private const JEDA = 900;      // 15 menit

    public function form(): Response
    {
        return Inertia::render('Masuk/Wali', [
            'lupaSandi' => config('services.core.lupa_sandi_url'),
        ]);
    }

    public function masuk(Request $request, CoreClient $core): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $email = Str::lower(trim($data['email']));
        $kunciAkun = 'masuk-wali:'.sha1($email.'|'.$request->ip());
        $kunciIp = 'masuk-wali-ip:'.sha1((string) $request->ip());

        // Kunci memuat IP agar penyerang tidak bisa mengunci akun wali asli dari tempat lain.
        foreach ([$kunciAkun => self::BATAS_AKUN, $kunciIp => self::BATAS_IP] as $kunci => $batas) {
            if (RateLimiter::tooManyAttempts($kunci, $batas)) {
                $menit = max(1, (int) ceil(RateLimiter::availableIn($kunci) / 60));

                throw ValidationException::withMessages([
                    'email' => "Terlalu banyak percobaan. Coba lagi dalam {$menit} menit.",
                ]);
            }
        }

        try {
            $hasil = $core->autentikasiWali($email, $data['password']);
        } catch (SumberTidakTersedia) {
            // Gangguan Core bukan kesalahan wali: tidak dihitung sebagai percobaan gagal.
            throw ValidationException::withMessages([
                'email' => 'Layanan sedang tidak dapat dihubungi. Silakan coba lagi nanti.',
            ]);
        }

        if ($hasil === null) {
            RateLimiter::hit($kunciAkun, self::JEDA);
            RateLimiter::hit($kunciIp, self::JEDA);
            $this->catat($request, 'gagal');

            // Pesan sama untuk email tak terdaftar, kata sandi salah, maupun akun nonaktif.
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }

        RateLimiter::clear($kunciAkun);

        $wali = WaliUser::firstOrCreate(['core_guardian_id' => $hasil['guardian_id']]);
        $wali->forceFill(['last_login_at' => now()])->save();

        // Relasi anak dicocokkan ulang dengan Core pada pembukaan Data Anak berikutnya.
        Cache::forget(DataAnakService::kunci($wali));

        Auth::guard('wali')->login($wali);
        $request->session()->regenerate();

        $this->catat($request, 'berhasil', $wali->id);

        return redirect()->intended(route('beranda'));
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::guard('wali')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('masuk');
    }

    private function catat(Request $request, string $hasil, ?string $aktorId = null): void
    {
        AuditLog::create([
            'aktor_tipe' => 'wali',
            'aktor_id' => $aktorId,
            'aksi' => 'masuk',
            'hasil' => $hasil,
            'ip' => $request->ip(),
        ]);
    }
}