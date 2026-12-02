<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MasukWaliTest extends TestCase
{
    use RefreshDatabase;

    private const SANDI = 'SandiRahasia#2026';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.core.url' => 'http://core.test', 'services.core.token' => 'token-uji']);
    }

    private function masuk(string $email = 'wali.satu@example.test', string $sandi = self::SANDI)
    {
        return $this->post('/masuk', ['email' => $email, 'password' => $sandi]);
    }

    private function loginMdmSukses(array $userOverride = []): array
    {
        return [
            'status' => 'success',
            'data' => [
                'token' => 'token-sementara',
                'token_type' => 'Bearer',
                'user' => array_merge([
                    'id' => 1,
                    'name' => 'Budi',
                    'is_aktif' => true,
                    'orang_tua_id' => 'G-001',
                ], $userOverride),
            ],
        ];
    }

    public function test_halaman_masuk_tampil(): void
    {
        $this->get('/masuk')->assertOk();
    }

    public function test_kata_sandi_benar_membuat_sesi_wali(): void
    {
        Http::fake(['*' => Http::response($this->loginMdmSukses(), 200)]);

        $this->masuk()->assertRedirect('/beranda');

        $this->assertAuthenticated('wali');
        $this->assertDatabaseHas('wali_users', ['core_guardian_id' => 'G-001']);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'masuk', 'hasil' => 'berhasil']);
    }

    public function test_email_dan_sandi_diteruskan_ke_core_lewat_body(): void
    {
        Http::fake(['*' => Http::response($this->loginMdmSukses(), 200)]);

        $this->masuk('Wali.Satu@Example.test ');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && str_ends_with($r->url(), '/api/v1/auth/login')
            && $r['login'] === 'wali.satu@example.test'
            && $r['password'] === self::SANDI
            && ! str_contains($r->url(), self::SANDI));
    }

    public function test_kata_sandi_salah_ditolak_dengan_pesan_umum(): void
    {
        Http::fake(['*' => Http::response(['kode' => 'kredensial_salah'], 401)]);

        $this->masuk()->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->assertGuest('wali');
        $this->assertDatabaseCount('wali_users', 0);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'masuk', 'hasil' => 'gagal']);
    }

    public function test_akun_nonaktif_di_core_dijawab_sama_dengan_sandi_salah(): void
    {
        Http::fake(['*' => Http::response(['kode' => 'akun_nonaktif'], 403)]);

        $this->masuk()->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
        $this->assertGuest('wali');
    }

    public function test_core_mati_tidak_dihitung_sebagai_percobaan_gagal(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        foreach (range(1, 6) as $i) {
            $this->masuk()->assertSessionHasErrors([
                'email' => 'Layanan sedang tidak dapat dihubungi. Silakan coba lagi nanti.',
            ]);
        }

        $this->assertGuest('wali');
        $this->assertSame(0, AuditLog::where('hasil', 'gagal')->count());
    }

    public function test_lima_kali_salah_mengunci_sementara_tanpa_bertanya_ke_core(): void
    {
        Http::fake(['*' => Http::response(['kode' => 'kredensial_salah'], 401)]);

        foreach (range(1, 5) as $i) {
            $this->masuk()->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
        }

        $this->masuk()->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('email'));

        Http::assertSentCount(5);
    }

    public function test_respons_core_tanpa_guardian_id_ditolak(): void
    {
        Http::fake(['*' => Http::response(['data' => ['user' => ['name' => 'Budi']]], 200)]);

        $this->masuk()->assertSessionHasErrors('email');
        $this->assertGuest('wali');
    }

    public function test_kata_sandi_tidak_tersimpan_di_database(): void
    {
        Http::fake(['*' => Http::response(['kode' => 'kredensial_salah'], 401)]);

        $this->masuk();

        $this->assertStringNotContainsString(self::SANDI, AuditLog::all()->toJson());
    }

    public function test_isian_kosong_ditolak_tanpa_memanggil_core(): void
    {
        Http::fake();

        $this->post('/masuk', ['email' => '', 'password' => ''])->assertSessionHasErrors(['email', 'password']);

        Http::assertNothingSent();
    }

    public function test_keluar_mengakhiri_sesi(): void
    {
        Http::fake(['*' => Http::response($this->loginMdmSukses(), 200)]);

        $this->masuk();
        $this->post('/keluar')->assertRedirect('/masuk');

        $this->assertGuest('wali');
    }

    public function test_login_di_belakang_proxy_https_mengarahkan_ke_https(): void
    {
        Http::fake(['*' => Http::response($this->loginMdmSukses(), 200)]);

        $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'walimurid.putraharapan.my.id',
        ])->post('/masuk', [
            'email' => 'wali.satu@example.test',
            'password' => self::SANDI,
        ])->assertRedirect('https://walimurid.putraharapan.my.id/beranda');
    }
}
