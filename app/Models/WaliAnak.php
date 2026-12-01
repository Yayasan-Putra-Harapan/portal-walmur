<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaliAnak extends Model
{
    use HasUuids;

    protected $table = 'wali_anak';

    protected $fillable = [
        'wali_id', 'core_student_id', 'jenjang', 'status_asrama',
        'status', 'linked_at', 'last_verified_at',
    ];

    // Id siswa asli tidak pernah dikirim ke peramban (blueprint, API1 dan API3).
    protected $hidden = ['core_student_id'];

    protected function casts(): array
    {
        return [
            'status_asrama' => 'boolean',
            'linked_at' => 'datetime',
            'last_verified_at' => 'datetime',
        ];
    }

    public function wali(): BelongsTo
    {
        return $this->belongsTo(WaliUser::class, 'wali_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }
}