<?php

namespace Tests\Feature;

use Tests\TestCase;

class HeaderKeamananTest extends TestCase
{
    public function test_header_keamanan_selalu_ada(): void
    {
        config(['portal.csp' => false]);

        $this->get('/masuk')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeaderMissing('Content-Security-Policy');
    }

    public function test_csp_dipasang_bila_diaktifkan(): void
    {
        config([
            'portal.csp' => true,
            'broadcasting.connections.reverb.options' => ['host' => 'portal.example', 'port' => 443, 'scheme' => 'https'],
        ]);

        $csp = $this->get('/masuk')->assertOk()->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString('wss://portal.example:443', $csp);
    }

    public function test_cookie_sesi_aman_dan_berakhir_setelah_30_menit(): void
    {
        $this->assertSame(30, (int) config('session.lifetime'));
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }
}