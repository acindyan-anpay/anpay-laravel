<?php

/*
 * anpay for this Laravel site. Copy the values from the anpay client portal:
 * Sites → (your site) → API keys / Webhooks. `php artisan anpay:install` writes them for you.
 */
return [
    // Secret key, server side only: sk_test_… while testing, sk_live_… when live.
    'key' => env('ANPAY_KEY'),

    // Your anpay address, for example https://pay.example.lk
    'base_url' => env('ANPAY_URL'),

    // The site's webhook signing secret (whsec_…). Also checks the signed return link.
    'webhook_secret' => env('ANPAY_WEBHOOK_SECRET'),

    // Defaults for Anpay::checkout(). return_url must be on the site's allowlist in anpay.
    'return_url' => env('ANPAY_RETURN_URL'),
    'cancel_url' => env('ANPAY_CANCEL_URL'),
    'currency' => env('ANPAY_CURRENCY', 'LKR'),

    'webhook' => [
        'enabled' => true,
        'path' => env('ANPAY_WEBHOOK_PATH', 'anpay/webhook'),
        'tolerance' => 300,              // seconds of clock difference allowed
        'middleware' => [],              // no CSRF: requests are verified by signature
        'dedupe_hours' => 72,            // ignore repeats of the same event id (needs a shared cache)
    ],

    'timeout' => 30,
    'max_retries' => 2,

    // Sign every API request with the webhook secret (anpay's high-security mode requires it).
    'sign_requests' => (bool) env('ANPAY_SIGN_REQUESTS', false),
];
