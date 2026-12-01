<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\LinkAttempt;
use App\Models\LoginCode;
use App\Models\WaliUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BersihkanDataTest extends TestCase
{
    use RefreshDatabase;

    private function kode(string $kedaluwarsa, ?string $dipakai = null): LoginCode
    {
        return LoginCode::forceCreate([
            'core_guardian_id' => 'G-001',
            'code_hash' => Hash::make('123456'),
            'expires_at' => now()->modify($kedaluwarsa),
            'attempts' => 0,
            'used_at' => $dipakai ? now()->modify($dipakai) : null,
        ]);
    }

    public function test_kode_masuk_lama_dihapus_kode_aktif_tetap(): void
    {
        $lama = $this->kode('-3 days');
        $terpakaiLama = $this->kode('-2 days', '-2 days');
        $aktif = $this->kode('+5 minutes');
        $terpakaiBaru = $this->kode('+5 minutes', '-1 minute');

        $this->artisan('portal:bersihkan')->assertSuccessful();

        $this->assertNull(LoginCode::find($lama->getKey()));
        $this->assertNull(LoginCode::find($terpakaiLama->getKey()));
        $this->assertNotNull(LoginCode::find($aktif->getKey()));
        $this->assertNotNull(LoginCode::find($terpakaiBaru->getKey()));
    }

    public function test_percobaan_penautan_lebih_dari_30_hari_dihapus(): void
    {
        $wali = WaliUser::forceCreate(['core_guardian_id' => 'G-001']);

        $buat = fn (string $kapan) => LinkAttempt::forceCreate([
            'wali_id' => $wali->id,
            'hasil' => 'gagal',
            'ip' => '127.0.0.1',
            'created_at' => now()->modify($kapan),
        ]);

        $lama = $buat('-31 days');
        $baru = $buat('-2 days');

        $this->artisan('portal:bersihkan')->assertSuccessful();

        $this->assertNull(LinkAttempt::find($lama->getKey()));
        $this->assertNotNull(LinkAttempt::find($baru->getKey()));
    }

    public function test_audit_log_melewati_masa_simpan_dihapus(): void
    {
        config(['portal.simpan_audit_hari' => 365]);

        $buat = fn (string $kapan) => AuditLog::forceCreate([
            'aktor_tipe' => 'admin',
            'aktor_id' => 'uji',
            'aksi' => 'uji',
            'objek' => 'uji',
            'hasil' => 'berhasil',
            'ip' => '127.0.0.1',
            'created_at' => now()->modify($kapan),
        ]);

        $lama = $buat('-400 days');
        $baru = $buat('-10 days');

        $this->artisan('portal:bersihkan')->assertSuccessful();

        $this->assertNull(AuditLog::find($lama->getKey()));
        $this->assertNotNull(AuditLog::find($baru->getKey()));
    }
}