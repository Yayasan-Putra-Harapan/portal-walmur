<?php

/**
 * Tiruan API Humas untuk pengembangan.
 * Jalankan: php -S 127.0.0.1:9200 mock-api/humas.php
 *
 * Endpoint:
 *   POST /api/v1/tiket               -> buat tiket (201: ticket_id, msg_id)
 *   POST /api/v1/tiket/{id}/pesan    -> tambah pesan (201: msg_id)
 *   GET  /api/v1/tiket/{id}          -> lihat tiket yang tersimpan (untuk cek manual)
 *   GET  /api/v1/status              -> cek koneksi
 *
 * Mode (mock-api/mode-humas.json): {"mode": ""} normal, "down" -> 503.
 * Data tersimpan di mock-api/humas-data.json supaya tahan restart.
 */

const TOKEN = 'token-uji-humas';

$dataFile = __DIR__.'/humas-data.json';
$modeFile = __DIR__.'/mode-humas.json';

$jawab = function (int $kode, array $isi): void {
    http_response_code($kode);
    header('Content-Type: application/json');
    echo json_encode($isi, JSON_UNESCAPED_SLASHES);
    exit;
};

$mode = is_file($modeFile) ? (json_decode((string) file_get_contents($modeFile), true)['mode'] ?? '') : '';
if ($mode === 'down') {
    $jawab(503, ['galat' => 'layanan_tidak_tersedia']);
}

$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if ($auth !== 'Bearer '.TOKEN) {
    $jawab(401, ['galat' => 'token_tidak_valid']);
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
$metode = $_SERVER['REQUEST_METHOD'];

$data = is_file($dataFile) ? (json_decode((string) file_get_contents($dataFile), true) ?: []) : [];
$data += ['tiket' => [], 'idem' => [], 'urut' => 0];

$simpan = function () use (&$data, $dataFile): void {
    file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
};

$body = json_decode((string) file_get_contents('php://input'), true) ?: [];

// --- cek koneksi dari portal ---
if ($metode === 'GET' && $path === '/api/v1/status') {
    $jawab(200, ['status' => 'ok', 'layanan' => 'humas']);
}

// --- buat tiket ---
if ($metode === 'POST' && $path === '/api/v1/tiket') {
    foreach (['client_msg_id', 'kategori', 'judul', 'isi', 'wali_ref'] as $k) {
        if (empty($body[$k]) || ! is_string($body[$k])) {
            $jawab(422, ['galat' => 'field_tidak_lengkap', 'field' => $k]);
        }
    }

    // idempoten: client_msg_id yang sama mengembalikan jawaban yang sama
    if (isset($data['idem'][$body['client_msg_id']])) {
        $jawab(200, $data['idem'][$body['client_msg_id']]);
    }

    $n = ++$data['urut'];
    $ticketId = sprintf('HT-%05d', $n);
    $msgId = sprintf('HM-%05d-1', $n);

    $data['tiket'][$ticketId] = [
        'ticket_id' => $ticketId,
        'kategori' => $body['kategori'],
        'judul' => $body['judul'],
        'wali_ref' => $body['wali_ref'],
        'anak_ref' => $body['anak_ref'] ?? null,
        'status' => 'baru',
        'pesan' => [[
            'msg_id' => $msgId,
            'dari' => 'wali',
            'isi' => $body['isi'],
            'lampiran' => $body['lampiran'] ?? [],
        ]],
    ];
    $hasil = ['ticket_id' => $ticketId, 'msg_id' => $msgId];
    $data['idem'][$body['client_msg_id']] = $hasil;
    $simpan();

    $jawab(201, $hasil);
}

// --- tambah pesan ---
if ($metode === 'POST' && preg_match('#^/api/v1/tiket/([A-Za-z0-9-]+)/pesan$#', $path, $m)) {
    $ticketId = $m[1];
    if (! isset($data['tiket'][$ticketId])) {
        $jawab(404, ['galat' => 'tiket_tidak_ditemukan']);
    }
    foreach (['client_msg_id', 'isi'] as $k) {
        if (empty($body[$k]) || ! is_string($body[$k])) {
            $jawab(422, ['galat' => 'field_tidak_lengkap', 'field' => $k]);
        }
    }
    if (isset($data['idem'][$body['client_msg_id']])) {
        $jawab(200, $data['idem'][$body['client_msg_id']]);
    }

    $urut = count($data['tiket'][$ticketId]['pesan']) + 1;
    $msgId = sprintf('%s-%d', str_replace('HT-', 'HM-', $ticketId), $urut);
    $data['tiket'][$ticketId]['pesan'][] = [
        'msg_id' => $msgId,
        'dari' => 'wali',
        'isi' => $body['isi'],
        'lampiran' => $body['lampiran'] ?? [],
    ];
    $hasil = ['msg_id' => $msgId];
    $data['idem'][$body['client_msg_id']] = $hasil;
    $simpan();

    $jawab(201, $hasil);
}

// --- lihat tiket ---
if ($metode === 'GET' && preg_match('#^/api/v1/tiket/([A-Za-z0-9-]+)$#', $path, $m)) {
    if (! isset($data['tiket'][$m[1]])) {
        $jawab(404, ['galat' => 'tiket_tidak_ditemukan']);
    }
    $jawab(200, $data['tiket'][$m[1]]);
}

$jawab(404, ['galat' => 'tidak_ditemukan']);