<?php

namespace App\Http\Controllers;

use App\Jobs\KirimPesanKeHumas;
use App\Models\Lampiran;
use App\Models\PesanTiket;
use App\Models\Tiket;
use App\Models\WaliAnak;
use App\Models\WaliUser;
use App\Services\DataAnakService;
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

class KeluhanController extends Controller
{
    private const MAKS_BERKAS = 3;

    private const MAKS_KB = 5120;

    private const JENIS = ['jpg', 'jpeg', 'png', 'pdf'];

    public function __construct(private readonly DataAnakService $data) {}

    public function index(Request $request): Response
    {
        $wali = $request->user('wali');

        $tiket = Tiket::query()
            ->where('wali_id', $wali->id)
            ->withCount('pesan')
            ->latest('updated_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->through(fn (Tiket $t) => [
                'id' => $t->id,
                'judul' => $t->judul,
                'kategori' => $t->namaKategori(),
                'status' => $t->status,
                'status_label' => $t->namaStatus(),
                'jumlah_pesan' => $t->pesan_count,
                'diperbarui' => $t->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('Keluhan/Index', ['tiket' => $tiket]);
    }

    public function baru(Request $request): Response
    {
        return Inertia::render('Keluhan/Baru', [
            'kategori' => Tiket::KATEGORI,
            'unit' => Tiket::UNIT,
            'anak' => $this->daftarAnak($request->user('wali')),
            'batas' => [
                'berkas' => self::MAKS_BERKAS,
                'ukuran_mb' => self::MAKS_KB / 1024,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $wali = $request->user('wali');

        $data = $request->validate([
            'kategori' => ['required', Rule::in(array_keys(Tiket::KATEGORI))],
            // wajib bila tidak memilih anak; bila memilih anak, server menentukan dari jenjangnya
            'unit_tujuan' => ['nullable', 'required_without:anak_id', Rule::in(array_keys(Tiket::UNIT))],
            'judul' => ['required', 'string', 'min:5', 'max:120'],
            'isi' => ['required', 'string', 'min:10', 'max:2000'],
            // anak opsional, dan harus tautan aktif milik wali yang sedang masuk (BOLA)
            'anak_id' => [
                'nullable',
                'uuid',
                Rule::exists('wali_anak', 'id')
                    ->where('wali_id', $wali->id)
                    ->where('status', 'aktif'),
            ],
            ...$this->aturanBerkas(),
        ], $this->pesanGalat());

        // keluhan terkait anak: unit mengikuti jenjang anak (server yang menentukan, bukan peramban)
        if (! empty($data['anak_id'])) {
            $anak = WaliAnak::find($data['anak_id']);
            $boleh = Tiket::unitUntukAnak($anak?->jenjang, (bool) $anak?->status_asrama);

            if (count($boleh) === 1) {
                $data['unit_tujuan'] = $boleh[0];
            } elseif (! in_array($data['unit_tujuan'] ?? null, $boleh, true)) {
                throw ValidationException::withMessages([
                    'unit_tujuan' => 'Unit tujuan tidak sesuai dengan jenjang anak. Pilih: '
                        .implode(', ', array_map(fn ($u) => Tiket::UNIT[$u], $boleh)).'.',
                ]);
            }
        }

        $meta = $this->simpanBerkas($wali, $request->file('lampiran', []));

        try {
            $tiket = DB::transaction(function () use ($wali, $data, $meta) {
                $tiket = Tiket::create([
                    'wali_id' => $wali->id,
                    'anak_link_id' => $data['anak_id'] ?? null,
                    'kategori' => $data['kategori'],
                    'unit_tujuan' => $data['unit_tujuan'],
                    'judul' => $data['judul'],
                    'status' => Tiket::BARU,
                ]);

                $this->tambahPesan($tiket, $data['isi'], $meta);

                return $tiket;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete(array_column($meta, 'path'));

            throw $e;
        }

        return redirect()
            ->route('keluhan.tampil', $tiket)
            ->with('status', 'Keluhan Anda tersimpan dan akan diteruskan ke Humas.');
    }

    public function tampil(Request $request, Tiket $tiket): Response
    {
        $wali = $request->user('wali');

        Gate::forUser($wali)->authorize('lihat', $tiket);

        $tiket->load([
            'pesan' => fn ($q) => $q->orderBy('created_at')->orderBy('id'),
            'pesan.lampiran',
        ]);

        return Inertia::render('Keluhan/Tampil', [
            'tiket' => [
                'id' => $tiket->id,
                'judul' => $tiket->judul,
                'kategori' => $tiket->namaKategori(),
                'unit' => $tiket->namaUnit(),
                'status' => $tiket->status,
                'status_label' => $tiket->namaStatus(),
                'dibuat' => $tiket->created_at?->toIso8601String(),
                'anak' => $this->namaAnak($wali, $tiket->anak_link_id),
                'bisa_dibalas' => $tiket->status !== Tiket::SELESAI,
            ],
            'pesan' => $tiket->pesan->map(fn (PesanTiket $p) => [
                'id' => $p->id,
                'pengirim' => $p->pengirim,
                'isi' => $p->isi,
                'status_kirim' => $p->pengirim === 'wali' ? $p->status_kirim : null,
                'dibuat' => $p->created_at?->toIso8601String(),
                'lampiran' => $p->lampiran->map(fn (Lampiran $l) => [
                    'id' => $l->id,
                    'nama' => $l->nama_asli,
                    'ukuran' => $l->ukuran,
                    'unduh' => route('keluhan.lampiran', [$tiket, $l], false),
                ])->values(),
            ])->values(),
            'batas' => [
                'berkas' => self::MAKS_BERKAS,
                'ukuran_mb' => self::MAKS_KB / 1024,
            ],
        ]);
    }

    public function balas(Request $request, Tiket $tiket): RedirectResponse
    {
        $wali = $request->user('wali');

        // otorisasi lebih dulu, baru validasi: pemilik lain tidak boleh tahu apa pun
        Gate::forUser($wali)->authorize('balas', $tiket);

        $data = $request->validate([
            'isi' => ['required', 'string', 'min:2', 'max:2000'],
            ...$this->aturanBerkas(),
        ], $this->pesanGalat());

        $meta = $this->simpanBerkas($wali, $request->file('lampiran', []));

        try {
            DB::transaction(fn () => $this->tambahPesan($tiket, $data['isi'], $meta));
        } catch (Throwable $e) {
            Storage::disk('local')->delete(array_column($meta, 'path'));

            throw $e;
        }

        return redirect()
            ->route('keluhan.tampil', $tiket)
            ->with('status', 'Balasan Anda tersimpan.');
    }

    public function unduh(Request $request, Tiket $tiket, Lampiran $lampiran): StreamedResponse
    {
        $wali = $request->user('wali');

        Gate::forUser($wali)->authorize('lihat', $tiket);

        // lampiran harus benar-benar bagian dari keluhan ini
        abort_unless($lampiran->pesan?->tiket_id === $tiket->id, 404);
        abort_unless(Storage::disk('local')->exists($lampiran->path), 404);

        $respons = Storage::disk('local')->download($lampiran->path, $lampiran->nama_asli);
        $respons->headers->set('X-Content-Type-Options', 'nosniff');

        return $respons;
    }

    private function aturanBerkas(): array
    {
        return [
            'lampiran' => ['nullable', 'array', 'max:'.self::MAKS_BERKAS],
            'lampiran.*' => ['file', 'max:'.self::MAKS_KB, 'mimes:'.implode(',', self::JENIS)],
        ];
    }

    private function pesanGalat(): array
    {
        return [
            'kategori.required' => 'Pilih kategori keluhan.',
            'kategori.in' => 'Kategori tidak dikenal.',
            'unit_tujuan.required_without' => 'Pilih unit tujuan keluhan.',
            'unit_tujuan.in' => 'Unit tujuan tidak dikenal.',
            'judul.required' => 'Judul wajib diisi.',
            'judul.min' => 'Judul minimal :min karakter.',
            'judul.max' => 'Judul maksimal :max karakter.',
            'isi.required' => 'Isi pesan wajib diisi.',
            'isi.min' => 'Isi pesan minimal :min karakter.',
            'isi.max' => 'Isi pesan maksimal :max karakter.',
            'anak_id.uuid' => 'Anak yang dipilih tidak valid.',
            'anak_id.exists' => 'Anak yang dipilih tidak ditemukan.',
            'lampiran.array' => 'Lampiran tidak valid.',
            'lampiran.max' => 'Lampiran maksimal '.self::MAKS_BERKAS.' berkas.',
            'lampiran.*.file' => 'Berkas lampiran tidak valid.',
            'lampiran.*.uploaded' => 'Berkas gagal diunggah. Coba berkas yang lebih kecil.',
            'lampiran.*.max' => 'Ukuran tiap berkas maksimal '.(self::MAKS_KB / 1024).' MB.',
            'lampiran.*.mimes' => 'Jenis berkas harus JPG, PNG, atau PDF.',
        ];
    }

    /**
     * Berkas disimpan di disk privat (bukan public). Nama di disk diacak oleh
     * Laravel dan jenisnya dibaca dari isi berkas, bukan dari ekstensi kiriman.
     *
     * @return list<array{path: string, nama_asli: string, mime: string, ukuran: int}>
     */
    private function simpanBerkas(WaliUser $wali, array $berkas): array
    {
        $meta = [];

        foreach ($berkas as $file) {
            $meta[] = [
                'path' => $file->store("lampiran/{$wali->id}", 'local'),
                'nama_asli' => $this->namaAman($file->getClientOriginalName()),
                'mime' => $file->getMimeType() ?: 'application/octet-stream',
                'ukuran' => $file->getSize(),
            ];
        }

        return $meta;
    }

    private function tambahPesan(Tiket $tiket, string $isi, array $meta): PesanTiket
    {
        $pesan = $tiket->pesan()->create([
            'client_msg_id' => (string) Str::uuid(),
            'pengirim' => 'wali',
            'isi' => $isi,
            // diubah menjadi terkirim oleh job pengiriman ke Humas (Tahap 4b)
            'status_kirim' => 'menunggu',
        ]);

        foreach ($meta as $m) {
            $pesan->lampiran()->create($m);
        }

                $tiket->touch();

        // baru masuk antrean setelah transaksi tersimpan
        KirimPesanKeHumas::dispatch($pesan->id)->afterCommit();

        return $pesan;
    }

    private function namaAman(string $nama): string
    {
        $nama = basename(str_replace('\\', '/', $nama));
        $nama = preg_replace('/[^\pL\pN\s._()-]+/u', '', $nama) ?? '';
        $nama = Str::limit(trim($nama), 100, '');

        return $nama !== '' ? $nama : 'lampiran';
    }

    /**
     * Daftar anak untuk pilihan di formulir. Bila Core Platform tidak dapat
     * dihubungi, formulir tetap tampil tanpa pilihan anak (kolom ini opsional).
     */
    private function daftarAnak(WaliUser $wali): array
    {
        try {
            return collect($this->data->daftar($wali))
                ->map(fn ($a) => [
                    'id' => data_get($a, 'id'),
                    'nama' => data_get($a, 'nama'),
                    'kelas' => data_get($a, 'kelas'),
                    // unit yang boleh dipilih untuk anak ini; urutan pertama = pilihan otomatis
                    'unit' => Tiket::unitUntukAnak(data_get($a, 'jenjang'), (bool) data_get($a, 'status_asrama')),
                ])
                ->values()
                ->all();
        } catch (Throwable $e) {
            report($e);

            return [];
        }
    }

    private function namaAnak(WaliUser $wali, ?string $tautanId): ?string
    {
        if ($tautanId === null) {
            return null;
        }

        foreach ($this->daftarAnak($wali) as $anak) {
            if ($anak['id'] === $tautanId) {
                return $anak['nama'];
            }
        }

        return null;
    }
}