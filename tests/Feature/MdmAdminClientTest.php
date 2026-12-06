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

    public function test_daftar_guru_dan_karyawan_digabung_tanpa_dobel(): void
    {
        $guru = ['nama' => 'Ahmad Guru', 'roles' => 'guru,kepala_sekolah'] + $this->karyawanMdm(11);
        $sri = ['nama' => 'Sri Wahyuni'] + $this->karyawanMdm(12, true, 'PG');
        $budi = ['nama' => 'Budi Staf'] + $this->karyawanMdm(13);

        Http::fake([
            'core.test/api/v1/guru*' => Http::response($this->halamanMdm([$guru])),
            'core.test/api/v1/karyawan*' => Http::sequence()
                ->push($this->halamanMdm([$guru, $sri], 1, 2))   // guru ikut muncul di sini: tidak boleh dobel
                ->push($this->halamanMdm([$budi], 2, 2)),
        ]);

        $klien = app(MdmAdminClient::class);
        $semua = $klien->cariKaryawan();

        $this->assertSame(['Ahmad Guru', 'Budi Staf', 'Sri Wahyuni'], array_column($semua['data'], 'nama'));
        $this->assertSame('guru', $semua['data'][0]['jenis']);
        $this->assertSame('Guru, Kepala Sekolah', $semua['data'][0]['jabatan']);

        $this->assertSame(['Ahmad Guru'], array_column($klien->cariKaryawan('', 1, 'guru')['data'], 'nama'));
        $this->assertSame(['Budi Staf', 'Sri Wahyuni'], array_column($klien->cariKaryawan('', 1, 'karyawan')['data'], 'nama'));

        $cari = $klien->cariKaryawan('sri');
        $this->assertCount(1, $cari['data']);
        $this->assertSame('PAUD', $cari['data'][0]['saran_jenjang']);

        Http::assertSentCount(3); // guru 1 halaman + karyawan 2 halaman; sisanya dari simpanan
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer token-uji'));
    }

    public function test_mdm_tanpa_endpoint_guru_tetap_memakai_daftar_karyawan(): void
    {
        Http::fake([
            'core.test/api/v1/guru*' => Http::response(['message' => 'Not Found'], 404),
            'core.test/api/v1/karyawan*' => Http::response($this->halamanMdm([$this->karyawanMdm(12)])),
        ]);

        $hasil = app(MdmAdminClient::class)->cariKaryawan();

        $this->assertCount(1, $hasil['data']);
        $this->assertSame('karyawan', $hasil['data'][0]['jenis']);
    }

    public function test_detail_dicari_di_karyawan_lalu_guru(): void
    {
        Http::fake([
            'core.test/api/v1/karyawan/*' => Http::response(['message' => 'x'], 404),
            'core.test/api/v1/guru/*' => Http::response(['data' => $this->karyawanMdm(11)]),
        ]);

        $this->assertSame('11', app(MdmAdminClient::class)->karyawan('11')['id']);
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
