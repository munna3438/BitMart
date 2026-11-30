<?php

return [

    'currency' => 'BDT',

    'delivery' => [
        'standard' => [
            'label' => 'Standard delivery',
            'charge' => 60,
            'free_over' => 2000,
        ],
        'express' => [
            'label' => 'Express delivery',
            'charge' => 120,
            'free_over' => null,
        ],
        'pickup' => [
            'label' => 'Store pickup',
            'charge' => 0,
            'free_over' => null,
        ],
    ],

    'free_delivery_threshold' => 2000,

    'cart' => [
        'max_quantity_per_line' => 10,
    ],

    'order_prefix' => 'BM',

    'districts' => [
        'Dhaka', 'Chattogram', 'Khulna', 'Rajshahi', 'Sylhet', 'Barishal', 'Rangpur', 'Mymensingh', 'Cumilla', 'Narayanganj',
    ],

    'payments' => [
        'cod' => true,
        'sslcommerz' => [
            'enabled' => (bool) env('SSLCZ_ENABLED', true),
            'store_id' => env('SSLCZ_STORE_ID', 'testbox'),
            'store_password' => env('SSLCZ_STORE_PASSWORD', 'qwerty'),
            'sandbox' => (bool) env('SSLCZ_SANDBOX', true),
        ],
    ],

    'notifications' => [
        'admin_email' => env('BITMART_ADMIN_EMAIL', env('ADMIN_EMAIL', 'admin@bitmart.test')),
        'mail' => (bool) env('BITMART_NOTIFY_MAIL', true),
        'sms' => [
            'enabled' => (bool) env('BITMART_NOTIFY_SMS', false),
            'driver' => env('BITMART_SMS_DRIVER', 'log'),
            'from' => env('BITMART_SMS_FROM', 'BitMart'),
            'endpoint' => env('BITMART_SMS_ENDPOINT'),
            'api_key' => env('BITMART_SMS_API_KEY'),
        ],
    ],

    'ai' => [
        'enabled' => (bool) env('BITMART_AI_ENABLED', true),
        'provider' => env('BITMART_AI_PROVIDER', 'gemini'),
        'model' => env('BITMART_AI_MODEL', 'gemini-3.5-flash-lite'),
        'api_key' => env('GEMINI_API_KEY', env('BITMART_AI_API_KEY')),
        'base_url' => env('BITMART_AI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'max_tokens' => (int) env('BITMART_AI_MAX_TOKENS', 800),
        'timeout' => (int) env('BITMART_AI_TIMEOUT', 30),
        'max_products' => (int) env('BITMART_AI_MAX_PRODUCTS', 4),
        'history_turns' => (int) env('BITMART_AI_HISTORY_TURNS', 10),
        'rate_limit' => (int) env('BITMART_AI_RATE_LIMIT', 30),
    ],

];
