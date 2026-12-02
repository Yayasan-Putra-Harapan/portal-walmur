<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CekKoneksiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['core', 'sia', 'lms', 'keuangan', 'siboard', 'humas'] as $s) {
            config(["services.{$s}.url" => "http://{$s}.test", "services.{$s}.token" => "token-{$s}"]);
        }

        config(['services.humas.webhook_secret' => str_repeat('k', 32)]);
    }

    public function test_semua_terhubung_berhasil(): void
    {
        Http::fake(['*' => Http::response(['status' => 'ok'], 200)]);

        $this->artisan('portal:cek-koneksi')
            ->expectsOutputToContain('Semua sistem terhubung.')
            ->assertSuccessful();

        Http::assertSentCount(6);
        Http::assertSent(fn (Request $r) => $r->url() === 'http://core.test/api/v1/units'
            && $r->hasHeader('Authorization', 'Bearer token-core'));
        Http::assertSent(fn (Request $r) => $r->url() === 'http://sia.test/api/v1/status'
            && $r->hasHeader('Authorization', 'Bearer token-sia'));
    }

    public function test_token_ditolak_dan_sistem_mati_dilaporkan(): void
    {
        Http::fake([
            'keuangan.test/*' => Http::response(['kode' => 'tidak_berwenang'], 401),
            'humas.test/*' => fn () => throw new ConnectionException('timeout'),
            '*' => Http::response(['status' => 'ok'], 200),
        ]);

        $this->artisan('portal:cek-koneksi')
            ->expectsOutputToContain('2 pemeriksaan belum lolos')
            ->assertFailed();
    }

    public function test_alamat_kosong_tidak_dipanggil(): void
    {
        config(['services.siboard.url' => null]);
        Http::fake(['*' => Http::response(['status' => 'ok'], 200)]);

        $this->artisan('portal:cek-koneksi')->assertFailed();

        Http::assertSentCount(5);
    }

    public function test_rahasia_webhook_pendek_ditandai(): void
    {
        config(['services.humas.webhook_secret' => 'pendek']);
        Http::fake(['*' => Http::response(['status' => 'ok'], 200)]);

        $this->artisan('portal:cek-koneksi')
            ->expectsOutputToContain('HUMAS_WEBHOOK_SECRET')
            ->assertFailed();
    }

    public function test_token_tidak_pernah_ditampilkan(): void
    {
        Http::fake(['*' => Http::response(['status' => 'ok'], 200)]);

        $this->artisan('portal:cek-koneksi')
            ->doesntExpectOutputToContain('token-core')
            ->assertSuccessful();
    }
}
