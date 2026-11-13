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
            'enabled' => (bool) env('SSLCZ_ENABLED', false),
            'store_id' => env('SSLCZ_STORE_ID'),
            'store_password' => env('SSLCZ_STORE_PASSWORD'),
            'sandbox' => (bool) env('SSLCZ_SANDBOX', true),
        ],
    ],

    'ai' => [
        'enabled' => (bool) env('BITMART_AI_ENABLED', false),
    ],

];
