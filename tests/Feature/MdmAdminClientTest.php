<?php

namespace Tests\Feature;

use App\Services\Sumber\MdmAdminClient;
use App\Services\Sumber\SumberTidakTersedia;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\MdmPalsu;
use Tests\TestCase;

class MdmAdminClientTest extends TestCase
{
    use MdmPalsu;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.core.url' => 'http://core.test', 'services.core.token' => 'token-uji']);
    }

    public function test_login_ke_auth_login_tanpa_secret_key_lalu_token_dicabut(): void
    {
        Http::fake(['*' => Http::response($this->loginKaryawan(11), 200)]);

        app(MdmAdminClient::class)->autentikasi('guru.satu@example.test', 'rahasia');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/api/v1/auth/login')
            && $r['login'] === 'guru.satu@example.test'
            && $r['password'] === 'rahasia'
            && ! $r->hasHeader('Authorization'));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/api/v1/auth/logout')
            && $r->hasHeader('Authorization', 'Bearer tok-uji'));
    }

    public function test_autentikasi_umum_membaca_peran_dan_karyawan(): void
    {
        Http::fake(['*' => Http::response($this->loginKaryawan(15), 200)]);

        $akun = app(MdmAdminClient::class)->autentikasi('guru.satu@example.test', 'rahasia');

        $this->assertSame('karyawan', $akun['role']);
        $this->assertSame('15', $akun['karyawan_id']);
        $this->assertTrue($akun['karyawan_aktif']);
        $this->assertNull($akun['orang_tua_id']);
    }

    public function test_kata_sandi_salah_dan_akun_nonaktif_mengembalikan_null(): void
    {
        Http::fakeSequence()->push(['message' => 'x'], 401)->push(['message' => 'x'], 403);

        $this->assertNull(app(MdmAdminClient::class)->autentikasi('x@example.test', 'salah'));
        $this->assertNull(app(MdmAdminClient::class)->autentikasi('x@example.test', 'salah'));
    }

    public function test_respons_login_tanpa_user_ditolak(): void
    {
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => ['token' => 't']], 200)]);

        $this->expectException(SumberTidakTersedia::class);
        app(MdmAdminClient::class)->autentikasi('x@example.test', 'rahasia');
    }

    public function test_cari_karyawan_mengambil_semua_halaman_lalu_menyaring_di_portal(): void
    {
        $sri = ['nama' => 'Sri Wahyuni'] + $this->karyawanMdm(12, true, 'PG');
        Http::fakeSequence()
            ->push($this->halamanMdm([$this->karyawanMdm(11)], 1, 2))
            ->push($this->halamanMdm([$sri], 2, 2));

        $hasil = app(MdmAdminClient::class)->cariKaryawan('sri');

        $this->assertCount(1, $hasil['data']);
        $this->assertSame('12', $hasil['data'][0]['id']);
        $this->assertSame('PAUD', $hasil['data'][0]['saran_jenjang']);
        $this->assertFalse($hasil['berikutnya']);
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/api/v1/karyawan')
            && $r->hasHeader('Authorization', 'Bearer token-uji'));
    }

    public function test_daftar_karyawan_disimpan_sementara(): void
    {
        Http::fake(['*' => Http::response($this->halamanMdm([$this->karyawanMdm(11)]), 200)]);

        app(MdmAdminClient::class)->cariKaryawan();
        app(MdmAdminClient::class)->cariKaryawan('guru');

        Http::assertSentCount(1);
    }

    public function test_karyawan_tidak_ada_mengembalikan_null(): void
    {
        Http::fake(['*' => Http::response(['message' => 'x'], 404)]);

        $this->assertNull(app(MdmAdminClient::class)->karyawan('99'));
    }

    public function test_konfigurasi_kosong_bukan_error_500(): void
    {
        config(['services.core.url' => null]);
        Http::fake();

        $this->expectException(SumberTidakTersedia::class);
        app(MdmAdminClient::class)->autentikasi('x@example.test', 'rahasia');
    }
    public function test_mdm_mati_menghasilkan_exception(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->expectException(SumberTidakTersedia::class);
        app(MdmAdminClient::class)->autentikasi('guru.satu@example.test', 'rahasia');
    }
}
