<?php

namespace Tests\Feature;

use App\Models\WaliAnak;
use App\Models\WaliUser;
use App\Services\AgregatorAnak;
use App\Services\MenuAnak;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AgregatorAnakTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.sia' => ['url' => 'http://sia.test', 'token' => 'token-sia'],
            'services.lms' => ['url' => 'http://lms.test', 'token' => 'token-lms'],
            'services.keuangan' => ['url' => 'http://keuangan.test', 'token' => 'token-keuangan'],
            'services.siboard' => ['url' => 'http://siboard.test', 'token' => 'token-siboard'],
        ]);
    }

    private function tautan(string $jenjang = 'SD', bool $asrama = false, string $studentId = 'S-101'): WaliAnak
    {
        $wali = WaliUser::create(['core_guardian_id' => 'G-'.uniqid()]);

        return WaliAnak::create([
            'wali_id' => $wali->id,
            'core_student_id' => $studentId,
            'jenjang' => $jenjang,
            'status_asrama' => $asrama,
            'linked_at' => now(),
        ])->fresh();
    }

    private function akademik(string $id = 'S-101'): array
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

    private function spp(string $id = 'S-101'): array
    {
        return [
            'student_id' => $id,
            'tagihan' => [['periode' => '2026-11', 'jumlah' => 350000, 'status' => 'belum_lunas', 'jatuh_tempo' => '2026-11-10']],
            'total_tunggakan' => 350000,
        ];
    }

    private function asrama(string $id = 'S-102'): array
    {
        return [
            'student_id' => $id,
            'kamar' => 'Asrama Putra A-12',
            'aktivitas' => [['tanggal' => '2026-11-15', 'jenis' => 'Kegiatan', 'keterangan' => 'Kerja bakti']],
        ];
    }

    public function test_menu_mengikuti_jenjang_dan_status_asrama(): void
    {
        $menu = fn (string $jenjang, bool $asrama) => MenuAnak::jenisData(
            new WaliAnak(['jenjang' => $jenjang, 'status_asrama' => $asrama])
        );

        $this->assertSame(['perkembangan', 'spp'], $menu('PAUD', false));
        $this->assertSame(['akademik', 'spp'], $menu('SD', false));
        $this->assertSame(['akademik', 'spp'], $menu('SMP', false));
        $this->assertSame(['akademik', 'spp', 'asrama'], $menu('SMP', true));
        $this->assertSame(['akademik', 'spp', 'asrama'], $menu('SMA', true));
        $this->assertSame(['akademik', 'spp'], $menu('SD', true));
    }

    public function test_hanya_sumber_menu_yang_dipanggil_dengan_token_dan_id_siswa(): void
    {
        Http::fake([
            'sia.test/*' => Http::response($this->akademik()),
            'keuangan.test/*' => Http::response($this->spp()),
        ]);

        $hasil = app(AgregatorAnak::class)->ambil($this->tautan('SD'));

        $this->assertSame(['akademik', 'spp'], array_keys($hasil));
        $this->assertSame('ok', $hasil['akademik']->status);
        $this->assertSame('ok', $hasil['spp']->status);
        $this->assertSame(85, $hasil['akademik']->data['nilai'][0]['uts']);

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'sia.test/api/v1/siswa/S-101/akademik')
            && $r->hasHeader('Authorization', 'Bearer token-sia'));
    }

        public function test_asrama_hanya_untuk_smp_atau_sma_yang_berasrama(): void
    {
        Http::fake(['siboard.test/*' => Http::response($this->asrama('S-102'))]);
        $agregator = app(AgregatorAnak::class);

        $this->assertSame([], $agregator->ambil($this->tautan('SD', true), ['asrama']));
        $this->assertSame([], $agregator->ambil($this->tautan('SMP', false), ['asrama']));
        Http::assertNothingSent();

        $hasil = $agregator->ambil($this->tautan('SMP', true, 'S-102'), ['asrama']);

        $this->assertSame('ok', $hasil['asrama']->status);
        Http::assertSentCount(1);
    }

    public function test_tautan_dicabut_tidak_mengambil_apa_pun(): void
    {
        Http::fake();
        $tautan = $this->tautan();
        $tautan->forceFill(['status' => 'dicabut'])->save();

        $this->assertSame([], app(AgregatorAnak::class)->ambil($tautan));
        Http::assertNothingSent();
    }

    public function test_hasil_kedua_diambil_dari_cache(): void
    {
        Http::fake([
            'sia.test/*' => Http::response($this->akademik()),
            'keuangan.test/*' => Http::response($this->spp()),
        ]);
        $tautan = $this->tautan();
        $agregator = app(AgregatorAnak::class);

        $agregator->ambil($tautan);
        $hasil = $agregator->ambil($tautan);

        Http::assertSentCount(2);
        $this->assertSame('ok', $hasil['akademik']->status);
    }

    public function test_cache_terpisah_per_tautan_walau_anaknya_sama(): void
    {
        Http::fake([
            'sia.test/*' => Http::response($this->akademik()),
            'keuangan.test/*' => Http::response($this->spp()),
        ]);
        $agregator = app(AgregatorAnak::class);

        $agregator->ambil($this->tautan());
        $agregator->ambil($this->tautan());

        Http::assertSentCount(4);
    }

    public function test_sumber_mati_dicoba_dua_kali_lalu_error_tanpa_mengganggu_sumber_lain(): void
    {
        Http::fake([
            'sia.test/*' => Http::response([], 503),
            'keuangan.test/*' => Http::response($this->spp()),
        ]);

        $hasil = app(AgregatorAnak::class)->ambil($this->tautan());

        $this->assertSame('error', $hasil['akademik']->status);
        $this->assertNull($hasil['akademik']->data);
        $this->assertSame('ok', $hasil['spp']->status);
        Http::assertSentCount(3); // SIA dua kali, Keuangan sekali
    }

    public function test_satu_kali_ulang_bisa_menyelamatkan(): void
    {
        Http::fake([
            'sia.test/*' => Http::sequence()->push([], 503)->push($this->akademik()),
            'keuangan.test/*' => Http::response($this->spp()),
        ]);

        $hasil = app(AgregatorAnak::class)->ambil($this->tautan());

        $this->assertSame('ok', $hasil['akademik']->status);
        Http::assertSentCount(3);
    }

    public function test_galat_4xx_tidak_diulang(): void
    {
        Http::fake([
            'sia.test/*' => Http::response(['kode' => 'tidak_ditemukan'], 404),
            'keuangan.test/*' => Http::response($this->spp()),
        ]);

        $hasil = app(AgregatorAnak::class)->ambil($this->tautan());

        $this->assertSame('error', $hasil['akademik']->status);
        $this->assertSame('Data belum tersedia.', $hasil['akademik']->pesan);
        Http::assertSentCount(2);
    }

    public function test_salinan_lama_dipakai_sebagai_stale_saat_sumber_gagal(): void
    {
        Http::fake([
            'sia.test/*' => Http::sequence()->push($this->akademik())->push([], 503)->push([], 503),
        ]);
        $tautan = $this->tautan();
        $agregator = app(AgregatorAnak::class);

        $pertama = $agregator->ambil($tautan, ['akademik']);
        Cache::forget(AgregatorAnak::kunci($tautan, 'akademik')); // cache segar habis, salinan lama tetap ada
        $kedua = $agregator->ambil($tautan, ['akademik']);

        $this->assertSame('stale', $kedua['akademik']->status);
        $this->assertSame($pertama['akademik']->data, $kedua['akademik']->data);
        $this->assertSame($pertama['akademik']->diambilPada, $kedua['akademik']->diambilPada);
    }

    public function test_student_id_berbeda_ditolak_dan_tidak_disimpan(): void
    {
        Http::fake(['sia.test/*' => Http::response($this->akademik('S-999'))]);
        $tautan = $this->tautan();

        $hasil = app(AgregatorAnak::class)->ambil($tautan, ['akademik']);

        $this->assertSame('error', $hasil['akademik']->status);
        $this->assertNull(Cache::get(AgregatorAnak::kunci($tautan, 'akademik')));
    }

    public function test_isi_tidak_sesuai_skema_ditolak(): void
    {
        Http::fake(['sia.test/*' => Http::response(['student_id' => 'S-101'])]);

        $hasil = app(AgregatorAnak::class)->ambil($this->tautan(), ['akademik']);

        $this->assertSame('error', $hasil['akademik']->status);
    }

    public function test_respons_terlalu_besar_ditolak(): void
    {
        Http::fake(['sia.test/*' => Http::response($this->akademik() + ['x' => str_repeat('a', 300000)])]);

        $hasil = app(AgregatorAnak::class)->ambil($this->tautan(), ['akademik']);

        $this->assertSame('error', $hasil['akademik']->status);
    }

    public function test_teks_disanitasi_dan_field_tak_dikenal_dibuang(): void
    {
        $isi = $this->akademik();
        $isi['nilai'][0]['mapel'] = '<script>alert(1)</script>Matematika';
        $isi['nilai'][0]['nik_ayah'] = '3300000000000001';
        $isi['rahasia'] = 'x';
        Http::fake(['sia.test/*' => Http::response($isi)]);

        $data = app(AgregatorAnak::class)->ambil($this->tautan(), ['akademik'])['akademik']->data;

        $this->assertStringNotContainsString('<', $data['nilai'][0]['mapel']);
        $this->assertArrayNotHasKey('nik_ayah', $data['nilai'][0]);
        $this->assertArrayNotHasKey('rahasia', $data);
        $this->assertArrayNotHasKey('student_id', $data);
    }

    public function test_sumber_belum_dikonfigurasi_menghasilkan_error_tanpa_crash(): void
    {
        config(['services.sia.url' => null, 'services.keuangan.token' => null]);
        Http::fake();

        $hasil = app(AgregatorAnak::class)->ambil($this->tautan());

        $this->assertSame('error', $hasil['akademik']->status);
        $this->assertSame('error', $hasil['spp']->status);
        Http::assertNothingSent();
    }
}