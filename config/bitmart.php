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
        'bkash' => [
            'enabled' => (bool) env('BKASH_ENABLED', true),
            'base_url' => rtrim(env('BKASH_BASE_URL', 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'), '/'),
            'username' => env('BKASH_USER_NAME', 'sandboxTokenizedUser02'),
            'password' => env('BKASH_PASSWORD', 'sandboxTokenizedUser02@12345'),
            'app_key' => env('BKASH_APP_KEY', '4f6o0cjiki2rfm34kfdadl1eqq'),
            'app_secret' => env('BKASH_APP_SECRET', '2is7hdktrekvrbljjh44ll3d9l1dtjo4pasmjvs5vl5qr3fug4b'),
            'sandbox' => (bool) env('SANDBOX', true),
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
        'provider' => env('BITMART_AI_PROVIDER', 'null'),
        'model' => env('BITMART_AI_MODEL'),
        'api_key' => env('BITMART_AI_API_KEY'),
        'base_url' => env('BITMART_AI_BASE_URL'),
        'max_tokens' => (int) env('BITMART_AI_MAX_TOKENS', 400),
        'timeout' => (int) env('BITMART_AI_TIMEOUT', 15),
        'max_products' => (int) env('BITMART_AI_MAX_PRODUCTS', 4),
        'history_turns' => (int) env('BITMART_AI_HISTORY_TURNS', 6),
        'rate_limit' => (int) env('BITMART_AI_RATE_LIMIT', 20),
    ],

];
