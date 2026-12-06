<?php

namespace App\Services\Sumber;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Pemanggilan MDM (Core Platform) khusus area admin:
 * - masuk admin/superadmin: POST /api/v1/auth/login (kata sandi hanya diteruskan, tidak disimpan);
 * - daftar dan detail guru/karyawan untuk plotting admin: GET /api/v1/karyawan.
 * Dipisah dari CoreClient (yang melayani wali) agar alur wali tidak ikut berubah.
 * Memakai konfigurasi yang sama: CORE_API_URL dan CORE_API_TOKEN.
 */
class MdmAdminClient
{
    private const NAMA_PERANGKAT = 'portal-walmur-admin';
    private const BATAS_HALAMAN = 50;          // pengaman pengulangan halaman
    private const TTL_KARYAWAN = 300;          // daftar karyawan disimpan 5 menit
    private const PER_HALAMAN_TAMPIL = 20;

    /**
     * Periksa login + kata sandi ke MDM. Token yang diterbitkan MDM langsung dicabut
     * karena portal memakai sesinya sendiri.
     *
     * @return array{user_id: string, nama: string, email: ?string, role: string, aktif: bool,
     *               karyawan_id: ?string, karyawan_aktif: bool, nip: ?string, unit: ?string,
     *               orang_tua_id: ?string, nama_wali: ?string}|null null bila login/kata sandi salah atau akun nonaktif
     */
    public function autentikasi(string $login, string $password): ?array
    {
        try {
            $respons = $this->tamu()->post('/api/v1/auth/login', [
                'login' => $login,
                'password' => $password,
                'device_name' => self::NAMA_PERANGKAT,
            ]);
        } catch (ConnectionException $e) {
            throw new SumberTidakTersedia('Core Platform tidak dapat dihubungi.', 0, $e);
        }

        // 401 = salah, 403 = akun nonaktif, 422 = isian tidak diterima. Semuanya dijawab sama.
        if (in_array($respons->status(), [401, 403, 422], true)) {
            return null;
        }

        if (! $respons->successful()) {
            throw new SumberTidakTersedia('Core Platform menjawab status '.$respons->status().'.');
        }

        $user = $respons->json('data.user');

        if (! is_array($user) || ! isset($user['id']) || ! is_scalar($user['id'])) {
            throw new SumberTidakTersedia('Respons Core Platform tidak sesuai skema.');
        }

        $token = $respons->json('data.token');
        if (is_string($token) && $token !== '') {
            $this->cabutToken($token);
        }

        $karyawan = is_array($user['karyawan'] ?? null) ? $user['karyawan'] : null;
        $orangTua = is_array($user['orang_tua'] ?? null) ? $user['orang_tua'] : null;

        return [
            'user_id' => (string) $user['id'],
            'nama' => $this->teks($user['name'] ?? null) ?? '',
            'email' => $this->teks($user['email'] ?? null),
            'role' => strtolower($this->teks($user['role'] ?? null) ?? ''),
            'aktif' => ($user['is_aktif'] ?? true) !== false,
            'karyawan_id' => $this->id($user['karyawan_id'] ?? null) ?? $this->id($karyawan['id'] ?? null),
            'karyawan_aktif' => ($karyawan['is_aktif'] ?? true) !== false,
            'nip' => $this->teks($karyawan['nip'] ?? null),
            'unit' => $this->teks($karyawan['unit']['nama_unit'] ?? null) ?? $this->teks($user['unit']['nama_unit'] ?? null),
            'orang_tua_id' => $this->id($user['orang_tua_id'] ?? null) ?? $this->id($orangTua['id'] ?? null),
            'nama_wali' => $this->teks($orangTua['nama_wali'] ?? null)
                ?? $this->teks($orangTua['nama_ibu'] ?? null)
                ?? $this->teks($orangTua['nama_ayah'] ?? null),
        ];
    }

