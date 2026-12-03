<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Product;
use App\Services\Ai\Gemini\GeminiSalesAgent;
use App\Services\Ai\Tools\SalesAgentTools;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    $this->seed();
    RateLimiter::clear('ai');
    config([
        'bitmart.ai.provider' => 'gemini',
        'bitmart.ai.api_key' => 'test-gemini-key',
        'bitmart.ai.model' => 'gemini-2.5-flash',
        'bitmart.payments.sslcommerz.enabled' => true,
    ]);
});

test('system instruction contains exact persona and rules requested', function () {
    $prompt = GeminiSalesAgent::SYSTEM_INSTRUCTION;

    expect($prompt)->toContain('# Role & Persona')
        ->and($prompt)->toContain('friendly, smart, and persuasive E-commerce Sales & Customer Support Assistant for **Bitmart**')
        ->and($prompt)->toContain('search_products')
        ->and($prompt)->toContain('calculate_delivery')
        ->and($prompt)->toContain('create_order')
        ->and($prompt)->toContain('sslcommerz_payment_url')
        ->and($prompt)->toContain('Cash on Delivery (COD)');
});

test('search_products tool returns real products with variants and stock', function () {
    $tools = app(SalesAgentTools::class);
    $result = $tools->searchProducts('t-shirt', 1500);

    expect($result)->toHaveKeys(['count', 'products'])
        ->and($result['count'])->toBeGreaterThan(0);

    $first = $result['products'][0];
    expect($first)->toHaveKeys(['id', 'name', 'price', 'stock', 'variants', 'in_stock'])
        ->and($first['variants'])->not->toBeEmpty();

    $firstVariant = $first['variants'][0];
    expect($firstVariant)->toHaveKeys(['id', 'size', 'color', 'stock', 'price', 'in_stock']);
});

test('calculate_delivery tool returns accurate charges for Dhaka and outside Dhaka', function () {
    $tools = app(SalesAgentTools::class);

    $dhaka = $tools->calculateDelivery('Dhaka');
    expect($dhaka['delivery_charge'])->toBe(60)
        ->and($dhaka['district'])->toBe('Dhaka')
        ->and($dhaka['free_delivery_threshold'])->toBe(2000);

    $chattogram = $tools->calculateDelivery('Chattogram');
    expect($chattogram['delivery_charge'])->toBe(120)
        ->and($chattogram['district'])->toBe('Chattogram');
});

test('create_order tool validates and normalizes bangladeshi phone numbers', function () {
    $tools = app(SalesAgentTools::class);

    expect($tools->normalizePhone('+8801712345678'))->toBe('01712345678')
        ->and($tools->normalizePhone('01812345678'))->toBe('01812345678')
        ->and($tools->normalizePhone('019-1234-5678'))->toBe('01912345678')
        ->and($tools->normalizePhone('01212345678'))->toBeNull() // invalid prefix
        ->and($tools->normalizePhone('12345'))->toBeNull(); // too short
});

test('create_order tool places order with COD and commits stock', function () {
    $tools = app(SalesAgentTools::class);
    $product = Product::active()->firstOrFail();
    $variant = $product->variants()->where('is_active', true)->where('stock', '>', 0)->firstOrFail();
    $initialStock = $variant->stock;

    $orderResult = $tools->createOrder([
        'customer_name' => 'Tanvir Ahmed',
        'phone' => '+8801711223344',
        'address' => 'House 4, Road 7, Banani, Dhaka',
        'items' => [
            [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 1,
            ],
        ],
        'payment_method' => 'cod',
        'note' => 'Please call before delivery',
    ]);

    expect($orderResult)->toHaveKeys(['success', 'order_id', 'payment_method', 'total'])
        ->and($orderResult['success'])->toBeTrue()
        ->and($orderResult['payment_method'])->toBe('cod')
        ->and($orderResult['order_id'])->toStartWith('BM-');

    $order = Order::where('number', $orderResult['order_id'])->firstOrFail();
    expect($order->customer_name)->toBe('Tanvir Ahmed')
        ->and($order->customer_phone)->toBe('01711223344')
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->payment_method)->toBe(PaymentMethod::Cod)
        ->and($order->items)->toHaveCount(1)
        ->and($order->address->district)->toBe('Dhaka');

    // Verify stock decremented
    expect($variant->fresh()->stock)->toBe($initialStock - 1);
});

