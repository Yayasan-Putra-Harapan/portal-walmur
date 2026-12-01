<?php

namespace Tests\Feature;

use App\Mail\KodeMasuk;
use App\Models\LoginCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MasukWaliTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.core.url' => 'http://core.test', 'services.core.token' => 'token-uji']);
    }

    private function kodeAktif(string $kode = '123456', array $ubah = []): LoginCode
    {
        return LoginCode::create(array_merge([
            'core_guardian_id' => 'G-001',
            'code_hash' => Hash::make($kode),
            'expires_at' => now()->addMinutes(10),
        ], $ubah));
    }

    private function sesiMasuk(): array
    {
        return ['masuk' => ['email' => 'wali.satu@example.test', 'guardian_id' => 'G-001']];
    }

    public function test_email_terdaftar_dan_tidak_terdaftar_dijawab_sama(): void
    {
        Mail::fake();
        Http::fake(['*' => Http::sequence()
            ->push(['guardian_id' => 'G-001', 'nama' => 'Budi'], 200)
            ->push(['kode' => 'tidak_ditemukan'], 404)]);

        $this->post('/masuk/kode', ['email' => 'wali.satu@example.test'])->assertRedirect('/masuk/verifikasi');
        $this->post('/masuk/kode', ['email' => 'orang.lain@example.test'])->assertRedirect('/masuk/verifikasi');

        Mail::assertSent(KodeMasuk::class, 1);
        $this->assertDatabaseCount('login_codes', 1);
    }

    public function test_kode_benar_membuat_sesi_wali(): void
    {
        $kode = $this->kodeAktif();

        $this->withSession($this->sesiMasuk())
            ->post('/masuk/verifikasi', ['kode' => '123456'])
            ->assertRedirect('/beranda');

        $this->assertAuthenticated('wali');
        $this->assertDatabaseHas('wali_users', ['core_guardian_id' => 'G-001']);
        $this->assertNotNull($kode->fresh()->used_at);
    }

    public function test_kode_yang_sudah_dipakai_ditolak(): void
    {
        $this->kodeAktif('123456', ['used_at' => now()]);

        $this->withSession($this->sesiMasuk())
            ->post('/masuk/verifikasi', ['kode' => '123456'])
            ->assertSessionHasErrors('kode');

        $this->assertGuest('wali');
    }

    public function test_kode_kedaluwarsa_ditolak(): void
    {
        $this->kodeAktif('123456', ['expires_at' => now()->subMinute()]);

        $this->withSession($this->sesiMasuk())
            ->post('/masuk/verifikasi', ['kode' => '123456'])
            ->assertSessionHasErrors('kode');

        $this->assertGuest('wali');
    }

    public function test_lima_kali_salah_menghanguskan_kode(): void
    {
        $this->kodeAktif();

        foreach (range(1, 5) as $i) {
            $this->withSession($this->sesiMasuk())
                ->post('/masuk/verifikasi', ['kode' => '000000'])
                ->assertSessionHasErrors('kode');
        }

        $this->withSession($this->sesiMasuk())
            ->post('/masuk/verifikasi', ['kode' => '123456'])
            ->assertSessionHasErrors('kode');

        $this->assertGuest('wali');
    }

    public function test_permintaan_kode_dibatasi_tiga_kali(): void
    {
        Mail::fake();
        Http::fake(['*' => Http::response(['kode' => 'tidak_ditemukan'], 404)]);

        foreach (range(1, 3) as $i) {
            $this->post('/masuk/kode', ['email' => 'a@example.test'])->assertRedirect('/masuk/verifikasi');
        }

        $this->post('/masuk/kode', ['email' => 'a@example.test'])->assertSessionHasErrors('email');
    }
}