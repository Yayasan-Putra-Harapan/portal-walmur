<?php

namespace App\Services;

use App\Models\WaliAnak;

class MenuAnak
{
    /** Jenis data yang boleh dilihat untuk satu tautan. Server yang menentukan, bukan klien. */
    public static function jenisData(WaliAnak $tautan): array
    {
        return match ($tautan->jenjang) {
            'PAUD' => ['perkembangan', 'spp'],
            'SD' => ['akademik', 'spp'],
            'SMP', 'SMA' => $tautan->status_asrama
                ? ['akademik', 'spp', 'asrama']
                : ['akademik', 'spp'],
            default => [],
        };
    }

        /** Jenis data untuk menu Akademik: LMS (perkembangan) untuk PAUD, SIA untuk jenjang lain. */
    public static function jenisAkademik(WaliAnak $tautan): string
    {
        return $tautan->jenjang === 'PAUD' ? 'perkembangan' : 'akademik';
    }

    public static function mengizinkan(WaliAnak $tautan, string $jenis): bool
    {
        return in_array($jenis, self::jenisData($tautan), true);
    }
}