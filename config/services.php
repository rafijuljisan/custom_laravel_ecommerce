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

    'fcm' => [
       'credentials' => env('FIREBASE_CREDENTIALS'),

       // Web push (browser) config: Firebase Console → Project settings → Your apps → LikeyShop_Order (web)
       'web' => [
           'api_key'             => env('FIREBASE_WEB_API_KEY'),
           'auth_domain'         => env('FIREBASE_WEB_AUTH_DOMAIN'),
           'project_id'          => env('FIREBASE_WEB_PROJECT_ID'),
           'messaging_sender_id' => env('FIREBASE_WEB_MESSAGING_SENDER_ID'),
           'app_id'              => env('FIREBASE_WEB_APP_ID'),
           // Project settings → Cloud Messaging → Web Push certificates → Generate key pair
           'vapid_key'           => env('FIREBASE_WEB_VAPID_KEY'),
       ],
   ],
    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'fraud_check' => [
        'key' => env('FRAUD_CHECK_API_KEY'),
    ],
    'redx' => [
        'store_id'        => env('REDX_DEFAULT_STORE_ID'),
        'default_area_id' => env('REDX_DEFAULT_AREA_ID', 1),
    ],

    'pathao' => [
        'store_id'        => env('PATHAO_DEFAULT_STORE_ID'),
        'sender_phone'    => env('PATHAO_SENDER_PHONE'),
        'default_city_id' => env('PATHAO_DEFAULT_CITY_ID', 1),
        'default_zone_id' => env('PATHAO_DEFAULT_ZONE_ID', 1),
        'default_area_id' => env('PATHAO_DEFAULT_AREA_ID', 1),
        'webhook_integration_secret' => env('PATHAO_WEBHOOK_INTEGRATION_SECRET', 'f3992ecc-59da-4cbe-a049-a13da2018d51'),
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id'   => env('TELEGRAM_CHAT_ID'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => env('FACEBOOK_REDIRECT_URI'),
    ],
];
