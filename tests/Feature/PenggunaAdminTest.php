<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\WaliUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PenggunaAdminTest extends TestCase
{
    use RefreshDatabase;

    private const SANDI = 'SandiLama12345';

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.testing.page_paths' => [resource_path('js/Pages')]]);
    }

    // ---------- bantuan ----------

    private function admin(string $peran = 'admin_jenjang', ?string $jenjang = 'SD'): AdminUser
    {
        return AdminUser::forceCreate([
            'nama' => 'Admin '.($jenjang ?? 'Yayasan'),
            'email' => Str::lower(Str::random(10)).'@example.test',
            'password' => Hash::make(self::SANDI),
            'peran' => $peran,
            'jenjang' => $jenjang,
            'aktif' => true,
        ])->fresh();
    }

    private function yayasan(): AdminUser
    {
        return $this->admin('admin_yayasan', null);
    }

    private function dataBaru(array $ganti = []): array
    {
        return array_merge([
            'nama' => 'Admin PAUD',
            'email' => 'Admin.Paud@Example.test',
            'jenjang' => 'PAUD',
            'password' => 'SandiBaruAman2026',
            'password_confirmation' => 'SandiBaruAman2026',
        ], $ganti);
    }

    // ---------- hak akses (API5 BFLA) ----------

    public function test_tamu_dan_wali_dialihkan_ke_masuk_admin(): void
    {
        $this->get('/admin/pengguna-admin')->assertRedirect('/admin/masuk');

        $wali = WaliUser::forceCreate(['core_guardian_id' => 'G-001']);
        $this->actingAs($wali, 'wali')->get('/admin/pengguna-admin')->assertRedirect('/admin/masuk');
    }

    public function test_admin_jenjang_ditolak_mengelola_admin_dan_tercatat(): void
    {
        $adminSd = $this->admin('admin_jenjang', 'SD');
        $lain = $this->admin('admin_jenjang', 'SMP');

        $this->actingAs($adminSd, 'admin')->get('/admin/pengguna-admin')->assertForbidden();
        $this->actingAs($adminSd, 'admin')->post('/admin/pengguna-admin', $this->dataBaru())->assertForbidden();
        $this->actingAs($adminSd, 'admin')
            ->put("/admin/pengguna-admin/{$lain->id}/sandi", [
                'password' => 'SandiRebutan2026',
                'password_confirmation' => 'SandiRebutan2026',
            ])
            ->assertForbidden();

        $this->assertSame(2, AdminUser::count());
        $this->assertTrue(Hash::check(self::SANDI, $lain->fresh()->password));
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'atur_sandi_admin',
            'hasil' => 'ditolak',
            'aktor_id' => (string) $adminSd->getKey(),
        ]);
    }

    public function test_admin_yayasan_tidak_bisa_mengubah_akun_yayasan_termasuk_dirinya(): void
    {
        $yayasan = $this->yayasan();
        $yayasanLain = $this->yayasan();

        $this->actingAs($yayasan, 'admin')->get("/admin/pengguna-admin/{$yayasan->id}/ubah")->assertForbidden();
        $this->actingAs($yayasan, 'admin')
            ->put("/admin/pengguna-admin/{$yayasanLain->id}", [
                'nama' => 'Diambil alih',
                'email' => $yayasanLain->email,
                'jenjang' => 'SD',
                'aktif' => false,
            ])
            ->assertForbidden();

        $this->assertTrue((bool) $yayasanLain->fresh()->aktif);
        $this->assertSame('admin_yayasan', $yayasanLain->fresh()->peran);
    }

    // ---------- daftar ----------

    public function test_daftar_tidak_memuat_hash_kata_sandi(): void
    {
        $yayasan = $this->yayasan();
        $sd = $this->admin('admin_jenjang', 'SD');

        $respons = $this->actingAs($yayasan, 'admin')
            ->get('/admin/pengguna-admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Pengguna/Index')
                ->has('pengguna', 2));

        $json = json_encode($respons->viewData('page')['props']);
        $this->assertStringNotContainsString($sd->password, $json);
        $this->assertStringNotContainsString('password', $json);
    }

    // ---------- membuat ----------

    public function test_admin_yayasan_membuat_admin_jenjang_yang_bisa_masuk(): void
    {
        $this->actingAs($this->yayasan(), 'admin')
            ->post('/admin/pengguna-admin', $this->dataBaru())
            ->assertRedirect('/admin/pengguna-admin')
            ->assertSessionHas('status');

        $baru = AdminUser::where('email', 'admin.paud@example.test')->first();
        $this->assertNotNull($baru);
        $this->assertSame('admin_jenjang', $baru->peran);
        $this->assertSame('PAUD', $baru->jenjang);
        $this->assertTrue((bool) $baru->aktif);
        $this->assertNotSame('SandiBaruAman2026', $baru->password);
        $this->assertTrue(Hash::check('SandiBaruAman2026', $baru->password));
        $this->assertDatabaseHas('audit_log', ['aksi' => 'buat_admin', 'hasil' => 'berhasil', 'objek' => 'admin:'.$baru->id]);
    }

    public function test_peran_dari_formulir_diabaikan(): void
    {
        $this->actingAs($this->yayasan(), 'admin')
            ->post('/admin/pengguna-admin', $this->dataBaru(['peran' => 'admin_yayasan']))
            ->assertRedirect('/admin/pengguna-admin');

        $this->assertSame('admin_jenjang', AdminUser::where('email', 'admin.paud@example.test')->value('peran'));
    }

    public function test_masukan_tidak_valid_ditolak_dan_sandi_tidak_diflash(): void
    {
        $yayasan = $this->yayasan();

        $this->actingAs($yayasan, 'admin')
            ->post('/admin/pengguna-admin', [
                'nama' => '',
                'email' => $yayasan->email,
                'jenjang' => 'TK',
                'password' => 'pendek',
                'password_confirmation' => 'beda',
            ])
            ->assertSessionHasErrors(['nama', 'email', 'jenjang', 'password'])
            ->assertSessionMissing('_old_input.password');

        $this->actingAs($yayasan, 'admin')
            ->post('/admin/pengguna-admin', $this->dataBaru([
                'password' => 'hanyahurufsaja',
                'password_confirmation' => 'hanyahurufsaja',
            ]))
            ->assertSessionHasErrors('password');

        $this->assertSame(1, AdminUser::count());
    }

    // ---------- mengubah ----------

    public function test_menonaktifkan_admin_jenjang_langsung_mengeluarkannya(): void
    {
        $yayasan = $this->yayasan();
        $sd = $this->admin('admin_jenjang', 'SD');

        $this->actingAs($yayasan, 'admin')
            ->put("/admin/pengguna-admin/{$sd->id}", [
                'nama' => $sd->nama,
                'email' => $sd->email,
                'jenjang' => 'SMP',
                'aktif' => false,
            ])
            ->assertRedirect('/admin/pengguna-admin');

        $sd->refresh();
        $this->assertSame('SMP', $sd->jenjang);
        $this->assertFalse((bool) $sd->aktif);

        $this->actingAs($sd, 'admin')->get('/admin')->assertRedirect('/admin/masuk');
        $this->assertGuest('admin');
    }

    public function test_atur_ulang_sandi_mengganti_sandi_lama(): void
    {
        $sd = $this->admin('admin_jenjang', 'SD');

        $this->actingAs($this->yayasan(), 'admin')
            ->put("/admin/pengguna-admin/{$sd->id}/sandi", [
                'password' => 'SandiPengganti2026',
                'password_confirmation' => 'SandiPengganti2026',
            ])
            ->assertRedirect('/admin/pengguna-admin');

        $sd->refresh();
        $this->assertTrue(Hash::check('SandiPengganti2026', $sd->password));
        $this->assertFalse(Hash::check(self::SANDI, $sd->password));
        $this->assertDatabaseHas('audit_log', ['aksi' => 'atur_sandi_admin', 'hasil' => 'berhasil']);
    }
}