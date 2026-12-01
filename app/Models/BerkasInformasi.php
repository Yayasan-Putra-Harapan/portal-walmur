<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BerkasInformasi extends Model
{
    use HasUuids;

    protected $table = 'berkas_informasi';

    protected $fillable = ['path', 'nama_asli', 'mime', 'ukuran'];

    // lokasi berkas di disk tidak pernah ikut terkirim ke peramban
    protected $hidden = ['path'];

    protected function casts(): array
    {
        return ['ukuran' => 'integer'];
    }

    public function informasi(): BelongsTo
    {
        return $this->belongsTo(Informasi::class, 'informasi_id');
    }
}