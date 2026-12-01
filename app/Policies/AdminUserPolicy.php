<?php

namespace App\Policies;

use App\Models\AdminUser;
use Illuminate\Auth\Access\Response;

/**
 * Kelola akun admin (D4, API5 BFLA): hanya admin yayasan, dan yang dikelola
 * hanya akun admin jenjang. Akun admin yayasan, termasuk akun sendiri,
 * tidak dapat diubah dari panel ini.
 */
class AdminUserPolicy
{
    public function kelolaAdmin(AdminUser $aktor): Response
    {
        return $aktor->peran === 'admin_yayasan'
            ? Response::allow()
            : Response::deny('Hanya admin yayasan yang dapat mengelola akun admin.');
    }

    public function ubahAdmin(AdminUser $aktor, AdminUser $sasaran): Response
    {
        if ($aktor->peran !== 'admin_yayasan') {
            return Response::deny('Hanya admin yayasan yang dapat mengelola akun admin.');
        }

        return $sasaran->peran === 'admin_jenjang'
            ? Response::allow()
            : Response::deny('Akun admin yayasan tidak dapat diubah dari panel ini.');
    }
}