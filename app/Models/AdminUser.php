<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;

class AdminUser extends Authenticatable
{
    use HasUuids;

    protected $table = 'admin_users';

    protected $fillable = ['nama', 'email', 'password', 'peran', 'jenjang', 'aktif', 'last_login_at'];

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
        return $this->peran === 'admin_yayasan';
    }
}