<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'core' => [
        'url' => env('CORE_API_URL'),
        'token' => env('CORE_API_TOKEN'),
        'lupa_sandi_url' => env('CORE_LUPA_SANDI_URL'),
        'status_path' => env('CORE_STATUS_PATH', '/api/v1/units'),
    ],

    'sia' => [
        'url' => env('SIA_API_URL'),
        'token' => env('SIA_API_TOKEN'),
    ],

    'lms' => [
        'url' => env('LMS_API_URL'),
        'token' => env('LMS_API_TOKEN'),
    ],

    'keuangan' => [
        'url' => env('KEUANGAN_API_URL'),
        'token' => env('KEUANGAN_API_TOKEN'),
    ],

    'siboard' => [
        'url' => env('SIBOARD_API_URL'),
        'token' => env('SIBOARD_API_TOKEN'),
    ],

    'humas' => [
        'url' => env('HUMAS_API_URL'),
        'token' => env('HUMAS_API_TOKEN'),
        'webhook_secret' => env('HUMAS_WEBHOOK_SECRET'),
        'webhook_secret_lama' => env('HUMAS_WEBHOOK_SECRET_LAMA'),
    ],

];