<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\LinkAttempt;
use Illuminate\Console\Command;

/**
 * Pembersihan berkala (minimisasi data, UU PDP): catatan percobaan penautan
 * NIK dan audit log yang melewati masa simpan. Dijadwalkan harian di routes/console.php.
 */
class BersihkanData extends Command
{
    protected $signature = 'portal:bersihkan';

    protected $description = 'Hapus percobaan penautan lama dan audit log yang melewati masa simpan';

    public function handle(): int
    {
        $percobaan = LinkAttempt::query()
            ->where('created_at', '<', now()->subDays((int) config('portal.simpan_percobaan_hari', 30)))
            ->delete();

        $audit = AuditLog::query()
            ->where('created_at', '<', now()->subDays((int) config('portal.simpan_audit_hari', 365)))
            ->delete();

        $this->info("Percobaan penautan: {$percobaan}. Audit log: {$audit}.");

        return self::SUCCESS;
    }
}