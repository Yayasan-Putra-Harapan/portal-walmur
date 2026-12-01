<?php

namespace App\Console\Commands;

use App\Models\Tiket;
use App\Services\HumasClient;
use App\Services\PenerimaBalasanHumas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cadangan bila webhook Humas gagal sampai: ambil isi tiket yang masih
 * terbuka langsung dari API Humas dan simpan balasan yang terlewat.
 * Dijadwalkan tiap 5 menit di routes/console.php.
 */
class SinkronHumas extends Command
{
    protected $signature = 'humas:sinkron {--batas=100 : Jumlah tiket maksimal per putaran}';

    protected $description = 'Ambil balasan Humas yang terlewat untuk tiket yang masih terbuka';

    public function handle(HumasClient $humas, PenerimaBalasanHumas $penerima): int
    {
        $tiket = Tiket::query()
            ->whereNotNull('humas_ticket_id')
            ->where('status', '!=', Tiket::SELESAI)
            ->orderBy('updated_at')
            ->limit(max(1, (int) $this->option('batas')))
            ->get();

        $baru = 0;
        $gagal = 0;

        foreach ($tiket as $t) {
            try {
                $data = $humas->ambilTiket($t->humas_ticket_id);
            } catch (Throwable $e) {
                // satu tiket gagal tidak menghentikan tiket lain
                $gagal++;
                Log::warning('Sinkron Humas gagal.', ['tiket' => $t->id, 'alasan' => $e->getMessage()]);

                continue;
            }

            foreach ($data['pesan'] as $p) {
                if ($p['dari'] === 'humas' && $penerima->terima($t, $p['msg_id'], $p['isi'])) {
                    $baru++;
                }
            }

            if (! empty($data['status'])) {
                $penerima->majukanStatus($t->fresh(), $data['status']);
            }
        }

        $this->info("Tiket diperiksa: {$tiket->count()}. Balasan baru: {$baru}. Gagal diperiksa: {$gagal}.");

        return self::SUCCESS;
    }
}