test('create_order tool initiates SSLCommerz session and returns sslcommerz_payment_url for online payment', function () {
    $tools = app(SalesAgentTools::class);
    $product = Product::active()->firstOrFail();
    $variant = $product->variants()->where('is_active', true)->where('stock', '>', 0)->firstOrFail();

    $orderResult = $tools->createOrder([
        'customer_name' => 'Nusrat Jahan',
        'phone' => '01899887766',
        'address' => 'GEC Circle, Chattogram',
        'items' => [
            [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 1,
            ],
        ],
        'payment_method' => 'online',
    ]);

    expect($orderResult)->toHaveKeys(['success', 'order_id', 'payment_method', 'sslcommerz_payment_url'])
        ->and($orderResult['success'])->toBeTrue()
        ->and($orderResult['payment_method'])->toBe('online')
        ->and($orderResult['sslcommerz_payment_url'])->not->toBeEmpty();

    $order = Order::where('number', $orderResult['order_id'])->firstOrFail();
    expect($order->payment_method)->toBe(PaymentMethod::Sslcommerz)
        ->and($order->address->district)->toBe('Chattogram')
        ->and($order->delivery_charge)->toBe(120);
});

test('create_order returns error when requested variant is out of stock', function () {
    $tools = app(SalesAgentTools::class);
    $product = Product::active()->firstOrFail();
    $variant = $product->variants()->where('is_active', true)->where('stock', '>', 0)->firstOrFail();

    $orderResult = $tools->createOrder([
        'customer_name' => 'Arif',
        'phone' => '01711223344',
        'address' => 'Mirpur, Dhaka',
        'items' => [
            [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => $variant->stock + 10,
            ],
        ],
        'payment_method' => 'cod',
    ]);

    expect($orderResult)->toHaveKey('error')
        ->and($orderResult['error'])->toContain('stock');
});

