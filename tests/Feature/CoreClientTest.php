<?php

namespace Tests\Feature;

use App\Services\Sumber\CoreClient;
use App\Services\Sumber\SumberTidakTersedia;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CoreClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.core.url' => 'http://core.test', 'services.core.token' => 'token-uji']);
    }

    public function test_autentikasi_wali_berhasil_hanya_mengambil_kunci_yang_dikenal(): void
    {
        Http::fake(['*' => Http::response(['guardian_id' => 'G-001', 'nama' => 'Budi', 'ekstra' => 'x'], 200)]);

        $hasil = app(CoreClient::class)->autentikasiWali('wali.satu@example.test', 'rahasia');

        $this->assertSame(['guardian_id' => 'G-001', 'nama' => 'Budi'], $hasil);
    }

    public function test_kata_sandi_salah_mengembalikan_null(): void
    {
        Http::fake(['*' => Http::response(['kode' => 'kredensial_salah'], 401)]);

        $this->assertNull(app(CoreClient::class)->autentikasiWali('x@example.test', 'salah'));
    }

    public function test_nik_dikirim_lewat_body_dan_bukan_url(): void
    {
        Http::fake(['*' => Http::response([
            'student_id' => 'S-101', 'nama' => 'Ani', 'jenjang' => 'SD', 'kelas' => '4A', 'status_asrama' => false,
        ], 200)]);

        $hasil = app(CoreClient::class)->verifikasiAnak('G-001', '0000000000000101');

        $this->assertSame('S-101', $hasil['student_id']);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer token-uji')
            && $r['nik'] === '0000000000000101'
            && ! str_contains($r->url(), '0000000000000101'));
    }

    public function test_nik_tidak_cocok_mengembalikan_null(): void
    {
        Http::fake(['*' => Http::response(['kode' => 'tidak_cocok'], 404)]);

        $this->assertNull(app(CoreClient::class)->verifikasiAnak('G-001', '0000000000000301'));
    }

    public function test_respons_dengan_jenjang_aneh_ditolak(): void
    {
        Http::fake(['*' => Http::response([
            'student_id' => 'S-1', 'nama' => 'A', 'jenjang' => 'UNIVERSITAS', 'kelas' => '1', 'status_asrama' => false,
        ], 200)]);

        $this->expectException(SumberTidakTersedia::class);
        app(CoreClient::class)->verifikasiAnak('G-001', '0000000000000101');
    }

    public function test_core_mati_menghasilkan_exception_sumber_tidak_tersedia(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->expectException(SumberTidakTersedia::class);
        app(CoreClient::class)->autentikasiWali('wali.satu@example.test', 'rahasia');
    }

    public function test_core_menjawab_500_menghasilkan_exception(): void
    {
        Http::fake(['*' => Http::response([], 500)]);

        $this->expectException(SumberTidakTersedia::class);
        app(CoreClient::class)->autentikasiWali('wali.satu@example.test', 'rahasia');
    }
}