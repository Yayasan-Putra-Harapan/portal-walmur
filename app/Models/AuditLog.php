<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    const UPDATED_AT = null;

    protected $table = 'audit_log';

    protected $fillable = ['aktor_tipe', 'aktor_id', 'aksi', 'objek', 'hasil', 'ip'];
}