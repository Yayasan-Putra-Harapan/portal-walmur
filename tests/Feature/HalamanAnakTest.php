<?php

namespace Tests\Feature;

use App\Models\WaliAnak;
use App\Models\WaliUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HalamanAnakTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'inertia.testing.page_paths' => [resource_path('js/Pages')],
            'services.core' => ['url' => 'http://core.test', 'token' => 'token-core'],
            'services.sia' => ['url' => 'http://sia.test', 'token' => 'token-sia'],
            'services.lms' => ['url' => 'http://lms.test', 'token' => 'token-lms'],
            'services.keuangan' => ['url' => 'http://keuangan.test', 'token' => 'token-keuangan'],
            'services.siboard' => ['url' => 'http://siboard.test', 'token' => 'token-siboard'],
        ]);
    }

    private function wali(string $guardianId = 'G-001'): WaliUser
    {
        return WaliUser::create(['core_guardian_id' => $guardianId]);
    }

    private function tautan(WaliUser $wali, string $studentId = 'S-101', string $jenjang = 'SD', bool $asrama = false): WaliAnak
    {
        return WaliAnak::create([
            'wali_id' => $wali->id,
            'core_student_id' => $studentId,
            'jenjang' => $jenjang,
            'status_asrama' => $asrama,
            'linked_at' => now(),
        ])->fresh();
    }

    // Profil dari Core. Jenjang dan asrama harus sama dengan tautan, karena verifikasi ulang memperbaruinya.
    private function profil(string $id = 'S-101', string $jenjang = 'SD', bool $asrama = false, string $nama = 'Ani Santoso'): array
    {
        return [
            'id' => $id,
            'nama_lengkap' => $nama,
            'orang_tua_id' => 'G-001',
            'status' => 'aktif',
            'unit' => ['jenjang' => $jenjang, 'nama_unit' => $jenjang],
            'kelas' => '4A',
            'status_asrama' => $asrama,
        ];
    }

    private function akademik(string $id): array
    {
        return [
            'student_id' => $id,
            'periode' => '2026/2027 Ganjil',
            'nilai' => [['mapel' => 'Matematika', 'uts' => 85, 'uas' => 88]],
            'presensi' => ['hadir' => 52, 'izin' => 2, 'sakit' => 1, 'alpa' => 0],
            'kedisiplinan' => ['poin' => 0, 'catatan' => []],
            'rapor' => [['tahun_ajaran' => '2025/2026', 'tersedia' => true]],
        ];
    }

    private function perkembangan(string $id): array
    {
        return [
            'student_id' => $id,
            'periode' => 'Semester Ganjil 2026/2027',
            'capaian' => [['aspek' => 'Bahasa', 'tingkat' => 'Berkembang Sesuai Harapan', 'catatan' => 'Mulai bercerita.']],
            'jadwal' => [['hari' => 'Senin', 'kegiatan' => 'Mengenal huruf']],
        ];
    }

    private function spp(string $id): array
    {
        return [
            'student_id' => $id,
            'tagihan' => [['periode' => '2026-11', 'jumlah' => 350000, 'status' => 'belum_lunas', 'jatuh_tempo' => '2026-11-10']],
            'total_tunggakan' => 350000,
        ];
    }

    private function asrama(string $id): array
    {
        return [
            'student_id' => $id,
            'kamar' => 'Asrama Putra A-12',
            'aktivitas' => [['tanggal' => '2026-11-15', 'jenis' => 'Kegiatan', 'keterangan' => 'Kerja bakti']],
        ];
    }

    /** Core mengembalikan daftar anak wali, dan semua sumber menjawab dengan data sah untuk $id. */
    private function fakeSemua(string $id, array $profil, array $lebihDulu = []): void
    {
        Http::fake($lebihDulu + [
            'core.test/*' => Http::response(['data' => $profil, 'meta' => ['current_page' => 1, 'last_page' => 1]]),
            'sia.test/*' => Http::response($this->akademik($id)),
            'lms.test/*' => Http::response($this->perkembangan($id)),
            'keuangan.test/*' => Http::response($this->spp($id)),
            'siboard.test/*' => Http::response($this->asrama($id)),
        ]);
    }

    public function test_halaman_anak_butuh_login(): void
    {
        $this->get('/anak/'.Str::uuid().'/ringkasan')->assertRedirect('/masuk');
    }

    public function test_ringkasan_menampilkan_anak_sendiri_dari_sumber_sesuai_menu(): void
    {
        $wali = $this->wali();
        $tautan = $this->tautan($wali);
        $this->fakeSemua('S-101', [$this->profil()]);

        $this->actingAs($wali, 'wali')->get('/anak/'.$tautan->id.'/ringkasan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Anak/Ringkasan')
                ->where('anak.nama', 'Ani Santoso')
                ->has('daftarAnak', 1)
                ->has('menu', 3)
                ->where('menu.1.label', 'Akademik')
                ->has('sumber', 2)
                ->where('sumber.akademik.status', 'ok')
                ->where('sumber.spp.status', 'ok')
                ->where('sumber.spp.data.total_tunggakan', 350000));
    }

    public function test_halaman_akademik_dan_spp_tampil(): void
    {
        $wali = $this->wali();
        $tautan = $this->tautan($wali);
        $this->fakeSemua('S-101', [$this->profil()]);

        $this->actingAs($wali, 'wali')->get('/anak/'.$tautan->id.'/akademik')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Anak/Akademik')
                ->where('jenis', 'akademik')
                ->where('hasil.status', 'ok')
                ->where('hasil.data.nilai.0.mapel', 'Matematika'));

        $this->actingAs($wali, 'wali')->get('/anak/'.$tautan->id.'/spp')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Anak/Spp')
                ->where('hasil.data.tagihan.0.status', 'belum_lunas'));
    }

    public function test_asrama_hanya_untuk_anak_berasrama(): void
    {
        $wali = $this->wali();
        $sd = $this->tautan($wali, 'S-101', 'SD', false);
        $smp = $this->tautan($wali, 'S-102', 'SMP', true);
        Http::fake([
            'core.test/*' => Http::response(['data' => [
                $this->profil('S-101'),
                $this->profil('S-102', 'SMP', true, 'Doni Santoso'),
            ], 'meta' => ['current_page' => 1, 'last_page' => 1]]),
            'siboard.test/*' => Http::response($this->asrama('S-102')),
        ]);

        $this->actingAs($wali, 'wali')->get('/anak/'.$sd->id.'/asrama')->assertNotFound();
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'siboard.test'));

        $this->actingAs($wali, 'wali')->get('/anak/'.$smp->id.'/asrama')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Anak/Asrama')
                ->has('menu', 4)
                ->where('hasil.data.kamar', 'Asrama Putra A-12'));
    }

    public function test_paud_memakai_lms_untuk_menu_akademik(): void
    {
        $wali = $this->wali();
        $tautan = $this->tautan($wali, 'S-201', 'PAUD');
        $this->fakeSemua('S-201', [$this->profil('S-201', 'PAUD', false, 'Citra Lestari')]);

        $this->actingAs($wali, 'wali')->get('/anak/'.$tautan->id.'/akademik')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Anak/Akademik')
                ->where('jenis', 'perkembangan')
                ->where('menu.1.label', 'Perkembangan')
                ->where('hasil.data.capaian.0.aspek', 'Bahasa'));

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'lms.test'));
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'sia.test'));
    }

    public function test_tautan_wali_lain_dan_id_asal_dijawab_404_tanpa_memanggil_sumber(): void
    {
        $a = $this->wali('G-001');
        $b = $this->wali('G-002');
        $this->tautan($a, 'S-101');
        $milikB = $this->tautan($b, 'S-201', 'PAUD');
        $this->fakeSemua('S-101', [$this->profil()]);

        foreach (['ringkasan', 'akademik', 'spp', 'asrama'] as $bagian) {
            $this->actingAs($a, 'wali')->get('/anak/'.$milikB->id.'/'.$bagian)->assertNotFound();
            $this->actingAs($a, 'wali')->get('/anak/'.Str::uuid().'/'.$bagian)->assertNotFound();
        }

        Http::assertNotSent(fn (Request $r) => preg_match('#(sia|lms|keuangan|siboard)\.test#', $r->url()) === 1);
    }

    public function test_tautan_dicabut_dijawab_404(): void
    {
        $wali = $this->wali();
        $tautan = $this->tautan($wali);
        $tautan->forceFill(['status' => 'dicabut'])->save();
        $this->fakeSemua('S-101', [$this->profil()]);

        $this->actingAs($wali, 'wali')->get('/anak/'.$tautan->id.'/ringkasan')->assertNotFound();

        Http::assertNotSent(fn (Request $r) => preg_match('#(sia|lms|keuangan|siboard)\.test#', $r->url()) === 1);
    }

    public function test_satu_sumber_gagal_tidak_menjatuhkan_halaman(): void
    {
        $wali = $this->wali();
        $tautan = $this->tautan($wali);
        $this->fakeSemua('S-101', [$this->profil()], ['sia.test/*' => Http::response([], 503)]);

        $this->actingAs($wali, 'wali')->get('/anak/'.$tautan->id.'/ringkasan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('sumber.akademik.status', 'error')
                ->where('sumber.akademik.data', null)
                ->where('sumber.spp.status', 'ok'));
    }

    public function test_props_tidak_memuat_id_mentah_core(): void
    {
        $wali = $this->wali();
        $tautan = $this->tautan($wali);
        $this->fakeSemua('S-101', [$this->profil()]);

        $respons = $this->actingAs($wali, 'wali')->get('/anak/'.$tautan->id.'/ringkasan')->assertOk();
        $props = json_encode($respons->viewData('page')['props']);

        $this->assertStringNotContainsString('S-101', $props);
        $this->assertStringNotContainsString('G-001', $props);
        $this->assertStringNotContainsString('core_student_id', $props);
    }
}