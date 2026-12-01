<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\BerkasInformasi;
use App\Models\Informasi;
use App\Models\WaliAnak;
use App\Models\WaliUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InformasiWaliTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $yayasan;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.testing.page_paths' => [resource_path('js/Pages')]]);

        Storage::fake('local');

        $this->yayasan = AdminUser::forceCreate([
            'nama' => 'Admin Yayasan',
            'email' => 'yayasan@example.test',
            'password' => Hash::make('kata-sandi-uji-123'),
            'peran' => 'admin_yayasan',
            'jenjang' => null,
            'aktif' => true,
        ])->fresh();
    }

    // ---------- bantuan ----------

    private function wali(): WaliUser
    {
        return WaliUser::forceCreate(['core_guardian_id' => 'G-'.Str::random(8)])->fresh();
    }

    private function anak(WaliUser $wali, string $jenjang, string $status = 'aktif'): WaliAnak
    {
        return WaliAnak::forceCreate([
            'wali_id' => $wali->id,
            'core_student_id' => 'S-'.Str::random(6),
            'jenjang' => $jenjang,
            'status_asrama' => false,
            'status' => $status,
            'linked_at' => now(),
            'last_verified_at' => now(),
        ])->fresh();
    }

    private function informasi(string $jenjang): Informasi
    {
        return Informasi::forceCreate([
            'judul' => 'Informasi '.$jenjang,
            'isi' => 'Isi informasi untuk jenjang '.$jenjang.'.',
            'jenjang_sasaran' => $jenjang,
            'owner_admin_id' => $this->yayasan->getKey(),
        ])->fresh();
    }

    private function berkas(Informasi $informasi): BerkasInformasi
    {
        $path = 'informasi/'.Str::uuid().'.pdf';
        Storage::disk('local')->put($path, 'isi berkas uji');

        return BerkasInformasi::forceCreate([
            'informasi_id' => $informasi->id,
            'path' => $path,
            'nama_asli' => 'pengumuman.pdf',
            'mime' => 'application/pdf',
            'ukuran' => 14,
        ])->fresh();
    }

    private function judulDiDaftar($respons): array
    {
        return collect($respons->viewData('page')['props']['informasi']['data'])->pluck('judul')->sort()->values()->all();
    }

    // ---------- akses ----------

    public function test_tamu_dan_admin_tidak_bisa_membuka_informasi_wali(): void
    {
        $this->get('/informasi')->assertRedirect('/masuk');

        $this->actingAs($this->yayasan, 'admin')->get('/informasi')->assertRedirect('/masuk');
    }

    // ---------- daftar ----------

    public function test_wali_melihat_informasi_jenjang_anaknya_dan_semua(): void
    {
        $wali = $this->wali();
        $this->anak($wali, 'SD');

        $this->informasi('SD');
        $this->informasi('SEMUA');
        $this->informasi('SMP');
        $this->informasi('PAUD');

        $respons = $this->actingAs($wali, 'wali')
            ->get('/informasi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Informasi/Index'));

        $this->assertSame(['Informasi SD', 'Informasi SEMUA'], $this->judulDiDaftar($respons));
    }

    public function test_wali_dengan_dua_anak_beda_jenjang_melihat_keduanya(): void
    {
        $wali = $this->wali();
        $this->anak($wali, 'SD');
        $this->anak($wali, 'SMP');

        $this->informasi('SD');
        $this->informasi('SMP');
        $this->informasi('SMA');

        $respons = $this->actingAs($wali, 'wali')->get('/informasi')->assertOk();

        $this->assertSame(['Informasi SD', 'Informasi SMP'], $this->judulDiDaftar($respons));
    }

    public function test_wali_tanpa_anak_atau_tautan_dicabut_hanya_melihat_semua(): void
    {
        $wali = $this->wali();
        $this->anak($wali, 'SMA', 'dicabut');

        $this->informasi('SMA');
        $this->informasi('SEMUA');

        $respons = $this->actingAs($wali, 'wali')->get('/informasi')->assertOk();

        $this->assertSame(['Informasi SEMUA'], $this->judulDiDaftar($respons));
    }

    // ---------- detail ----------

    public function test_detail_jenjang_lain_dijawab_404(): void
    {
        $wali = $this->wali();
        $this->anak($wali, 'SD');

        $sd = $this->informasi('SD');
        $smp = $this->informasi('SMP');

        $this->actingAs($wali, 'wali')
            ->get("/informasi/{$sd->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Informasi/Tampil')
                ->where('informasi.judul', 'Informasi SD'));

        $this->actingAs($wali, 'wali')->get("/informasi/{$smp->id}")->assertNotFound();
    }

    public function test_detail_tidak_membocorkan_pembuat_dan_lokasi_berkas(): void
    {
        $wali = $this->wali();
        $info = $this->informasi('SEMUA');
        $berkas = $this->berkas($info);

        $respons = $this->actingAs($wali, 'wali')->get("/informasi/{$info->id}")->assertOk();
        $json = json_encode($respons->viewData('page')['props'], JSON_UNESCAPED_SLASHES);

        $this->assertStringNotContainsString($berkas->path, $json);
        $this->assertStringNotContainsString('owner_admin_id', $json);
        $this->assertStringNotContainsString('yayasan@example.test', $json);
        $this->assertStringContainsString("/informasi/{$info->id}/berkas/{$berkas->id}", $json);
    }

    // ---------- berkas ----------

    public function test_berkas_bisa_diunduh_bila_informasinya_boleh_dibaca(): void
    {
        $wali = $this->wali();
        $this->anak($wali, 'SD');

        $info = $this->informasi('SD');
        $berkas = $this->berkas($info);

        $this->actingAs($wali, 'wali')
            ->get("/informasi/{$info->id}/berkas/{$berkas->id}")
            ->assertOk()
            ->assertDownload('pengumuman.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_berkas_jenjang_lain_dan_berkas_salah_pasangan_dijawab_404(): void
    {
        $wali = $this->wali();
        $this->anak($wali, 'SD');

        $sd = $this->informasi('SD');
        $smp = $this->informasi('SMP');
        $berkasSmp = $this->berkas($smp);

        // berkas informasi SMP lewat informasi SMP: jenjang tidak sesuai
        $this->actingAs($wali, 'wali')
            ->get("/informasi/{$smp->id}/berkas/{$berkasSmp->id}")
            ->assertNotFound();

        // berkas informasi SMP "dititipkan" lewat informasi SD yang boleh dibaca
        $this->actingAs($wali, 'wali')
            ->get("/informasi/{$sd->id}/berkas/{$berkasSmp->id}")
            ->assertNotFound();
    }
}