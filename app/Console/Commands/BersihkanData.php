<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\LinkAttempt;
use App\Models\LoginCode;
use Illuminate\Console\Command;

/**
 * Pembersihan berkala (minimisasi data, UU PDP): kode masuk yang sudah
 * kedaluwarsa atau terpakai, catatan percobaan penautan NIK, dan audit log
 * yang melewati masa simpan. Dijadwalkan harian di routes/console.php.
 */
class BersihkanData extends Command
{
    protected $signature = 'portal:bersihkan';

    protected $description = 'Hapus kode masuk lama, percobaan penautan lama, dan audit log yang melewati masa simpan';

    public function handle(): int
    {
        $batasKode = now()->subDay();

        $kode = LoginCode::query()
            ->where(fn ($q) => $q
                ->where('expires_at', '<', $batasKode)
                ->orWhere(fn ($q) => $q->whereNotNull('used_at')->where('used_at', '<', $batasKode)))
            ->delete();

        $percobaan = LinkAttempt::query()
            ->where('created_at', '<', now()->subDays((int) config('portal.simpan_percobaan_hari', 30)))
            ->delete();

        $audit = AuditLog::query()
            ->where('created_at', '<', now()->subDays((int) config('portal.simpan_audit_hari', 365)))
            ->delete();

        $this->info("Kode masuk: {$kode}. Percobaan penautan: {$percobaan}. Audit log: {$audit}.");

        return self::SUCCESS;
    }
}