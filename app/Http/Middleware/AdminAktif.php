<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Diperiksa di setiap permintaan area admin, bukan hanya saat masuk:
 * - admin yang dicabut dari plotting langsung dikeluarkan;
 * - superadmin hanya boleh membuka halaman plotting admin.
 */
class AdminAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user('admin');

        if ($admin === null) {
            return $next($request);
        }

        if (! $admin->aktif) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('admin.masuk')
                ->withErrors(['email' => 'Akun Anda sudah tidak terdaftar sebagai admin portal. Hubungi superadmin.']);
        }

        $rute = (string) $request->route()?->getName();
        $bolehSuperadmin = str_starts_with($rute, 'admin.plotting.') || $rute === 'admin.keluar';

        if ($admin->isSuperadmin() && ! $bolehSuperadmin) {
            if ($request->isMethod('GET')) {
                return redirect()->route('admin.plotting.index');
            }

            AuditLog::create([
                'aktor_tipe' => 'admin',
                'aktor_id' => $admin->id,
                'aksi' => 'akses_superadmin',
                'objek' => 'rute:'.($rute ?: $request->path()),
                'hasil' => 'ditolak',
                'ip' => $request->ip(),
            ]);

            abort(403, 'Superadmin hanya mengatur plotting admin.');
        }

        return $next($request);
    }
}
