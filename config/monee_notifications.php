<?php

return [
    'whatsapp' => [
        'enabled' => filter_var(env('WHATSAPP_NOTIFICATIONS_ENABLED', false), FILTER_VALIDATE_BOOL),
        'provider' => env('WHATSAPP_PROVIDER', 'meta'), // meta|twilio
        'bot_name' => env('WHATSAPP_BOT_NAME', 'Moneé'),
        'to' => env('WHATSAPP_NOTIFY_TO', ''), // E.164, e.g. +5037831492
        // Meta WhatsApp Cloud API
        'meta_token' => env('WHATSAPP_META_TOKEN', ''),
        'meta_phone_number_id' => env('WHATSAPP_META_PHONE_NUMBER_ID', ''),
        'meta_api_version' => env('WHATSAPP_META_API_VERSION', 'v21.0'),
        // Twilio (optional)
        'twilio_sid' => env('TWILIO_ACCOUNT_SID', ''),
        'twilio_token' => env('TWILIO_AUTH_TOKEN', ''),
        'twilio_from' => env('TWILIO_WHATSAPP_FROM', ''), // whatsapp:+14155238886
    ],
];
