<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\WaliUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\MdmPalsu;
use Tests\TestCase;

class MasukAdminTest extends TestCase
{
    use MdmPalsu;
    use RefreshDatabase;

    private const SANDI = 'SandiMdm#2026';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'inertia.testing.page_paths' => [resource_path('js/Pages')],
            'services.core.url' => 'http://core.test',
            'services.core.token' => 'token-uji',
            'portal.role_superadmin' => 'superadmin',
        ]);
    }

    /** Guru/karyawan MDM yang sudah di-plot. */
    private function plot(string $karyawanId = '11', string $peran = 'admin_yayasan', ?string $jenjang = null, bool $aktif = true): AdminUser
    {
        return AdminUser::forceCreate([
            'core_karyawan_id' => $karyawanId,
            'nama' => 'Ahmad Fauzi',
            'email' => 'guru.satu@example.test',
            'peran' => $peran,
            'jenjang' => $jenjang,
            'aktif' => $aktif,
        ])->fresh();
    }

    private function masuk(string $login = 'guru.satu@example.test', string $sandi = self::SANDI)
    {
        return $this->post('/admin/masuk', ['email' => $login, 'password' => $sandi]);
    }

    public function test_area_admin_butuh_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/masuk');
    }

    public function test_form_masuk_admin_tampil(): void
    {
        $this->get('/admin/masuk')->assertInertia(fn (Assert $page) => $page->component('Admin/Masuk'));
    }

    public function test_karyawan_yang_di_plot_bisa_masuk_dan_tercatat(): void
    {
        $admin = $this->plot();
        Http::fake(['*' => Http::response($this->loginKaryawan(11), 200)]);

        $this->masuk()->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('wali');
        $this->assertSame('111', $admin->fresh()->core_user_id);
        $this->assertDatabaseHas('audit_log', ['aktor_id' => $admin->id, 'aksi' => 'masuk_admin', 'hasil' => 'berhasil']);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/api/v1/auth/login') && $r['password'] === self::SANDI);
    }

    public function test_karyawan_yang_belum_di_plot_ditolak(): void
    {
        Http::fake(['*' => Http::response($this->loginKaryawan(15), 200)]);

        $this->masuk()->assertSessionHasErrors([
            'email' => 'Akun Anda belum ditetapkan sebagai admin portal. Hubungi superadmin.',
        ]);

        $this->assertGuest('admin');
        $this->assertDatabaseHas('audit_log', ['aksi' => 'masuk_admin', 'hasil' => 'ditolak']);
    }

    public function test_plot_yang_sudah_dicabut_ditolak(): void
    {
        $this->plot(aktif: false);
        Http::fake(['*' => Http::response($this->loginKaryawan(11), 200)]);

        $this->masuk()->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_karyawan_nonaktif_di_mdm_ditolak_walau_di_plot(): void
    {
        $this->plot();
        Http::fake(['*' => Http::response($this->loginKaryawan(11, aktif: false), 200)]);

        $this->masuk()->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_superadmin_masuk_ke_halaman_plotting(): void
    {
        Http::fake(['*' => Http::response($this->loginSuperadmin(), 200)]);

        $this->masuk('superadmin@example.test')->assertRedirect('/admin/plotting');

        $this->assertDatabaseHas('admin_users', ['core_user_id' => '1', 'peran' => 'superadmin']);
    }

    public function test_akun_wali_tidak_bisa_masuk_admin(): void
    {
        Http::fake(['*' => Http::response($this->loginWali(), 200)]);

        $this->masuk('wali.satu@example.test')->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_sandi_salah_memberi_pesan_umum_dan_sandi_tidak_diflash(): void
    {
        Http::fake(['*' => Http::response(['message' => 'x'], 401)]);

        $this->masuk()
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.'])
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest('admin');
    }

    public function test_lima_kegagalan_mengunci_tanpa_bertanya_ke_mdm(): void
    {
        Http::fake(['*' => Http::response(['message' => 'x'], 401)]);

        foreach (range(1, 5) as $i) {
            $this->masuk()->assertSessionHasErrors('email');
        }

        $this->masuk()->assertSessionHasErrors(['email' => 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.']);
        Http::assertSentCount(5);
    }

    public function test_mdm_mati_tidak_dihitung_gagal(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->masuk()->assertSessionHasErrors([
            'email' => 'Layanan akun sedang tidak dapat dihubungi. Silakan coba lagi nanti.',
        ]);
        $this->assertGuest('admin');
    }

    public function test_sesi_wali_tidak_membuka_area_admin(): void
    {
        $wali = WaliUser::create(['core_guardian_id' => 'G-001']);

        $this->actingAs($wali, 'wali')->get('/admin')->assertRedirect('/admin/masuk');
    }

    public function test_sesi_admin_tidak_membuka_area_wali(): void
    {
        $this->actingAs($this->plot(), 'admin')->get('/anak')->assertRedirect('/masuk');
    }

    public function test_admin_yang_sudah_masuk_dialihkan_dari_halaman_masuk(): void
    {
        $this->actingAs($this->plot(), 'admin')->get('/admin/masuk')->assertRedirect('/admin');
    }

    public function test_admin_yang_dicabut_di_tengah_sesi_langsung_dikeluarkan(): void
    {
        $admin = $this->plot();
        $this->actingAs($admin, 'admin');
        $admin->forceFill(['aktif' => false])->save();

        $this->get('/admin')->assertRedirect('/admin/masuk');
        $this->assertGuest('admin');
    }

    public function test_beranda_hanya_mengirim_data_aman(): void
    {
        $this->actingAs($this->plot(), 'admin')->get('/admin')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Beranda')
            ->where('admin.email', 'guru.satu@example.test')
            ->missing('admin.password'));
    }

    public function test_keluar_mengakhiri_sesi_admin_dan_tercatat(): void
    {
        $admin = $this->plot();

        $this->actingAs($admin, 'admin')->post('/admin/keluar')->assertRedirect('/admin/masuk');

        $this->assertGuest('admin');
        $this->assertDatabaseHas('audit_log', ['aktor_id' => $admin->id, 'aksi' => 'keluar_admin']);
    }
}
