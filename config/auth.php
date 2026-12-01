<?php

use App\Models\AdminUser;
use App\Models\WaliUser;

return [

    'defaults' => [
        'guard' => 'wali',
        'passwords' => 'users',
    ],

    'guards' => [
        'wali' => ['driver' => 'session', 'provider' => 'wali_users'],
        'admin' => ['driver' => 'session', 'provider' => 'admin_users'],
    ],

    'providers' => [
        'wali_users' => ['driver' => 'eloquent', 'model' => WaliUser::class],
        'admin_users' => ['driver' => 'eloquent', 'model' => AdminUser::class],
    ],

    // Portal tidak punya fitur lupa kata sandi: wali masuk dengan kode email.
    'passwords' => [],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];