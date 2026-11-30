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

    /*
    | Clerk (CLAUDE.md section 3). Only the issuer is needed to verify tokens;
    | the JWKS URL is derived from it when empty. The secret key is for the
    | Backend API (ClerkService). Check the setup with `php artisan clerk:check`.
    */
    'clerk' => [
        'secret_key' => env('CLERK_SECRET_KEY'),
        'issuer' => env('CLERK_ISSUER'),
        'jwks_url' => env('CLERK_JWKS_URL'),
        'authorized_parties' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('CLERK_AUTHORIZED_PARTIES', '')),
        ))),
    ],

];
