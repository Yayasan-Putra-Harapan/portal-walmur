<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\LinkAttempt;
use App\Models\WaliAnak;
use App\Services\DataAnakService;
use App\Services\Sumber\CoreClient;
use App\Services\Sumber\SumberTidakTersedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DataAnakController extends Controller
{
    private const BATAS_GAGAL = 5; // kegagalan per 15 menit sebelum penautan dikunci

    public function index(Request $request, DataAnakService $data): Response
    {
        return Inertia::render('Anak/Index', [
            'anak' => $data->daftar($request->user('wali')),
        ]);
    }

    public function tautkan(Request $request, CoreClient $core): RedirectResponse
    {
        $wali = $request->user('wali');

        $request->validate(
            ['nik' => ['required', 'digits:16']],
            ['nik.required' => 'NIK wajib diisi.', 'nik.digits' => 'NIK harus 16 digit angka.'],
        );

        $gagal = LinkAttempt::where('wali_id', $wali->id)
            ->where('hasil', 'gagal')
            ->where('created_at', '>=', now()->subMinutes(15))
            ->count();

        if ($gagal >= self::BATAS_GAGAL) {
            $this->catatPercobaan($request, $wali->id, 'dikunci');

            throw ValidationException::withMessages([
                'nik' => 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.',
            ]);
        }

        try {
            $anak = $core->verifikasiAnak($wali->core_guardian_id, (string) $request->input('nik'));
        } catch (SumberTidakTersedia) {
            throw ValidationException::withMessages([
                'nik' => 'Layanan sedang tidak dapat dihubungi. Silakan coba lagi nanti.',
            ]);
        }

        if ($anak === null) {
            $this->catatPercobaan($request, $wali->id, 'gagal');
            $this->audit($request, $wali->id, 'tautkan_anak', null, 'gagal');

            // Pesan sama untuk NIK yang tidak ada maupun milik wali lain.
            throw ValidationException::withMessages([
                'nik' => 'NIK tidak cocok dengan data anak yang terhubung dengan akun Anda.',
            ]);
        }

        $tautan = WaliAnak::firstOrNew([
            'wali_id' => $wali->id,
            'core_student_id' => $anak['student_id'],
        ]);

        if (! $tautan->exists || $tautan->status !== 'aktif') {
            $tautan->linked_at = now();
        }

        $tautan->fill([
            'jenjang' => $anak['jenjang'],
            'status_asrama' => $anak['status_asrama'],
            'status' => 'aktif',
            'last_verified_at' => now(),
        ])->save();

        $this->catatPercobaan($request, $wali->id, 'berhasil');
        $this->audit($request, $wali->id, 'tautkan_anak', $tautan->id, 'berhasil');
        Cache::forget(DataAnakService::kunci($wali));

        return redirect()->route('anak.index')->with('status', 'Anak berhasil ditautkan.');
    }

    public function lepas(Request $request, WaliAnak $tautan): RedirectResponse
    {
        $wali = $request->user('wali');

        Gate::forUser($wali)->authorize('kelola', $tautan);

        $tautan->delete();
        Cache::forget(DataAnakService::kunci($wali));
        $this->audit($request, $wali->id, 'lepas_tautan', $tautan->id, 'berhasil');

        return redirect()->route('anak.index')->with('status', 'Tautan anak dilepas.');
    }

    private function catatPercobaan(Request $request, string $waliId, string $hasil): void
    {
        LinkAttempt::create(['wali_id' => $waliId, 'hasil' => $hasil, 'ip' => $request->ip()]);
    }

    private function audit(Request $request, string $waliId, string $aksi, ?string $objek, string $hasil): void
    {
        AuditLog::create([
            'aktor_tipe' => 'wali',
            'aktor_id' => $waliId,
            'aksi' => $aksi,
            'objek' => $objek,
            'hasil' => $hasil,
            'ip' => $request->ip(),
        ]);
    }
}