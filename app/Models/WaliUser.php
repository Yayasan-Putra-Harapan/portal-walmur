<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class WaliUser extends Authenticatable
{
    use HasUuids;

    protected $table = 'wali_users';

    protected $fillable = ['core_guardian_id', 'last_login_at'];

    protected function casts(): array
    {
        return ['last_login_at' => 'datetime'];
    }

    public function anak(): HasMany
    {
        return $this->hasMany(WaliAnak::class, 'wali_id');
    }
}