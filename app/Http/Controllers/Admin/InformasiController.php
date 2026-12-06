<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Models\BerkasInformasi;
use App\Models\Informasi;
use App\Models\WaliAnak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class InformasiController extends Controller
{
    private const MAKS_BERKAS = 5;

    private const MAKS_KB = 10240;

    private const JENIS = ['pdf', 'jpg', 'jpeg', 'png', 'docx'];

    public function index(Request $request): Response
    {
        $admin = $this->admin($request);

        $query = Informasi::query()
            ->with('pemilik:id,nama')
            ->withCount('berkas')
            // jumlah wali yang sudah membaca; admin jenjang hanya menghitung wali jenjangnya
            ->withCount(['pembaca' => fn ($q) => $admin->peran === 'admin_yayasan' ? $q
                : $q->whereIn('wali_id', WaliAnak::query()->aktif()->where('jenjang', $admin->jenjang)->select('wali_id'))])
            ->latest('created_at')
            ->orderByDesc('id');

        if ($admin->peran !== 'admin_yayasan') {
            $query->whereIn('jenjang_sasaran', [$admin->jenjang, Informasi::SEMUA]);
        }

        $daftar = $query->paginate(15)->through(fn (Informasi $i) => [
            'id' => $i->id,
            'judul' => $i->judul,
            'jenjang' => $i->jenjang_sasaran,
            'tanggal' => $i->tanggal?->toDateString(),
            'pemilik' => $i->pemilik?->nama,
            'jumlah_berkas' => $i->berkas_count,
            'dibaca' => (int) $i->pembaca_count,
            'dibuat' => $i->created_at?->toIso8601String(),
            'bisa_kelola' => Gate::forUser($admin)->allows('kelola', $i),
        ]);

        return Inertia::render('Admin/Informasi/Index', [
            'informasi' => $daftar,
            'admin' => $admin->only(['nama', 'peran', 'jenjang']),
        ]);
    }

    public function baru(Request $request): Response
    {
        return Inertia::render('Admin/Informasi/Form', [
            'informasi' => null,
            'pilihanJenjang' => $this->pilihanJenjang($this->admin($request)),
            'batas' => $this->batas(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $this->admin($request);
        $data = $this->validasi($request);

        // jenjang sasaran dari formulir tidak dipercaya begitu saja (BFLA)
        $this->izinkan($request, 'buat', [Informasi::class, $data['jenjang_sasaran']], 'buat_informasi', 'informasi:-');

        $meta = $this->simpanBerkas($request->file('berkas', []));

        try {
            $informasi = DB::transaction(function () use ($admin, $data, $meta) {
                $informasi = new Informasi($this->isian($data));
                $informasi->forceFill(['owner_admin_id' => $admin->getKey()])->save();

                foreach ($meta as $m) {
                    $informasi->berkas()->create($m);
                }

                return $informasi;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete(array_column($meta, 'path'));

            throw $e;
        }

        $this->audit($request, 'buat_informasi', 'informasi:'.$informasi->id, 'berhasil');

        return redirect()
            ->route('admin.informasi.index')
            ->with('status', 'Informasi "'.$informasi->judul.'" berhasil diterbitkan.');
    }

    public function ubah(Request $request, Informasi $informasi): Response
    {
        $admin = $this->admin($request);
        $this->izinkan($request, 'kelola', $informasi, 'ubah_informasi', 'informasi:'.$informasi->id);

        $informasi->load('berkas');

        return Inertia::render('Admin/Informasi/Form', [
            'informasi' => [
                'id' => $informasi->id,
                'judul' => $informasi->judul,
                'isi' => $informasi->isi,
                'tanggal' => $informasi->tanggal?->toDateString(),
                'lokasi' => $informasi->lokasi,
                'jenjang_sasaran' => $informasi->jenjang_sasaran,
                'berkas' => $informasi->berkas->map(fn (BerkasInformasi $b) => [
                    'id' => $b->id,
                    'nama' => $b->nama_asli,
                    'ukuran' => $b->ukuran,
                    'unduh' => route('admin.informasi.berkas', [$informasi, $b], false),
                ])->values(),
            ],
            'pilihanJenjang' => $this->pilihanJenjang($admin),
            'batas' => $this->batas(),
        ]);
    }

    public function update(Request $request, Informasi $informasi): RedirectResponse
    {
        // otorisasi dulu, sebelum validasi: admin lain tidak boleh tahu apa pun
        $this->izinkan($request, 'kelola', $informasi, 'ubah_informasi', 'informasi:'.$informasi->id);

        $data = $this->validasi($request, [
            'hapus_berkas' => ['nullable', 'array'],
            'hapus_berkas.*' => ['uuid'],
        ]);

        // memindahkan informasi ke jenjang lain juga butuh hak atas jenjang tujuan
        if ($data['jenjang_sasaran'] !== $informasi->jenjang_sasaran) {
            $this->izinkan($request, 'buat', [Informasi::class, $data['jenjang_sasaran']], 'ubah_informasi', 'informasi:'.$informasi->id);
        }

        $dihapus = $informasi->berkas()->whereIn('id', $data['hapus_berkas'] ?? [])->get();
        $baru = $request->file('berkas', []);

        if ($informasi->berkas()->count() - $dihapus->count() + count($baru) > self::MAKS_BERKAS) {
            throw ValidationException::withMessages([
                'berkas' => 'Jumlah berkas maksimal '.self::MAKS_BERKAS.'. Hapus berkas lama terlebih dahulu.',
            ]);
        }

        $meta = $this->simpanBerkas($baru);

        try {
            DB::transaction(function () use ($informasi, $data, $dihapus, $meta) {
                $informasi->fill($this->isian($data))->save();

                BerkasInformasi::whereKey($dihapus->modelKeys())->delete();

                foreach ($meta as $m) {
                    $informasi->berkas()->create($m);
                }

                $informasi->touch();
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete(array_column($meta, 'path'));

            throw $e;
        }

        // berkas lama dihapus dari disk hanya setelah database tersimpan
        Storage::disk('local')->delete($dihapus->pluck('path')->all());

        $this->audit($request, 'ubah_informasi', 'informasi:'.$informasi->id, 'berhasil');

        return redirect()
            ->route('admin.informasi.index')
            ->with('status', 'Informasi "'.$informasi->judul.'" berhasil diperbarui.');
    }

    public function hapus(Request $request, Informasi $informasi): RedirectResponse
    {
        $this->izinkan($request, 'kelola', $informasi, 'hapus_informasi', 'informasi:'.$informasi->id);

        $path = $informasi->berkas()->pluck('path')->all();
        $judul = $informasi->judul;
        $id = $informasi->id;

        DB::transaction(function () use ($informasi) {
            $informasi->berkas()->delete();
            $informasi->delete();
        });

        Storage::disk('local')->delete($path);

        $this->audit($request, 'hapus_informasi', 'informasi:'.$id, 'berhasil');

        return redirect()
            ->route('admin.informasi.index')
            ->with('status', 'Informasi "'.$judul.'" berhasil dihapus.');
    }

    public function unduh(Request $request, Informasi $informasi, BerkasInformasi $berkas): StreamedResponse
    {
        Gate::forUser($this->admin($request))->authorize('lihatAdmin', $informasi);

        // berkas harus benar-benar milik informasi ini
        abort_unless($berkas->informasi_id === $informasi->id, 404);
        abort_unless(Storage::disk('local')->exists($berkas->path), 404);

        $respons = Storage::disk('local')->download($berkas->path, $berkas->nama_asli);
        $respons->headers->set('X-Content-Type-Options', 'nosniff');

        return $respons;
    }

    // ---------------------------------------------------------------

    private function admin(Request $request): AdminUser
    {
        return $request->user('admin');
    }

    /**
     * Pemeriksaan hak yang juga mencatat penolakan di audit_log,
     * supaya percobaan BFLA terlihat jejaknya.
     */
    private function izinkan(Request $request, string $kemampuan, mixed $argumen, string $aksi, string $objek): void
    {
        $hasil = Gate::forUser($this->admin($request))->inspect($kemampuan, $argumen);

        if ($hasil->denied()) {
            $this->audit($request, $aksi, $objek, 'ditolak');

            abort(403, $hasil->message() ?: 'Anda tidak berhak melakukan tindakan ini.');
        }
    }

    private function validasi(Request $request, array $tambahan = []): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'min:5', 'max:150'],
            'isi' => ['required', 'string', 'min:10', 'max:10000'],
            'tanggal' => ['nullable', 'date'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'jenjang_sasaran' => ['required', Rule::in(Informasi::semuaSasaran())],
            'berkas' => ['nullable', 'array', 'max:'.self::MAKS_BERKAS],
            'berkas.*' => ['file', 'max:'.self::MAKS_KB, 'mimes:'.implode(',', self::JENIS)],
            ...$tambahan,
        ], [
            'judul.required' => 'Judul wajib diisi.',
            'judul.min' => 'Judul minimal :min karakter.',
            'judul.max' => 'Judul maksimal :max karakter.',
            'isi.required' => 'Isi informasi wajib diisi.',
            'isi.min' => 'Isi informasi minimal :min karakter.',
            'isi.max' => 'Isi informasi maksimal :max karakter.',
            'tanggal.date' => 'Tanggal tidak valid.',
            'lokasi.max' => 'Lokasi maksimal :max karakter.',
            'jenjang_sasaran.required' => 'Pilih jenjang sasaran.',
            'jenjang_sasaran.in' => 'Jenjang sasaran tidak dikenal.',
            'berkas.max' => 'Berkas maksimal '.self::MAKS_BERKAS.'.',
            'berkas.*.file' => 'Berkas tidak valid.',
            'berkas.*.uploaded' => 'Berkas gagal diunggah. Coba berkas yang lebih kecil.',
            'berkas.*.max' => 'Ukuran tiap berkas maksimal '.(self::MAKS_KB / 1024).' MB.',
            'berkas.*.mimes' => 'Jenis berkas harus PDF, JPG, PNG, atau DOCX.',
        ]);
    }

    private function isian(array $data): array
    {
        return [
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'tanggal' => $data['tanggal'] ?? null,
            'lokasi' => $data['lokasi'] ?? null,
            'jenjang_sasaran' => $data['jenjang_sasaran'],
        ];
    }

    /** @return list<array{path: string, nama_asli: string, mime: string, ukuran: int}> */
    private function simpanBerkas(array $berkas): array
    {
        $meta = [];

        foreach ($berkas as $file) {
            $nama = basename(str_replace('\\', '/', $file->getClientOriginalName()));
            $nama = Str::limit(trim(preg_replace('/[^\pL\pN\s._()-]+/u', '', $nama) ?? ''), 100, '');

            $meta[] = [
                'path' => $file->store('informasi', 'local'),
                'nama_asli' => $nama !== '' ? $nama : 'berkas',
                'mime' => $file->getMimeType() ?: 'application/octet-stream',
                'ukuran' => $file->getSize(),
            ];
        }

        return $meta;
    }

    /** @return array<string, string> */
    private function pilihanJenjang(AdminUser $admin): array
    {
        if ($admin->peran === 'admin_yayasan') {
            return [Informasi::SEMUA => 'Semua jenjang'] + array_combine(Informasi::JENJANG, Informasi::JENJANG);
        }

        return [$admin->jenjang => $admin->jenjang];
    }

    private function batas(): array
    {
        return ['berkas' => self::MAKS_BERKAS, 'ukuran_mb' => self::MAKS_KB / 1024];
    }

    private function audit(Request $request, string $aksi, string $objek, string $hasil): void
    {
        AuditLog::forceCreate([
            'aktor_tipe' => 'admin',
            'aktor_id' => (string) $this->admin($request)->getKey(),
            'aksi' => $aksi,
            'objek' => $objek,
            'hasil' => $hasil,
            'ip' => $request->ip(),
        ]);
    }
}
