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

function enableBitmartSslcommerz(): void
{
    config()->set('bitmart.payments.sslcommerz.enabled', true);
    config()->set('bitmart.payments.sslcommerz.store_id', 'teststore');
    config()->set('bitmart.payments.sslcommerz.store_password', 'testpass');
    config()->set('bitmart.payments.sslcommerz.sandbox', true);
}

function rememberPaymentSession($test, $response): void
{
    $cookie = collect($response->headers->getCookies())
        ->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));

    if ($cookie) {
        $test->withUnencryptedCookie(config('session.cookie'), $cookie->getValue());
    }
}

function placeBitmartOnlineOrder($test): Order
{
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>', 0)->firstOrFail();

    $response = $test->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'size' => $variant->size,
        'color' => $variant->color,
        'quantity' => 1,
    ])->assertOk();

    rememberPaymentSession($test, $response);

    $test->post(route('checkout.store'), [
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

    return Order::firstOrFail();
}

test('online checkout creates a payment and redirects to sslcommerz', function () {
    enableBitmartSslcommerz();

    Http::fake([
        '*gwprocess*' => Http::response([
            'status' => 'SUCCESS',
            'GatewayPageURL' => 'https://gateway.test/pay',
        ]),
    ]);

    $order = placeBitmartOnlineOrder($this);
    $payment = Payment::firstOrFail();

    expect($order->payment_method)->toBe(PaymentMethod::Sslcommerz)
        ->and($order->payment_status)->toBe(PaymentStatus::Pending)
        ->and($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->gateway)->toBe('sslcommerz')
        ->and($payment->amount)->toBe($order->total);
});

test('a validated sslcommerz callback marks the order paid and confirmed', function () {
    enableBitmartSslcommerz();

    Http::fake(['*gwprocess*' => Http::response([
        'status' => 'SUCCESS',
        'GatewayPageURL' => 'https://gateway.test/pay',
    ])]);

    $order = placeBitmartOnlineOrder($this);
    $payment = Payment::firstOrFail();

    Http::fake(['*validationserverAPI*' => Http::response([
        'status' => 'VALID',
        'val_id' => 'VAL-123',
        'amount' => $order->total,
        'currency' => 'BDT',
    ])]);

    $this->post(route('payments.sslcommerz.success'), [
        'tran_id' => $payment->transaction_id,
        'val_id' => 'VAL-123',
        'amount' => $order->total,
        'currency' => 'BDT',
    ])->assertRedirect(route('order.success', $order->number));

    $payment->refresh();
    $order->refresh();

    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->gateway_transaction_id)->toBe('VAL-123')
        ->and($order->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->status)->toBe(OrderStatus::Confirmed)
        ->and($order->confirmed_at)->not->toBeNull();

    $this->get(route('order.success', $order->number))->assertOk();
});

test('a failed sslcommerz callback marks the payment failed but keeps the order retryable', function () {
    enableBitmartSslcommerz();

    Http::fake(['*gwprocess*' => Http::response([
        'status' => 'SUCCESS',
        'GatewayPageURL' => 'https://gateway.test/pay',
    ])]);

    $order = placeBitmartOnlineOrder($this);
    $payment = Payment::firstOrFail();

    $this->post(route('payments.sslcommerz.fail'), [
        'tran_id' => $payment->transaction_id,
        'status' => 'FAILED',
    ])->assertRedirect(route('order.failed', $order->number));

    $payment->refresh();
    $order->refresh();

    expect($payment->status)->toBe(PaymentStatus::Failed)
        ->and($order->payment_status)->toBe(PaymentStatus::Failed)
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->canRetryPayment())->toBeTrue();

    $this->get(route('order.failed', $order->number))->assertOk();
});

test('a mismatched sslcommerz amount is rejected', function () {
    enableBitmartSslcommerz();

    Http::fake(['*gwprocess*' => Http::response([
        'status' => 'SUCCESS',
        'GatewayPageURL' => 'https://gateway.test/pay',
    ])]);

    $order = placeBitmartOnlineOrder($this);
    $payment = Payment::firstOrFail();

    Http::fake(['*validationserverAPI*' => Http::response([
        'status' => 'VALID',
        'amount' => 1,
        'currency' => 'BDT',
    ])]);

    $this->post(route('payments.sslcommerz.success'), [
        'tran_id' => $payment->transaction_id,
        'val_id' => 'VAL-999',
    ])->assertRedirect(route('order.failed', $order->number));

    expect($payment->refresh()->status)->toBe(PaymentStatus::Failed)
        ->and($order->refresh()->status)->toBe(OrderStatus::Pending);
});

