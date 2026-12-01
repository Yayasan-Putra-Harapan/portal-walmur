<?php

namespace App\Models;

use App\Models\PesanTiket;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tiket extends Model
{
    use HasUuids;

    public const BARU = 'baru';

    public const DIPROSES = 'diproses';

    public const SELESAI = 'selesai';

    public const STATUS = [
        self::BARU => 'Baru',
        self::DIPROSES => 'Diproses',
        self::SELESAI => 'Selesai',
    ];

    public const KATEGORI = [
        'akademik' => 'Akademik',
        'keuangan' => 'Keuangan',
        'asrama' => 'Asrama',
        'fasilitas' => 'Fasilitas',
        'lainnya' => 'Lainnya',
    ];

    protected $table = 'tiket';

    protected $fillable = ['wali_id', 'anak_link_id', 'kategori', 'judul', 'status'];

    // id dari Humas tidak pernah ikut terkirim ke peramban
    protected $hidden = ['humas_ticket_id'];

    public function wali(): BelongsTo
    {
        return $this->belongsTo(WaliUser::class, 'wali_id');
    }

    public function anak(): BelongsTo
    {
        return $this->belongsTo(WaliAnak::class, 'anak_link_id');
    }

    public function pesan(): HasMany
    {
        return $this->hasMany(PesanTiket::class, 'tiket_id');
    }

    public function namaKategori(): string
    {
        return self::KATEGORI[$this->kategori] ?? (string) $this->kategori;
    }

    public function namaStatus(): string
    {
        return self::STATUS[$this->status] ?? (string) $this->status;
    }
}