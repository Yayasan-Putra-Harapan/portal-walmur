<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Informasi;
use App\Models\Tiket;
use App\Models\WaliAnak;
use App\Models\WaliUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BerandaWaliTest extends TestCase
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

    // ---------- bantuan ----------

    private function wali(): WaliUser
    {
        return WaliUser::forceCreate(['core_guardian_id' => 'G-'.Str::random(6)])->fresh();
    }

    private function tautan(WaliUser $wali, string $id, string $jenjang, string $status = 'aktif'): WaliAnak
    {
        return WaliAnak::forceCreate([
            'wali_id' => $wali->id,
            'core_student_id' => $id,
            'jenjang' => $jenjang,
            'status_asrama' => false,
            'status' => $status,
            'linked_at' => now(),
            'last_verified_at' => now(),
        ])->fresh();
    }

    private function profil(string $id, string $jenjang, string $nama): array
    {
        return [
            'id' => $id,
            'nama_lengkap' => $nama,
            'status' => 'aktif',
            'unit' => ['jenjang' => $jenjang, 'nama_unit' => $jenjang],
            'kelas' => '4A',
            'status_asrama' => false,
        ];
    }

    /**
     * Core mengembalikan $profil; sumber menjawab sesuai id siswa di URL.
     * $mati berisi host sumber yang dibuat menjawab 503.
     */
    private function fakeSumber(array $profil, array $mati = []): void
    {
        Http::fake(function (Request $req) use ($profil, $mati) {
            $url = $req->url();
            $host = parse_url($url, PHP_URL_HOST);

            if ($host === 'core.test') {
                $data = array_map(fn ($p) => $p + ['orang_tua_id' => $req['orang_tua_id']], $profil);

                return Http::response(['data' => $data, 'meta' => ['current_page' => 1, 'last_page' => 1]]);
            }

            if (in_array($host, $mati, true)) {
                return Http::response('', 503);
            }

            preg_match('#/siswa/([^/]+)/#', $url, $m);
            $id = $m[1] ?? '';

            return match ($host) {
                'sia.test' => Http::response([
                    'student_id' => $id,
                    'periode' => '2026/2027 Ganjil',
                    'nilai' => [['mapel' => 'Matematika', 'uts' => 85, 'uas' => 88]],
                    'presensi' => ['hadir' => 52, 'izin' => 2, 'sakit' => 1, 'alpa' => 0],
                    'kedisiplinan' => ['poin' => 0, 'catatan' => []],
                    'rapor' => [],
                ]),
                'lms.test' => Http::response([
                    'student_id' => $id,
                    'periode' => 'Semester Ganjil',
                    'capaian' => [],
                    'jadwal' => [],
                ]),
                'keuangan.test' => Http::response([
                    'student_id' => $id,
                    'tagihan' => [
                        ['periode' => '2026-10', 'jumlah' => 350000, 'status' => 'lunas', 'jatuh_tempo' => '2026-10-10'],
                        ['periode' => '2026-11', 'jumlah' => 350000, 'status' => $id === 'S-101' ? 'belum_lunas' : 'lunas', 'jatuh_tempo' => '2026-11-10'],
                    ],
                    'total_tunggakan' => $id === 'S-101' ? 350000 : 0,
                ]),
                default => Http::response('', 404),
            };
        });
    }

    private function props($respons): array
    {
        return $respons->viewData('page')['props'];
    }

    // ---------- akses ----------

    public function test_akar_situs_dialihkan_ke_beranda_dan_beranda_butuh_login(): void
    {
        $this->get('/')->assertOk();
        $this->get('/beranda')->assertRedirect('/masuk');
    }

    // ---------- ringkasan anak ----------

    public function test_ringkasan_anak_sd_dan_paud(): void
    {
        $wali = $this->wali();
        $sd = $this->tautan($wali, 'S-101', 'SD');
        $paud = $this->tautan($wali, 'S-201', 'PAUD');
        $this->fakeSumber([$this->profil('S-101', 'SD', 'Ani Santoso'), $this->profil('S-201', 'PAUD', 'Rara Santoso')]);

        $respons = $this->actingAs($wali, 'wali')
            ->get('/beranda')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('BerandaWali')->has('anak', 2));

        $anak = collect($this->props($respons)['anak'])->keyBy('id');

        $this->assertSame('Ani Santoso', $anak[$sd->id]['nama']);
        $this->assertSame(350000, $anak[$sd->id]['spp']['tunggakan']);
        $this->assertSame(1, $anak[$sd->id]['spp']['belum_lunas']);
        $this->assertSame(52, $anak[$sd->id]['presensi']['hadir']);
        $this->assertSame("/anak/{$sd->id}/ringkasan", $anak[$sd->id]['href']);

        $this->assertSame(0, $anak[$paud->id]['spp']['tunggakan']);
        $this->assertNull($anak[$paud->id]['presensi']);
    }

    public function test_beranda_hanya_mengirim_ringkasan_tanpa_id_mentah(): void
    {
        $wali = $this->wali();
        $this->tautan($wali, 'S-101', 'SD');
        $this->fakeSumber([$this->profil('S-101', 'SD', 'Ani Santoso')]);

        $json = json_encode($this->props($this->actingAs($wali, 'wali')->get('/beranda')->assertOk()));

        $this->assertStringNotContainsString('S-101', $json);
        $this->assertStringNotContainsString('Matematika', $json);
        $this->assertStringNotContainsString('jatuh_tempo', $json);
    }

    public function test_satu_sumber_mati_tidak_menjatuhkan_beranda(): void
    {
        $wali = $this->wali();
        $sd = $this->tautan($wali, 'S-101', 'SD');
        $this->fakeSumber([$this->profil('S-101', 'SD', 'Ani Santoso')], ['keuangan.test']);

        $respons = $this->actingAs($wali, 'wali')->get('/beranda')->assertOk();
        $anak = collect($this->props($respons)['anak'])->keyBy('id');

        $this->assertSame('error', $anak[$sd->id]['spp']['status']);
        $this->assertSame('ok', $anak[$sd->id]['presensi']['status']);
    }

    public function test_tautan_dicabut_dan_anak_wali_lain_tidak_tampil(): void
    {
        $wali = $this->wali();
        $aktif = $this->tautan($wali, 'S-101', 'SD');
        $this->tautan($wali, 'S-301', 'SMA', 'dicabut');
        $this->tautan($this->wali(), 'S-102', 'SMP');
        $this->fakeSumber([$this->profil('S-101', 'SD', 'Ani Santoso')]);

        $respons = $this->actingAs($wali, 'wali')->get('/beranda')->assertOk();

        $this->assertSame([$aktif->id], collect($this->props($respons)['anak'])->pluck('id')->all());
    }

    // ---------- keluhan dan informasi ----------

    public function test_keluhan_berjalan_dan_informasi_sesuai_jenjang(): void
    {
        $wali = $this->wali();
        $this->tautan($wali, 'S-101', 'SD');
        $this->fakeSumber([$this->profil('S-101', 'SD', 'Ani Santoso')]);

        $buatTiket = fn (WaliUser $w, string $status, string $judul) => Tiket::forceCreate([
            'wali_id' => $w->id, 'kategori' => 'lainnya', 'judul' => $judul, 'status' => $status,
        ]);
        $buatTiket($wali, 'baru', 'Keluhan baru');
        $buatTiket($wali, 'diproses', 'Keluhan diproses');
        $buatTiket($wali, 'selesai', 'Keluhan selesai');
        $buatTiket($this->wali(), 'baru', 'Keluhan wali lain');

        $admin = AdminUser::forceCreate([
            'nama' => 'Yayasan', 'email' => 'y@example.test', 'password' => Hash::make('kata-sandi-uji-123'),
            'peran' => 'admin_yayasan', 'jenjang' => null, 'aktif' => true,
        ]);
        foreach (['SD', 'SEMUA', 'SMP'] as $j) {
            Informasi::forceCreate([
                'judul' => 'Info '.$j, 'isi' => 'Isi informasi '.$j, 'jenjang_sasaran' => $j, 'owner_admin_id' => $admin->getKey(),
            ]);
        }

        $props = $this->props($this->actingAs($wali, 'wali')->get('/beranda')->assertOk());

        $this->assertSame(2, $props['keluhan']['jumlah']);
        $this->assertEqualsCanonicalizing(
            ['Keluhan baru', 'Keluhan diproses'],
            collect($props['keluhan']['terbaru'])->pluck('judul')->all(),
        );
        $this->assertEqualsCanonicalizing(['Info SD', 'Info SEMUA'], collect($props['informasi'])->pluck('judul')->all());
    }
}