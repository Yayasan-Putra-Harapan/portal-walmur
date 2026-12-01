<?php

namespace App\Services\Sumber;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

class CoreClient
{
    private const JENJANG = ['PAUD', 'SD', 'SMP', 'SMA'];
    private const KUNCI_ANAK = ['student_id', 'nama', 'jenjang', 'kelas', 'status_asrama'];

    /**
     * Cek email + kata sandi wali ke Core Platform. Kata sandi hanya diteruskan,
     * tidak pernah disimpan atau dicatat portal.
     *
     * @return array{guardian_id: string, nama: string}|null null bila email/kata sandi salah
     */
    public function autentikasiWali(string $email, string $password): ?array
    {
        $respons = $this->kirim('/api/v1/wali/autentikasi', ['email' => $email, 'password' => $password]);

        // 401 = kredensial salah, 403 = akun wali dinonaktifkan di Core. Keduanya dijawab sama.
        if (in_array($respons->status(), [401, 403], true)) {
            return null;
        }

        $data = Arr::only($this->isi($respons, ['guardian_id', 'nama']), ['guardian_id', 'nama']);

        if (! is_string($data['guardian_id']) || $data['guardian_id'] === '' || strlen($data['guardian_id']) > 64
            || ! is_string($data['nama'])) {
            throw new SumberTidakTersedia('Respons Core Platform tidak sesuai skema.');
        }

        return $data;
    }

    /** @return array{student_id: string, nama: string, jenjang: string, kelas: string, status_asrama: bool}|null */
    public function verifikasiAnak(string $guardianId, string $nik): ?array
    {
        $respons = $this->kirim('/api/v1/wali/'.rawurlencode($guardianId).'/verifikasi-anak', ['nik' => $nik]);

        if ($respons->status() === 404) {
            return null;
        }

        return $this->periksaAnak($this->isi($respons));
    }

    /** Semua anak yang berelasi dengan wali ini di Core Platform. */
    public function daftarAnak(string $guardianId): array
    {
        $respons = $this->dapatkan('/api/v1/wali/'.rawurlencode($guardianId).'/anak');
        $data = $this->isi($respons, ['anak']);

        if (! is_array($data['anak'])) {
            throw new SumberTidakTersedia('Respons Core Platform tidak lengkap.');
        }

        return array_map(fn ($anak) => $this->periksaAnak($anak), array_values($data['anak']));
    }

    private function http(): PendingRequest
    {
        $url = config('services.core.url');
        $token = config('services.core.token');

        // Konfigurasi kosong dianggap layanan tidak tersedia, bukan error 500.
        if (! is_string($url) || $url === '' || ! is_string($token) || $token === '') {
            throw new SumberTidakTersedia('Konfigurasi Core Platform belum lengkap.');
        }

        return Http::baseUrl($url)
            ->withToken($token)
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(8);
    }

    // POST tidak diulang otomatis (blueprint hanya mengulang GET).
    private function kirim(string $path, array $body): Response
    {
        try {
            return $this->http()->post($path, $body);
        } catch (ConnectionException $e) {
            throw new SumberTidakTersedia('Core Platform tidak dapat dihubungi.', 0, $e);
        }
    }

    // GET diulang satu kali bila gagal (total dua percobaan).
    private function dapatkan(string $path): Response
    {
        try {
            return $this->http()->retry(2, 200, throw: false)->get($path);
        } catch (ConnectionException $e) {
            throw new SumberTidakTersedia('Core Platform tidak dapat dihubungi.', 0, $e);
        }
    }

    private function isi(Response $respons, array $kunci = []): array
    {
        if (! $respons->successful()) {
            throw new SumberTidakTersedia('Core Platform menjawab status '.$respons->status().'.');
        }

        $data = $respons->json();

        if (! is_array($data) || count(array_diff($kunci, array_keys($data))) > 0) {
            throw new SumberTidakTersedia('Respons Core Platform tidak lengkap.');
        }

        return $data;
    }

    private function periksaAnak(mixed $anak): array
    {
        if (! is_array($anak) || count(array_diff(self::KUNCI_ANAK, array_keys($anak))) > 0) {
            throw new SumberTidakTersedia('Respons Core Platform tidak lengkap.');
        }

        $anak = Arr::only($anak, self::KUNCI_ANAK);

        if (! is_string($anak['student_id']) || $anak['student_id'] === ''
            || ! in_array($anak['jenjang'], self::JENJANG, true)
            || ! is_bool($anak['status_asrama'])) {
            throw new SumberTidakTersedia('Respons Core Platform tidak sesuai skema.');
        }

        return $anak;
    }
}