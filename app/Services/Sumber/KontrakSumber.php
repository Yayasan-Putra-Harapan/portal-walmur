<?php

namespace App\Services\Sumber;

use InvalidArgumentException;

/**
 * Bentuk respons yang kita terima dari tiap sumber. Hanya kunci yang tertulis di sini yang
 * diteruskan ke halaman (field lain dibuang). Ini USULAN, harus disepakati dengan tim sumber.
 */
class KontrakSumber
{
    /** @return array{sumber: string, path: string, ttl: int, aturan: array} */
    public static function untuk(string $jenis): array
    {
        return match ($jenis) {
            'akademik' => [
                'sumber' => 'sia',
                'path' => '/api/v1/siswa/%s/akademik',
                'ttl' => 600,
                'aturan' => [
                    'student_id' => ['required', 'string'],
                    'periode' => ['required', 'string', 'max:50'],
                    'nilai' => ['present', 'array', 'max:60'],
                    'nilai.*.mapel' => ['required', 'string', 'max:100'],
                    'nilai.*.uts' => ['nullable', 'numeric', 'between:0,100'],
                    'nilai.*.uas' => ['nullable', 'numeric', 'between:0,100'],
                    'presensi.hadir' => ['required', 'integer', 'min:0'],
                    'presensi.izin' => ['required', 'integer', 'min:0'],
                    'presensi.sakit' => ['required', 'integer', 'min:0'],
                    'presensi.alpa' => ['required', 'integer', 'min:0'],
                    'kedisiplinan.poin' => ['required', 'integer', 'min:0'],
                    'kedisiplinan.catatan' => ['present', 'array', 'max:50'],
                    'kedisiplinan.catatan.*' => ['string', 'max:300'],
                    'rapor' => ['present', 'array', 'max:20'],
                    'rapor.*.tahun_ajaran' => ['required', 'string', 'max:20'],
                    'rapor.*.tersedia' => ['required', 'boolean'],
                ],
            ],
            'perkembangan' => [
                'sumber' => 'lms',
                'path' => '/api/v1/siswa/%s/perkembangan',
                'ttl' => 600,
                'aturan' => [
                    'student_id' => ['required', 'string'],
                    'periode' => ['required', 'string', 'max:50'],
                    'capaian' => ['present', 'array', 'max:30'],
                    'capaian.*.aspek' => ['required', 'string', 'max:100'],
                    'capaian.*.tingkat' => ['required', 'string', 'max:100'],
                    'capaian.*.catatan' => ['nullable', 'string', 'max:500'],
                    'jadwal' => ['present', 'array', 'max:50'],
                    'jadwal.*.hari' => ['required', 'string', 'max:20'],
                    'jadwal.*.kegiatan' => ['required', 'string', 'max:200'],
                ],
            ],
            'spp' => [
                'sumber' => 'keuangan',
                'path' => '/api/v1/siswa/%s/spp',
                'ttl' => 120,
                'aturan' => [
                    'student_id' => ['required', 'string'],
                    'tagihan' => ['present', 'array', 'max:60'],
                    'tagihan.*.periode' => ['required', 'date_format:Y-m'],
                    'tagihan.*.jumlah' => ['required', 'integer', 'min:0'],
                    'tagihan.*.status' => ['required', 'in:lunas,belum_lunas'],
                    'tagihan.*.jatuh_tempo' => ['required', 'date_format:Y-m-d'],
                    'total_tunggakan' => ['required', 'integer', 'min:0'],
                ],
            ],
            'asrama' => [
                'sumber' => 'siboard',
                'path' => '/api/v1/siswa/%s/asrama',
                'ttl' => 600,
                'aturan' => [
                    'student_id' => ['required', 'string'],
                    'kamar' => ['nullable', 'string', 'max:100'],
                    'aktivitas' => ['present', 'array', 'max:50'],
                    'aktivitas.*.tanggal' => ['required', 'date_format:Y-m-d'],
                    'aktivitas.*.jenis' => ['required', 'string', 'max:50'],
                    'aktivitas.*.keterangan' => ['required', 'string', 'max:300'],
                ],
            ],
            default => throw new InvalidArgumentException("Jenis data tidak dikenal: {$jenis}"),
        };
    }
}