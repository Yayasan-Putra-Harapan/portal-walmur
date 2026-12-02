<?php

namespace App\Services\Sumber;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class CoreClient
{
    private const MAKS_HALAMAN = 100;

    /**
     * Cek email + kata sandi wali ke MDM (POST /api/v1/auth/login). Kata sandi hanya
     * diteruskan, tidak pernah disimpan atau dicatat portal.
     *
     * @return array{guardian_id: string, nama: string}|null null bila kredensial salah, nonaktif, atau bukan akun wali
     */
    public function autentikasiWali(string $email, string $password): ?array
    {
        $respons = $this->kirimTanpaToken('/api/v1/auth/login', [
            'login' => $email,
            'password' => $password,
            'device_name' => 'portal-walmur',
        ]);

        // 401 = kredensial salah, 403 = akun dinonaktifkan di MDM. Keduanya dijawab sama.
        if (in_array($respons->status(), [401, 403], true)) {
            return null;
        }

        if (! $respons->successful()) {
            throw new SumberTidakTersedia('Core Platform menjawab status '.$respons->status().'.');
        }

        $json = $respons->json();
        $user = is_array($json) ? ($json['data']['user'] ?? null) : null;

        if (! is_array($user) || ! array_key_exists('orang_tua_id', $user)) {
            throw new SumberTidakTersedia('Respons Core Platform tidak lengkap.');
        }

        // Akun nonaktif atau akun selain orang tua/wali tidak diizinkan masuk portal wali.
        if (($user['is_aktif'] ?? true) === false || $user['orang_tua_id'] === null || $user['orang_tua_id'] === '') {
            return null;
        }

        $guardianId = (string) $user['orang_tua_id'];
        $nama = $user['name'] ?? null;

        if (strlen($guardianId) > 64 || ! is_string($nama)) {
            throw new SumberTidakTersedia('Respons Core Platform tidak sesuai skema.');
        }

        $this->cabutTokenSementara($json['data']['token'] ?? null);

        return [
            'guardian_id' => $guardianId,
            'nama' => $nama,
        ];
    }

    /** @return array{student_id: string, nama: string, jenjang: string, kelas: string, status_asrama: bool}|null */
    public function verifikasiAnak(string $guardianId, string $nik): ?array
    {
        $hasil = $this->ambilSiswa($guardianId, ['nik' => $nik], $nik);

        return $hasil[0] ?? null;
    }

    /** Semua anak aktif yang berelasi dengan wali ini di MDM. */
    public function daftarAnak(string $guardianId): array
    {
        return $this->ambilSiswa($guardianId);
    }

    private function ambilSiswa(string $guardianId, array $query = [], ?string $nik = null): array
    {
        $daftar = [];
        $halaman = 1;

        do {
            $respons = $this->dapatkan('/api/v1/siswa', array_merge($query, [
                'orang_tua_id' => $guardianId,
                'per_page' => 100,
                'page' => $halaman,
            ]));

            if (! $respons->successful()) {
                throw new SumberTidakTersedia('Core Platform menjawab status '.$respons->status().'.');
            }

            $json = $respons->json();
            $items = is_array($json) ? ($json['data'] ?? null) : null;

            if (! is_array($items)) {
                throw new SumberTidakTersedia('Respons Core Platform tidak lengkap.');
            }

            foreach ($items as $siswa) {
                if (! is_array($siswa)) {
                    throw new SumberTidakTersedia('Respons Core Platform tidak lengkap.');
                }

                if ((string) ($siswa['orang_tua_id'] ?? '') !== $guardianId) {
                    continue;
                }

                if (($siswa['status'] ?? 'aktif') !== 'aktif') {
                    continue;
                }

                if ($nik !== null && (string) ($siswa['nik'] ?? '') !== $nik) {
                    continue;
                }

                $daftar[] = $this->petakanSiswa($siswa);

                if ($nik !== null) {
                    return $daftar;
                }
            }

            $halamanAkhir = (int) ($json['meta']['last_page'] ?? 1);
            $halaman++;
        } while ($halaman <= $halamanAkhir && $halaman <= self::MAKS_HALAMAN);

        return $daftar;
    }

