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

    'clothsy' => [
        'base_url' => env('CLOTHSY_BASE_URL', 'https://api.clothsyai.fabricvton.com/api/v1'),
        'key' => env('CLOTHSY_KEY'),
        'mock' => (bool) env('CLOTHSY_MOCK', true),
        'starts_per_minute' => (int) env('CLOTHSY_STARTS_PER_MINUTE', 10),
        'poll_interval' => (int) env('CLOTHSY_POLL_INTERVAL', 2),
        'timeout' => (int) env('CLOTHSY_TIMEOUT', 20),
    ],

];
