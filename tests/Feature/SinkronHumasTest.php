<?php

namespace Tests\Feature;

use App\Events\TiketDiperbarui;
use App\Models\PesanTiket;
use App\Models\Tiket;
use App\Models\WaliUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class SinkronHumasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.humas.url' => 'http://humas.test',
            'services.humas.token' => 'token-uji-humas',
        ]);

        Event::fake([TiketDiperbarui::class]);
    }

    private function tiket(array $ganti = []): Tiket
    {
        $wali = WaliUser::forceCreate(['core_guardian_id' => 'G-'.Str::random(8)]);

        return Tiket::forceCreate(array_merge([
            'wali_id' => $wali->id,
            'kategori' => 'akademik',
            'judul' => 'Nilai belum muncul',
            'status' => 'baru',
        ], $ganti))->fresh();
    }

    private function isiHumas(string $id, string $status, array $pesan): array
    {
        return ['ticket_id' => $id, 'status' => $status, 'pesan' => $pesan];
    }

    public function test_balasan_terlewat_diambil_sekali_saja(): void
    {
        Http::fake([
            'humas.test/api/v1/tiket/HT-00001' => Http::response($this->isiHumas('HT-00001', 'diproses', [
                ['msg_id' => 'HM-00001-1', 'dari' => 'wali', 'isi' => 'Pesan wali'],
                ['msg_id' => 'HM-00001-2', 'dari' => 'humas', 'isi' => 'Balasan yang <b>terlewat</b>'],
            ])),
        ]);

        $tiket = $this->tiket(['humas_ticket_id' => 'HT-00001']);

        $this->artisan('humas:sinkron')->assertSuccessful();
        $this->artisan('humas:sinkron')->assertSuccessful();

        $balasan = PesanTiket::where('tiket_id', $tiket->id)->get();
        $this->assertCount(1, $balasan);
        $this->assertSame('humas', $balasan[0]->pengirim);
        $this->assertSame('Balasan yang terlewat', $balasan[0]->isi);
        $this->assertSame('diproses', $tiket->fresh()->status);

        Event::assertDispatched(TiketDiperbarui::class, fn ($e) => $e->tiketId === $tiket->id);
    }

    public function test_status_hanya_maju(): void
    {
        Http::fake([
            'humas.test/api/v1/tiket/HT-00001' => Http::response($this->isiHumas('HT-00001', 'baru', [])),
            'humas.test/api/v1/tiket/HT-00002' => Http::response($this->isiHumas('HT-00002', 'selesai', [])),
        ]);

        $mundur = $this->tiket(['humas_ticket_id' => 'HT-00001', 'status' => 'diproses']);
        $maju = $this->tiket(['humas_ticket_id' => 'HT-00002', 'status' => 'diproses']);

        $this->artisan('humas:sinkron')->assertSuccessful();

        $this->assertSame('diproses', $mundur->fresh()->status);
        $this->assertSame('selesai', $maju->fresh()->status);
    }

    public function test_tiket_selesai_dan_tiket_belum_terkirim_tidak_diperiksa(): void
    {
        Http::fake();

        $this->tiket(['humas_ticket_id' => 'HT-00001', 'status' => 'selesai']);
        $this->tiket(['humas_ticket_id' => null]);

        $this->artisan('humas:sinkron')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_satu_tiket_gagal_tidak_menghentikan_tiket_lain(): void
    {
        Http::fake([
            'humas.test/api/v1/tiket/HT-00001' => Http::response('', 503),
            'humas.test/api/v1/tiket/HT-00002' => Http::response($this->isiHumas('HT-00002', 'diproses', [
                ['msg_id' => 'HM-00002-2', 'dari' => 'humas', 'isi' => 'Balasan tiket kedua'],
            ])),
        ]);

        $gagal = $this->tiket(['humas_ticket_id' => 'HT-00001']);
        $berhasil = $this->tiket(['humas_ticket_id' => 'HT-00002']);

        $this->artisan('humas:sinkron')->assertSuccessful();

        $this->assertSame(0, PesanTiket::where('tiket_id', $gagal->id)->count());
        $this->assertSame(1, PesanTiket::where('tiket_id', $berhasil->id)->count());
    }

    public function test_respons_untuk_tiket_lain_ditolak(): void
    {
        Http::fake([
            'humas.test/api/v1/tiket/HT-00001' => Http::response($this->isiHumas('HT-77777', 'diproses', [
                ['msg_id' => 'HM-77777-2', 'dari' => 'humas', 'isi' => 'Balasan milik tiket lain'],
            ])),
        ]);

        $tiket = $this->tiket(['humas_ticket_id' => 'HT-00001']);

        $this->artisan('humas:sinkron')->assertSuccessful();

        $this->assertSame(0, PesanTiket::count());
        $this->assertSame('baru', $tiket->fresh()->status);
    }
}