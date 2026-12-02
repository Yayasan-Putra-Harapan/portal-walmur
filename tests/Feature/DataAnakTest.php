<?php

namespace Tests\Feature;

use App\Models\WaliAnak;
use App\Models\WaliUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DataAnakTest extends TestCase
{
    use RefreshDatabase;

    private const NIK = '0000000000000101';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.core.url' => 'http://core.test',
            'services.core.token' => 'token-uji',
            'inertia.testing.page_paths' => [resource_path('js/Pages')],
        ]);
    }

    private function wali(string $guardianId = 'G-001'): WaliUser
    {
        return WaliUser::create(['core_guardian_id' => $guardianId]);
    }

    private function tautan(WaliUser $wali, string $studentId): WaliAnak
    {
        return WaliAnak::create([
            'wali_id' => $wali->id,
            'core_student_id' => $studentId,
            'jenjang' => 'SD',
            'status_asrama' => false,
            'linked_at' => now(),
        ]);
    }

    private function profil(string $id = 'S-101', string $nama = 'Ani Santoso', string $guardianId = 'G-001', string $nik = self::NIK): array
    {
        return [
            'id' => $id,
            'nik' => $nik,
            'nama_lengkap' => $nama,
            'orang_tua_id' => $guardianId,
            'status' => 'aktif',
            'unit' => ['jenjang' => 'SD', 'nama_unit' => 'SD Putra Harapan'],
            'kelas' => '4A',
            'status_asrama' => false,
        ];
    }

    public function test_halaman_data_anak_butuh_login(): void
    {
        $this->get('/anak')->assertRedirect('/masuk');
    }

    public function test_nik_cocok_menyimpan_tautan_dan_nik_tidak_tersimpan_di_mana_pun(): void
    {
        $wali = $this->wali();
        Http::fake(['*' => Http::response(['data' => [$this->profil()], 'meta' => ['current_page' => 1, 'last_page' => 1]], 200)]);

        $this->actingAs($wali, 'wali')
            ->post('/anak/tautkan', ['nik' => self::NIK])
            ->assertRedirect('/anak');

        $this->assertDatabaseHas('wali_anak', ['wali_id' => $wali->id, 'core_student_id' => 'S-101', 'status' => 'aktif']);
        $this->assertDatabaseHas('link_attempts', ['wali_id' => $wali->id, 'hasil' => 'berhasil']);

        $semua = json_encode([
            DB::table('wali_anak')->get(),
            DB::table('link_attempts')->get(),
            DB::table('audit_log')->get(),
        ]);
        $this->assertStringNotContainsString(self::NIK, $semua);
    }

    public function test_nik_tidak_cocok_ditolak_dengan_pesan_seragam_dan_tidak_diflash(): void
    {
        $wali = $this->wali();
        Http::fake(['*' => Http::response(['data' => [], 'meta' => ['current_page' => 1, 'last_page' => 1]], 200)]);

        $this->actingAs($wali, 'wali')
            ->post('/anak/tautkan', ['nik' => '0000000000000301'])
            ->assertSessionHasErrors(['nik' => 'NIK tidak cocok dengan data anak yang terhubung dengan akun Anda.'])
            ->assertSessionMissing('_old_input.nik');

        $this->assertDatabaseCount('wali_anak', 0);
        $this->assertDatabaseHas('link_attempts', ['wali_id' => $wali->id, 'hasil' => 'gagal']);
    }

    public function test_format_nik_salah_tidak_menghubungi_core(): void
    {
        Http::fake();

        $this->actingAs($this->wali(), 'wali')
            ->post('/anak/tautkan', ['nik' => '123'])
            ->assertSessionHasErrors(['nik' => 'NIK harus 16 digit angka.']);

        Http::assertNothingSent();
    }

    public function test_lima_kegagalan_mengunci_penautan_tanpa_menghubungi_core(): void
    {
        $wali = $this->wali();

        $urutan = Http::sequence();
        foreach (range(1, 5) as $i) {
            $urutan->push(['data' => [], 'meta' => ['current_page' => 1, 'last_page' => 1]], 200);
        }
        $urutan->push(['data' => [$this->profil()], 'meta' => ['current_page' => 1, 'last_page' => 1]], 200);
        Http::fake(['*' => $urutan]);

        foreach (range(1, 5) as $i) {
            $this->actingAs($wali, 'wali')
                ->post('/anak/tautkan', ['nik' => '0000000000000301'])
                ->assertSessionHasErrors('nik');
        }

        $this->actingAs($wali, 'wali')
            ->post('/anak/tautkan', ['nik' => self::NIK])
            ->assertSessionHasErrors(['nik' => 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.']);

        Http::assertSentCount(5);
        $this->assertDatabaseCount('wali_anak', 0);
        $this->assertDatabaseHas('link_attempts', ['wali_id' => $wali->id, 'hasil' => 'dikunci']);
    }

    public function test_lepas_tautan_sendiri_berhasil_dan_milik_wali_lain_dijawab_404(): void
    {
        $a = $this->wali('G-001');
        $b = $this->wali('G-002');
        $milikA = $this->tautan($a, 'S-101');
        $milikB = $this->tautan($b, 'S-201');

        $this->actingAs($a, 'wali')->delete('/anak/'.$milikB->id)->assertNotFound();
        $this->assertDatabaseHas('wali_anak', ['id' => $milikB->id]);

        $this->actingAs($a, 'wali')->delete('/anak/'.$milikA->id)->assertRedirect('/anak');
        $this->assertDatabaseMissing('wali_anak', ['id' => $milikA->id]);
    }

    public function test_daftar_memakai_profil_core_dan_mencabut_relasi_yang_hilang(): void
    {
        $wali = $this->wali();
        $this->tautan($wali, 'S-101');
        $hilang = $this->tautan($wali, 'S-102');

        Http::fake(['*' => Http::response(['data' => [$this->profil('S-101')], 'meta' => ['current_page' => 1, 'last_page' => 1]], 200)]);

        $this->actingAs($wali, 'wali')->get('/anak')->assertInertia(fn (Assert $page) => $page
            ->component('Anak/Index')
            ->has('anak', 1)
            ->where('anak.0.nama', 'Ani Santoso')
            ->missing('anak.0.core_student_id'));

        $this->assertSame('dicabut', $hilang->fresh()->status);
    }

    public function test_core_mati_daftar_tetap_tampil_tanpa_nama(): void
    {
        $wali = $this->wali();
        $this->tautan($wali, 'S-101');

        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->actingAs($wali, 'wali')->get('/anak')->assertInertia(fn (Assert $page) => $page
            ->has('anak', 1)
            ->where('anak.0.nama', null));
    }
}