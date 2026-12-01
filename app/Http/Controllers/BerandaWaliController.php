<?php

namespace App\Http\Controllers;

use App\Models\Informasi;
use App\Models\Tiket;
use App\Models\WaliAnak;
use App\Models\WaliUser;
use App\Services\AgregatorAnak;
use App\Services\DataAnakService;
use App\Services\MenuAnak;
use App\Services\Sumber\HasilSumber;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Beranda wali: ringkasan tiap anak (tunggakan SPP dan presensi), keluhan
 * yang masih berjalan, dan informasi terbaru. Hanya angka ringkas yang
 * dikirim; rincian tetap di halaman masing-masing.
 */
class BerandaWaliController extends Controller
{
    public function __construct(
        private AgregatorAnak $agregator,
        private DataAnakService $data,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $wali = $request->user('wali');

        return Inertia::render('BerandaWali', [
            'anak' => $this->ringkasanAnak($wali),
            'keluhan' => $this->keluhanAktif($wali),
            'informasi' => $this->informasiTerbaru($wali),
            'agenda' => $this->agenda($wali),
        ]);
    }

    private function ringkasanAnak(WaliUser $wali): array
    {
        // daftar() ikut memverifikasi ulang relasi ke Core; tautan dibaca sesudahnya
        // supaya anak yang relasinya baru dicabut tidak ikut tampil.
        $daftar = collect($this->data->daftar($wali));

        $tautan = WaliAnak::query()
            ->where('wali_id', $wali->id)
            ->where('status', 'aktif')
            ->get()
            ->keyBy('id');

        return $daftar
            ->filter(fn ($a) => $tautan->has(data_get($a, 'id')))
            ->map(function ($a) use ($tautan) {
                $t = $tautan[data_get($a, 'id')];
                $jenisAkademik = MenuAnak::jenisAkademik($t);
                $hasil = $this->agregator->ambil($t, ['spp', $jenisAkademik]);

                return [
                    'id' => $t->id,
                    'nama' => data_get($a, 'nama'),
                    'kelas' => data_get($a, 'kelas'),
                    'jenjang' => $t->jenjang,
                    'spp' => $this->ringkasSpp($hasil['spp'] ?? null),
                    'presensi' => $jenisAkademik === 'akademik'
                        ? $this->ringkasPresensi($hasil['akademik'] ?? null)
                        : null,
                    'href' => route('anak.ringkasan', $t, false),
                ];
            })
            ->values()
            ->all();
    }

    private function ringkasSpp(?HasilSumber $h): array
    {
        if ($h === null || $h->status === 'error') {
            return ['status' => 'error', 'pesan' => $h?->pesan ?? 'Data belum tersedia.'];
        }

        $tagihan = $h->data['tagihan'] ?? [];

        return [
            'status' => $h->status,
            'tunggakan' => (int) ($h->data['total_tunggakan'] ?? 0),
            'belum_lunas' => count(array_filter($tagihan, fn ($t) => ($t['status'] ?? null) === 'belum_lunas')),
            'diambil_pada' => $h->diambilPada,
        ];
    }

    private function ringkasPresensi(?HasilSumber $h): array
    {
        if ($h === null || $h->status === 'error') {
            return ['status' => 'error', 'pesan' => $h?->pesan ?? 'Data belum tersedia.'];
        }

        $p = $h->data['presensi'] ?? [];

        return [
            'status' => $h->status,
            'periode' => $h->data['periode'] ?? null,
            'hadir' => (int) ($p['hadir'] ?? 0),
            'izin' => (int) ($p['izin'] ?? 0),
            'sakit' => (int) ($p['sakit'] ?? 0),
            'alpa' => (int) ($p['alpa'] ?? 0),
            'diambil_pada' => $h->diambilPada,
        ];
    }

    private function keluhanAktif(WaliUser $wali): array
    {
        $query = Tiket::query()
            ->where('wali_id', $wali->id)
            ->where('status', '!=', Tiket::SELESAI);

        return [
            'jumlah' => (clone $query)->count(),
            'terbaru' => $query
                ->latest('updated_at')
                ->orderByDesc('id')
                ->limit(3)
                ->get()
                ->map(fn (Tiket $t) => [
                    'id' => $t->id,
                    'judul' => $t->judul,
                    'status' => $t->status,
                    'status_label' => $t->namaStatus(),
                    'diperbarui' => $t->updated_at?->toIso8601String(),
                ])
                ->all(),
        ];
    }

        private function informasiTerbaru(WaliUser $wali): array
    {
        return Informasi::query()
            ->untukWali($wali)
            ->latest('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (Informasi $i) => [
                'id' => $i->id,
                'judul' => $i->judul,
                'ringkas' => Str::limit(preg_replace('/\s+/', ' ', $i->isi), 180),
                'jenjang' => $i->jenjang_sasaran,
                'dibuat' => $i->created_at?->toIso8601String(),
            ])
            ->all();
    }

    /** Kegiatan yang tanggalnya hari ini atau sesudahnya, terdekat lebih dulu. */
    private function agenda(WaliUser $wali): array
    {
        return Informasi::query()
            ->untukWali($wali)
            ->whereNotNull('tanggal')
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->limit(4)
            ->get()
            ->map(fn (Informasi $i) => [
                'id' => $i->id,
                'judul' => $i->judul,
                'tanggal' => $i->tanggal->toDateString(),
                'lokasi' => $i->lokasi,
            ])
            ->all();
    }
}