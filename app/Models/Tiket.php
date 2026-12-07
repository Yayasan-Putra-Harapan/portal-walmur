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

    /**
     * Unit tujuan keluhan. Kunci (kode) yang dikirim ke Humas sebagai field `unit`;
     * nilainya label untuk wali. Urutan = urutan di dropdown.
     */
    public const UNIT = [
        'PG' => 'PG',
        'TK' => 'TK',
        'SD' => 'SD',
        'SMP' => 'SMP',
        'SMA' => 'SMA',
        'BOARDING_SMP' => 'Boarding SMP',
        'BOARDING_SMA' => 'Boarding SMA',
        'UMUM' => 'Umum / Yayasan',
    ];

    protected $table = 'tiket';

    protected $fillable = ['wali_id', 'anak_link_id', 'kategori', 'unit_tujuan', 'judul', 'status'];

    /**
     * Unit yang boleh dipilih bila keluhan terkait anak tertentu.
     * Satu pilihan = otomatis. PAUD belum dibedakan PG/TK di data portal, jadi wali memilih.
     * Anak asrama boleh ke unit boarding atau ke sekolahnya (boarding didahulukan).
     *
     * @return list<string>
     */
    public static function unitUntukAnak(?string $jenjang, bool $asrama): array
    {
        return match ($jenjang) {
            'PAUD' => ['PG', 'TK'],
            'SD' => ['SD'],
            'SMP' => $asrama ? ['BOARDING_SMP', 'SMP'] : ['SMP'],
            'SMA' => $asrama ? ['BOARDING_SMA', 'SMA'] : ['SMA'],
            default => array_keys(self::UNIT),
        };
    }

    public function namaUnit(): ?string
    {
        return self::UNIT[$this->unit_tujuan] ?? null;
    }

    // id dari Humas tidak pernah ikut terkirim ke peramban
    protected $hidden = ['humas_ticket_id'];

    protected function casts(): array
    {
        return ['selesai_at' => 'datetime'];
    }

    /** Catat kapan keluhan pertama kali berstatus selesai (bahan rekap waktu penyelesaian). */
    protected static function booted(): void
    {
        static::saving(function (Tiket $tiket) {
            if ($tiket->status === self::SELESAI && $tiket->selesai_at === null) {
                $tiket->selesai_at = now();
            }
        });
    }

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