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
         'ai' => [
        'url' => env('AI_SERVICE_URL', 'http://127.0.0.1:8001'),
        'key' => env('AI_SERVICE_KEY'),
        'min_score' => (float) env('AI_MIN_SCORE', 0),
        'rule_strong_score' => (float) env('AI_RULE_STRONG_SCORE', 0.85),
            'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),
    ],
        'shopify' => [
        // Shopify har 3 mahine naya version nikalta hai; zaroorat par .env mein badal sakte hain
        'api_version' => env('SHOPIFY_API_VERSION', '2026-07'),
    ],

];
