<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Status aktif admin diperiksa di setiap permintaan, bukan hanya saat masuk.
 * Admin yang dinonaktifkan di tengah sesi langsung dikeluarkan.
 */
class AdminAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user('admin');

        if ($admin !== null && ! $admin->aktif) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('admin.masuk')
                ->withErrors(['email' => 'Akun Anda sudah dinonaktifkan. Hubungi admin yayasan.']);
        }

        return $next($request);
    }
}