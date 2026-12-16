<?php

return [

    // account that receives the transfers of Moroccan companies; shown on Abonnement once BANK_RIB is set
    'bank' => ['name' => env('BANK_NAME'), 'holder' => env('BANK_HOLDER'), 'rib' => env('BANK_RIB')],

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

    // AI invoice scanner (2026-11-24). Without a key the button explains it is not configured yet.
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'scans_per_month' => (int) env('AI_SCANS_PER_MONTH', 30),
        'copilot_per_month' => (int) env('AI_COPILOT_PER_MONTH', 150),
    ],

    // Online payment of plans (2026-11-29). Without both keys the checkout page doesn't exist. mode: sandbox (test) | live.
    'paypal' => [
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'secret' => env('PAYPAL_CLIENT_SECRET'),
        'mode' => env('PAYPAL_MODE', 'sandbox'),
        'webhook_id' => env('PAYPAL_WEBHOOK_ID'),   // php artisan paypal:webhook
    ],

    // confirmation codes by WhatsApp (Cloud API); empty = the channel is not offered
    'whatsapp' => [
        'token' => env('WHATSAPP_TOKEN'),
        'phone_id' => env('WHATSAPP_PHONE_ID'),
        'template' => env('WHATSAPP_TEMPLATE', 'stokito_code'),
        'lang' => env('WHATSAPP_TEMPLATE_LANG', 'fr'),
        'version' => env('WHATSAPP_API_VERSION', 'v23.0'),
    ],

    // Meta Conversions API (2026-12-16): server-side CompleteRegistration, only with the cookie-banner consent. Empty token = off.
    'meta' => [
        'pixel_id' => env('META_PIXEL_ID', '1151442737472030'),
        'capi_token' => env('META_CAPI_TOKEN'),
        'test_event_code' => env('META_TEST_EVENT_CODE'),
        'version' => env('META_GRAPH_VERSION', 'v23.0'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
