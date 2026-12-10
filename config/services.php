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

    'google' => [
    'client_id' => env('GOOGLE_CLIENT_ID'),
    'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    'redirect' => env('GOOGLE_REDIRECT_URI'),
],


'lms_api_key' => env('LMS_API_KEY'),




'lms' => [
    'url' => rtrim(env('LMS_URL', env('LMS_FRONTEND_URL', 'https://e-learning.instituthijauindonesia.or.id')), '/'),
    'sync_url' => env('LMS_SYNC_URL'),
    'integration_key' => env('LMS_INTEGRATION_KEY'),
],

'alumni' => [
    'url' => rtrim(env('ALUMNI_URL', 'https://alumni.instituthijauindonesia.or.id'), '/'),
],

'forum' => [
    'url' => rtrim(env('FORUM_URL', 'https://forum.instituthijauindonesia.or.id'), '/'),
],

'care' => [
    'url' => rtrim(env('CARE_URL', 'https://care.instituthijauindonesia.or.id'), '/'),
    'client_key' => env('CARE_CLIENT_KEY', 'ihi-care-integration-key'),
],

'in_portal' => [
    'url' => rtrim((string) env('IN_PORTAL_URL', 'https://in.instituthijauindonesia.or.id'), '/'),
    'api_key' => (string) env('IN_PORTAL_API_KEY', env('LMS_API_KEY', '')),
],

'ai_engine' => [
    'url' => rtrim((string) env('AI_ENGINE_URL', ''), '/'),
    'api_key' => (string) env('AI_ENGINE_API_KEY', ''),
],

'alumni_client' => [
    'key' => env('ALUMNI_CLIENT_KEY'),
],

'fonnte' => [
    'token' => env('FONNTE_TOKEN', '14bLfhzs11EdUvkZADqA'),
    'sender' => env('FONNTE_SENDER', '6287889645086'),
    'name' => env('FONNTE_NAME', 'care institut hijau indonesia'),
    'endpoint' => env('FONNTE_ENDPOINT', 'https://api.fonnte.com/send'),
],




    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
