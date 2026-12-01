<?php

namespace App\Http\Controllers;

use App\Mail\KodeMasuk;
use App\Models\AuditLog;
use App\Models\LoginCode;
use App\Models\WaliUser;
use App\Services\Sumber\CoreClient;
use App\Services\Sumber\SumberTidakTersedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MasukWaliController extends Controller
{
    private const BATAS_PERMINTAAN = 3; // per 15 menit, per email dan per IP
    private const BATAS_SALAH = 5;      // salah kode sebelum kode hangus

    public function formEmail(): Response
    {
        return Inertia::render('Masuk/Email');
    }

    public function mintaKode(Request $request, CoreClient $core): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:254']]);
        $email = Str::lower(trim($data['email']));

        $kunci = ['kode-email:'.sha1($email), 'kode-ip:'.$request->ip()];

        foreach ($kunci as $k) {
            if (RateLimiter::tooManyAttempts($k, self::BATAS_PERMINTAAN)) {
                throw ValidationException::withMessages([
                    'email' => 'Terlalu banyak permintaan kode. Coba lagi dalam beberapa menit.',
                ]);
            }
        }
        foreach ($kunci as $k) {
            RateLimiter::hit($k, 15 * 60);
        }

        try {
            $wali = $core->cariWaliDariEmail($email);
        } catch (SumberTidakTersedia) {
            throw ValidationException::withMessages([
                'email' => 'Layanan sedang tidak dapat dihubungi. Silakan coba lagi nanti.',
            ]);
        }

        if ($wali !== null) {
            $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            LoginCode::where('core_guardian_id', $wali['guardian_id'])->whereNull('used_at')->delete();
            LoginCode::create([
                'core_guardian_id' => $wali['guardian_id'],
                'code_hash' => Hash::make($kode),
                'expires_at' => now()->addMinutes(10),
            ]);

            Mail::to($email)->send(new KodeMasuk($kode, $wali['nama']));
        }

        // Jawaban selalu sama, terdaftar atau tidak.
        $request->session()->put('masuk', [
            'email' => $email,
            'guardian_id' => $wali['guardian_id'] ?? null,
        ]);

        return redirect()->route('masuk.verifikasi');
    }

    public function formVerifikasi(Request $request): Response|RedirectResponse
    {
        $masuk = $request->session()->get('masuk');

        if (! $masuk) {
            return redirect()->route('masuk');
        }

        return Inertia::render('Masuk/Kode', ['email' => $masuk['email']]);
    }

    public function verifikasi(Request $request): RedirectResponse
    {
        $data = $request->validate(['kode' => ['required', 'digits:6']]);
        $masuk = $request->session()->get('masuk');

        if (! $masuk) {
            return redirect()->route('masuk');
        }

        $gagal = fn () => ValidationException::withMessages(['kode' => 'Kode salah atau sudah kedaluwarsa.']);

        $kode = $masuk['guardian_id']
            ? LoginCode::where('core_guardian_id', $masuk['guardian_id'])->whereNull('used_at')->latest('id')->first()
            : null;

        if (! $kode || $kode->expires_at->isPast() || $kode->attempts >= self::BATAS_SALAH) {
            $this->catat($request, 'gagal');
            throw $gagal();
        }

        if (! Hash::check($data['kode'], $kode->code_hash)) {
            $kode->increment('attempts');
            $this->catat($request, 'gagal');
            throw $gagal();
        }

        // Sekali pakai: hanya satu permintaan yang berhasil menandai kode terpakai.
        if (LoginCode::whereKey($kode->id)->whereNull('used_at')->update(['used_at' => now()]) !== 1) {
            throw $gagal();
        }

        $wali = WaliUser::firstOrCreate(['core_guardian_id' => $masuk['guardian_id']]);
        $wali->forceFill(['last_login_at' => now()])->save();

        Auth::guard('wali')->login($wali);
        $request->session()->regenerate();
        $request->session()->forget('masuk');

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