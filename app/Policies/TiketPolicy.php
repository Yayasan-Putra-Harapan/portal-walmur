<?php

namespace App\Policies;

use App\Models\Tiket;
use App\Models\WaliUser;
use Illuminate\Auth\Access\Response;

class TiketPolicy
{
    /**
     * Wali hanya boleh membuka keluhan miliknya. Milik orang lain dijawab
     * 404 supaya keberadaannya tidak bocor (API1 BOLA).
     */
    public function lihat(WaliUser $wali, Tiket $tiket): Response
    {
        return $tiket->wali_id === $wali->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Membalas hanya untuk pemilik dan selama keluhan belum selesai.
     */
    public function balas(WaliUser $wali, Tiket $tiket): Response
    {
        if ($tiket->wali_id !== $wali->id) {
            return Response::denyAsNotFound();
        }

        return $tiket->status === Tiket::SELESAI
            ? Response::deny('Keluhan ini sudah selesai dan tidak dapat dibalas.')
            : Response::allow();
    }
}