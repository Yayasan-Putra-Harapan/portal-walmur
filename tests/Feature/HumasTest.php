<?php

namespace Tests\Feature;

use App\Jobs\KirimPesanKeHumas;
use App\Models\PesanTiket;
use App\Models\Tiket;
use App\Models\WaliUser;
use App\Events\TiketDiperbarui;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;


class HumasTest extends TestCase
{
    use RefreshDatabase;

    private const KUNCI = 'kunci-uji-webhook';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.humas.url' => 'http://humas.test',
            'services.humas.token' => 'token-uji-humas',
            'services.humas.webhook_secret' => self::KUNCI,
            'services.humas.webhook_secret_lama' => null,
        ]);
         Event::fake([TiketDiperbarui::class]);
    }

    // ---------- bantuan ----------

    private function wali(): WaliUser
    {
        return WaliUser::forceCreate(['core_guardian_id' => 'G-'.Str::random(8)])->fresh();
    }

    private function tiket(array $ganti = []): Tiket
    {
        return Tiket::forceCreate(array_merge([
            'wali_id' => $ganti['wali_id'] ?? $this->wali()->id,
            'kategori' => 'akademik',
            'judul' => 'Nilai belum muncul',
            'status' => 'baru',
        ], $ganti))->fresh();
    }

    private function pesanWali(Tiket $tiket, string $isi = 'Mohon dicek.'): PesanTiket
    {
        return PesanTiket::forceCreate([
            'tiket_id' => $tiket->id,
            'client_msg_id' => (string) Str::uuid(),
            'pengirim' => 'wali',
            'isi' => $isi,
            'status_kirim' => 'menunggu',
        ])->fresh();
    }

    private function webhook(array $payload, ?string $kunci = self::KUNCI, ?int $ts = null)
    {
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $ts = (string) ($ts ?? time());

        return $this->call('POST', '/webhook/humas', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_HUMAS_TIMESTAMP' => $ts,
            'HTTP_X_HUMAS_SIGNATURE' => hash_hmac('sha256', $ts.'.'.$body, $kunci ?? 'kunci-salah'),
        ], $body);
    }

    private function payload(Tiket $tiket, array $ganti = []): array
    {
        return array_merge([
            'humas_ticket_id' => $tiket->humas_ticket_id,
            'humas_msg_id' => 'HM-00001-2',
            'isi' => 'Sudah kami tindak lanjuti.',
        ], $ganti);
    }

    // ---------- job pengiriman ----------

    public function test_pesan_pertama_membuat_tiket_di_humas(): void
    {
        Http::fake([
            'humas.test/api/v1/tiket' => Http::response(['ticket_id' => 'HT-00001', 'msg_id' => 'HM-00001-1'], 201),
        ]);

        $tiket = $this->tiket(['unit_tujuan' => 'BOARDING_SMP']);
        $pesan = $this->pesanWali($tiket);

        (new KirimPesanKeHumas($pesan->id))->handle(app(\App\Services\HumasClient::class));

        $this->assertSame('HT-00001', $tiket->fresh()->humas_ticket_id);
        $this->assertSame('HM-00001-1', $pesan->fresh()->humas_msg_id);
        $this->assertSame('terkirim', $pesan->fresh()->status_kirim);

        Http::assertSent(fn ($req) => $req->url() === 'http://humas.test/api/v1/tiket'
            && $req->hasHeader('Authorization', 'Bearer token-uji-humas')
            && $req['client_msg_id'] === $pesan->client_msg_id
            && $req['unit'] === 'BOARDING_SMP'
            && $req['judul'] === 'Nilai belum muncul');
    }

    public function test_pesan_susulan_dikirim_ke_tiket_yang_sudah_ada(): void
    {
        Http::fake([
            'humas.test/api/v1/tiket/HT-00001/pesan' => Http::response(['msg_id' => 'HM-00001-3'], 201),
        ]);

        $tiket = $this->tiket(['humas_ticket_id' => 'HT-00001']);
        $pesan = $this->pesanWali($tiket, 'Ada tambahan.');

        (new KirimPesanKeHumas($pesan->id))->handle(app(\App\Services\HumasClient::class));

        $this->assertSame('HM-00001-3', $pesan->fresh()->humas_msg_id);
        $this->assertSame('terkirim', $pesan->fresh()->status_kirim);
        Http::assertSentCount(1);
    }

    public function test_humas_mati_melempar_exception_dan_pesan_tetap_menunggu(): void
    {
        Http::fake(['humas.test/*' => Http::response('', 503)]);

        $tiket = $this->tiket();
        $pesan = $this->pesanWali($tiket);
        $job = new KirimPesanKeHumas($pesan->id);

        $gagal = false;
        try {
            $job->handle(app(\App\Services\HumasClient::class));
        } catch (RuntimeException $e) {
            $gagal = true;
        }

        // exception inilah yang membuat antrean mengulang dengan jeda bertahap
        $this->assertTrue($gagal);
        $this->assertSame([60, 300, 900, 3600], $job->backoff);
        $this->assertSame(5, $job->tries);

        // pesan tidak hilang dan belum ditandai gagal
        $this->assertSame('menunggu', $pesan->fresh()->status_kirim);
        $this->assertNull($tiket->fresh()->humas_ticket_id);
    }

    public function test_setelah_semua_percobaan_gagal_status_menjadi_gagal(): void
    {
        $pesan = $this->pesanWali($this->tiket());

        (new KirimPesanKeHumas($pesan->id))->failed(new RuntimeException('mati'));

        $this->assertSame('gagal', $pesan->fresh()->status_kirim);
    }

    public function test_respons_humas_tidak_sesuai_skema_ditolak(): void
    {
        Http::fake(['humas.test/api/v1/tiket' => Http::response(['apa' => 'ini'], 201)]);

        $pesan = $this->pesanWali($this->tiket());

        $this->expectException(RuntimeException::class);
        (new KirimPesanKeHumas($pesan->id))->handle(app(\App\Services\HumasClient::class));
    }

    public function test_pesan_yang_sudah_terkirim_tidak_dikirim_ulang(): void
    {
        Http::fake();

        $tiket = $this->tiket(['humas_ticket_id' => 'HT-00001']);
        $pesan = $this->pesanWali($tiket);
        $pesan->forceFill(['status_kirim' => 'terkirim', 'humas_msg_id' => 'HM-X'])->save();

        (new KirimPesanKeHumas($pesan->id))->handle(app(\App\Services\HumasClient::class));

        Http::assertNothingSent();
    }

    public function test_membuat_keluhan_mengantrekan_job(): void
    {
        Queue::fake();

        $this->actingAs($this->wali(), 'wali')->post('/keluhan', [
            'kategori' => 'akademik',
            'unit_tujuan' => 'UMUM',
            'judul' => 'Nilai belum muncul',
            'isi' => 'Nilai UTS anak saya belum muncul di portal.',
        ])->assertSessionHasNoErrors();

        $pesan = PesanTiket::first();
        Queue::assertPushed(KirimPesanKeHumas::class, fn ($job) => $job->pesanId === $pesan->id);
    }

    // ---------- webhook ----------

    public function test_webhook_sah_menyimpan_balasan_dan_mengubah_status(): void
    {
        $tiket = $this->tiket(['humas_ticket_id' => 'HT-00001']);

        $this->webhook($this->payload($tiket, ['isi' => 'Sudah <b>kami</b> cek.']))
            ->assertOk()
            ->assertJson(['diterima' => true]);

        $balasan = PesanTiket::where('tiket_id', $tiket->id)->first();
        $this->assertSame('humas', $balasan->pengirim);
        $this->assertSame('Sudah kami cek.', $balasan->isi);
        $this->assertSame('HM-00001-2', $balasan->humas_msg_id);
        $this->assertSame('diproses', $tiket->fresh()->status);

            $this->assertDatabaseHas('audit_log', ['aksi' => 'webhook_humas', 'hasil' => 'berhasil', 'objek' => "tiket:{$tiket->id}|HM-00001-2"]);
            Event::assertDispatched(TiketDiperbarui::class, fn ($e) => $e->tiketId === $tiket->id);
    }

    public function test_webhook_dapat_menutup_tiket(): void
    {
        $tiket = $this->tiket(['humas_ticket_id' => 'HT-00001', 'status' => 'diproses']);

        $this->webhook($this->payload($tiket, ['status' => 'selesai']))->assertOk();

        $this->assertSame('selesai', $tiket->fresh()->status);
    }

    public function test_webhook_tidak_memundurkan_status_tiket_selesai(): void
    {
        $tiket = $this->tiket(['humas_ticket_id' => 'HT-00001', 'status' => 'selesai']);

        $this->webhook($this->payload($tiket, ['status' => 'diproses']))->assertOk();

        $this->assertSame('selesai', $tiket->fresh()->status);
        $this->assertSame(1, $tiket->pesan()->count()); // balasannya tetap tersimpan
    }

    public function test_tanda_tangan_salah_ditolak_dan_tercatat(): void
    {
        $tiket = $this->tiket(['humas_ticket_id' => 'HT-00001']);

        $this->webhook($this->payload($tiket), 'kunci-salah')
            ->assertStatus(401)
            ->assertJson(['galat' => 'tanda_tangan_tidak_valid']);

        $this->assertSame(0, PesanTiket::count());
                $this->assertDatabaseHas('audit_log', ['aksi' => 'webhook_humas', 'hasil' => 'ditolak', 'objek' => 'tiket:-|tanda_tangan_salah']);
                Event::assertNotDispatched(TiketDiperbarui::class);
    }

    public function test_timestamp_kedaluwarsa_ditolak_dengan_pesan_sama(): void
    {
        $tiket = $this->tiket(['humas_ticket_id' => 'HT-00001']);

        $this->webhook($this->payload($tiket), self::KUNCI, time() - 600)
            ->assertStatus(401)
            ->assertJson(['galat' => 'tanda_tangan_tidak_valid']);

        $this->assertSame(0, PesanTiket::count());
                $this->assertDatabaseHas('audit_log', ['hasil' => 'ditolak', 'objek' => 'tiket:-|timestamp_kedaluwarsa']);
    }

    public function test_tanpa_header_ditolak(): void
    {
        $tiket = $this->tiket(['humas_ticket_id' => 'HT-00001']);

        $this->postJson('/webhook/humas', $this->payload($tiket))->assertStatus(401);
        $this->assertSame(0, PesanTiket::count());
    }

    public function test_kunci_lama_masih_diterima_saat_rotasi(): void
    {
        config(['services.humas.webhook_secret' => 'kunci-baru', 'services.humas.webhook_secret_lama' => self::KUNCI]);
        $tiket = $this->tiket(['humas_ticket_id' => 'HT-00001']);

        $this->webhook($this->payload($tiket))->assertOk();
        $this->assertSame(1, PesanTiket::count());
    }

    public function test_pesan_ganda_hanya_disimpan_sekali(): void
    {
        $tiket = $this->tiket(['humas_ticket_id' => 'HT-00001']);

        $this->webhook($this->payload($tiket))->assertOk()->assertJson(['diterima' => true]);
        $this->webhook($this->payload($tiket))->assertOk()->assertJson(['diterima' => true, 'duplikat' => true]);

        $this->assertSame(1, PesanTiket::count());
                $this->assertDatabaseHas('audit_log', ['hasil' => 'duplikat', 'objek' => "tiket:{$tiket->id}|HM-00001-2"]);
    }

    public function test_tiket_tidak_dikenal_ditolak_dan_tercatat(): void
    {
        $this->webhook([
            'humas_ticket_id' => 'HT-99999',
            'humas_msg_id' => 'HM-99999-1',
            'isi' => 'Siapa ini?',
        ])->assertNotFound();

        $this->assertSame(0, PesanTiket::count());
                $this->assertDatabaseHas('audit_log', ['hasil' => 'ditolak', 'objek' => 'tiket:-|tiket_tidak_ditemukan']);
    }

    public function test_payload_tidak_sesuai_skema_ditolak(): void
    {
        $tiket = $this->tiket(['humas_ticket_id' => 'HT-00001']);

        $this->webhook($this->payload($tiket, ['isi' => '', 'status' => 'dibuang']))->assertStatus(422);

        $this->assertSame(0, PesanTiket::count());
        $this->assertSame('baru', $tiket->fresh()->status);
    }

    public function test_balasan_humas_tampil_di_halaman_wali(): void
    {
        $wali = $this->wali();
        $tiket = $this->tiket(['wali_id' => $wali->id, 'humas_ticket_id' => 'HT-00001']);
        $this->webhook($this->payload($tiket))->assertOk();

        $respons = $this->actingAs($wali, 'wali')->get("/keluhan/{$tiket->id}")->assertOk();
        $props = $respons->viewData('page')['props'];

        $this->assertSame('humas', $props['pesan'][0]['pengirim']);
        $this->assertSame('Sudah kami tindak lanjuti.', $props['pesan'][0]['isi']);
        $this->assertSame('diproses', $props['tiket']['status']);
        $this->assertStringNotContainsString('HM-00001-2', json_encode($props));
    }
}