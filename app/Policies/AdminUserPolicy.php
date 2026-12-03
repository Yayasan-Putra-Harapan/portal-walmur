<?php

namespace App\Policies;

use App\Models\AdminUser;
use Illuminate\Auth\Access\Response;

/**
 * Plotting admin portal (API5 BFLA): hanya superadmin MDM yang menetapkan
 * guru/karyawan sebagai admin yayasan atau admin jenjang. Yang dapat diubah
 * hanya baris plotting admin, bukan akun superadmin.
 */
class AdminUserPolicy
{
    public function plotting(AdminUser $aktor): Response
    {
        return $aktor->isSuperadmin()
            ? Response::allow()
            : Response::deny('Hanya superadmin yang dapat mengatur admin portal.');
    }

    public function ubahPlot(AdminUser $aktor, AdminUser $sasaran): Response
    {
        if (! $aktor->isSuperadmin()) {
            return Response::deny('Hanya superadmin yang dapat mengatur admin portal.');
        }

        return in_array($sasaran->peran, [AdminUser::YAYASAN, AdminUser::JENJANG], true)
            ? Response::allow()
            : Response::deny('Akun ini bukan admin hasil plotting.');
    }
}
