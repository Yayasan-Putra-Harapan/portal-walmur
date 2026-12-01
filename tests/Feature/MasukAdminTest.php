<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\WaliUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MasukAdminTest extends TestCase
{
    use RefreshDatabase;

    private const SANDI = 'kata-sandi-uji-123';

    protected function setUp(): void
    {
        parent::setUp();
        config(['inertia.testing.page_paths' => [resource_path('js/Pages')]]);
    }

    private function admin(string $peran = 'admin_yayasan', ?string $jenjang = null): AdminUser
    {
        return AdminUser::forceCreate([
            'nama' => 'Admin Uji',
            'email' => 'admin@example.test',
            'password' => self::SANDI,
            'peran' => $peran,
            'jenjang' => $jenjang,
            'aktif' => true,
        ])->fresh();
    }

    public function test_area_admin_butuh_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/masuk');
    }

    public function test_form_masuk_admin_tampil(): void
    {
        $this->get('/admin/masuk')->assertInertia(fn (Assert $page) => $page->component('Admin/Masuk'));
    }

    public function test_masuk_berhasil_mencatat_audit_dan_tidak_membuka_sesi_wali(): void
    {
        $admin = $this->admin();

        $this->post('/admin/masuk', ['email' => 'admin@example.test', 'password' => self::SANDI])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('wali');
        $this->assertDatabaseHas('audit_log', [
            'aktor_tipe' => 'admin',
            'aktor_id' => $admin->id,
            'aksi' => 'masuk_admin',
            'hasil' => 'berhasil',
        ]);
    }

    public function test_sandi_salah_dan_email_tak_dikenal_memberi_pesan_sama_dan_sandi_tidak_diflash(): void
    {
        $this->admin();

        $this->post('/admin/masuk', ['email' => 'admin@example.test', 'password' => 'salah-salah-123'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.'])
            ->assertSessionMissing('_old_input.password');

        $this->post('/admin/masuk', ['email' => 'tidakada@example.test', 'password' => 'salah-salah-123'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->assertGuest('admin');
    }

    public function test_lima_kegagalan_mengunci_bahkan_untuk_sandi_benar(): void
    {
        $this->admin();

        foreach (range(1, 5) as $i) {
            $this->post('/admin/masuk', ['email' => 'admin@example.test', 'password' => 'salah-salah-123'])
                ->assertSessionHasErrors('email');
        }

        $this->post('/admin/masuk', ['email' => 'admin@example.test', 'password' => self::SANDI])
            ->assertSessionHasErrors(['email' => 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.']);

        $this->assertGuest('admin');
    }

    public function test_sesi_wali_tidak_membuka_area_admin(): void
    {
        $wali = WaliUser::create(['core_guardian_id' => 'G-001']);

        $this->actingAs($wali, 'wali')->get('/admin')->assertRedirect('/admin/masuk');
    }

    public function test_sesi_admin_tidak_membuka_area_wali(): void
    {
        $this->actingAs($this->admin(), 'admin')->get('/anak')->assertRedirect('/masuk');
    }

    public function test_admin_yang_sudah_masuk_dialihkan_dari_halaman_masuk(): void
    {
        $this->actingAs($this->admin(), 'admin')->get('/admin/masuk')->assertRedirect('/admin');
    }

    public function test_beranda_hanya_mengirim_data_aman(): void
    {
        $this->actingAs($this->admin(), 'admin')->get('/admin')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Beranda')
            ->where('admin.email', 'admin@example.test')
            ->missing('admin.password'));
    }

    public function test_keluar_mengakhiri_sesi_admin_dan_tercatat(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post('/admin/keluar')->assertRedirect('/admin/masuk');

        $this->assertGuest('admin');
        $this->assertDatabaseHas('audit_log', ['aktor_id' => $admin->id, 'aksi' => 'keluar_admin']);
    }
}