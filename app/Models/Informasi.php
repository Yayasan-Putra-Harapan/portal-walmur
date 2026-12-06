<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Informasi extends Model
{
    use HasUuids;

    /** Sasaran untuk semua jenjang. Hanya admin yayasan yang boleh memakainya. */
    public const SEMUA = 'SEMUA';

    public const JENJANG = ['PAUD', 'SD', 'SMP', 'SMA'];

    protected $table = 'informasi';

    protected $fillable = ['judul', 'isi', 'tanggal', 'lokasi', 'jenjang_sasaran'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'owner_admin_id');
    }

    public function berkas(): HasMany
    {
        return $this->hasMany(BerkasInformasi::class, 'informasi_id');
    }

    /** Wali yang sudah membuka informasi ini (hanya untuk dihitung di rekap). */
    public function pembaca(): HasMany
    {
        return $this->hasMany(InformasiDibaca::class, 'informasi_id');
    }

    /** @return list<string> */
    public static function semuaSasaran(): array
    {
        return [...self::JENJANG, self::SEMUA];
    }

        /**
     * Sasaran yang boleh dibaca seorang wali: "Semua jenjang" ditambah jenjang
     * anak yang tertaut aktif. Jenjang diambil dari tabel wali_anak, yang
     * diperbarui setiap verifikasi ulang ke Core Platform.
     *
     * @return list<string>
     */
    public static function sasaranUntukWali(WaliUser $wali): array
    {
        $jenjang = WaliAnak::query()
            ->where('wali_id', $wali->id)
            ->where('status', 'aktif')
            ->distinct()
            ->pluck('jenjang')
            ->all();

        return array_values(array_unique([self::SEMUA, ...$jenjang]));
    }

    public function scopeUntukWali(Builder $query, WaliUser $wali): Builder
    {
        return $query->whereIn('jenjang_sasaran', self::sasaranUntukWali($wali));
    }
}