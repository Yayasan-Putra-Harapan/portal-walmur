<?php

namespace Tests\Feature;

use App\Models\WaliAnak;
use App\Models\WaliUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TabelPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_tautan_anak_tersimpan_dan_id_siswa_tidak_ikut_ke_klien(): void
    {
        $wali = WaliUser::create(['core_guardian_id' => 'G-001']);

        $tautan = WaliAnak::create([
            'wali_id' => $wali->id,
            'core_student_id' => 'S-123',
            'jenjang' => 'SD',
            'status_asrama' => false,
            'linked_at' => now(),
        ]);

        $this->assertSame(36, strlen($tautan->id));
        $this->assertDatabaseHas('wali_anak', ['id' => $tautan->id, 'status' => 'aktif']);
        $this->assertArrayNotHasKey('core_student_id', $tautan->fresh()->toArray());
        $this->assertCount(1, $wali->anak()->aktif()->get());
    }
}