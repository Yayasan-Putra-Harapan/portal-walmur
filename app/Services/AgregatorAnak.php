<?php

namespace App\Services;

use App\Models\WaliAnak;
use App\Services\Sumber\HasilSumber;
use App\Services\Sumber\KontrakSumber;
use App\Services\Sumber\SumberTidakTersedia;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class AgregatorAnak
{
    private const CADANGAN = 3600;     // salinan lama bila sumber gagal: 1 jam (usulan)
    private const BATAS_BYTE = 262144; // respons sumber maksimal 256 KB

    public static function kunci(WaliAnak $tautan, string $jenis, bool $cadangan = false): string
    {
        return 'sumber:'.$tautan->id.':'.$jenis.($cadangan ? ':cadangan' : '');
    }

    /**
     * Ambil data sumber untuk satu anak. Jenis di luar menu tautan ini dibuang diam-diam,
     * dan tautan yang bukan aktif tidak menghasilkan apa pun.
     *
     * @param  list<string>|null  $jenis  null = semua jenis yang diizinkan menu
     * @return array<string, HasilSumber> berurutan seperti permintaan
     */
    public function ambil(WaliAnak $tautan, ?array $jenis = null): array
    {
        if ($tautan->status !== 'aktif') {
            return [];
        }

        $izin = MenuAnak::jenisData($tautan);
        $jenis = array_values(array_intersect($jenis ?? $izin, $izin));

        $hasil = [];
        $perlu = [];

        foreach ($jenis as $j) {
            $segar = Cache::get(self::kunci($tautan, $j));

            if ($segar !== null) {
                $hasil[$j] = HasilSumber::ok($segar['data'], $segar['diambil']);
            } else {
                $perlu[] = $j;
            }
        }

        $respons = [];
        $siap = [];

        foreach ($perlu as $j) {
            $sumber = KontrakSumber::untuk($j)['sumber'];
            $url = config("services.{$sumber}.url");
            $token = config("services.{$sumber}.token");

            if (! is_string($url) || $url === '' || ! is_string($token) || $token === '') {
                $respons[$j] = new SumberTidakTersedia('konfigurasi_belum_lengkap');
            } else {
                $siap[] = $j;
            }
        }

        if ($siap !== []) {
            $respons = array_merge($respons, $this->kirim($tautan, $siap));

            // Satu kali ulang, hanya untuk yang gagal karena koneksi atau galat server (bukan 4xx).
            $ulang = array_keys(array_filter(
                $respons,
                fn ($r, $k) => in_array($k, $siap, true) && $this->bisaDiulang($r),
                ARRAY_FILTER_USE_BOTH,
            ));

            if ($ulang !== []) {
                $respons = array_merge($respons, $this->kirim($tautan, $ulang));
            }
        }

        foreach ($perlu as $j) {
            $hasil[$j] = $this->selesaikan($tautan, $j, $respons[$j] ?? null);
        }

        $urut = [];
        foreach ($jenis as $j) {
            $urut[$j] = $hasil[$j];
        }

        return $urut;
    }

    private function selesaikan(WaliAnak $tautan, string $jenis, mixed $respons): HasilSumber
    {
        try {
            $data = $this->urai($jenis, $tautan->core_student_id, $respons);
        } catch (SumberTidakTersedia $e) {
            // Tidak mencatat id siswa maupun isi respons.
            Log::warning('Sumber data gagal.', ['jenis' => $jenis, 'tautan' => $tautan->id, 'alasan' => $e->getMessage()]);

            $lama = Cache::get(self::kunci($tautan, $jenis, true));

            if ($lama !== null) {
                return HasilSumber::stale($lama['data'], $lama['diambil']);
            }

            return HasilSumber::error(
                $e->getMessage() === 'status_404'
                    ? 'Data belum tersedia.'
                    : 'Data belum dapat dimuat. Silakan coba lagi nanti.'
            );
        }

        $salinan = ['data' => $data, 'diambil' => now()->toIso8601String()];

        Cache::put(self::kunci($tautan, $jenis), $salinan, KontrakSumber::untuk($jenis)['ttl']);
        Cache::put(self::kunci($tautan, $jenis, true), $salinan, self::CADANGAN);

        return HasilSumber::ok($salinan['data'], $salinan['diambil']);
    }

    /** @return array<string, mixed> Response atau ConnectionException per jenis */
    private function kirim(WaliAnak $tautan, array $jenis): array
    {
        if ($jenis === []) {
            return [];
        }

        try {
            return Http::pool(function (Pool $pool) use ($tautan, $jenis) {
                foreach ($jenis as $j) {
                    $kontrak = KontrakSumber::untuk($j);

                    $pool->as($j)
                        ->baseUrl(config("services.{$kontrak['sumber']}.url"))
                        ->withToken(config("services.{$kontrak['sumber']}.token"))
                        ->acceptJson()
                        ->connectTimeout(5)
                        ->timeout(8)
                        ->get(sprintf($kontrak['path'], rawurlencode($tautan->core_student_id)));
                }
            });
        } catch (ConnectionException $e) {
            return array_fill_keys($jenis, $e);
        }
    }

    private function bisaDiulang(mixed $respons): bool
    {
        return ! $respons instanceof Response || $respons->serverError();
    }

    /** Memeriksa respons sumber sebelum dipakai (API10). Melempar SumberTidakTersedia bila tidak layak. */
    private function urai(string $jenis, string $studentId, mixed $respons): array
    {
        if ($respons instanceof SumberTidakTersedia) {
            throw $respons;
        }

        if (! $respons instanceof Response) {
            throw new SumberTidakTersedia('tidak_terhubung');
        }

        if (! $respons->successful()) {
            throw new SumberTidakTersedia('status_'.$respons->status());
        }

        if (strlen($respons->body()) > self::BATAS_BYTE) {
            throw new SumberTidakTersedia('terlalu_besar');
        }

        $data = $respons->json();

        if (! is_array($data)) {
            throw new SumberTidakTersedia('bukan_json');
        }

        $validator = Validator::make($data, KontrakSumber::untuk($jenis)['aturan']);

        if ($validator->fails()) {
            throw new SumberTidakTersedia('skema_tidak_sesuai');
        }

        $bersih = $validator->validated();

        if (($bersih['student_id'] ?? null) !== $studentId) {
            throw new SumberTidakTersedia('student_id_berbeda');
        }

        // Id siswa dari Core tidak ikut ke halaman.
        unset($bersih['student_id']);

        return $this->bersihkan($bersih);
    }

    private function bersihkan(mixed $nilai): mixed
    {
        if (is_array($nilai)) {
            return array_map(fn ($v) => $this->bersihkan($v), $nilai);
        }

        return is_string($nilai) ? trim(strip_tags($nilai)) : $nilai;
    }
}