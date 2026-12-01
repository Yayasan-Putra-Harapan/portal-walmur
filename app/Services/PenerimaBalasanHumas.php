<?php

namespace App\Services;

use App\Events\TiketDiperbarui;
use App\Models\PesanTiket;
use App\Models\Tiket;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Satu pintu untuk menyimpan balasan Humas, dipakai webhook dan polling
 * cadangan. humas_msg_id yang unik menjamin balasan tidak tersimpan ganda
 * walau datang dari dua jalur.
 */
class PenerimaBalasanHumas
{
    private const URUTAN = [Tiket::BARU => 1, Tiket::DIPROSES => 2, Tiket::SELESAI => 3];

    /**
     * @return bool true bila balasan baru tersimpan, false bila sudah pernah
     */
    public function terima(Tiket $tiket, string $msgId, string $isi, ?string $status = null): bool
    {
        if (PesanTiket::where('humas_msg_id', $msgId)->exists()) {
            return false;
        }

        try {
            DB::transaction(function () use ($tiket, $msgId, $isi, $status) {
                $tiket->pesan()->create([
                    'client_msg_id' => (string) Str::uuid(),
                    'humas_msg_id' => $msgId,
                    'pengirim' => 'humas',
                    'isi' => trim(strip_tags($isi)),
                    'status_kirim' => 'terkirim',
                ]);

                $baru = $status ?? ($tiket->status === Tiket::BARU ? Tiket::DIPROSES : $tiket->status);

                // Status hanya boleh maju (baru → diproses → selesai), juga lewat webhook.
                if ((self::URUTAN[$baru] ?? 0) > (self::URUTAN[$tiket->status] ?? 0)) {
                    $tiket->forceFill(['status' => $baru])->save();
                }
                $tiket->touch();
            });
        } catch (QueryException $e) {
            // dua jalur datang bersamaan: yang kalah balapan dianggap duplikat
            if (PesanTiket::where('humas_msg_id', $msgId)->exists()) {
                return false;
            }

            throw $e;
        }

        TiketDiperbarui::dispatch($tiket->id);

        return true;
    }

    /**
     * Dipakai polling: status hanya boleh maju (baru → diproses → selesai),
     * supaya data Humas yang tertinggal tidak memundurkan status.
     */
    public function majukanStatus(Tiket $tiket, string $status): bool
    {
        if ((self::URUTAN[$status] ?? 0) <= (self::URUTAN[$tiket->status] ?? 0)) {
            return false;
        }

        $tiket->forceFill(['status' => $status])->save();

        TiketDiperbarui::dispatch($tiket->id);

        return true;
    }
}