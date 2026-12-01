<?php

namespace App\Jobs;

use App\Events\TiketDiperbarui;
use App\Models\PesanTiket;
use App\Services\HumasClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mengirim satu pesan wali ke Humas. Bila gagal, diulang dengan jeda
 * bertahap: 1 menit, 5 menit, 15 menit, 1 jam. Pesan tetap tersimpan
 * di database portal apa pun hasilnya (skenario uji 15).
 */
class KirimPesanKeHumas implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var array<int, int> */
    public array $backoff = [60, 300, 900, 3600];

    public function __construct(public string $pesanId) {}

    public function handle(HumasClient $humas): void
    {
        $pesan = PesanTiket::with(['tiket', 'lampiran'])->find($this->pesanId);

        // pesan dihapus, atau sudah terkirim oleh percobaan sebelumnya
        if ($pesan === null || $pesan->status_kirim === 'terkirim' || $pesan->pengirim !== 'wali') {
            return;
        }

        $tiket = $pesan->tiket;

        if ($tiket->humas_ticket_id === null) {
            if (! $this->pesanPertama($pesan)) {
                // tiketnya belum terbentuk di Humas; tunggu job pesan pertama
                $this->release(60);

                return;
            }

            $hasil = $humas->buatTiket($tiket, $pesan);

            DB::transaction(function () use ($tiket, $pesan, $hasil) {
                $tiket->forceFill(['humas_ticket_id' => $hasil['ticket_id']])->save();
                $pesan->forceFill(['humas_msg_id' => $hasil['msg_id'], 'status_kirim' => 'terkirim'])->save();
            });

            TiketDiperbarui::dispatch($tiket->id);

            return;
        }

        $hasil = $humas->kirimPesan($tiket, $pesan);

        $pesan->forceFill(['humas_msg_id' => $hasil['msg_id'], 'status_kirim' => 'terkirim'])->save();

        TiketDiperbarui::dispatch($tiket->id);
    }

    public function failed(?Throwable $e): void
    {
        $tiketId = PesanTiket::whereKey($this->pesanId)->value('tiket_id');

        PesanTiket::whereKey($this->pesanId)
            ->where('status_kirim', '!=', 'terkirim')
            ->update(['status_kirim' => 'gagal']);

        if ($tiketId !== null) {
            TiketDiperbarui::dispatch($tiketId);
        }

        Log::warning('Pesan ke Humas gagal setelah semua percobaan.', [
            'pesan' => $this->pesanId,
            'alasan' => $e?->getMessage(),
        ]);
    }

    private function pesanPertama(PesanTiket $pesan): bool
    {
        $pertama = PesanTiket::where('tiket_id', $pesan->tiket_id)
            ->where('pengirim', 'wali')
            ->orderBy('created_at')
            ->orderBy('id')
            ->value('id');

        return $pertama === $pesan->id;
    }
}