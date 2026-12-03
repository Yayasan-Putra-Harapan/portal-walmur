<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;

class AdminUser extends Authenticatable
{
    use HasUuids;

    protected $table = 'admin_users';

    public const SUPERADMIN = 'superadmin';
    public const YAYASAN = 'admin_yayasan';
    public const JENJANG = 'admin_jenjang';

    /** Batas admin aktif per peran (per jenjang untuk admin jenjang). */
    public const BATAS_PER_PERAN = 3;

    protected $fillable = [
        'core_user_id', 'core_karyawan_id', 'nama', 'email', 'nip', 'unit_mdm',
        'peran', 'jenjang', 'aktif', 'ditetapkan_oleh', 'last_login_at',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'aktif' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function isAdminYayasan(): bool
    {
        return $this->peran === self::YAYASAN;
    }

    public function isSuperadmin(): bool
    {
        return $this->peran === self::SUPERADMIN;
    }
}