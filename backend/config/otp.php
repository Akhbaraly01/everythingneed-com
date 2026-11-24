<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OTP Provider
    |--------------------------------------------------------------------------
    |
    | Supported providers: "dev" (no real SMS/mail; code logged and fixed
    | dev code accepted), "twilio" (SMS), "sendgrid" (email).
    | Set the real provider + credentials in .env when you have them.
    |
    */

    'provider' => env('OTP_PROVIDER', 'dev'),

    /*
    |--------------------------------------------------------------------------
    | Dev mode (provider === "dev")
    |--------------------------------------------------------------------------
    |
    | When true, every OTP request logs the code and accepts the fixed
    | OTP_DEV_CODE for verification. No email or SMS leaves the server.
    */

    'dev' => env('OTP_DEV', true),
    'dev_code' => env('OTP_DEV_CODE', '123456'),

    /*
    |--------------------------------------------------------------------------
    | TTL (seconds)
    |--------------------------------------------------------------------------
    */

    'ttl' => env('OTP_TTL', 300),

    /*
    |--------------------------------------------------------------------------
    | Twilio (SMS)
    |--------------------------------------------------------------------------
    */

    'twilio' => [
        'sid' => env('TWILIO_SID'),
        'token' => env('TWILIO_TOKEN'),
        'from' => env('TWILIO_FROM'),
    ],

    /*
    |--------------------------------------------------------------------------
    | SendGrid (email)
    |--------------------------------------------------------------------------
    */

    'sendgrid' => [
        'key' => env('SENDGRID_KEY'),
        'from' => env('OTP_EMAIL_FROM', 'hello@everythingneed.com'),
        'from_name' => env('OTP_EMAIL_FROM_NAME', 'EverythingNeed'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate limit: max OTP requests per contact per window
    |--------------------------------------------------------------------------
    */

    'rate_limit' => [
        'max' => env('OTP_RATE_MAX', 5),
        'every' => env('OTP_RATE_EVERY', 60), // seconds
    ],

];
