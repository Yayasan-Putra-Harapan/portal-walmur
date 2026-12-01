<?php

namespace App\Policies;

use App\Models\WaliAnak;
use App\Models\WaliUser;
use Illuminate\Auth\Access\Response;

class WaliAnakPolicy
{
    // Tautan milik wali lain dijawab 404 agar keberadaannya tidak bocor.
    public function kelola(WaliUser $wali, WaliAnak $tautan): Response
    {
        return $tautan->wali_id === $wali->id ? Response::allow() : Response::denyAsNotFound();
    }

        // Data anak hanya dibuka untuk pemilik tautan, dan hanya selama tautan masih aktif.
    public function lihat(WaliUser $wali, WaliAnak $tautan): Response
    {
        return $tautan->wali_id === $wali->id && $tautan->status === 'aktif'
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}