test('a failed payment can be retried from the order', function () {
    enableBitmartSslcommerz();

    Http::fake(['*gwprocess*' => Http::response([
        'status' => 'SUCCESS',
        'GatewayPageURL' => 'https://gateway.test/pay',
    ])]);

    $order = placeBitmartOnlineOrder($this);
    $payment = Payment::firstOrFail();

    $this->post(route('payments.sslcommerz.cancel'), [
        'tran_id' => $payment->transaction_id,
    ])->assertRedirect(route('order.failed', $order->number));

    $this->post(route('orders.pay', $order->number))
        ->assertRedirect('https://gateway.test/pay');

    expect($order->payments()->count())->toBe(2)
        ->and($order->refresh()->payment_status)->toBe(PaymentStatus::Pending);
});

test('an unconfigured gateway fails checkout safely', function () {
    config()->set('bitmart.payments.sslcommerz.enabled', true);
    config()->set('bitmart.payments.sslcommerz.store_id', null);
    config()->set('bitmart.payments.sslcommerz.store_password', null);

    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>', 0)->firstOrFail();

    $response = $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'size' => $variant->size,
        'color' => $variant->color,
        'quantity' => 1,
    ])->assertOk();

    rememberPaymentSession($this, $response);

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
    ])->assertRedirect();

    $order = Order::firstOrFail();

    expect($order->payment_status)->toBe(PaymentStatus::Failed)
        ->and($order->payments()->firstOrFail()->status)->toBe(PaymentStatus::Failed);
});

test('sandbox mode falls back to in-app sandbox page when gateway returns failed response', function () {
    enableBitmartSslcommerz();

    Http::fake([
        '*gwprocess*' => Http::response([
            'status' => 'FAILED',
            'failedreason' => 'Store Credential Error',
        ]),
    ]);

    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>', 0)->firstOrFail();

    $response = $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'size' => $variant->size,
        'color' => $variant->color,
        'quantity' => 1,
    ])->assertOk();

    rememberPaymentSession($this, $response);

    $checkout = $this->post(route('checkout.store'), [
        'name' => 'Arif Hossain',
        'email' => 'arif@example.com',
        'phone' => '01712345678',
        'address_phone' => '01712345678',
        'address' => 'House 42, Road 7, Dhanmondi',
        'area' => 'Dhanmondi',
        'district' => 'Dhaka',
        'delivery_method' => 'standard',
        'payment_method' => 'sslcommerz',
    ]);

    $payment = Payment::firstOrFail();
    $order = Order::firstOrFail();

    $checkout->assertRedirect(route('payments.sslcommerz.sandbox', $payment->transaction_id));

    $this->post(route('payments.sslcommerz.success'), [
        'tran_id' => $payment->transaction_id,
        'val_id' => 'VAL-SANDBOX-TEST123',
        'amount' => number_format($payment->amount, 2, '.', ''),
        'currency' => 'BDT',
    ])->assertRedirect(route('order.success', $order->number));

    expect($order->fresh()->status)->toBe(OrderStatus::Confirmed)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Paid);
});

test('sslcommerz success confirmation succeeds even when mail transport fails', function () {
    enableBitmartSslcommerz();
    config()->set('bitmart.notifications.mail', true);
    config()->set('mail.default', 'smtp');
    config()->set('mail.mailers.smtp.host', '127.0.0.1');
    config()->set('mail.mailers.smtp.port', 59999);

    Http::fake(['*gwprocess*' => Http::response([
        'status' => 'SUCCESS',
        'GatewayPageURL' => 'https://gateway.test/pay',
    ])]);

    $order = placeBitmartOnlineOrder($this);
    $payment = Payment::firstOrFail();

    Http::fake(['*validationserverAPI*' => Http::response([
        'status' => 'VALID',
        'val_id' => 'VAL-MAIL-FAIL',
        'amount' => $order->total,
        'currency' => 'BDT',
    ])]);

    $this->post(route('payments.sslcommerz.success'), [
        'tran_id' => $payment->transaction_id,
        'val_id' => 'VAL-MAIL-FAIL',
        'amount' => $order->total,
        'currency' => 'BDT',
    ])->assertRedirect(route('order.success', $order->number));

    expect($order->fresh()->status)->toBe(OrderStatus::Confirmed)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Paid);
});
