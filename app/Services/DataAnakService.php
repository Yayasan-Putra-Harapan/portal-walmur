<?php

namespace App\Services;

use App\Models\WaliAnak;
use App\Models\WaliUser;
use App\Services\Sumber\CoreClient;
use App\Services\Sumber\SumberTidakTersedia;
use Illuminate\Support\Facades\Cache;

class DataAnakService
{
    private const TTL = 3600; // profil dan relasi dari Core Platform: 1 jam

    public function __construct(private CoreClient $core)
    {
    }

    public static function kunci(WaliUser $wali): string
    {
        return 'anak-wali:'.$wali->id;
    }

    /** Tautan aktif milik wali, dilengkapi nama dan kelas dari Core. Id siswa asli tidak ikut keluar. */
    public function daftar(WaliUser $wali): array
    {
        $profil = $this->profil($wali); // null bila Core tidak tersedia dan tidak ada cache

        return $wali->anak()->aktif()->orderBy('linked_at')->get()
            ->map(fn (WaliAnak $t) => [
                'id' => $t->id,
                'nama' => $profil[$t->core_student_id]['nama'] ?? null,
                'kelas' => $profil[$t->core_student_id]['kelas'] ?? null,
                'jenjang' => $t->jenjang,
                'status_asrama' => $t->status_asrama,
            ])
            ->all();
    }

    private function profil(WaliUser $wali): ?array
    {
        $kunci = self::kunci($wali);

        if (($ada = Cache::get($kunci)) !== null) {
            return $ada;
        }

        try {
            $anak = $this->core->daftarAnak($wali->core_guardian_id);
        } catch (SumberTidakTersedia) {
            return null;
        }

        $profil = collect($anak)->keyBy('student_id')->all();

        $this->verifikasiUlang($wali, $profil);
        Cache::put($kunci, $profil, self::TTL);

        return $profil;
    }

    /** Perbarui profil tampilan, dan cabut tautan yang relasinya sudah hilang di Core Platform. */
    private function verifikasiUlang(WaliUser $wali, array $profil): void
    {
        foreach ($wali->anak()->aktif()->get() as $tautan) {
            $p = $profil[$tautan->core_student_id] ?? null;

            if ($p === null) {
                $tautan->update(['status' => 'dicabut', 'last_verified_at' => now()]);

                continue;
            }

            $tautan->update([
                'jenjang' => $p['jenjang'],
                'status_asrama' => $p['status_asrama'],
                'last_verified_at' => now(),
            ]);
        }
    }
}