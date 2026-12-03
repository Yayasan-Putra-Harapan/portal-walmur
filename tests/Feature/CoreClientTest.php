<?php

namespace Tests\Feature;

use App\Services\Sumber\CoreClient;
use App\Services\Sumber\SumberTidakTersedia;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\MdmPalsu;
use Tests\TestCase;

class CoreClientTest extends TestCase
{
    use MdmPalsu;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.core.url' => 'http://core.test', 'services.core.token' => 'token-uji']);
    }

    public function test_login_ke_auth_login_tanpa_secret_key_lalu_token_dicabut(): void
    {
        Http::fake(['*' => Http::response($this->loginWali(), 200)]);

        $hasil = app(CoreClient::class)->autentikasiWali('wali.satu@example.test', 'rahasia');

        $this->assertSame(['guardian_id' => 'G-001', 'nama' => 'Budi Santoso'], $hasil);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/api/v1/auth/login')
            && $r['login'] === 'wali.satu@example.test'
            && $r['password'] === 'rahasia'
            && ! $r->hasHeader('Authorization'));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/api/v1/auth/logout')
            && $r->hasHeader('Authorization', 'Bearer tok-uji'));
    }

    public function test_akun_karyawan_bukan_wali(): void
    {
        Http::fake(['*' => Http::response($this->loginKaryawan(), 200)]);

        $this->assertNull(app(CoreClient::class)->autentikasiWali('guru.satu@example.test', 'rahasia'));
    }

    public function test_autentikasi_umum_membaca_peran_dan_karyawan(): void
    {
        Http::fake(['*' => Http::response($this->loginKaryawan(15), 200)]);

        $akun = app(CoreClient::class)->autentikasi('guru.satu@example.test', 'rahasia');

        $this->assertSame('karyawan', $akun['role']);
        $this->assertSame('15', $akun['karyawan_id']);
        $this->assertTrue($akun['karyawan_aktif']);
        $this->assertNull($akun['orang_tua_id']);
    }

    public function test_kata_sandi_salah_dan_akun_nonaktif_mengembalikan_null(): void
    {
        Http::fakeSequence()->push(['message' => 'x'], 401)->push(['message' => 'x'], 403);

        $this->assertNull(app(CoreClient::class)->autentikasi('x@example.test', 'salah'));
        $this->assertNull(app(CoreClient::class)->autentikasi('x@example.test', 'salah'));
    }

    public function test_respons_login_tanpa_user_ditolak(): void
    {
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => ['token' => 't']], 200)]);

        $this->expectException(SumberTidakTersedia::class);
        app(CoreClient::class)->autentikasi('x@example.test', 'rahasia');
    }

    public function test_cari_karyawan_memakai_secret_key_dan_menormalkan_data(): void
    {
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => [$this->karyawanMdm(12, true, 'PG')], 'links' => ['next' => null]], 200)]);

        $hasil = app(CoreClient::class)->cariKaryawan('sri');

        $this->assertCount(1, $hasil['data']);
        $this->assertSame('12', $hasil['data'][0]['id']);
        $this->assertSame('PAUD', $hasil['data'][0]['saran_jenjang']);
        $this->assertFalse($hasil['berikutnya']);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/api/v1/karyawan')
            && str_contains($r->url(), 'search=sri')
            && $r->hasHeader('Authorization', 'Bearer token-uji'));
    }

    public function test_cari_karyawan_mendukung_bentuk_paginasi_bersarang(): void
    {
        Http::fake(['*' => Http::response(['data' => ['data' => [$this->karyawanMdm()], 'next_page_url' => 'http://x?page=2']], 200)]);

        $hasil = app(CoreClient::class)->cariKaryawan();

        $this->assertCount(1, $hasil['data']);
        $this->assertTrue($hasil['berikutnya']);
    }

    public function test_karyawan_tidak_ada_mengembalikan_null(): void
    {
        Http::fake(['*' => Http::response(['message' => 'x'], 404)]);

        $this->assertNull(app(CoreClient::class)->karyawan('99'));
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

    public function test_konfigurasi_kosong_bukan_error_500(): void
    {
        config(['services.core.url' => null]);
        Http::fake();

        $this->expectException(SumberTidakTersedia::class);
        app(CoreClient::class)->autentikasi('x@example.test', 'rahasia');
    }
}
