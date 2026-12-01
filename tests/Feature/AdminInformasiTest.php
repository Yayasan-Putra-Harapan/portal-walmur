<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\BerkasInformasi;
use App\Models\Informasi;
use App\Models\WaliUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminInformasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.testing.page_paths' => [resource_path('js/Pages')]]);

        Storage::fake('local');
    }

    // ---------- bantuan ----------

    private function admin(string $peran = 'admin_jenjang', ?string $jenjang = 'SD', bool $aktif = true): AdminUser
    {
        return AdminUser::forceCreate([
            'nama' => 'Admin '.($jenjang ?? 'Yayasan'),
            'email' => Str::lower(Str::random(10)).'@example.test',
            'password' => Hash::make('kata-sandi-uji-123'),
            'peran' => $peran,
            'jenjang' => $jenjang,
            'aktif' => $aktif,
        ])->fresh();
    }

    private function yayasan(): AdminUser
    {
        return $this->admin('admin_yayasan', null);
    }

    private function informasi(AdminUser $pemilik, string $jenjang, array $ganti = []): Informasi
    {
        return Informasi::forceCreate(array_merge([
            'judul' => 'Rapat wali murid '.$jenjang,
            'isi' => 'Rapat wali murid akan diadakan di aula.',
            'jenjang_sasaran' => $jenjang,
            'owner_admin_id' => $pemilik->getKey(),
        ], $ganti))->fresh();
    }

    private function berkas(Informasi $informasi, string $nama = 'undangan.pdf'): BerkasInformasi
    {
        $path = 'informasi/'.Str::uuid().'.pdf';
        Storage::disk('local')->put($path, 'isi berkas uji');

        return BerkasInformasi::forceCreate([
            'informasi_id' => $informasi->id,
            'path' => $path,
            'nama_asli' => $nama,
            'mime' => 'application/pdf',
            'ukuran' => 14,
        ])->fresh();
    }

    private function data(array $ganti = []): array
    {
        return array_merge([
            'judul' => 'Libur semester ganjil',
            'isi' => 'Libur semester ganjil dimulai tanggal 20 Desember.',
            'tanggal' => '2026-12-20',
            'lokasi' => 'Sekolah',
            'jenjang_sasaran' => 'SD',
        ], $ganti);
    }

    private function ubahData(Informasi $i, array $ganti = []): array
    {
        return $this->data(array_merge([
            'judul' => $i->judul.' (diperbarui)',
            'isi' => $i->isi,
            'jenjang_sasaran' => $i->jenjang_sasaran,
        ], $ganti));
    }

    // ---------- akses panel (skenario 9) ----------

    public function test_tamu_diarahkan_ke_masuk_admin(): void
    {
        $this->get('/admin/informasi')->assertRedirect('/admin/masuk');
    }

    public function test_wali_tidak_bisa_membuka_panel_informasi(): void
    {
        $wali = WaliUser::forceCreate(['core_guardian_id' => 'G-001']);

        $this->actingAs($wali, 'wali')->get('/admin/informasi')->assertRedirect('/admin/masuk');
        $this->actingAs($wali, 'wali')->post('/admin/informasi', $this->data())->assertRedirect('/admin/masuk');

        $this->assertSame(0, Informasi::count());
    }

    public function test_admin_nonaktif_dikeluarkan_di_tengah_sesi(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->get('/admin/informasi')->assertOk();

        $admin->forceFill(['aktif' => false])->save();

        $this->actingAs($admin, 'admin')
            ->get('/admin/informasi')
            ->assertRedirect('/admin/masuk')
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    // ---------- membuat ----------

    public function test_admin_jenjang_membuat_informasi_jenjangnya(): void
    {
        $admin = $this->admin('admin_jenjang', 'SD');

        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi', $this->data())
            ->assertRedirect('/admin/informasi')
            ->assertSessionHas('status');

        $info = Informasi::first();
        $this->assertSame('SD', $info->jenjang_sasaran);
        $this->assertSame((string) $admin->getKey(), (string) $info->owner_admin_id);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'buat_informasi', 'hasil' => 'berhasil']);
    }

    public function test_admin_jenjang_tidak_bisa_membuat_untuk_jenjang_lain_atau_semua(): void
    {
        $admin = $this->admin('admin_jenjang', 'SD');

        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi', $this->data(['jenjang_sasaran' => 'SMP']))
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi', $this->data(['jenjang_sasaran' => 'SEMUA']))
            ->assertForbidden();

        $this->assertSame(0, Informasi::count());
        $this->assertDatabaseHas('audit_log', ['aksi' => 'buat_informasi', 'hasil' => 'ditolak']);
    }

    public function test_admin_yayasan_membuat_untuk_semua_jenjang(): void
    {
        $this->actingAs($this->yayasan(), 'admin')
            ->post('/admin/informasi', $this->data(['jenjang_sasaran' => 'SEMUA']))
            ->assertRedirect('/admin/informasi');

        $this->assertSame('SEMUA', Informasi::first()->jenjang_sasaran);
    }

    public function test_masukan_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post('/admin/informasi', ['judul' => 'a', 'isi' => '', 'jenjang_sasaran' => 'TK', 'tanggal' => 'bukan'])
            ->assertSessionHasErrors(['judul', 'isi', 'jenjang_sasaran', 'tanggal']);

        $this->assertSame(0, Informasi::count());
    }

    // ---------- mengubah dan menghapus (skenario 11) ----------

    public function test_admin_jenjang_mengubah_informasi_miliknya(): void
    {
        $admin = $this->admin('admin_jenjang', 'SD');
        $info = $this->informasi($admin, 'SD');

        $this->actingAs($admin, 'admin')->get("/admin/informasi/{$info->id}/ubah")->assertOk();

        $this->actingAs($admin, 'admin')
            ->put("/admin/informasi/{$info->id}", $this->ubahData($info))
            ->assertRedirect('/admin/informasi');

        $this->assertStringEndsWith('(diperbarui)', $info->fresh()->judul);
    }

    public function test_admin_sd_tidak_bisa_mengubah_informasi_admin_smp_tetapi_yayasan_bisa(): void
    {
        $adminSd = $this->admin('admin_jenjang', 'SD');
        $adminSmp = $this->admin('admin_jenjang', 'SMP');
        $info = $this->informasi($adminSmp, 'SMP');

        $this->actingAs($adminSd, 'admin')
            ->put("/admin/informasi/{$info->id}", $this->ubahData($info))
            ->assertForbidden();

        $this->assertSame('Rapat wali murid SMP', $info->fresh()->judul);
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'ubah_informasi',
            'hasil' => 'ditolak',
            'objek' => 'informasi:'.$info->id,
            'aktor_id' => (string) $adminSd->getKey(),
        ]);

        $this->actingAs($this->yayasan(), 'admin')
            ->put("/admin/informasi/{$info->id}", $this->ubahData($info))
            ->assertRedirect('/admin/informasi');

        $this->assertStringEndsWith('(diperbarui)', $info->fresh()->judul);
    }

    public function test_admin_jenjang_tidak_bisa_mengubah_informasi_admin_lain_di_jenjang_sama(): void
    {
        $adminSd = $this->admin('admin_jenjang', 'SD');
        $info = $this->informasi($this->admin('admin_jenjang', 'SD'), 'SD');

        $this->actingAs($adminSd, 'admin')->get("/admin/informasi/{$info->id}/ubah")->assertForbidden();
        $this->actingAs($adminSd, 'admin')->delete("/admin/informasi/{$info->id}")->assertForbidden();

        $this->assertNotNull($info->fresh());
    }

    public function test_admin_jenjang_tidak_bisa_memindahkan_informasinya_ke_jenjang_lain(): void
    {
        $admin = $this->admin('admin_jenjang', 'SD');
        $info = $this->informasi($admin, 'SD');

        $this->actingAs($admin, 'admin')
            ->put("/admin/informasi/{$info->id}", $this->ubahData($info, ['jenjang_sasaran' => 'SEMUA']))
            ->assertForbidden();

        $this->assertSame('SD', $info->fresh()->jenjang_sasaran);
    }

    public function test_admin_sd_tidak_bisa_menghapus_informasi_smp_tetapi_yayasan_bisa(): void
    {
        $info = $this->informasi($this->admin('admin_jenjang', 'SMP'), 'SMP');
        $berkas = $this->berkas($info);

        $this->actingAs($this->admin('admin_jenjang', 'SD'), 'admin')
            ->delete("/admin/informasi/{$info->id}")
            ->assertForbidden();

        $this->assertNotNull($info->fresh());

        $this->actingAs($this->yayasan(), 'admin')
            ->delete("/admin/informasi/{$info->id}")
            ->assertRedirect('/admin/informasi');

        $this->assertNull($info->fresh());
        $this->assertSame(0, BerkasInformasi::count());
        Storage::disk('local')->assertMissing($berkas->path);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'hapus_informasi', 'hasil' => 'berhasil']);
    }

    // ---------- daftar ----------

    public function test_daftar_admin_jenjang_hanya_jenjangnya_dan_semua(): void
    {
        $adminSd = $this->admin('admin_jenjang', 'SD');
        $yayasan = $this->yayasan();

        $this->informasi($adminSd, 'SD');
        $this->informasi($yayasan, 'SEMUA');
        $this->informasi($this->admin('admin_jenjang', 'SMP'), 'SMP');

        $this->actingAs($adminSd, 'admin')
            ->get('/admin/informasi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Informasi/Index')
                ->has('informasi.data', 2));

        $this->actingAs($yayasan, 'admin')
            ->get('/admin/informasi')
            ->assertInertia(fn (Assert $page) => $page->has('informasi.data', 3));
    }

    public function test_daftar_menandai_mana_yang_boleh_dikelola(): void
    {
        $adminSd = $this->admin('admin_jenjang', 'SD');
        $milikSendiri = $this->informasi($adminSd, 'SD');
        $this->informasi($this->yayasan(), 'SEMUA');

        $respons = $this->actingAs($adminSd, 'admin')->get('/admin/informasi')->assertOk();
        $data = collect($respons->viewData('page')['props']['informasi']['data'])->keyBy('id');

        $this->assertTrue($data[$milikSendiri->id]['bisa_kelola']);
        $this->assertFalse($data->firstWhere('jenjang', 'SEMUA')['bisa_kelola']);
    }

    // ---------- berkas ----------

    public function test_berkas_valid_tersimpan_privat_dan_jenis_terlarang_ditolak(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi', $this->data([
                'berkas' => [UploadedFile::fake()->create('jadwal.pdf', 300, 'application/pdf')],
            ]))
            ->assertSessionHasNoErrors();

        $berkas = BerkasInformasi::first();
        $this->assertSame('jadwal.pdf', $berkas->nama_asli);
        Storage::disk('local')->assertExists($berkas->path);
        $this->assertStringStartsWith('informasi/', $berkas->path);

        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi', $this->data([
                'judul' => 'Informasi kedua',
                'berkas' => [UploadedFile::fake()->create('skrip.php', 5, 'text/x-php')],
            ]))
            ->assertSessionHasErrors('berkas.0');

        $this->assertSame(1, Informasi::count());
    }

    public function test_ubah_dapat_menghapus_berkas_lama(): void
    {
        $admin = $this->admin();
        $info = $this->informasi($admin, 'SD');
        $lama = $this->berkas($info);

        $this->actingAs($admin, 'admin')
            ->put("/admin/informasi/{$info->id}", $this->ubahData($info, ['hapus_berkas' => [$lama->id]]))
            ->assertRedirect('/admin/informasi');

        $this->assertSame(0, BerkasInformasi::count());
        Storage::disk('local')->assertMissing($lama->path);
    }

    public function test_berkas_hanya_bisa_diunduh_lewat_informasinya_sendiri(): void
    {
        $admin = $this->admin('admin_jenjang', 'SD');
        $infoA = $this->informasi($admin, 'SD', ['judul' => 'Informasi A']);
        $infoB = $this->informasi($admin, 'SD', ['judul' => 'Informasi B']);
        $berkasB = $this->berkas($infoB);

        $this->actingAs($admin, 'admin')
            ->get("/admin/informasi/{$infoB->id}/berkas/{$berkasB->id}")
            ->assertOk()
            ->assertDownload('undangan.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($admin, 'admin')
            ->get("/admin/informasi/{$infoA->id}/berkas/{$berkasB->id}")
            ->assertNotFound();
    }

    public function test_admin_sd_tidak_bisa_mengunduh_berkas_informasi_smp(): void
    {
        $info = $this->informasi($this->admin('admin_jenjang', 'SMP'), 'SMP');
        $berkas = $this->berkas($info);

        $this->actingAs($this->admin('admin_jenjang', 'SD'), 'admin')
            ->get("/admin/informasi/{$info->id}/berkas/{$berkas->id}")
            ->assertNotFound();
    }

    public function test_halaman_tidak_membocorkan_lokasi_berkas(): void
    {
        $admin = $this->admin();
        $info = $this->informasi($admin, 'SD');
        $berkas = $this->berkas($info);

        $respons = $this->actingAs($admin, 'admin')->get("/admin/informasi/{$info->id}/ubah")->assertOk();
        $json = json_encode($respons->viewData('page')['props'], JSON_UNESCAPED_SLASHES);

        $this->assertStringNotContainsString($berkas->path, $json);
        $this->assertStringContainsString("/admin/informasi/{$info->id}/berkas/{$berkas->id}", $json);
    }
}