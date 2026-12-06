<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Models\Informasi;
use App\Models\InformasiDibaca;
use App\Models\PesanTiket;
use App\Models\Tiket;
use App\Models\WaliAnak;
use App\Models\WaliUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RekapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'inertia.testing.page_paths' => [resource_path('js/Pages')],
            'services.core.url' => 'http://core.test',
            'services.core.token' => 'token-uji',
        ]);
        Cache::flush();

        // bawaan: MDM menjawab 10 orang tua
        Http::fake(['*' => Http::response(['data' => [], 'meta' => ['total' => 10, 'last_page' => 10]], 200)]);
    }

    // ---------- bantuan ----------

    private function admin(string $peran, ?string $jenjang = null): AdminUser
    {
        return AdminUser::forceCreate([
            'nama' => 'Admin '.($jenjang ?? $peran),
            'email' => Str::lower(Str::random(8)).'@example.test',
            'peran' => $peran,
            'jenjang' => $jenjang,
            'aktif' => true,
        ])->fresh();
    }

    private function wali(?string $jenjangAnak = null, bool $loginBaruIni = true): WaliUser
    {
        $wali = WaliUser::forceCreate([
            'core_guardian_id' => 'G-RAHASIA-'.Str::random(6),
            'last_login_at' => $loginBaruIni ? now()->subDay() : now()->subDays(60),
        ])->fresh();

        if ($jenjangAnak) {
            $this->anak($wali, $jenjangAnak);
        }

        return $wali;
    }

    private function anak(WaliUser $wali, string $jenjang, bool $asrama = false): WaliAnak
    {
        return WaliAnak::forceCreate([
            'wali_id' => $wali->id,
            'core_student_id' => 'S-RAHASIA-'.Str::random(6),
            'jenjang' => $jenjang,
            'status_asrama' => $asrama,
            'status' => 'aktif',
            'linked_at' => now(),
            'last_verified_at' => now(),
        ])->fresh();
    }

    private function login(?WaliUser $wali, string $hasil = 'berhasil', int $hariLalu = 1): void
    {
        AuditLog::forceCreate([
            'aktor_tipe' => 'wali',
            'aktor_id' => $wali?->id,
            'aksi' => 'masuk',
            'hasil' => $hasil,
            'ip' => '127.0.0.1',
            'created_at' => now()->subDays($hariLalu),
        ]);
    }

    private function informasi(AdminUser $pemilik, string $jenjang): Informasi
    {
        return Informasi::forceCreate([
            'judul' => 'Informasi '.$jenjang,
            'isi' => 'Isi informasi.',
            'jenjang_sasaran' => $jenjang,
            'owner_admin_id' => $pemilik->id,
        ])->fresh();
    }

    private function tiket(WaliUser $wali, ?WaliAnak $anak, string $kategori = 'akademik', string $status = 'baru'): Tiket
    {
        return Tiket::forceCreate([
            'wali_id' => $wali->id,
            'anak_link_id' => $anak?->id,
            'kategori' => $kategori,
            'judul' => 'Keluhan uji',
            'status' => $status,
            'created_at' => now()->subHours(3),
        ])->fresh();
    }

    private function balasHumas(Tiket $tiket, int $jamLalu): void
    {
        PesanTiket::forceCreate([
            'tiket_id' => $tiket->id,
            'client_msg_id' => (string) Str::uuid(),
            'pengirim' => 'humas',
            'isi' => 'Baik, kami tindak lanjuti.',
            'status_kirim' => 'terkirim',
            'created_at' => now()->subHours($jamLalu),
        ]);
    }

    // ---------- hak akses ----------

    public function test_tamu_diarahkan_ke_masuk_admin(): void
    {
        $this->get('/admin/rekap')->assertRedirect('/admin/masuk');
        $this->get('/admin/rekap/unduh')->assertRedirect('/admin/masuk');
    }

    public function test_wali_tidak_bisa_membuka_rekap(): void
    {
        $this->actingAs($this->wali('SD'), 'wali')->get('/admin/rekap')->assertRedirect('/admin/masuk');
    }

    public function test_superadmin_tidak_bisa_membuka_rekap(): void
    {
        $super = $this->admin(AdminUser::SUPERADMIN);

        $this->actingAs($super, 'admin')->get('/admin/rekap')->assertRedirect('/admin/plotting');
        $this->actingAs($super, 'admin')->get('/admin/rekap/unduh')->assertRedirect('/admin/plotting');
    }

    public function test_admin_yayasan_dan_jenjang_bisa_membuka_rekap(): void
    {
        $this->actingAs($this->admin(AdminUser::YAYASAN), 'admin')->get('/admin/rekap')
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Rekap/Index')->where('rekap.lingkup', 'SEMUA'));

        $this->actingAs($this->admin(AdminUser::JENJANG, 'SD'), 'admin')->get('/admin/rekap')
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Rekap/Index')->where('rekap.lingkup', 'SD'));
    }

    // ---------- akun dan login ----------

    public function test_admin_yayasan_melihat_semua_jenjang_dan_cakupan_mdm(): void
    {
        $sd = $this->wali('SD');
        $smp = $this->wali('SMP');
        $this->wali(null, loginBaruIni: false);       // belum menautkan anak, tidak aktif

        $this->login($sd);
        $this->login($sd, hariLalu: 2);
        $this->login($smp);
        $this->login(null, 'gagal');

        $this->actingAs($this->admin(AdminUser::YAYASAN), 'admin')->get('/admin/rekap?periode=30')
            ->assertInertia(fn (Assert $p) => $p
                ->where('rekap.akun.terdaftar', 3)
                ->where('rekap.akun.aktif', 2)
                ->where('rekap.akun.belum_tautkan', 1)
                ->where('rekap.akun.cakupan.total_mdm', 10)
                ->where('rekap.akun.cakupan.persen', 30.0)
                ->where('rekap.akun.login.berhasil', 3)
                ->where('rekap.akun.login.gagal', 1)
                ->where('rekap.akun.login.wali_unik', 2)
                ->has('rekap.akun.login.deret', 30)
                ->has('rekap.akun.anak_per_jenjang', 4));
    }

    public function test_admin_jenjang_hanya_melihat_wali_jenjangnya(): void
    {
        $sd = $this->wali('SD');
        $smp = $this->wali('SMP');
        $this->login($sd);
        $this->login($smp);
        $this->login(null, 'gagal');

        $this->actingAs($this->admin(AdminUser::JENJANG, 'SD'), 'admin')->get('/admin/rekap')
            ->assertInertia(fn (Assert $p) => $p
                ->where('rekap.akun.terdaftar', 1)
                ->where('rekap.akun.login.berhasil', 1)
                ->where('rekap.akun.login.gagal', null)       // login gagal tidak bisa dipilah per jenjang
                ->where('rekap.akun.cakupan', null)
                ->where('rekap.akun.belum_tautkan', null)
                ->has('rekap.akun.anak_per_jenjang', 1)
                ->where('rekap.akun.anak_per_jenjang.0.jenjang', 'SD'));

        Http::assertNothingSent();   // admin jenjang tidak memicu panggilan MDM
    }

    public function test_mdm_tidak_tersedia_rekap_tetap_tampil(): void
    {
        Http::fake(['*' => Http::response('galat', 500)]);
        $this->wali('SD');

        $this->actingAs($this->admin(AdminUser::YAYASAN), 'admin')->get('/admin/rekap')
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p
                ->where('rekap.akun.terdaftar', 1)
                ->where('rekap.akun.cakupan.total_mdm', null)
                ->where('rekap.akun.cakupan.persen', null));
    }

    public function test_periode_satu_tahun_dikelompokkan_per_bulan_dan_periode_asing_kembali_ke_bawaan(): void
    {
        $admin = $this->admin(AdminUser::YAYASAN);

        $this->actingAs($admin, 'admin')->get('/admin/rekap?periode=365')
            ->assertInertia(fn (Assert $p) => $p->where('rekap.akun.login.satuan', 'bulan')->where('rekap.periode.hari', 365));

        $this->actingAs($admin, 'admin')->get('/admin/rekap?periode=9999')
            ->assertInertia(fn (Assert $p) => $p->where('rekap.periode.hari', 30)->has('rekap.akun.login.deret', 30));
    }

    public function test_rekap_tidak_membawa_data_pribadi(): void
    {
        $wali = $this->wali('SD');
        $this->login($wali);

        $respons = $this->actingAs($this->admin(AdminUser::YAYASAN), 'admin')->get('/admin/rekap');

        $respons->assertDontSee('G-RAHASIA', false)
            ->assertDontSee('S-RAHASIA', false)
            ->assertDontSee($wali->id, false);
    }

    // ---------- keluhan ----------

    public function test_rekap_keluhan_menghitung_status_kategori_dan_waktu_tanggapan(): void
    {
        $wali = $this->wali();
        $anakSd = $this->anak($wali, 'SD');

        $a = $this->tiket($wali, $anakSd, 'akademik', 'diproses');
        $this->balasHumas($a, 2);                              // dijawab 1 jam setelah dibuat
        $b = $this->tiket($wali, $anakSd, 'keuangan', 'baru');
        $this->balasHumas($b, 0);                              // dijawab 3 jam setelah dibuat
        $this->tiket($wali, null, 'fasilitas', 'baru');        // keluhan umum, belum dijawab

        $this->actingAs($this->admin(AdminUser::YAYASAN), 'admin')->get('/admin/rekap')
            ->assertInertia(fn (Assert $p) => $p
                ->where('rekap.keluhan.total', 3)
                ->where('rekap.keluhan.status.0.jumlah', 2)    // baru
                ->where('rekap.keluhan.status.1.jumlah', 1)    // diproses
                ->where('rekap.keluhan.tanggapan.terjawab', 2)
                ->where('rekap.keluhan.tanggapan.belum', 1)
                ->where('rekap.keluhan.tanggapan.median_menit', 120)
                ->where('rekap.keluhan.per_jenjang.1.jumlah', 2) // SD
                ->where('rekap.keluhan.per_jenjang.4.jumlah', 1)); // tanpa anak
    }

    public function test_admin_jenjang_hanya_melihat_keluhan_jenjangnya(): void
    {
        $waliSd = $this->wali();
        $this->tiket($waliSd, $this->anak($waliSd, 'SD'));
        $this->tiket($waliSd, null);                           // keluhan umum dari wali SD ikut

        $waliSmp = $this->wali();
        $this->tiket($waliSmp, $this->anak($waliSmp, 'SMP'));

        $this->actingAs($this->admin(AdminUser::JENJANG, 'SD'), 'admin')->get('/admin/rekap')
            ->assertInertia(fn (Assert $p) => $p
                ->where('rekap.keluhan.total', 2)
                ->where('rekap.keluhan.per_jenjang', null));
    }

    public function test_waktu_selesai_tercatat_saat_status_menjadi_selesai(): void
    {
        $tiket = $this->tiket($this->wali(), null);
        $this->assertNull($tiket->selesai_at);

        $tiket->forceFill(['status' => Tiket::SELESAI])->save();
        $this->assertNotNull($tiket->fresh()->selesai_at);

        $this->actingAs($this->admin(AdminUser::YAYASAN), 'admin')->get('/admin/rekap')
            ->assertInertia(fn (Assert $p) => $p
                ->where('rekap.keluhan.penyelesaian.selesai', 1)
                ->where('rekap.keluhan.penyelesaian.median_menit', 180));
    }

    // ---------- informasi dibaca ----------

    public function test_membuka_informasi_dicatat_sekali_per_wali(): void
    {
        $yayasan = $this->admin(AdminUser::YAYASAN);
        $info = $this->informasi($yayasan, 'SD');
        $wali = $this->wali('SD');

        $this->actingAs($wali, 'wali')->get("/informasi/{$info->id}")->assertOk();
        $this->actingAs($wali, 'wali')->get("/informasi/{$info->id}")->assertOk();

        $this->assertSame(1, InformasiDibaca::where('informasi_id', $info->id)->count());
    }

    public function test_wali_yang_tidak_berhak_tidak_tercatat_membaca(): void
    {
        $info = $this->informasi($this->admin(AdminUser::YAYASAN), 'SMP');
        $wali = $this->wali('SD');

        $this->actingAs($wali, 'wali')->get("/informasi/{$info->id}")->assertNotFound();

        $this->assertSame(0, InformasiDibaca::count());
    }

    public function test_rekap_informasi_dibaca_dan_persen_sasaran(): void
    {
        $yayasan = $this->admin(AdminUser::YAYASAN);
        $sd = $this->informasi($yayasan, 'SD');
        $semua = $this->informasi($yayasan, 'SEMUA');

        $w1 = $this->wali('SD');
        $w2 = $this->wali('SD');
        $w3 = $this->wali('SMP');
        InformasiDibaca::tandai($sd->id, $w1->id);
        InformasiDibaca::tandai($semua->id, $w1->id);
        InformasiDibaca::tandai($semua->id, $w3->id);

        $cari = fn (array $daftar, string $id) => collect($daftar)->firstWhere('id', $id);

        $this->actingAs($yayasan, 'admin')->get('/admin/rekap')
            ->assertInertia(function (Assert $p) use ($sd, $semua, $cari) {
                $daftar = $p->toArray()['props']['rekap']['informasi']['daftar'];
                $this->assertSame([1, 2, 50], [$cari($daftar, $sd->id)['dibaca'], $cari($daftar, $sd->id)['sasaran'], (int) $cari($daftar, $sd->id)['persen']]);
                $this->assertSame(2, $cari($daftar, $semua->id)['dibaca']);
                $this->assertSame(3, $cari($daftar, $semua->id)['sasaran']);
            });

        // admin SD: informasi "semua jenjang" hanya dihitung dari wali SD
        $this->actingAs($this->admin(AdminUser::JENJANG, 'SD'), 'admin')->get('/admin/rekap')
            ->assertInertia(function (Assert $p) use ($semua, $cari) {
                $baris = $cari($p->toArray()['props']['rekap']['informasi']['daftar'], $semua->id);
                $this->assertSame(1, $baris['dibaca']);
                $this->assertSame(2, $baris['sasaran']);
            });
    }

    public function test_daftar_informasi_admin_menampilkan_jumlah_dibaca(): void
    {
        $yayasan = $this->admin(AdminUser::YAYASAN);
        $info = $this->informasi($yayasan, 'SD');
        InformasiDibaca::tandai($info->id, $this->wali('SD')->id);

        $this->actingAs($yayasan, 'admin')->get('/admin/informasi')
            ->assertInertia(fn (Assert $p) => $p->where('informasi.data.0.dibaca', 1));
    }

    // ---------- unduh CSV ----------

    public function test_unduh_csv_berisi_rekap_dan_tercatat_di_audit(): void
    {
        $yayasan = $this->admin(AdminUser::YAYASAN);
        $this->informasi($yayasan, 'SD');
        $this->login($this->wali('SD'));

        $respons = $this->actingAs($yayasan, 'admin')->get('/admin/rekap/unduh?periode=7');

        $respons->assertOk();
        $this->assertStringContainsString('text/csv', $respons->headers->get('Content-Type'));
        $isi = $respons->streamedContent();
        $this->assertStringContainsString('Rekap Portal Wali Murid', $isi);
        $this->assertStringContainsString('INFORMASI DIBACA', $isi);
        $this->assertStringNotContainsString('G-RAHASIA', $isi);

        $this->assertDatabaseHas('audit_log', ['aksi' => 'unduh_rekap', 'aktor_id' => $yayasan->id, 'objek' => 'rekap:SEMUA:7']);
    }

    public function test_judul_berbahaya_tidak_menjadi_rumus_di_csv(): void
    {
        $yayasan = $this->admin(AdminUser::YAYASAN);
        Informasi::forceCreate([
            'judul' => '=HYPERLINK("http://jahat.test")',
            'isi' => 'x',
            'jenjang_sasaran' => 'SD',
            'owner_admin_id' => $yayasan->id,
        ]);

        $isi = $this->actingAs($yayasan, 'admin')->get('/admin/rekap/unduh')->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $isi);
    }
}
