<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\MdmPalsu;
use Tests\TestCase;

class PlottingAdminTest extends TestCase
{
    use MdmPalsu;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'inertia.testing.page_paths' => [resource_path('js/Pages')],
            'services.core.url' => 'http://core.test',
            'services.core.token' => 'token-uji',
        ]);
    }

    private function superadmin(): AdminUser
    {
        return AdminUser::forceCreate([
            'core_user_id' => '1', 'nama' => 'Superadmin', 'email' => 'superadmin@example.test',
            'peran' => 'superadmin', 'jenjang' => null, 'aktif' => true,
        ])->fresh();
    }

    private function plot(string $karyawanId, string $peran = 'admin_jenjang', ?string $jenjang = 'SD', bool $aktif = true): AdminUser
    {
        return AdminUser::forceCreate([
            'core_karyawan_id' => $karyawanId, 'nama' => 'Guru '.$karyawanId, 'email' => "guru{$karyawanId}@example.test",
            'peran' => $peran, 'jenjang' => $jenjang, 'aktif' => $aktif,
        ])->fresh();
    }

    private function mdmKaryawan(int $id = 12, bool $aktif = true): void
    {
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => $this->karyawanMdm($id, $aktif)], 200)]);
    }

    public function test_superadmin_melihat_daftar_plotting(): void
    {
        $this->plot('11', 'admin_yayasan', null);

        $this->actingAs($this->superadmin(), 'admin')->get('/admin/plotting')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Plotting/Index')
                ->has('admin', 1)
                ->where('terisi.YAYASAN', 1));
    }

    public function test_superadmin_tidak_bisa_membuka_informasi_dan_beranda_admin(): void
    {
        $super = $this->superadmin();

        $this->actingAs($super, 'admin')->get('/admin')->assertRedirect('/admin/plotting');
        $this->actingAs($super, 'admin')->get('/admin/informasi')->assertRedirect('/admin/plotting');
        $this->actingAs($super, 'admin')->post('/admin/informasi', [])->assertForbidden();
    }

    public function test_admin_yayasan_tidak_bisa_membuka_plotting(): void
    {
        $admin = $this->plot('11', 'admin_yayasan', null);

        $this->actingAs($admin, 'admin')->get('/admin/plotting')->assertForbidden();
        $this->assertDatabaseHas('audit_log', ['aktor_id' => $admin->id, 'aksi' => 'lihat_plotting', 'hasil' => 'ditolak']);
    }

    public function test_halaman_tambah_menampilkan_karyawan_dari_mdm(): void
    {
        $this->plot('11');
        Http::fake(['*' => Http::response(['data' => [$this->karyawanMdm(11), $this->karyawanMdm(12, true, 'PG')]], 200)]);

        $this->actingAs($this->superadmin(), 'admin')->get('/admin/plotting/tambah?q=guru')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Plotting/Tambah')
                ->has('karyawan', 2)
                ->where('karyawan.0.sudah_admin', true)
                ->where('karyawan.1.saran_jenjang', 'PAUD'));
    }

    public function test_halaman_tambah_bisa_disaring_guru_atau_karyawan(): void
    {
        Http::fake([
            'core.test/api/v1/guru*' => Http::response(['data' => [$this->karyawanMdm(11)]]),
            'core.test/api/v1/karyawan*' => Http::response(['data' => [$this->karyawanMdm(12)]]),
        ]);

        $super = $this->superadmin();

        $this->actingAs($super, 'admin')->get('/admin/plotting/tambah?jenis=guru')
            ->assertInertia(fn (Assert $page) => $page->has('karyawan', 1)->where('karyawan.0.id', '11')->where('jenis', 'guru'));

        $this->actingAs($super, 'admin')->get('/admin/plotting/tambah?jenis=karyawan')
            ->assertInertia(fn (Assert $page) => $page->has('karyawan', 1)->where('karyawan.0.jenis', 'karyawan'));
    }

    public function test_mdm_mati_di_halaman_tambah_tidak_error_500(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->actingAs($this->superadmin(), 'admin')->get('/admin/plotting/tambah')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->whereNot('galatMdm', null));
    }

    public function test_menetapkan_admin_jenjang_memakai_data_dari_mdm(): void
    {
        $super = $this->superadmin();
        $this->mdmKaryawan(12);

        $this->actingAs($super, 'admin')->post('/admin/plotting', [
            'karyawan_id' => '12', 'peran' => 'admin_jenjang', 'jenjang' => 'SD',
            'nama' => 'Nama Palsu Dari Formulir',
        ])->assertRedirect('/admin/plotting');

        $this->assertDatabaseHas('admin_users', [
            'core_karyawan_id' => '12', 'nama' => 'Guru 12', 'email' => 'guru12@example.test',
            'peran' => 'admin_jenjang', 'jenjang' => 'SD', 'aktif' => true, 'ditetapkan_oleh' => $super->id,
        ]);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'tambah_plotting', 'hasil' => 'berhasil']);
    }

    public function test_admin_yayasan_tidak_menyimpan_jenjang(): void
    {
        $this->mdmKaryawan(12);

        $this->actingAs($this->superadmin(), 'admin')
            ->post('/admin/plotting', ['karyawan_id' => '12', 'peran' => 'admin_yayasan', 'jenjang' => 'SD']);

        $this->assertDatabaseHas('admin_users', ['core_karyawan_id' => '12', 'peran' => 'admin_yayasan', 'jenjang' => null]);
    }

    public function test_karyawan_nonaktif_di_mdm_ditolak(): void
    {
        $this->mdmKaryawan(12, aktif: false);

        $this->actingAs($this->superadmin(), 'admin')
            ->post('/admin/plotting', ['karyawan_id' => '12', 'peran' => 'admin_jenjang', 'jenjang' => 'SD'])
            ->assertSessionHasErrors('karyawan_id');

        $this->assertDatabaseCount('admin_users', 1); // hanya superadmin
    }

    public function test_karyawan_yang_tidak_ada_di_mdm_ditolak(): void
    {
        Http::fake(['*' => Http::response(['message' => 'x'], 404)]);

        $this->actingAs($this->superadmin(), 'admin')
            ->post('/admin/plotting', ['karyawan_id' => '99', 'peran' => 'admin_jenjang', 'jenjang' => 'SD'])
            ->assertSessionHasErrors('karyawan_id');

        $this->assertDatabaseCount('admin_users', 1);
    }

    public function test_karyawan_yang_sudah_admin_tidak_bisa_ditetapkan_dua_kali(): void
    {
        $this->plot('12');
        $this->mdmKaryawan(12);

        $this->actingAs($this->superadmin(), 'admin')
            ->post('/admin/plotting', ['karyawan_id' => '12', 'peran' => 'admin_jenjang', 'jenjang' => 'SMP'])
            ->assertSessionHasErrors('karyawan_id');
    }

    public function test_maksimal_tiga_admin_per_jenjang(): void
    {
        foreach (['21', '22', '23'] as $id) {
            $this->plot($id, 'admin_jenjang', 'SD');
        }
        $this->plot('24', 'admin_jenjang', 'SD', aktif: false); // yang dicabut tidak dihitung
        $this->mdmKaryawan(12);

        $this->actingAs($this->superadmin(), 'admin')
            ->post('/admin/plotting', ['karyawan_id' => '12', 'peran' => 'admin_jenjang', 'jenjang' => 'SD'])
            ->assertSessionHasErrors('peran');

        $this->actingAs($this->superadmin(), 'admin')
            ->post('/admin/plotting', ['karyawan_id' => '12', 'peran' => 'admin_jenjang', 'jenjang' => 'SMP'])
            ->assertSessionHasNoErrors();
    }

    public function test_maksimal_tiga_admin_yayasan(): void
    {
        foreach (['21', '22', '23'] as $id) {
            $this->plot($id, 'admin_yayasan', null);
        }
        $this->mdmKaryawan(12);

        $this->actingAs($this->superadmin(), 'admin')
            ->post('/admin/plotting', ['karyawan_id' => '12', 'peran' => 'admin_yayasan'])
            ->assertSessionHasErrors('peran');
    }

    public function test_mengubah_peran_dan_jenjang(): void
    {
        $admin = $this->plot('12', 'admin_jenjang', 'SD');

        $this->actingAs($this->superadmin(), 'admin')
            ->put("/admin/plotting/{$admin->id}", ['peran' => 'admin_jenjang', 'jenjang' => 'SMA'])
            ->assertRedirect('/admin/plotting');

        $this->assertSame('SMA', $admin->fresh()->jenjang);
    }

    public function test_mencabut_lalu_mengaktifkan_kembali(): void
    {
        $super = $this->superadmin();
        $admin = $this->plot('12');

        $this->actingAs($super, 'admin')->put("/admin/plotting/{$admin->id}/status", ['aktif' => false]);
        $this->assertFalse($admin->fresh()->aktif);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'cabut_plotting', 'objek' => 'admin:'.$admin->id]);

        $this->actingAs($super, 'admin')->put("/admin/plotting/{$admin->id}/status", ['aktif' => true]);
        $this->assertTrue($admin->fresh()->aktif);
    }

    public function test_akun_superadmin_tidak_bisa_diubah_lewat_plotting(): void
    {
        $super = $this->superadmin();

        $this->actingAs($super, 'admin')
            ->put("/admin/plotting/{$super->id}", ['peran' => 'admin_yayasan'])
            ->assertForbidden();
    }

    public function test_admin_jenjang_tidak_bisa_mengubah_plotting(): void
    {
        $admin = $this->plot('11');
        $lain = $this->plot('12', 'admin_jenjang', 'SMP');

        $this->actingAs($admin, 'admin')
            ->put("/admin/plotting/{$lain->id}/status", ['aktif' => false])
            ->assertForbidden();

        $this->assertTrue($lain->fresh()->aktif);
    }
}