test('gemini sales agent handles tool execution loop and returns reply with product cards and payment redirect', function () {
    $product = Product::active()->firstOrFail();
    $variant = $product->variants()->where('is_active', true)->where('stock', '>', 0)->firstOrFail();

    // Sequence of Gemini responses:
    // 1. First call: Gemini returns functionCall create_order
    // 2. Second call: After receiving functionResponse, Gemini returns friendly confirmation text
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::sequence()
            ->push([
                'candidates' => [
                    [
                        'content' => [
                            'role' => 'model',
                            'parts' => [
                                [
                                    'functionCall' => [
                                        'name' => 'create_order',
                                        'args' => [
                                            'customer_name' => 'Rashedul Islam',
                                            'phone' => '01799887766',
                                            'address' => 'House 12, Road 5, Dhanmondi, Dhaka',
                                            'items' => [
                                                [
                                                    'product_id' => $product->id,
                                                    'variant_id' => $variant->id,
                                                    'quantity' => 1,
                                                ],
                                            ],
                                            'payment_method' => 'online',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ])
            ->push([
                'candidates' => [
                    [
                        'content' => [
                            'role' => 'model',
                            'parts' => [
                                [
                                    'text' => 'Congratulations Rashedul! Your order has been placed. Please complete your payment via SSLCommerz using the payment link.',
                                ],
                            ],
                        ],
                    ],
                ],
            ]),
    ]);

    $response = $this->postJson(route('ai.chat'), [
        'message' => 'Please confirm my order for online payment.',
        'surface' => 'assistant',
    ])->assertOk();

    $data = $response->json();

    expect($data)->toHaveKeys(['reply', 'products', 'sslcommerz_payment_url', 'order_id'])
        ->and($data['reply'])->toContain('Congratulations Rashedul')
        ->and($data['sslcommerz_payment_url'])->not->toBeNull()
        ->and($data['order_id'])->toStartWith('BM-');
});

test('gemini sales agent maintains multi-turn conversation history in session', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::sequence()
            ->push([
                'candidates' => [
                    [
                        'content' => [
                            'role' => 'model',
                            'parts' => [
                                ['text' => 'We have our Premium Cotton T-Shirt in size M and L. Which color do you prefer?'],
                            ],
                        ],
                    ],
                ],
            ])
            ->push([
                'candidates' => [
                    [
                        'content' => [
                            'role' => 'model',
                            'parts' => [
                                ['text' => 'Navy is a great choice! May I have your full name and 11-digit phone number?'],
                            ],
                        ],
                    ],
                ],
            ]),
    ]);

    $this->postJson(route('ai.chat'), [
        'message' => 'Hi, I need a t-shirt',
        'surface' => 'assistant',
    ])->assertOk();

    $history = session('ai.history.assistant');
    expect($history)->toBeArray()
        ->and($history)->toHaveCount(2)
        ->and($history[0]['role'])->toBe('user')
        ->and($history[0]['content'])->toBe('Hi, I need a t-shirt')
        ->and($history[1]['role'])->toBe('assistant')
        ->and($history[1]['content'])->toContain('Premium Cotton T-Shirt');

    // Turn 2
    $this->postJson(route('ai.chat'), [
        'message' => 'I prefer Navy color',
        'surface' => 'assistant',
    ])->assertOk();

    $updatedHistory = session('ai.history.assistant');
    expect($updatedHistory)->toHaveCount(4)
        ->and($updatedHistory[2]['role'])->toBe('user')
        ->and($updatedHistory[2]['content'])->toBe('I prefer Navy color')
        ->and($updatedHistory[3]['content'])->toContain('Navy is a great choice');
});

test('track_order tool returns live status, items, carrier, and timeline by order number and phone', function () {
    $tools = app(SalesAgentTools::class);
    $product = Product::active()->firstOrFail();
    $variant = $product->variants()->where('is_active', true)->where('stock', '>', 0)->firstOrFail();

    // Create an order first
    $orderResult = $tools->createOrder([
        'customer_name' => 'Mehedi Hasan',
        'phone' => '01811223344',
        'address' => 'House 5, Road 2, Mirpur, Dhaka',
        'items' => [
            [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 1,
            ],
        ],
        'payment_method' => 'cod',
    ]);

    $orderNumber = $orderResult['order_id'];

    // Track by order number
    $trackedByNumber = $tools->trackOrder($orderNumber);
    expect($trackedByNumber['found'])->toBeTrue()
        ->and($trackedByNumber['order_number'])->toBe($orderNumber)
        ->and($trackedByNumber['status'])->toBe('pending')
        ->and($trackedByNumber['payment_method'])->toBe('Cash on Delivery')
        ->and($trackedByNumber['items'])->not->toBeEmpty()
        ->and($trackedByNumber['items'][0])->toContain($product->name)
        ->and($trackedByNumber['carrier'])->toContain('Courier');

    // Track by customer phone
    $trackedByPhone = $tools->trackOrder('01811223344');
    expect($trackedByPhone['found'])->toBeTrue()
        ->and($trackedByPhone['order_number'])->toBe($orderNumber);

    // Track non-existent
    $notFound = $tools->trackOrder('BM-9999-9999');
    expect($notFound['found'])->toBeFalse()
        ->and($notFound['message'])->toContain('No order found');
});

test('product page context injects rich active product snapshot into gemini prompt', function () {
    $product = Product::active()->with('variants')->firstOrFail();

    Http::fake([
        'https://generativelanguage.googleapis.com/*' => function ($request) use ($product) {
            $body = $request->body();
            // Verify that the prompt sent to Gemini contains ACTIVE PRODUCT CONTEXT and product name
            expect($body)->toContain('ACTIVE PRODUCT CONTEXT')
                ->and($body)->toContain($product->name);

            return Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'role' => 'model',
                            'parts' => [
                                ['text' => "Sure! You are ordering {$product->name}. Please provide your delivery address."],
                            ],
                        ],
                    ],
                ],
            ]);
        },
    ]);

    $response = $this->postJson(route('ai.chat'), [
        'message' => 'ei product order kore deu',
        'surface' => 'product',
        'product' => $product->slug,
    ])->assertOk();

    expect($response->json('reply'))->toContain($product->name);
});

test('create_order handles online payment failure gracefully without crashing', function () {
    config()->set('bitmart.payments.sslcommerz.enabled', false);

    $tools = app(SalesAgentTools::class);
    $product = Product::active()->firstOrFail();
    $variant = $product->variants()->where('is_active', true)->where('stock', '>', 0)->firstOrFail();

    $result = $tools->createOrder([
        'customer_name' => 'Rashedul Islam',
        'phone' => '01799887766',
        'address' => 'House 12, Road 5, Dhanmondi, Dhaka',
        'items' => [
            [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 1,
            ],
        ],
        'payment_method' => 'online',
    ]);

    expect($result['success'])->toBeFalse()
        ->and($result)->toHaveKeys(['order_number', 'retry_url', 'error']);

    $order = Order::where('number', $result['order_number'])->firstOrFail();
    expect($order->payments()->firstOrFail()->status->value)->toBe('failed');
});
