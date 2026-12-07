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
        'job_created_template' => env('WHATSAPP_JOB_CREATED_TEMPLATE', ''),
        'job_created_language' => env('WHATSAPP_JOB_CREATED_LANGUAGE', 'ar'),
        'test_key' => env('WHATSAPP_TEST_KEY'),
    ],

    'vonage' => [
        'url' => env('VONAGE_MESSAGES_URL', 'https://api.nexmo.com/v1/messages'),
        'api_key' => env('VONAGE_API_KEY'),
        'api_secret' => env('VONAGE_API_SECRET'),
        'from' => env('VONAGE_WHATSAPP_FROM'),
        'application_id' => env('VONAGE_APPLICATION_ID'),
        'private_key_base64' => env('VONAGE_PRIVATE_KEY_BASE64'),
    ],
        'standing' => [
        'url' => env('STANDING_SMS_URL', 'https://gateway.standingtech.com/api/v4/sms/send'),
        'token' => env('STANDING_SMS_TOKEN'),
        'sender_id' => env('STANDING_SMS_SENDER_ID'),
        'type' => env('STANDING_SMS_TYPE', 'whatsapp'),
    ],

    'frontend' => [
        'url' => env('FRONTEND_URL_WWW', env('FRONTEND_URL', 'https://www.nozan-service.com')),
    ],

];
