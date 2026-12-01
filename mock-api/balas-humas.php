<?php

/**
 * Meniru Humas yang membalas lewat webhook portal.
 *
 * Pakai:
 *   php mock-api/balas-humas.php HT-00001 "Sudah kami tindak lanjuti."
 *   php mock-api/balas-humas.php HT-00001 "Selesai ya." selesai
 *   php mock-api/balas-humas.php HT-00001 "Coba tembus." --salah      (tanda tangan salah)
 *   php mock-api/balas-humas.php HT-00001 "Coba ulang." --lama        (timestamp 10 menit lalu)
 *   php mock-api/balas-humas.php HT-00001 "Ulang." --msg=HM-00001-9   (pakai ID pesan tertentu)
 *   php mock-api/balas-humas.php HT-00001 "Terlewat." --tanpa-webhook (webhook "gagal"; ambil lewat humas:sinkron)
 *
 * Kunci dibaca dari HUMAS_WEBHOOK_SECRET di .env proyek.
 */

$argv = $_SERVER['argv'];
array_shift($argv);

$opsi = ['salah' => false, 'lama' => false, 'msg' => null, 'tanpaWebhook' => false];
$posisi = [];
foreach ($argv as $arg) {
    if ($arg === '--tanpa-webhook') {
        $opsi['tanpaWebhook'] = true;
    } elseif ($arg === '--salah') {
        $opsi['salah'] = true;
    } elseif ($arg === '--lama') {
        $opsi['lama'] = true;
    } elseif (str_starts_with($arg, '--msg=')) {
        $opsi['msg'] = substr($arg, 6);
    } else {
        $posisi[] = $arg;
    }
}

[$ticketId, $isi, $status] = [$posisi[0] ?? null, $posisi[1] ?? null, $posisi[2] ?? null];
if (! $ticketId || ! $isi) {
    fwrite(STDERR, "Pakai: php mock-api/balas-humas.php <HT-id> \"isi balasan\" [status] [--salah] [--lama] [--msg=ID]\n");
    exit(1);
}

$env = @file(__DIR__.'/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
$secret = '';
$url = 'http://127.0.0.1:8000';
foreach ($env as $baris) {
    if (str_starts_with($baris, 'HUMAS_WEBHOOK_SECRET=')) {
        $secret = trim(substr($baris, 21), " \t\"'");
    }
    if (str_starts_with($baris, 'APP_URL=')) {
        $url = rtrim(trim(substr($baris, 8), " \t\"'"), '/');
    }
}
if ($secret === '') {
    fwrite(STDERR, "HUMAS_WEBHOOK_SECRET belum ada di .env\n");
    exit(1);
}

$payload = [
    'humas_ticket_id' => $ticketId,
    'humas_msg_id' => $opsi['msg'] ?? sprintf('HM-BALAS-%s', bin2hex(random_bytes(4))),
    'isi' => $isi,
    'dikirim_pada' => date('c'),
];
if ($status) {
    $payload['status'] = $status;
}

// Catat balasan di data tiruan Humas, supaya polling cadangan (humas:sinkron) bisa menemukannya.
// Kiriman uji serangan (--salah, --lama) tidak dicatat karena bukan balasan sungguhan.
$dataFile = __DIR__.'/humas-data.json';
$data = is_file($dataFile) ? (json_decode((string) file_get_contents($dataFile), true) ?: []) : [];
if (! $opsi['salah'] && ! $opsi['lama'] && isset($data['tiket'][$ticketId])) {
    $t = &$data['tiket'][$ticketId];
    if (! in_array($payload['humas_msg_id'], array_column($t['pesan'], 'msg_id'), true)) {
        $t['pesan'][] = ['msg_id' => $payload['humas_msg_id'], 'dari' => 'humas', 'isi' => $isi];
    }
    $t['status'] = $status ?: ($t['status'] === 'baru' ? 'diproses' : $t['status']);
    unset($t);
    file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

if ($opsi['tanpaWebhook']) {
    echo "Disimpan di Humas TANPA webhook: {$payload['humas_msg_id']} ke {$ticketId}\n";
    echo "Jalankan: php artisan humas:sinkron\n";
    exit(0);
}

$body = json_encode($payload, JSON_UNESCAPED_SLASHES);
$ts = (string) (time() - ($opsi['lama'] ? 600 : 0));
$tanda = hash_hmac('sha256', $ts.'.'.$body, $opsi['salah'] ? 'kunci-salah' : $secret);

$ctx = stream_context_create(['http' => [
    'method' => 'POST',
    'header' => implode("\r\n", [
        'Content-Type: application/json',
        'Accept: application/json',
        'X-Humas-Timestamp: '.$ts,
        'X-Humas-Signature: '.$tanda,
    ]),
    'content' => $body,
    'ignore_errors' => true,
    'timeout' => 10,
]]);

$respons = @file_get_contents($url.'/webhook/humas', false, $ctx);
$statusBaris = $http_response_header[0] ?? 'tidak ada respons (portal tidak jalan?)';

echo "Kirim : {$payload['humas_msg_id']} ke {$ticketId}\n";
echo "Hasil : {$statusBaris}\n";
echo "Isi   : ".($respons === false ? '-' : $respons)."\n";