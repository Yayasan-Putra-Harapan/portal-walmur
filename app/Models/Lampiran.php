<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lampiran extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $table = 'lampiran';

    protected $fillable = ['path', 'nama_asli', 'mime', 'ukuran'];

    // lokasi berkas di disk tidak pernah ikut terkirim ke peramban
    protected $hidden = ['path'];

    protected function casts(): array
    {
        return ['ukuran' => 'integer'];
    }

    public function pesan(): BelongsTo
    {
        return $this->belongsTo(PesanTiket::class, 'pesan_tiket_id');
    }
}