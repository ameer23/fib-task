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


    'fib' => [
        'base_url' => env(
            'FIB_BASE_URL',
            'https://fib.stage.fib.iq'
        ),

        'payment' => [
            'client_id' => env('FIB_PAYMENT_CLIENT_ID'),
            'client_secret' => env('FIB_PAYMENT_CLIENT_SECRET'),
        ],

        'payout' => [
            'client_id' => env('FIB_PAYOUT_CLIENT_ID'),
            'client_secret' => env('FIB_PAYOUT_CLIENT_SECRET'),
        ],

        'admin' => [
            'username' => env('DEMO_ADMIN_USERNAME'),
            'password' => env('DEMO_ADMIN_PASSWORD'),
        ],

        'auth_base_url' => env(
            'FIB_AUTH_BASE_URL',
            'https://fib-stage.fib.iq'
        ),

    ],


];
