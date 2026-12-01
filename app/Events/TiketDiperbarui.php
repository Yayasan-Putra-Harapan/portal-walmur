<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Sinyal bahwa sebuah keluhan berubah (balasan Humas masuk, status kirim
 * berubah). Isinya hanya id tiket: peramban lalu memuat ulang data lewat
 * HTTP biasa yang tetap melewati Policy. Tidak ada isi pesan di WebSocket.
 */
class TiketDiperbarui implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public string $tiketId) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('tiket.'.$this->tiketId)];
    }

    public function broadcastAs(): string
    {
        return 'tiket.diperbarui';
    }

    public function broadcastWith(): array
    {
        return ['tiket_id' => $this->tiketId];
    }
}