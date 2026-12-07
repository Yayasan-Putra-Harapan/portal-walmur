<?php

namespace App\Services;

use App\Models\PesanTiket;
use App\Models\Tiket;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Klien API Humas. Hanya mengirim: tiket baru dan pesan susulan.
 * Balasan Humas masuk lewat webhook (WebhookHumasController).
 */
class HumasClient
{
    /** @return array{ticket_id: string, msg_id: string} */
    public function buatTiket(Tiket $tiket, PesanTiket $pesan): array
    {
        $respons = $this->klien()->post('/api/v1/tiket', [
            'client_msg_id' => $pesan->client_msg_id,
            'kategori' => $tiket->kategori,
            // unit tujuan: PG, TK, SD, SMP, SMA, BOARDING_SMP, BOARDING_SMA, UMUM
            'unit' => $tiket->unit_tujuan,
            'judul' => $tiket->judul,
            'isi' => $pesan->isi,
            // rujukan internal portal, bukan data pribadi
            'wali_ref' => $tiket->wali_id,
            'anak_ref' => $tiket->anak_link_id,
            'lampiran' => $this->metaLampiran($pesan),
        ]);

        return $this->urai($respons, [
            'ticket_id' => ['required', 'string', 'max:64'],
            'msg_id' => ['required', 'string', 'max:64'],
        ]);
    }

    /** @return array{msg_id: string} */
    public function kirimPesan(Tiket $tiket, PesanTiket $pesan): array
    {
        $respons = $this->klien()->post(
            '/api/v1/tiket/'.rawurlencode($tiket->humas_ticket_id).'/pesan',
            [
                'client_msg_id' => $pesan->client_msg_id,
                'isi' => $pesan->isi,
                'lampiran' => $this->metaLampiran($pesan),
            ],
        );

        return $this->urai($respons, [
            'msg_id' => ['required', 'string', 'max:64'],
        ]);
    }

        /**
     * Dipakai polling cadangan. Respons diperlakukan sebagai data tak
     * tepercaya: skema divalidasi dan ticket_id harus sama dengan yang diminta.
     *
     * @return array{ticket_id: string, status: ?string, pesan: list<array{msg_id: string, dari: string, isi: string}>}
     */
    public function ambilTiket(string $humasTicketId): array
    {
        $respons = $this->klien()->get('/api/v1/tiket/'.rawurlencode($humasTicketId));

        $data = $this->urai($respons, [
            'ticket_id' => ['required', 'string', 'max:64'],
            'status' => ['nullable', Rule::in(array_keys(Tiket::STATUS))],
            'pesan' => ['present', 'array', 'max:500'],
            'pesan.*.msg_id' => ['required', 'string', 'max:64'],
            'pesan.*.dari' => ['required', Rule::in(['wali', 'humas'])],
            'pesan.*.isi' => ['required', 'string', 'max:5000'],
        ]);

        if ($data['ticket_id'] !== $humasTicketId) {
            throw new RuntimeException('Humas mengembalikan tiket yang berbeda.');
        }

        $data['status'] ??= null;
        $data['pesan'] = array_values($data['pesan']);

        return $data;
    }

    private function klien(): PendingRequest
    {
        $url = config('services.humas.url');
        $token = config('services.humas.token');

        if (! is_string($url) || $url === '' || ! is_string($token) || $token === '') {
            throw new RuntimeException('Konfigurasi Humas belum lengkap.');
        }

        return Http::baseUrl($url)
            ->withToken($token)
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(10);
    }

    private function urai(Response $respons, array $aturan): array
    {
        // 2xx saja yang dianggap berhasil; selain itu job akan mengulang
        if (! $respons->successful()) {
            throw new RuntimeException('Humas menjawab status '.$respons->status());
        }

        $isi = $respons->json();
        if (! is_array($isi)) {
            throw new RuntimeException('Respons Humas bukan JSON.');
        }

        $v = Validator::make($isi, $aturan);
        if ($v->fails()) {
            throw new RuntimeException('Respons Humas tidak sesuai skema.');
        }

        return $v->validated();
    }

    private function metaLampiran(PesanTiket $pesan): array
    {
        return $pesan->lampiran
            ->map(fn ($l) => ['nama' => $l->nama_asli, 'mime' => $l->mime, 'ukuran' => $l->ukuran])
            ->values()
            ->all();
    }
}