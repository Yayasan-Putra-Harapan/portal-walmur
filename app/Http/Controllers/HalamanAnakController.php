<?php

namespace App\Http\Controllers;

use App\Models\WaliAnak;
use App\Services\AgregatorAnak;
use App\Services\DataAnakService;
use App\Services\MenuAnak;
use App\Services\Sumber\HasilSumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class HalamanAnakController extends Controller
{
    public function __construct(
        private AgregatorAnak $agregator,
        private DataAnakService $data,
    ) {
    }

    public function ringkasan(Request $request, WaliAnak $tautan): Response
    {
        $props = $this->siapkan($request, $tautan);

        return Inertia::render('Anak/Ringkasan', $props + [
            'sumber' => array_map(fn (HasilSumber $h) => $h->toArray(), $this->agregator->ambil($tautan)),
        ]);
    }

    // PAUD membaca LMS (perkembangan), jenjang lain membaca SIA (akademik).
    public function akademik(Request $request, WaliAnak $tautan): Response
    {
        $props = $this->siapkan($request, $tautan);
        $jenis = MenuAnak::jenisAkademik($tautan);

        return Inertia::render('Anak/Akademik', $props + [
            'jenis' => $jenis,
            'hasil' => $this->satu($tautan, $jenis),
        ]);
    }

    public function spp(Request $request, WaliAnak $tautan): Response
    {
        $props = $this->siapkan($request, $tautan);

        return Inertia::render('Anak/Spp', $props + [
            'hasil' => $this->satu($tautan, 'spp'),
        ]);
    }

    public function asrama(Request $request, WaliAnak $tautan): Response
    {
        $props = $this->siapkan($request, $tautan);

        // Menu ditentukan server: anak non-asrama tidak punya halaman ini.
        abort_unless(MenuAnak::mengizinkan($tautan, 'asrama'), 404);

        return Inertia::render('Anak/Asrama', $props + [
            'hasil' => $this->satu($tautan, 'asrama'),
        ]);
    }

    /** Otorisasi dan data umum halaman anak (identitas, pemilih anak, menu). */
    private function siapkan(Request $request, WaliAnak $tautan): array
    {
        $wali = $request->user('wali');

        // Memuat daftar anak ikut memverifikasi ulang relasi ke Core (bila cache habis) dan bisa
        // mencabut tautan, jadi otorisasi dijalankan sesudahnya dengan data terbaru.
        $daftar = $this->data->daftar($wali);

        Gate::forUser($wali)->authorize('lihat', $tautan->refresh());

        return [
            'anak' => collect($daftar)->firstWhere('id', $tautan->id),
            'daftarAnak' => $daftar,
            'menu' => $this->menu($tautan),
        ];
    }

    private function satu(WaliAnak $tautan, string $jenis): array
    {
        $hasil = $this->agregator->ambil($tautan, [$jenis]);

        return isset($hasil[$jenis])
            ? $hasil[$jenis]->toArray()
            : HasilSumber::error('Data tidak tersedia untuk anak ini.')->toArray();
    }

    private function menu(WaliAnak $tautan): array
    {
        $menu = [
            ['kunci' => 'ringkasan', 'label' => 'Ringkasan', 'href' => route('anak.ringkasan', $tautan, false)],
            [
                'kunci' => 'akademik',
                'label' => $tautan->jenjang === 'PAUD' ? 'Perkembangan' : 'Akademik',
                'href' => route('anak.akademik', $tautan, false),
            ],
            ['kunci' => 'spp', 'label' => 'SPP', 'href' => route('anak.spp', $tautan, false)],
        ];

        if (MenuAnak::mengizinkan($tautan, 'asrama')) {
            $menu[] = ['kunci' => 'asrama', 'label' => 'Asrama', 'href' => route('anak.asrama', $tautan, false)];
        }

        return $menu;
    }
}