<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LinkAttempt extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['wali_id', 'hasil', 'ip'];
}