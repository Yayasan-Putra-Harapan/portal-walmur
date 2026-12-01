<?php

namespace App\Models;

use App\Models\Lampiran;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PesanTiket extends Model
{
    use HasUuids;

    // tabel hanya punya created_at
    public const UPDATED_AT = null;

    protected $table = 'pesan_tiket';

        protected $fillable = ['client_msg_id', 'humas_msg_id', 'pengirim', 'isi', 'status_kirim'];

    protected $hidden = ['humas_msg_id'];

    public function tiket(): BelongsTo
    {
        return $this->belongsTo(Tiket::class, 'tiket_id');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(Lampiran::class, 'pesan_tiket_id');
    }
}