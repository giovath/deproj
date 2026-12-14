<?php

return [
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

    'tiktok' => [
        'client_id' => env('TIKTOK_CLIENT_KEY'),
        'client_secret' => env('TIKTOK_CLIENT_SECRET'),
        'redirect' => env('TIKTOK_REDIRECT_URI'),

        'admin_ids' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TIKTOK_ADMIN_IDS', ''))
        ))),
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
    ],

    'gamezop' => [
        'token' => env('GAMEZOP_API_TOKEN'),
        'lang' => env('GAMEZOP_LANG', 'pt'),
    ],

    'gamepix' => [
        'feed' => env('GAMEPIX_FEED'),
        'sid' => env('GAMEPIX_SID'),
        'pagination' => env('GAMEPIX_PAGINATION', 96),
    ],
    'monetag' => [
        'postback_secret' => env('MONETAG_POSTBACK_SECRET'),
    ],
];
