<?php

namespace Tests\Feature;

use App\Models\Lampiran;
use App\Models\PesanTiket;
use App\Models\Tiket;
use App\Models\WaliAnak;
use App\Models\WaliUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use Illuminate\Support\Facades\Queue;

class KeluhanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.testing.page_paths' => [resource_path('js/Pages')]]);

        Storage::fake('local');
                Queue::fake();
    }

    // ---------- bantuan ----------

    private function wali(string $guardian = 'G-001'): WaliUser
    {
        return WaliUser::forceCreate(['core_guardian_id' => $guardian])->fresh();
    }

    private function tautan(WaliUser $wali, string $siswa = 'S-101', string $jenjang = 'SD', bool $asrama = false): WaliAnak
    {
        return WaliAnak::forceCreate([
            'wali_id' => $wali->id,
            'core_student_id' => $siswa,
            'jenjang' => $jenjang,
            'status_asrama' => $asrama,
            'status' => 'aktif',
            'linked_at' => now(),
            'last_verified_at' => now(),
        ])->fresh();
    }

    private function tiket(WaliUser $wali, array $ganti = []): Tiket
    {
        return Tiket::forceCreate(array_merge([
            'wali_id' => $wali->id,
            'kategori' => 'akademik',
            'judul' => 'Nilai belum muncul',
            'status' => 'baru',
        ], $ganti))->fresh();
    }

    private function pesan(Tiket $tiket, string $pengirim = 'wali', string $isi = 'Mohon dicek.', array $ganti = []): PesanTiket
    {
        return PesanTiket::forceCreate(array_merge([
            'tiket_id' => $tiket->id,
            'client_msg_id' => (string) Str::uuid(),
            'pengirim' => $pengirim,
            'isi' => $isi,
            'status_kirim' => $pengirim === 'wali' ? 'menunggu' : 'terkirim',
        ], $ganti))->fresh();
    }

    private function lampiran(PesanTiket $pesan, string $nama = 'bukti.pdf'): Lampiran
    {
        $path = 'lampiran/uji/'.Str::uuid().'.pdf';
        Storage::disk('local')->put($path, 'isi berkas uji');

        return Lampiran::forceCreate([
            'pesan_tiket_id' => $pesan->id,
            'path' => $path,
            'nama_asli' => $nama,
            'mime' => 'application/pdf',
            'ukuran' => 14,
        ])->fresh();
    }

    private function dataValid(array $ganti = []): array
    {
        return array_merge([
            'kategori' => 'akademik',
            'unit_tujuan' => 'UMUM',
            'judul' => 'Nilai belum muncul',
            'isi' => 'Nilai UTS anak saya belum muncul di portal.',
        ], $ganti);
    }

    // ---------- akses dan daftar ----------

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/keluhan')->assertRedirect('/masuk');
        $this->post('/keluhan', $this->dataValid())->assertRedirect('/masuk');
    }

    public function test_daftar_hanya_memuat_keluhan_milik_sendiri(): void
    {
        $saya = $this->wali('G-001');
        $lain = $this->wali('G-002');
        $this->tiket($saya, ['judul' => 'Milik saya']);
        $this->tiket($lain, ['judul' => 'Milik orang lain']);

        $this->actingAs($saya, 'wali')
            ->get('/keluhan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Keluhan/Index')
                ->has('tiket.data', 1)
                ->where('tiket.data.0.judul', 'Milik saya'));
    }

    public function test_formulir_tetap_tampil_saat_core_tidak_dapat_dihubungi(): void
    {
        Http::fake(['*' => Http::response('', 503)]);

        $this->actingAs($this->wali(), 'wali')
            ->get('/keluhan/baru')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Keluhan/Baru')
                ->has('kategori')
                ->where('unit.BOARDING_SMP', 'Boarding SMP')
                ->where('batas.berkas', 3));
    }

    // ---------- membuat keluhan ----------

    public function test_wali_membuat_keluhan_dan_pesan_pertama(): void
    {
        $wali = $this->wali();

        $respons = $this->actingAs($wali, 'wali')->post('/keluhan', $this->dataValid());

        $tiket = Tiket::first();
        $this->assertNotNull($tiket);

        $respons->assertRedirect("/keluhan/{$tiket->id}")->assertSessionHas('status');

        $this->assertSame($wali->id, $tiket->wali_id);
        $this->assertSame('baru', $tiket->status);
        $this->assertNull($tiket->anak_link_id);

        $pesan = $tiket->pesan()->get();
        $this->assertCount(1, $pesan);
        $this->assertSame('wali', $pesan[0]->pengirim);
        $this->assertSame('menunggu', $pesan[0]->status_kirim);
        $this->assertTrue(Str::isUuid($pesan[0]->client_msg_id));
    }

    public function test_masukan_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->wali(), 'wali')
            ->post('/keluhan', ['kategori' => 'bebas', 'judul' => 'a', 'isi' => 'pendek'])
            ->assertSessionHasErrors(['kategori', 'judul', 'isi']);

        $this->assertSame(0, Tiket::count());
        $this->assertSame(0, PesanTiket::count());
    }

    public function test_anak_milik_wali_lain_tidak_bisa_dikaitkan(): void
    {
        $saya = $this->wali('G-001');
        $lain = $this->wali('G-002');
        $tautanLain = $this->tautan($lain, 'S-201');

        $this->actingAs($saya, 'wali')
            ->post('/keluhan', $this->dataValid(['anak_id' => $tautanLain->id]))
            ->assertSessionHasErrors('anak_id');

        $this->assertSame(0, Tiket::count());
    }

    public function test_anak_milik_sendiri_bisa_dikaitkan(): void
    {
        $saya = $this->wali();
        $tautan = $this->tautan($saya);

        $this->actingAs($saya, 'wali')
            ->post('/keluhan', $this->dataValid(['anak_id' => $tautan->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame($tautan->id, Tiket::first()->anak_link_id);
    }

    // ---------- membaca keluhan ----------

    public function test_keluhan_milik_wali_lain_dijawab_404(): void
    {
        $saya = $this->wali('G-001');
        $lain = $this->wali('G-002');
        $milikSaya = $this->tiket($saya);
        $milikLain = $this->tiket($lain);

        $this->actingAs($saya, 'wali')
            ->get("/keluhan/{$milikLain->id}")
            ->assertNotFound();

        $this->actingAs($saya, 'wali')
            ->get("/keluhan/{$milikSaya->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Keluhan/Tampil'));
    }

    public function test_halaman_keluhan_tidak_membocorkan_kolom_internal(): void
    {
        $saya = $this->wali();
        $tiket = $this->tiket($saya, ['humas_ticket_id' => 'HT-RAHASIA-9']);
        $pesan = $this->pesan($tiket, 'humas', 'Sudah kami cek.', ['humas_msg_id' => 'HM-RAHASIA-1']);
        $lampiran = $this->lampiran($pesan);

        $respons = $this->actingAs($saya, 'wali')->get("/keluhan/{$tiket->id}")->assertOk();

        $json = json_encode($respons->viewData('page')['props'], JSON_UNESCAPED_SLASHES);

        $this->assertStringNotContainsString('HT-RAHASIA-9', $json);
        $this->assertStringNotContainsString('HM-RAHASIA-1', $json);
        $this->assertStringNotContainsString($lampiran->path, $json);
        $this->assertStringContainsString("/keluhan/{$tiket->id}/lampiran/{$lampiran->id}", $json);
    }

    // ---------- membalas ----------

    public function test_wali_membalas_keluhan_sendiri(): void
    {
        $saya = $this->wali();
        $tiket = $this->tiket($saya);

        $this->actingAs($saya, 'wali')
            ->post("/keluhan/{$tiket->id}/pesan", ['isi' => 'Terima kasih, mohon dikabari.'])
            ->assertRedirect("/keluhan/{$tiket->id}");

        $this->assertSame(1, PesanTiket::where('tiket_id', $tiket->id)
            ->where('pengirim', 'wali')
            ->where('status_kirim', 'menunggu')
            ->count());

        $this->actingAs($saya, 'wali')
            ->post("/keluhan/{$tiket->id}/pesan", ['isi' => ''])
            ->assertSessionHasErrors('isi');
    }

    public function test_balasan_ke_keluhan_wali_lain_ditolak(): void
    {
        $saya = $this->wali('G-001');
        $lain = $this->wali('G-002');
        $milikLain = $this->tiket($lain);

        $this->actingAs($saya, 'wali')
            ->post("/keluhan/{$milikLain->id}/pesan", ['isi' => 'Menyusup ke keluhan orang lain.'])
            ->assertNotFound();

        $this->assertSame(0, PesanTiket::count());
    }

    public function test_keluhan_selesai_tidak_bisa_dibalas(): void
    {
        $saya = $this->wali();
        $tiket = $this->tiket($saya, ['status' => 'selesai']);

        $this->actingAs($saya, 'wali')
            ->post("/keluhan/{$tiket->id}/pesan", ['isi' => 'Masih ada yang mau saya tanyakan.'])
            ->assertForbidden();

        $this->assertSame(0, PesanTiket::count());
    }

    // ---------- lampiran ----------

    public function test_lampiran_valid_tersimpan_di_disk_privat(): void
    {
        $saya = $this->wali();

        $this->actingAs($saya, 'wali')
            ->post('/keluhan', $this->dataValid([
                'lampiran' => [
                    UploadedFile::fake()->create('bukti.pdf', 200, 'application/pdf'),
                    UploadedFile::fake()->create('foto.png', 100, 'image/png'),
                ],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Lampiran::count());

        foreach (Lampiran::all() as $berkas) {
            Storage::disk('local')->assertExists($berkas->path);
            $this->assertStringStartsWith("lampiran/{$saya->id}/", $berkas->path);
        }

        $pdf = Lampiran::where('nama_asli', 'bukti.pdf')->first();
        $this->assertSame('application/pdf', $pdf->mime);
    }

    public function test_lampiran_berjenis_terlarang_ditolak(): void
    {
        $this->actingAs($this->wali(), 'wali')
            ->post('/keluhan', $this->dataValid([
                'lampiran' => [UploadedFile::fake()->create('program.exe', 10, 'application/octet-stream')],
            ]))
            ->assertSessionHasErrors('lampiran.0');

        $this->assertSame(0, Tiket::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_lampiran_terlalu_besar_ditolak(): void
    {
        $this->actingAs($this->wali(), 'wali')
            ->post('/keluhan', $this->dataValid([
                'lampiran' => [UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf')],
            ]))
            ->assertSessionHasErrors('lampiran.0');

        $this->assertSame(0, Tiket::count());
    }

    public function test_lampiran_melebihi_jumlah_maksimum_ditolak(): void
    {
        $berkas = [];
        for ($i = 1; $i <= 4; $i++) {
            $berkas[] = UploadedFile::fake()->create("b{$i}.pdf", 10, 'application/pdf');
        }

        $this->actingAs($this->wali(), 'wali')
            ->post('/keluhan', $this->dataValid(['lampiran' => $berkas]))
            ->assertSessionHasErrors('lampiran');

        $this->assertSame(0, Tiket::count());
    }

    public function test_lampiran_bisa_diunduh_pemilik(): void
    {
        $saya = $this->wali();
        $tiket = $this->tiket($saya);
        $lampiran = $this->lampiran($this->pesan($tiket));

        $this->actingAs($saya, 'wali')
            ->get("/keluhan/{$tiket->id}/lampiran/{$lampiran->id}")
            ->assertOk()
            ->assertDownload('bukti.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_lampiran_tidak_bisa_diunduh_wali_lain(): void
    {
        $saya = $this->wali('G-001');
        $lain = $this->wali('G-002');
        $tiketLain = $this->tiket($lain);
        $lampiran = $this->lampiran($this->pesan($tiketLain));

        $this->actingAs($saya, 'wali')
            ->get("/keluhan/{$tiketLain->id}/lampiran/{$lampiran->id}")
            ->assertNotFound();
    }

    public function test_lampiran_keluhan_lain_tidak_bisa_diambil_lewat_keluhan_sendiri(): void
    {
        $saya = $this->wali();
        $tiketA = $this->tiket($saya, ['judul' => 'Keluhan A']);
        $tiketB = $this->tiket($saya, ['judul' => 'Keluhan B']);
        $lampiranB = $this->lampiran($this->pesan($tiketB));

        $this->actingAs($saya, 'wali')
            ->get("/keluhan/{$tiketA->id}/lampiran/{$lampiranB->id}")
            ->assertNotFound();
    }

    // ---------- unit tujuan ----------

    public function test_tanpa_anak_unit_tujuan_wajib_dipilih(): void
    {
        $this->actingAs($this->wali(), 'wali')
            ->post('/keluhan', $this->dataValid(['unit_tujuan' => '']))
            ->assertSessionHasErrors('unit_tujuan');

        $this->actingAs($this->wali('G-009'), 'wali')
            ->post('/keluhan', $this->dataValid(['unit_tujuan' => 'KAMPUS']))
            ->assertSessionHasErrors('unit_tujuan');

        $this->assertSame(0, Tiket::count());
    }

    public function test_tanpa_anak_unit_tujuan_pilihan_wali_disimpan(): void
    {
        $this->actingAs($this->wali(), 'wali')
            ->post('/keluhan', $this->dataValid(['unit_tujuan' => 'TK']))
            ->assertSessionHasNoErrors();

        $this->assertSame('TK', Tiket::first()->unit_tujuan);
    }

    public function test_dengan_anak_unit_tujuan_mengikuti_jenjang_anak(): void
    {
        $saya = $this->wali();
        $tautan = $this->tautan($saya, 'S-101', 'SMP');

        // isian dari peramban diabaikan bila jenjang anak hanya punya satu unit
        $this->actingAs($saya, 'wali')
            ->post('/keluhan', $this->dataValid(['anak_id' => $tautan->id, 'unit_tujuan' => 'SMA']))
            ->assertSessionHasNoErrors();

        $this->assertSame('SMP', Tiket::first()->unit_tujuan);
    }

    public function test_anak_paud_memilih_pg_atau_tk(): void
    {
        $saya = $this->wali();
        $tautan = $this->tautan($saya, 'S-201', 'PAUD');

        $this->actingAs($saya, 'wali')
            ->post('/keluhan', $this->dataValid(['anak_id' => $tautan->id, 'unit_tujuan' => 'SD']))
            ->assertSessionHasErrors('unit_tujuan');

        $this->actingAs($saya, 'wali')
            ->post('/keluhan', $this->dataValid(['anak_id' => $tautan->id, 'unit_tujuan' => 'PG']))
            ->assertSessionHasNoErrors();

        $this->assertSame('PG', Tiket::sole()->unit_tujuan);
    }

    public function test_anak_asrama_boleh_ke_boarding_atau_sekolahnya(): void
    {
        $saya = $this->wali();
        $tautan = $this->tautan($saya, 'S-102', 'SMA', true);

        $this->actingAs($saya, 'wali')
            ->post('/keluhan', $this->dataValid(['anak_id' => $tautan->id, 'unit_tujuan' => 'BOARDING_SMA']))
            ->assertSessionHasNoErrors();
        $this->actingAs($saya, 'wali')
            ->post('/keluhan', $this->dataValid(['anak_id' => $tautan->id, 'unit_tujuan' => 'SMA']))
            ->assertSessionHasNoErrors();
        $this->actingAs($saya, 'wali')
            ->post('/keluhan', $this->dataValid(['anak_id' => $tautan->id, 'unit_tujuan' => 'BOARDING_SMP']))
            ->assertSessionHasErrors('unit_tujuan');

        $this->assertEqualsCanonicalizing(['BOARDING_SMA', 'SMA'], Tiket::pluck('unit_tujuan')->all());
    }

    public function test_halaman_keluhan_menampilkan_unit(): void
    {
        $saya = $this->wali();
        $tiket = $this->tiket($saya, ['unit_tujuan' => 'BOARDING_SMP']);

        $this->actingAs($saya, 'wali')->get("/keluhan/{$tiket->id}")
            ->assertInertia(fn (Assert $page) => $page->where('tiket.unit', 'Boarding SMP'));
    }
}