    /**
     * Cari guru/karyawan di MDM untuk dipilih sebagai admin portal.
     * MDM memisahkan daftar guru (GET /api/v1/guru) dan karyawan (GET /api/v1/karyawan);
     * keduanya memakai KaryawanResource dengan ID yang sama, dan login hanya membawa
     * karyawan_id. Dua daftar digabung (disimpan 5 menit) lalu disaring di portal.
     *
     * @param  string|null  $jenis  'guru', 'karyawan', atau null untuk semua
     * @return array{data: list<array>, berikutnya: bool}
     */
    public function cariKaryawan(string $kata = '', int $halaman = 1, ?string $jenis = null): array
    {
        $semua = Cache::remember('mdm:pegawai', self::TTL_KARYAWAN, function () {
            $hasil = [];

            foreach (['guru' => '/api/v1/guru', 'karyawan' => '/api/v1/karyawan'] as $jenisDaftar => $path) {
                foreach ($this->semuaHalaman($path, boleh404: true) as $baris) {
                    $k = $this->karyawanNormal($baris);

                    // Muncul di daftar guru lebih dulu: tetap dicatat sebagai guru.
                    if ($k && ! isset($hasil[$k['id']])) {
                        $hasil[$k['id']] = $k + ['jenis' => $jenisDaftar];
                    }
                }
            }

            return array_values($hasil);
        });

        if (in_array($jenis, ['guru', 'karyawan'], true)) {
            $semua = array_values(array_filter($semua, fn (array $k) => $k['jenis'] === $jenis));
        }

        $kata = mb_strtolower(trim($kata));
        if ($kata !== '') {
            $semua = array_values(array_filter($semua, fn (array $k) => str_contains(
                mb_strtolower(implode(' ', [$k['nama'], $k['nip'] ?? '', $k['email'] ?? '', $k['unit'] ?? '', $k['jabatan'] ?? ''])),
                $kata
            )));
        }

        usort($semua, fn ($a, $b) => strcasecmp($a['nama'], $b['nama']));

        $mulai = (max(1, $halaman) - 1) * self::PER_HALAMAN_TAMPIL;

        return [
            'data' => array_slice($semua, $mulai, self::PER_HALAMAN_TAMPIL),
            'berikutnya' => count($semua) > $mulai + self::PER_HALAMAN_TAMPIL,
        ];
    }

    /** Satu guru/karyawan dari MDM (dicari di daftar karyawan, lalu guru), atau null bila tidak ada. */
    public function karyawan(string $id): ?array
    {
        foreach (['/api/v1/karyawan/', '/api/v1/guru/'] as $path) {
            $respons = $this->dapatkan($path.rawurlencode($id));

            if ($respons->status() === 404) {
                continue;
            }

            $json = $this->isi($respons);
            $baris = isset($json['data']) && is_array($json['data']) ? $json['data'] : $json;

            return $this->karyawanNormal($baris);
        }

        return null;
    }

    /** Kode jenjang portal dari data unit MDM (PG/TK/KB dianggap PAUD), atau null. */
    public static function jenjangDariUnit(?string $kode): ?string
    {
        $kode = strtoupper(trim((string) $kode));

        return match (true) {
            $kode === '' => null,
            str_starts_with($kode, 'PAUD'), str_starts_with($kode, 'PG'), str_starts_with($kode, 'TK'),
            str_starts_with($kode, 'KB'), str_starts_with($kode, 'PLAYGROUP') => 'PAUD',
            str_starts_with($kode, 'SMP') => 'SMP',
            str_starts_with($kode, 'SMA') => 'SMA',
            str_starts_with($kode, 'SD') => 'SD',
            default => null,
        };
    }

    /**
     * Jumlah seluruh orang tua/wali di MDM, untuk angka cakupan di rekap.
     * Hanya membaca meta.total (satu baris data), disimpan 1 jam.
     * null bila MDM tidak bisa dihubungi atau jawabannya tidak sesuai.
     */
    public function totalOrangTua(): ?int
    {
        $total = Cache::get('mdm:total-orang-tua');
        if (is_int($total)) {
            return $total >= 0 ? $total : null;   // -1 = baru saja gagal, jangan tanya ulang dulu
        }

        try {
            $respons = $this->dapatkan('/api/v1/orang-tua', ['per_page' => 1]);
            $nilai = $respons->successful() ? $respons->json('meta.total') : null;
        } catch (SumberTidakTersedia) {
            $nilai = null;
        }

        if (! is_numeric($nilai) || (int) $nilai < 0) {
            // halaman rekap tidak boleh ikut lambat saat MDM bermasalah
            Cache::put('mdm:total-orang-tua', -1, 300);

            return null;
        }

        Cache::put('mdm:total-orang-tua', (int) $nilai, 3600);

        return (int) $nilai;
    }

