<?php

namespace App\Http\Controllers;

use App\Models\BerkasInformasi;
use App\Models\Informasi;
use App\Models\InformasiDibaca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Informasi umum di sisi wali. Hanya membaca: wali melihat informasi untuk
 * semua jenjang dan untuk jenjang anak yang tertaut. Identitas admin pembuat
 * tidak dikirim ke peramban.
 */
class InformasiController extends Controller
{
    public function index(Request $request): Response
    {
        $wali = $request->user('wali');

        $daftar = Informasi::query()
            ->untukWali($wali)
            ->withCount('berkas')
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->through(fn (Informasi $i) => [
                'id' => $i->id,
                'judul' => $i->judul,
                'ringkas' => Str::limit(preg_replace('/\s+/', ' ', $i->isi), 160),
                'jenjang' => $i->jenjang_sasaran,
                'tanggal' => $i->tanggal?->toDateString(),
                'lokasi' => $i->lokasi,
                'jumlah_berkas' => $i->berkas_count,
                'dibuat' => $i->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Informasi/Index', ['informasi' => $daftar]);
    }

    public function tampil(Request $request, Informasi $informasi): Response
    {
        Gate::forUser($request->user('wali'))->authorize('baca', $informasi);

        // tanda sudah dibaca, untuk rekap admin (hanya jumlah yang ditampilkan)
        InformasiDibaca::tandai($informasi->id, $request->user('wali')->id);

        $informasi->load('berkas');

        return Inertia::render('Informasi/Tampil', [
            'informasi' => [
                'id' => $informasi->id,
                'judul' => $informasi->judul,
                'isi' => $informasi->isi,
                'jenjang' => $informasi->jenjang_sasaran,
                'tanggal' => $informasi->tanggal?->toDateString(),
                'lokasi' => $informasi->lokasi,
                'dibuat' => $informasi->created_at?->toIso8601String(),
                'berkas' => $informasi->berkas->map(fn (BerkasInformasi $b) => [
                    'id' => $b->id,
                    'nama' => $b->nama_asli,
                    'ukuran' => $b->ukuran,
                    'unduh' => route('informasi.berkas', [$informasi, $b], false),
                ])->values(),
            ],
        ]);
    }

    public function unduh(Request $request, Informasi $informasi, BerkasInformasi $berkas): StreamedResponse
    {
        Gate::forUser($request->user('wali'))->authorize('baca', $informasi);

        // berkas harus benar-benar milik informasi ini
        abort_unless($berkas->informasi_id === $informasi->id, 404);
        abort_unless(Storage::disk('local')->exists($berkas->path), 404);

        $respons = Storage::disk('local')->download($berkas->path, $berkas->nama_asli);
        $respons->headers->set('X-Content-Type-Options', 'nosniff');

        return $respons;
    }
}
