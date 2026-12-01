<?php

// Tiruan Core Platform untuk pengembangan dan pengujian. Bukan bagian aplikasi produksi.
// Jalankan dari root proyek: php -S 127.0.0.1:9000 mock-api/index.php

const TOKEN = 'token-uji-core';

// Kata sandi uji (khusus pengembangan): WaliSatu#2026, WaliDua#2026, WaliTiga#2026, WaliEmpat#2026.
// Core asli WAJIB menyimpan hash seperti ini, bukan kata sandi asli.
$wali = [
    'G-001' => ['nama' => 'Budi Santoso',  'email' => 'wali.satu@example.test',     'aktif' => true,  'sandi' => '$2y$10$yRkD5kmC16pRlo.BxoUowuEVd6OyCVBAQQnK1lnALXaeSrXHLhTQG'],
    'G-002' => ['nama' => 'Siti Rahayu',   'email' => 'wali.dua@example.test',      'aktif' => true,  'sandi' => '$2y$10$tYfqihpcftz1mVBrKq1DdOqKuAxPbIz3NZkdY.UayZ6rYHWX7aXCi'],
    'G-003' => ['nama' => 'Agus Prasetyo', 'email' => 'wali.tiga@example.test',     'aktif' => true,  'sandi' => '$2y$10$DSUgr1IN71L.iW6owzcCGuAOPNntw1IGrcnSdOQJguEQTFqjyXPgC'],
    'G-004' => ['nama' => 'Rina Wulandari', 'email' => 'wali.nonaktif@example.test', 'aktif' => false, 'sandi' => '$2y$10$B8I3GdoOv7DDcEVHW6y/M.uuP5pVZScIlnNkHeutnN1JV7WwLMSVu'],
];

// Kunci = NIK uji (bukan data nyata). 'wali' = wali yang berelasi dengan siswa itu.
$siswa = [
    '0000000000000101' => ['student_id' => 'S-101', 'nama' => 'Ani Santoso',   'jenjang' => 'SD',   'kelas' => '4A',       'status_asrama' => false, 'wali' => ['G-001']],
    '0000000000000102' => ['student_id' => 'S-102', 'nama' => 'Doni Santoso',  'jenjang' => 'SMP',  'kelas' => '8B',       'status_asrama' => true,  'wali' => ['G-001', 'G-002']],
    '0000000000000201' => ['student_id' => 'S-201', 'nama' => 'Putri Rahayu',  'jenjang' => 'PAUD', 'kelas' => 'B1',       'status_asrama' => false, 'wali' => ['G-002']],
    '0000000000000301' => ['student_id' => 'S-301', 'nama' => 'Rian Prasetyo', 'jenjang' => 'SMA',  'kelas' => '11 IPA 2', 'status_asrama' => false, 'wali' => ['G-003']],
];

function jawab(int $status, array $isi): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($isi, JSON_UNESCAPED_UNICODE);
    exit;
}

// Simulasi gangguan: MOCK_MODE=down (503) atau MOCK_MODE=slow (lambat 15 detik).
$mode = getenv('MOCK_MODE') ?: 'normal';
if ($mode === 'down') {
    jawab(503, ['kode' => 'layanan_mati']);
}
if ($mode === 'slow') {
    sleep(15);
}

$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (! hash_equals('Bearer '.TOKEN, $auth)) {
    jawab(401, ['kode' => 'token_salah']);
}

$metode = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$body = json_decode(file_get_contents('php://input'), true) ?: [];

// Cek koneksi dari portal (php artisan portal:cek-koneksi)
if ($metode === 'GET' && $path === '/core/api/v1/status') {
    jawab(200, ['status' => 'ok', 'layanan' => 'core']);
}

// Masuk wali: email + kata sandi diperiksa di sini, portal hanya meneruskan.
if ($metode === 'POST' && $path === '/core/api/v1/wali/autentikasi') {
    $email = strtolower(trim((string) ($body['email'] ?? '')));
    $sandi = (string) ($body['password'] ?? '');

    foreach ($wali as $id => $data) {
        if ($data['email'] === $email && password_verify($sandi, $data['sandi'])) {
            if (! $data['aktif']) {
                jawab(403, ['kode' => 'akun_nonaktif']);
            }
            jawab(200, ['guardian_id' => $id, 'nama' => $data['nama']]);
        }
    }

    // Email tidak ada dan kata sandi salah dijawab sama.
    jawab(401, ['kode' => 'kredensial_salah']);
}

if ($metode === 'GET' && preg_match('#^/core/api/v1/wali/([A-Za-z0-9-]+)/anak$#', $path, $m)) {
    $daftar = [];
    foreach ($siswa as $s) {
        if (in_array($m[1], $s['wali'], true)) {
            $daftar[] = [
                'student_id' => $s['student_id'],
                'nama' => $s['nama'],
                'jenjang' => $s['jenjang'],
                'kelas' => $s['kelas'],
                'status_asrama' => $s['status_asrama'],
            ];
        }
    }
    jawab(200, ['anak' => $daftar]);
}

if ($metode === 'POST' && preg_match('#^/core/api/v1/wali/([A-Za-z0-9-]+)/verifikasi-anak$#', $path, $m)) {
    $s = $siswa[(string) ($body['nik'] ?? '')] ?? null;
    if ($s === null || ! in_array($m[1], $s['wali'], true)) {
        jawab(404, ['kode' => 'tidak_cocok']); // tidak membedakan alasan
    }
    jawab(200, [
        'student_id' => $s['student_id'],
        'nama' => $s['nama'],
        'jenjang' => $s['jenjang'],
        'kelas' => $s['kelas'],
        'status_asrama' => $s['status_asrama'],
    ]);
}

jawab(404, ['kode' => 'rute_tidak_ada']);