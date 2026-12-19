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

    'whatsapp' => [
        'support_number' => env('WHATSAPP_SUPPORT_NUMBER', '07704330005'),
        'verify_ssl' => env('WHATSAPP_VERIFY_SSL', true),
        'ca_bundle' => env('WHATSAPP_CA_BUNDLE', ''),

        'template_language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'ar'),

        'templates' => [
            'job_created' => env('WHATSAPP_TEMPLATE_JOB_CREATED', ''),
            'booking_submitted' => env('WHATSAPP_TEMPLATE_BOOKING_SUBMITTED', ''),
            'repair_started' => env('WHATSAPP_TEMPLATE_REPAIR_STARTED', ''),
            'job_finished' => env('WHATSAPP_TEMPLATE_JOB_FINISHED', ''),
            'ready_for_pickup' => env('WHATSAPP_TEMPLATE_READY_FOR_PICKUP', ''),
            'payment_recorded' => env('WHATSAPP_TEMPLATE_PAYMENT_RECORDED', ''),
            'promise_reminder' => env('WHATSAPP_TEMPLATE_PROMISE_REMINDER', ''),
        ],

        'test_key' => env('WHATSAPP_TEST_KEY'),
    ],

    'vonage' => [
        'url' => env('VONAGE_MESSAGES_URL', 'https://api.nexmo.com/v1/messages'),
        'api_key' => env('VONAGE_API_KEY'),
        'api_secret' => env('VONAGE_API_SECRET'),
        'from' => env('VONAGE_WHATSAPP_FROM'),
    ],

    'frontend' => [
        'url' => env('FRONTEND_URL_WWW', env('FRONTEND_URL', 'https://www.nozan-service.com')),
    ],

];