    /** @return array{student_id: string, nama: string, jenjang: string, kelas: string, status_asrama: bool} */
    private function petakanSiswa(array $siswa): array
    {
        $id = $siswa['id'] ?? null;
        $nama = $siswa['nama_lengkap'] ?? $siswa['nama'] ?? null;
        $unit = is_array($siswa['unit'] ?? null) ? $siswa['unit'] : [];
        $unitJenjang = strtoupper((string) ($unit['jenjang'] ?? $siswa['jenjang'] ?? ''));
        $namaUnit = (string) ($unit['nama_unit'] ?? '');

        if ((! is_int($id) && ! is_string($id)) || (string) $id === '' || ! is_string($nama)) {
            throw new SumberTidakTersedia('Respons Core Platform tidak lengkap.');
        }

        $jenjang = match ($unitJenjang) {
            'TPA', 'PG', 'TK', 'PAUD' => 'PAUD',
            'SD' => 'SD',
            'SMP' => 'SMP',
            'SMA' => 'SMA',
            'BOARDING' => str_contains(strtoupper($namaUnit), 'SMA') ? 'SMA' : 'SMP',
            default => throw new SumberTidakTersedia('Respons Core Platform tidak sesuai skema.'),
        };

        $statusAsrama = is_bool($siswa['status_asrama'] ?? null)
            ? $siswa['status_asrama']
            : ($unitJenjang === 'BOARDING');

        $kelas = match (true) {
            is_string($siswa['kelas'] ?? null) => $siswa['kelas'],
            is_string($siswa['kelas']['nama_kelas'] ?? null) => $siswa['kelas']['nama_kelas'],
            default => '',
        };

        return [
            'student_id' => (string) $id,
            'nama' => $nama,
            'jenjang' => $jenjang,
            'kelas' => $kelas,
            'status_asrama' => $statusAsrama,
        ];
    }

    private function baseUrl(): string
    {
        $url = config('services.core.url');

        // Konfigurasi kosong dianggap layanan tidak tersedia, bukan error 500.
        if (! is_string($url) || $url === '') {
            throw new SumberTidakTersedia('Konfigurasi Core Platform belum lengkap.');
        }

        return rtrim($url, '/');
    }

    private function http(): PendingRequest
    {
        $url = $this->baseUrl();
        $token = config('services.core.token');

        if (! is_string($token) || $token === '') {
            throw new SumberTidakTersedia('Konfigurasi Core Platform belum lengkap.');
        }

        return Http::baseUrl($url)
            ->withToken($token)
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(8);
    }

    private function kirimTanpaToken(string $path, array $body): Response
    {
        try {
            return Http::baseUrl($this->baseUrl())
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(8)
                ->post($path, $body);
        } catch (ConnectionException $e) {
            throw new SumberTidakTersedia('Core Platform tidak dapat dihubungi.', 0, $e);
        }
    }

    // GET diulang satu kali bila gagal (total dua percobaan).
    private function dapatkan(string $path, array $query = []): Response
    {
        try {
            return $this->http()->retry(2, 200, throw: false)->get($path, $query);
        } catch (ConnectionException $e) {
            throw new SumberTidakTersedia('Core Platform tidak dapat dihubungi.', 0, $e);
        }
    }

    private function cabutTokenSementara(mixed $token): void
    {
        if (! is_string($token) || $token === '') {
            return;
        }

        try {
            Http::baseUrl($this->baseUrl())
                ->withToken($token)
                ->acceptJson()
                ->connectTimeout(2)
                ->timeout(3)
                ->post('/api/v1/auth/logout');
        } catch (\Throwable) {
            // Penutupan token sementara bersifat best-effort.
        }
    }
}