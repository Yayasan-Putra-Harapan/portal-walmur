<?php

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Informasi;
use App\Models\WaliUser;
use Illuminate\Auth\Access\Response;

/**
 * Hak admin atas informasi umum (API5 BFLA):
 * - admin yayasan: semua jenjang, termasuk milik admin lain (hak khusus, D5);
 * - admin jenjang: hanya jenjangnya sendiri, dan hanya informasi miliknya.
 */
class InformasiPolicy
{
    public function buat(AdminUser $admin, string $jenjang): Response
    {
        if ($this->yayasan($admin)) {
            return Response::allow();
        }

        return $this->jenjangSendiri($admin, $jenjang)
            ? Response::allow()
            : Response::deny('Anda hanya dapat membuat informasi untuk jenjang '.$admin->jenjang.'.');
    }

    public function kelola(AdminUser $admin, Informasi $informasi): Response
    {
        if ($this->yayasan($admin)) {
            return Response::allow();
        }

        $milikSendiri = (string) $informasi->owner_admin_id === (string) $admin->getKey();

        return $milikSendiri && $this->jenjangSendiri($admin, $informasi->jenjang_sasaran)
            ? Response::allow()
            : Response::deny('Anda hanya dapat mengubah informasi milik Anda sendiri.');
    }

    /** Membaca di panel admin: admin jenjang melihat jenjangnya dan informasi untuk semua jenjang. */
    public function lihatAdmin(AdminUser $admin, Informasi $informasi): Response
    {
        if ($this->yayasan($admin)) {
            return Response::allow();
        }

        return in_array($informasi->jenjang_sasaran, [$admin->jenjang, Informasi::SEMUA], true)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

        /** Membaca di sisi wali (API1): selain jenjang anak dan "Semua jenjang", dijawab 404. */
    public function baca(WaliUser $wali, Informasi $informasi): Response
    {
        return in_array($informasi->jenjang_sasaran, Informasi::sasaranUntukWali($wali), true)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    private function yayasan(AdminUser $admin): bool
    {
        return $admin->peran === 'admin_yayasan';
    }

    private function jenjangSendiri(AdminUser $admin, ?string $jenjang): bool
    {
        return $admin->peran === 'admin_jenjang'
            && is_string($admin->jenjang)
            && $admin->jenjang !== ''
            && $jenjang === $admin->jenjang;
    }
}