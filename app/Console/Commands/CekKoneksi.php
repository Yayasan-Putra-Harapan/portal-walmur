<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Memeriksa sambungan portal ke setiap sistem mitra lewat GET /api/v1/status.
 * Dipakai saat memasang atau mengganti alamat API (tiruan ke asli).
 * Token tidak pernah ditampilkan.
 */
class CekKoneksi extends Command
{
    protected $signature = 'portal:cek-koneksi';

    protected $description = 'Periksa sambungan ke Core, SIA, LMS, Keuangan, Siboard, dan Humas';

    public const SISTEM = [
        'core' => 'Core Platform',
        'sia' => 'SIA (akademik)',
        'lms' => 'LMS (perkembangan PAUD)',
        'keuangan' => 'Keuangan (SPP)',
        'siboard' => 'Siboard (asrama)',
        'humas' => 'Humas (keluhan)',
    ];

    public function handle(): int
    {
        $baris = [];
        $gagal = 0;

        foreach (self::SISTEM as $kunci => $nama) {
            [$ok, $hasil, $waktu] = $this->periksa($kunci);
            $gagal += $ok ? 0 : 1;
            $baris[] = [$nama, config("services.{$kunci}.url") ?: '-', $hasil, $waktu];
        }

        $this->table(['Sistem', 'Alamat', 'Hasil', 'Waktu'], $baris);

        $this->periksaWebhook() || $gagal++;

        if ($gagal > 0) {
            $this->error("{$gagal} pemeriksaan belum lolos. Periksa alamat dan token di .env, lalu jalankan: php artisan config:clear");

            return self::FAILURE;
        }

        $this->info('Semua sistem terhubung.');

        return self::SUCCESS;
    }

    /** @return array{0: bool, 1: string, 2: string} */
    private function periksa(string $kunci): array
    {
        $url = config("services.{$kunci}.url");
        $token = config("services.{$kunci}.token");

        if (! $url) {
            return [false, 'Alamat belum diatur', '-'];
        }

        if (! $token) {
            return [false, 'Token belum diatur', '-'];
        }

        $mulai = microtime(true);

        try {
            $respons = Http::baseUrl($url)
                ->withToken($token)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(8)
                ->get(config("services.{$kunci}.status_path") ?: '/api/v1/status');
        } catch (ConnectionException) {
            return [false, 'Tidak dapat dihubungi', '-'];
        }

        $waktu = (int) round((microtime(true) - $mulai) * 1000).' ms';

        return match (true) {
            $respons->successful() => [true, 'Terhubung', $waktu],
            in_array($respons->status(), [401, 403], true) => [false, 'Token ditolak ('.$respons->status().')', $waktu],
            $respons->status() === 404 => [false, 'Terhubung, tetapi /api/v1/status belum tersedia', $waktu],
            default => [false, 'Gangguan ('.$respons->status().')', $waktu],
        };
    }

    private function periksaWebhook(): bool
    {
        $rahasia = (string) config('services.humas.webhook_secret');
        $alamat = route('webhook.humas');

        if (strlen($rahasia) < 32) {
            $this->warn("Webhook Humas ({$alamat}): HUMAS_WEBHOOK_SECRET kosong atau kurang dari 32 karakter.");

            return false;
        }

        $this->line("Webhook Humas siap menerima di {$alamat}");

        return true;
    }
}
