<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Tiket;
use App\Services\PenerimaBalasanHumas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Menerima balasan Humas. Kontrol API10 Unsafe Consumption:
 * tanda tangan HMAC-SHA256 atas "timestamp.body", toleransi waktu 5 menit,
 * skema payload divalidasi, ID pesan unik (idempoten), dan hanya tiket yang ada.
 */
class WebhookHumasController extends Controller
{
    private const TOLERANSI_DETIK = 300;

    public function __invoke(Request $request, PenerimaBalasanHumas $penerima): JsonResponse
    {
        $alasan = $this->periksaTandaTangan($request);
        if ($alasan !== null) {
            $this->audit($request, 'ditolak', $alasan);

            // pesan seragam: tidak membedakan kunci salah dari timestamp kedaluwarsa
            return response()->json(['galat' => 'tanda_tangan_tidak_valid'], 401);
        }

        $v = Validator::make($request->json()->all(), [
            'humas_ticket_id' => ['required', 'string', 'max:64'],
            'humas_msg_id' => ['required', 'string', 'max:64'],
            'isi' => ['required', 'string', 'max:5000'],
            'status' => ['nullable', Rule::in(array_keys(Tiket::STATUS))],
            'dikirim_pada' => ['nullable', 'string', 'max:40'],
        ]);

        if ($v->fails()) {
            $this->audit($request, 'ditolak', 'skema_tidak_sesuai');

            return response()->json(['galat' => 'payload_tidak_valid'], 422);
        }

        $data = $v->validated();

        $tiket = Tiket::where('humas_ticket_id', $data['humas_ticket_id'])->first();
        if ($tiket === null) {
            $this->audit($request, 'ditolak', 'tiket_tidak_ditemukan');

            return response()->json(['galat' => 'tiket_tidak_ditemukan'], 404);
        }

        $baru = $penerima->terima($tiket, $data['humas_msg_id'], $data['isi'], $data['status'] ?? null);

        if (! $baru) {
            $this->audit($request, 'duplikat', $data['humas_msg_id'], $tiket);

            return response()->json(['diterima' => true, 'duplikat' => true]);
        }

        $this->audit($request, 'berhasil', $data['humas_msg_id'], $tiket);

        return response()->json(['diterima' => true]);
    }

    private function periksaTandaTangan(Request $request): ?string
    {
        $ts = $request->header('X-Humas-Timestamp', '');
        $tanda = strtolower($request->header('X-Humas-Signature', ''));

        if (! preg_match('/^\d{9,11}$/', $ts) || ! preg_match('/^[0-9a-f]{64}$/', $tanda)) {
            return 'header_tidak_lengkap';
        }

        if (abs(time() - (int) $ts) > self::TOLERANSI_DETIK) {
            return 'timestamp_kedaluwarsa';
        }

        $pesan = $ts.'.'.$request->getContent();

        // dua kunci boleh aktif bersamaan saat rotasi
        foreach ($this->kunci() as $kunci) {
            if (hash_equals(hash_hmac('sha256', $pesan, $kunci), $tanda)) {
                return null;
            }
        }

        return 'tanda_tangan_salah';
    }

    /** @return list<string> */
    private function kunci(): array
    {
        return array_values(array_filter([
            config('services.humas.webhook_secret'),
            config('services.humas.webhook_secret_lama'),
        ], fn ($k) => is_string($k) && $k !== ''));
    }

    private function audit(Request $request, string $hasil, string $keterangan, ?Tiket $tiket = null): void
    {
        AuditLog::forceCreate([
            'aktor_tipe' => 'humas',
            'aktor_id' => null,
            'aksi' => 'webhook_humas',
            // hasil hanya berhasil/ditolak/duplikat; alasan atau ID pesan masuk ke objek
            'objek' => ($tiket ? 'tiket:'.$tiket->id : 'tiket:-').'|'.$keterangan,
            'hasil' => $hasil,
            'ip' => $request->ip(),
        ]);
    }
}