    /** Mengambil semua halaman dari endpoint daftar MDM (bentuk paginasi Laravel: data, links, meta). */
    private function semuaHalaman(string $path, array $query = [], bool $boleh404 = false): array
    {
        $hasil = [];
        $halaman = 1;

        do {
            $respons = $this->dapatkan($path, $query + ['per_page' => 100, 'page' => $halaman]);

            // Endpoint yang belum ada di MDM (mis. versi lama tanpa /guru) dianggap daftar kosong.
            if ($boleh404 && $halaman === 1 && $respons->status() === 404) {
                return [];
            }

            $json = $this->isi($respons);
            $data = $json['data'] ?? null;

            if (! is_array($data) || ! array_is_list($data)) {
                throw new SumberTidakTersedia('Respons Core Platform tidak sesuai skema.');
            }

            array_push($hasil, ...$data);
            $terakhir = (int) ($json['meta']['last_page'] ?? 1);
            $halaman++;
        } while ($halaman <= min($terakhir, self::BATAS_HALAMAN));

        return $hasil;
    }

    private function karyawanNormal(mixed $baris): ?array
    {
        if (! is_array($baris) || $this->id($baris['id'] ?? null) === null || $this->teks($baris['nama'] ?? null) === null) {
            return null;
        }

        $unit = is_array($baris['unit'] ?? null) ? $baris['unit'] : [];

        return [
            'id' => $this->id($baris['id']),
            'nama' => $this->teks($baris['nama']),
            'nip' => $this->teks($baris['nip'] ?? null),
            'email' => $this->teks($baris['email'] ?? null),
            'jabatan' => $this->jabatan($baris['roles'] ?? null) ?? $this->jabatan($baris['role'] ?? null),
            'unit' => $this->teks($unit['nama_unit'] ?? null) ?? $this->teks($unit['kode_unit'] ?? null),
            'saran_jenjang' => self::jenjangDariUnit($unit['jenjang'] ?? null) ?? self::jenjangDariUnit($unit['kode_unit'] ?? null),
            'aktif' => ($baris['is_aktif'] ?? true) !== false,
        ];
    }

    /** "guru,kepala_sekolah" menjadi "Guru, Kepala Sekolah". */
    private function jabatan(mixed $nilai): ?string
    {
        if (is_array($nilai)) {
            $nilai = implode(',', array_filter($nilai, 'is_string'));
        }

        $teks = $this->teks($nilai);
        if ($teks === null) {
            return null;
        }

        $bagian = array_filter(array_map('trim', preg_split('/[,;|]/', $teks)));

        return implode(', ', array_map(fn ($r) => ucwords(str_replace('_', ' ', $r)), $bagian)) ?: null;
    }

    private function cabutToken(string $token): void
    {
        try {
            $this->tamu()->withToken($token)->post('/api/v1/auth/logout');
        } catch (ConnectionException) {
            // Tidak fatal: token MDM yang tertinggal tidak dipakai portal.
        }
    }

    private function teks(mixed $nilai): ?string
    {
        return is_string($nilai) && trim($nilai) !== '' ? trim($nilai) : null;
    }

    private function id(mixed $nilai): ?string
    {
        if ((is_int($nilai) || is_string($nilai)) && (string) $nilai !== '' && strlen((string) $nilai) <= 64) {
            return (string) $nilai;
        }

        return null;
    }

    /** @return array{0: string, 1: string} */
    private function konfigurasi(): array
    {
        $url = config('services.core.url');
        $token = config('services.core.token');

        // Konfigurasi kosong dianggap layanan tidak tersedia, bukan error 500.
        if (! is_string($url) || $url === '' || ! is_string($token) || $token === '') {
            throw new SumberTidakTersedia('Konfigurasi Core Platform belum lengkap.');
        }

        return [$url, $token];
    }

    /** Permintaan atas nama portal (memakai secret key aplikasi). */
    private function http(): PendingRequest
    {
        [$url, $token] = $this->konfigurasi();

        return Http::baseUrl($url)->withToken($token)->acceptJson()->connectTimeout(5)->timeout(8);
    }

    /** Permintaan tanpa secret key aplikasi (login dan logout pengguna). */
    private function tamu(): PendingRequest
    {
        [$url] = $this->konfigurasi();

        return Http::baseUrl($url)->acceptJson()->connectTimeout(5)->timeout(8);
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
}
