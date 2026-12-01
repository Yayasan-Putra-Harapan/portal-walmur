<?php

// Tiruan SIA, LMS, Sistem Keuangan, dan Siboard untuk pengembangan. Bukan bagian aplikasi.
// Jalankan dari akar proyek: php -S 127.0.0.1:9100 mock-api/sumber.php
// Gangguan per sumber diatur di mock-api/mode-sumber.json (tanpa restart):
//   "" = normal | "down" = 503 | "salah-id" = student_id berbeda | "rusak" = isi tidak lengkap

header('Content-Type: application/json');

const TOKEN = [
    'sia' => 'token-uji-sia',
    'lms' => 'token-uji-lms',
    'keuangan' => 'token-uji-keuangan',
    'siboard' => 'token-uji-siboard',
];

const JENIS = [
    'sia' => 'akademik',
    'lms' => 'perkembangan',
    'keuangan' => 'spp',
    'siboard' => 'asrama',
];

function jawab(int $status, array $isi): never
{
    http_response_code($status);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE);
    exit;
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Cek koneksi dari portal: GET /{sumber}/api/v1/status (tetap memeriksa token)
if (preg_match('#^/(sia|lms|keuangan|siboard)/api/v1/status$#', $path, $s)) {
    if (! hash_equals('Bearer '.TOKEN[$s[1]], $_SERVER['HTTP_AUTHORIZATION'] ?? '')) {
        jawab(401, ['kode' => 'tidak_berwenang']);
    }
    jawab(200, ['status' => 'ok', 'layanan' => $s[1]]);
}

if (! preg_match('#^/(sia|lms|keuangan|siboard)/api/v1/siswa/([A-Za-z0-9-]+)/([a-z]+)$#', $path, $m)
    || JENIS[$m[1]] !== $m[3]) {
    jawab(404, ['kode' => 'rute_tidak_ada']);
}

[, $sumber, $id] = $m;

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jawab(405, ['kode' => 'metode_tidak_diizinkan']);
}

if (! hash_equals('Bearer '.TOKEN[$sumber], $_SERVER['HTTP_AUTHORIZATION'] ?? '')) {
    jawab(401, ['kode' => 'tidak_berwenang']);
}

$pengaturan = json_decode((string) @file_get_contents(__DIR__.'/mode-sumber.json'), true) ?: [];
$mode = $pengaturan[$sumber] ?? '';

if ($mode === 'down') {
    jawab(503, ['kode' => 'layanan_mati']);
}

$akademik = fn (string $id, int $dasar, int $poin, array $catatan) => [
    'student_id' => $id,
    'periode' => '2026/2027 Ganjil',
    'nilai' => [
        ['mapel' => 'Matematika', 'uts' => $dasar + 5, 'uas' => $dasar + 8],
        ['mapel' => 'Bahasa Indonesia', 'uts' => $dasar, 'uas' => $dasar + 3],
        ['mapel' => 'IPA', 'uts' => $dasar - 2, 'uas' => $dasar + 1],
    ],
    'presensi' => ['hadir' => 52, 'izin' => 2, 'sakit' => 1, 'alpa' => 0],
    'kedisiplinan' => ['poin' => $poin, 'catatan' => $catatan],
    'rapor' => [['tahun_ajaran' => '2025/2026', 'tersedia' => true]],
];

$spp = fn (string $id, bool $menunggak) => [
    'student_id' => $id,
    'tagihan' => [
        ['periode' => '2026-10', 'jumlah' => 350000, 'status' => 'lunas', 'jatuh_tempo' => '2026-10-10'],
        ['periode' => '2026-11', 'jumlah' => 350000, 'status' => $menunggak ? 'belum_lunas' : 'lunas', 'jatuh_tempo' => '2026-11-10'],
    ],
    'total_tunggakan' => $menunggak ? 350000 : 0,
];

$data = [
    'akademik' => [
        'S-101' => $akademik('S-101', 80, 0, []),
        'S-102' => $akademik('S-102', 76, 2, ['Terlambat 1 kali pada 3 November 2026']),
        'S-301' => $akademik('S-301', 84, 0, []),
    ],
    'perkembangan' => [
        'S-201' => [
            'student_id' => 'S-201',
            'periode' => 'Semester Ganjil 2026/2027',
            'capaian' => [
                ['aspek' => 'Bahasa', 'tingkat' => 'Berkembang Sesuai Harapan', 'catatan' => 'Mulai menceritakan kegiatan sehari-hari.'],
                ['aspek' => 'Motorik Halus', 'tingkat' => 'Mulai Berkembang', 'catatan' => 'Sedang belajar memegang gunting.'],
            ],
            'jadwal' => [
                ['hari' => 'Senin', 'kegiatan' => 'Mengenal huruf'],
                ['hari' => 'Selasa', 'kegiatan' => 'Seni dan mewarnai'],
                ['hari' => 'Rabu', 'kegiatan' => 'Bermain di luar kelas'],
            ],
        ],
    ],
    'spp' => [
        'S-101' => $spp('S-101', true),
        'S-102' => $spp('S-102', false),
        'S-201' => $spp('S-201', false),
        'S-301' => $spp('S-301', false),
    ],
    'asrama' => [
        'S-102' => [
            'student_id' => 'S-102',
            'kamar' => 'Asrama Putra A-12',
            'aktivitas' => [
                ['tanggal' => '2026-11-15', 'jenis' => 'Kegiatan', 'keterangan' => 'Kerja bakti asrama'],
                ['tanggal' => '2026-11-14', 'jenis' => 'Perizinan', 'keterangan' => 'Izin pulang akhir pekan disetujui'],
            ],
        ],
    ],
];

$isi = $data[JENIS[$sumber]][$id] ?? null;

if ($isi === null) {
    jawab(404, ['kode' => 'tidak_ditemukan']);
}

if ($mode === 'rusak') {
    jawab(200, ['student_id' => $id]);
}

if ($mode === 'salah-id') {
    $isi['student_id'] = 'S-999';
}

jawab(200, $isi);