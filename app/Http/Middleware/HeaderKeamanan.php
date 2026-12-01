<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk setiap respons (API8 Security Misconfiguration).
 * CSP hanya dipasang bila portal.csp aktif (bawaan: di produksi), karena
 * server Vite saat pengembangan memakai skrip inline dan alamat lain.
 */
class HeaderKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $respons = $next($request);
        $h = $respons->headers;

        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'DENY');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (config('portal.csp')) {
            $h->set('Content-Security-Policy', $this->csp());
        }

        return $respons;
    }

    private function csp(): string
    {
        // izinkan koneksi WebSocket ke Reverb (kanal keluhan real-time)
        $o = (array) config('broadcasting.connections.reverb.options', []);
        $reverb = '';

        if (! empty($o['host'])) {
            $skema = ($o['scheme'] ?? 'https') === 'https' ? 'wss' : 'ws';
            $reverb = ' '.$skema.'://'.$o['host'].(! empty($o['port']) ? ':'.$o['port'] : '');
        }

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self'",
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net",
            "font-src 'self' data: https://fonts.bunny.net",
            "img-src 'self' data:",
            "connect-src 'self'".$reverb,
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]);
    }
}