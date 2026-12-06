<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tanda baca informasi: satu baris per wali per informasi, dicatat saat wali
 * pertama kali membuka halaman informasi. Dipakai rekap sebagai angka gabungan.
 */
class InformasiDibaca extends Model
{
    public $timestamps = false;

    protected $table = 'informasi_dibaca';

    protected $fillable = ['informasi_id', 'wali_id', 'dibaca_at'];

    protected function casts(): array
    {
        return ['dibaca_at' => 'datetime'];
    }

    /** Catat sekali saja; pembukaan berikutnya tidak menambah baris. */
    public static function tandai(string $informasiId, string $waliId): void
    {
        static::query()->insertOrIgnore([
            'informasi_id' => $informasiId,
            'wali_id' => $waliId,
            'dibaca_at' => now(),
        ]);
    }

    public function informasi(): BelongsTo
    {
        return $this->belongsTo(Informasi::class, 'informasi_id');
    }
}
