<?php

namespace Tests\Feature;

use App\Models\Tiket;
use App\Models\WaliUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SiaranTiketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Saat tes, siaran memakai driver "null" yang tidak memeriksa izin.
        // Untuk menguji izin kanal, pakai driver reverb dengan kunci palsu
        // lalu daftarkan ulang kanal pada driver itu.
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'kunci-uji',
            'broadcasting.connections.reverb.secret' => 'rahasia-uji',
            'broadcasting.connections.reverb.app_id' => '1',
        ]);

        require base_path('routes/channels.php');
    }

    private function wali(): WaliUser
    {
        return WaliUser::forceCreate(['core_guardian_id' => 'G-'.Str::random(8)])->fresh();
    }

    private function tiket(WaliUser $wali): Tiket
    {
        return Tiket::forceCreate([
            'wali_id' => $wali->id,
            'kategori' => 'akademik',
            'judul' => 'Nilai belum muncul',
            'status' => 'baru',
        ])->fresh();
    }

    private function mintaIzin(Tiket $tiket)
    {
        return $this->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-tiket.'.$tiket->id,
        ]);
    }

    public function test_pemilik_tiket_boleh_berlangganan_kanal(): void
    {
        $saya = $this->wali();
        $tiket = $this->tiket($saya);

        $this->actingAs($saya, 'wali')
            ->mintaIzin($tiket)
            ->assertOk()
            ->assertJsonStructure(['auth']);
    }

    public function test_wali_lain_ditolak_berlangganan_kanal(): void
    {
        $saya = $this->wali();
        $tiketLain = $this->tiket($this->wali());

        $this->actingAs($saya, 'wali')
            ->mintaIzin($tiketLain)
            ->assertForbidden();
    }

    public function test_tamu_tidak_bisa_meminta_izin_kanal(): void
    {
        $tiket = $this->tiket($this->wali());

        $this->mintaIzin($tiket)->assertRedirect('/masuk');
    }
}