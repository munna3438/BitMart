<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed();
});

function enableBitmartBkash(): void
{
    config()->set('bitmart.payments.bkash.enabled', true);
    config()->set('bitmart.payments.bkash.app_key', 'test_key');
    config()->set('bitmart.payments.bkash.app_secret', 'test_secret');
    config()->set('bitmart.payments.bkash.username', 'test_user');
    config()->set('bitmart.payments.bkash.password', 'test_pass');
    config()->set('bitmart.payments.bkash.sandbox', true);
}

function rememberSessionCookie($test, $response): void
{
    $cookie = collect($response->headers->getCookies())
        ->first(fn ($c) => $c->getName() === config('session.cookie'));

    if ($cookie) {
        $test->withUnencryptedCookie(config('session.cookie'), $cookie->getValue());
    }
}

function placeBitmartBkashOrder($test): Order
{
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>', 0)->firstOrFail();

    $response = $test->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'size' => $variant->size,
        'color' => $variant->color,
        'quantity' => 1,
    ])->assertOk();

    rememberSessionCookie($test, $response);

    $test->post(route('checkout.store'), [
        'name' => 'Tanvir Hasan',
        'email' => 'tanvir@example.com',
        'phone' => '01812345678',
        'address_phone' => '01812345678',
        'address' => 'Mirpur 10, Road 4',
        'area' => 'Mirpur',
        'district' => 'Dhaka',
        'delivery_method' => 'standard',
        'payment_method' => 'bkash',
    ])->assertRedirect('https://bkash.test/pay');

    return Order::firstOrFail();
}

test('online checkout with bkash creates payment and redirects to bkash url', function () {
    enableBitmartBkash();

    Http::fake([
        '*token/grant*' => Http::response([
            'statusCode' => '0000',
            'id_token' => 'mocked-jwt-token',
            'token_type' => 'Bearer',
            'expires_in' => 3600,
        ]),
        '*checkout/create*' => Http::response([
            'statusCode' => '0000',
            'statusMessage' => 'Successful',
            'paymentID' => 'BKASH_PAY_123',
            'bkashURL' => 'https://bkash.test/pay',
        ]),
    ]);

    $order = placeBitmartBkashOrder($this);
    $payment = Payment::firstOrFail();

    expect($order->payment_method)->toBe(PaymentMethod::Bkash)
        ->and($order->payment_status)->toBe(PaymentStatus::Pending)
        ->and($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->gateway)->toBe('bkash')
        ->and($payment->amount)->toBe($order->total);
});

test('a successful bkash callback marks the order paid and confirmed', function () {
    enableBitmartBkash();

    Http::fake([
        '*token/grant*' => Http::response([
            'statusCode' => '0000',
            'id_token' => 'mocked-jwt-token',
            'token_type' => 'Bearer',
            'expires_in' => 3600,
        ]),
        '*checkout/create*' => Http::response([
            'statusCode' => '0000',
            'paymentID' => 'BKASH_PAY_123',
            'bkashURL' => 'https://bkash.test/pay',
        ]),
    ]);

    $order = placeBitmartBkashOrder($this);
    $payment = Payment::firstOrFail();

    Http::fake([
        '*token/grant*' => Http::response([
            'statusCode' => '0000',
            'id_token' => 'mocked-jwt-token',
        ]),
        '*checkout/execute*' => Http::response([
            'statusCode' => '0000',
            'statusMessage' => 'Successful',
            'paymentID' => 'BKASH_PAY_123',
            'trxID' => 'BTX99887766',
            'amount' => $order->total,
            'currency' => 'BDT',
        ]),
    ]);

    $this->post(route('payments.bkash.callback'), [
        'paymentID' => 'BKASH_PAY_123',
        'status' => 'success',
        'tran_id' => $payment->transaction_id,
        'amount' => $order->total,
    ])->assertRedirect(route('order.success', $order->number));

    $payment->refresh();
    $order->refresh();

    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->gateway_transaction_id)->toBe('BTX99887766')
        ->and($order->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->status)->toBe(OrderStatus::Confirmed)
        ->and($order->confirmed_at)->not->toBeNull();
});

test('a failed bkash callback marks payment failed and redirects to order failed page', function () {
    enableBitmartBkash();

    Http::fake([
        '*token/grant*' => Http::response([
            'statusCode' => '0000',
            'id_token' => 'mocked-jwt-token',
        ]),
        '*checkout/create*' => Http::response([
            'statusCode' => '0000',
            'paymentID' => 'BKASH_PAY_123',
            'bkashURL' => 'https://bkash.test/pay',
        ]),
    ]);

    $order = placeBitmartBkashOrder($this);
    $payment = Payment::firstOrFail();

    $this->post(route('payments.bkash.callback'), [
        'paymentID' => 'BKASH_PAY_123',
        'status' => 'failure',
        'tran_id' => $payment->transaction_id,
    ])->assertRedirect(route('order.failed', $order->number));

    $payment->refresh();
    $order->refresh();

    expect($payment->status)->toBe(PaymentStatus::Failed)
        ->and($order->payment_status)->toBe(PaymentStatus::Failed)
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->canRetryPayment())->toBeTrue();
});

test('bkash sandbox page renders with order details for testing', function () {
    enableBitmartBkash();

    Http::fake([
        '*token/grant*' => Http::response([
            'statusCode' => '0000',
            'id_token' => 'mocked-jwt-token',
        ]),
        '*checkout/create*' => Http::response([
            'statusCode' => '0000',
            'paymentID' => 'BKASH_PAY_123',
            'bkashURL' => 'https://bkash.test/pay',
        ]),
    ]);

    $order = placeBitmartBkashOrder($this);
    $payment = Payment::firstOrFail();

    $this->get(route('payments.bkash.sandbox', $payment->transaction_id))
        ->assertOk()
        ->assertSee('bKash Payment')
        ->assertSee($order->number);
});

test('sslcommerz sandbox page renders with order details for testing', function () {
    config()->set('bitmart.payments.sslcommerz.enabled', true);
    config()->set('bitmart.payments.sslcommerz.store_id', 'teststore');
    config()->set('bitmart.payments.sslcommerz.store_password', 'testpass');

    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>', 0)->firstOrFail();

    $res = $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'size' => $variant->size,
        'color' => $variant->color,
        'quantity' => 1,
    ]);

    rememberSessionCookie($this, $res);

    Http::fake([
        '*gwprocess*' => Http::response([
            'status' => 'SUCCESS',
            'GatewayPageURL' => 'https://gateway.test/pay',
        ]),
    ]);

    $this->post(route('checkout.store'), [
        'name' => 'Arif Hossain',
        'email' => 'arif@example.com',
        'phone' => '01712345678',
        'address_phone' => '01712345678',
        'address' => 'House 42, Road 7, Dhanmondi',
        'area' => 'Dhanmondi',
        'district' => 'Dhaka',
        'delivery_method' => 'standard',
        'payment_method' => 'sslcommerz',
    ])->assertRedirect('https://gateway.test/pay');

    $order = Order::firstOrFail();
    $payment = Payment::firstOrFail();

    $this->get(route('payments.sslcommerz.sandbox', $payment->transaction_id))
        ->assertOk()
        ->assertSee('SSLCOMMERZ')
        ->assertSee($order->number);
});
