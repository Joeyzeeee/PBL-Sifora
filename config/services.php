<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'signature_secret_key' => env('MIDTRANS_SIGNATURE_SECRET_KEY'),
        'production' => filter_var(env('MIDTRANS_PRODUCTION', env('MIDTRANS_IS_PRODUCTION', false)), FILTER_VALIDATE_BOOL),
        'production_merchant_verified' => filter_var(env('MIDTRANS_PRODUCTION_MERCHANT_VERIFIED', false), FILTER_VALIDATE_BOOL),
        'ca_bundle' => env('MIDTRANS_CA_BUNDLE'),
        'finish_url' => env('MIDTRANS_FINISH_URL'),
        // Legacy merchant only: opt in explicitly when its signature secret is the Server Key.
        'legacy_server_key_signature' => filter_var(env('MIDTRANS_LEGACY_SERVER_KEY_SIGNATURE', false), FILTER_VALIDATE_BOOL),
        'staging_override_enabled' => filter_var(env('MIDTRANS_STAGING_OVERRIDE_ENABLED', false), FILTER_VALIDATE_BOOL),
        'staging_override_url' => env('MIDTRANS_STAGING_OVERRIDE_URL'),
        'staging_override_host' => env('MIDTRANS_STAGING_OVERRIDE_HOST'),
        'staging_override_path' => env('MIDTRANS_STAGING_OVERRIDE_PATH'),
        'staging_finish_host' => env('MIDTRANS_STAGING_FINISH_HOST'),
        'staging_finish_path' => env('MIDTRANS_STAGING_FINISH_PATH'),
    ],
];
