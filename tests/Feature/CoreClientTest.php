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

    private function loginSukses(array $userOverride = []): array
    {
        return [
            'status' => 'success',
            'message' => 'Autentikasi berhasil.',
            'data' => [
                'token' => 'token-sementara',
                'token_type' => 'Bearer',
                'user' => array_merge([
                    'id' => 1,
                    'name' => 'Budi',
                    'email' => 'wali.satu@example.test',
                    'role' => 'orang_tua',
                    'is_aktif' => true,
                    'orang_tua_id' => 45,
                ], $userOverride),
            ],
        ];
    }

    private function siswaMdm(array $override = []): array
    {
        return array_merge([
            'id' => 101,
            'nik' => '0000000000000101',
            'nama_lengkap' => 'Ani',
            'orang_tua_id' => 45,
            'status' => 'aktif',
            'unit' => [
                'id' => 2,
                'nama_unit' => 'SD Putra Harapan',
                'jenjang' => 'SD',
            ],
        ], $override);
    }

    public function test_autentikasi_wali_berhasil_memetakan_orang_tua_id_dan_mencabut_token_sementara(): void
    {
        Http::fake([
            '*/api/v1/auth/login' => Http::response($this->loginSukses(), 200),
            '*/api/v1/auth/logout' => Http::response(['status' => 'success'], 200),
        ]);

        $hasil = app(CoreClient::class)->autentikasiWali('wali.satu@example.test', 'rahasia');

        $this->assertSame(['guardian_id' => '45', 'nama' => 'Budi'], $hasil);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/api/v1/auth/login')
            && $r['login'] === 'wali.satu@example.test'
            && $r['password'] === 'rahasia');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/api/v1/auth/logout')
            && $r->hasHeader('Authorization', 'Bearer token-sementara'));
    }

    public function test_akun_bukan_orang_tua_mengembalikan_null(): void
    {
        Http::fake(['*' => Http::response($this->loginSukses(['orang_tua_id' => null, 'role' => 'karyawan']), 200)]);

        $this->assertNull(app(CoreClient::class)->autentikasiWali('guru@example.test', 'rahasia'));
    }

    public function test_kata_sandi_salah_mengembalikan_null(): void
    {
        Http::fake(['*' => Http::response(['status' => 'error'], 401)]);

        $this->assertNull(app(CoreClient::class)->autentikasiWali('x@example.test', 'salah'));
    }

    public function test_verifikasi_anak_cocokkan_nik_dan_orang_tua_id_tanpa_nik_di_path(): void
    {
        Http::fake([
            '*' => Http::response([
                'data' => [
                    $this->siswaMdm(['id' => 999, 'orang_tua_id' => 99, 'nik' => '0000000000000101']),
                    $this->siswaMdm(['id' => 101, 'orang_tua_id' => 45, 'nik' => '0000000000000101']),
                ],
                'meta' => ['current_page' => 1, 'last_page' => 1],
            ], 200),
        ]);

        $hasil = app(CoreClient::class)->verifikasiAnak('45', '0000000000000101');

        $this->assertSame('101', $hasil['student_id']);
        $this->assertSame('SD', $hasil['jenjang']);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer token-uji')
            && str_contains($r->url(), '/api/v1/siswa'));
    }

    public function test_nik_milik_wali_lain_mengembalikan_null(): void
    {
        Http::fake([
            '*' => Http::response([
                'data' => [$this->siswaMdm(['id' => 301, 'orang_tua_id' => 99, 'nik' => '0000000000000301'])],
                'meta' => ['current_page' => 1, 'last_page' => 1],
            ], 200),
        ]);

        $this->assertNull(app(CoreClient::class)->verifikasiAnak('45', '0000000000000301'));
    }

    public function test_daftar_anak_memetakan_jenjang_paud_dan_boarding_serta_paginasi(): void
    {
        Http::fake(function (Request $r) {
            if ((int) $r['page'] === 1) {
                return Http::response([
                    'data' => [
                        $this->siswaMdm(['id' => 201, 'nama_lengkap' => 'Putri', 'unit' => ['jenjang' => 'TK', 'nama_unit' => 'TK Putra Harapan']]),
                    ],
                    'meta' => ['current_page' => 1, 'last_page' => 2],
                ], 200);
            }

            return Http::response([
                'data' => [
                    $this->siswaMdm(['id' => 202, 'nama_lengkap' => 'Doni', 'unit' => ['jenjang' => 'BOARDING', 'nama_unit' => 'Boarding SMP']]),
                ],
                'meta' => ['current_page' => 2, 'last_page' => 2],
            ], 200);
        });

        $hasil = app(CoreClient::class)->daftarAnak('45');

        $this->assertCount(2, $hasil);
        $this->assertSame('PAUD', $hasil[0]['jenjang']);
        $this->assertFalse($hasil[0]['status_asrama']);
        $this->assertSame('SMP', $hasil[1]['jenjang']);
        $this->assertTrue($hasil[1]['status_asrama']);
    }

    public function test_respons_dengan_jenjang_aneh_ditolak(): void
    {
        Http::fake([
            '*' => Http::response([
                'data' => [$this->siswaMdm(['unit' => ['jenjang' => 'UNIVERSITAS', 'nama_unit' => 'Univ']])],
                'meta' => ['current_page' => 1, 'last_page' => 1],
            ], 200),
        ]);

        $this->expectException(SumberTidakTersedia::class);
        app(CoreClient::class)->verifikasiAnak('45', '0000000000000101');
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