<?php

use App\Models\Tiket;
use App\Models\WaliUser;
use Illuminate\Support\Facades\Broadcast;

// Kanal privat per keluhan: hanya wali pemilik tiket yang boleh berlangganan (API1 BOLA).
Broadcast::channel('tiket.{tiketId}', function (WaliUser $wali, string $tiketId) {
    return Tiket::whereKey($tiketId)->where('wali_id', $wali->id)->exists();
}, ['guards' => ['wali']]);