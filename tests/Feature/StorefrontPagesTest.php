<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;

beforeEach(function () {
    $this->seed();
});

test('the homepage renders', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('BitMart', escape: false)
        ->assertSee('Premium Cotton T-Shirt');
});

test('a product page renders with its details', function () {
    $product = Product::where('slug', 'premium-cotton-t-shirt')->firstOrFail();
    $product->images()->create([
        'path' => 'assets/images/woman-product-2.jpeg',
        'alt' => 'Back view',
        'sort_order' => 1,
        'is_primary' => false,
    ]);
    $product->variants()->where('color', 'Navy')->update(['color_hex' => '#1E3A8A']);

    $this->get(route('products.show', $product->slug))
        ->assertOk()
        ->assertSee($product->name)
        ->assertSee('৳'.number_format($product->price))
        ->assertSee('Add to Cart', escape: false)
        ->assertSee('Ratings &amp; reviews', escape: false)
        ->assertSee('data-pdp-lightbox', escape: false)
        ->assertSee('data-pdp-thumb="1"', escape: false)
        ->assertSee('background-color: #1E3A8A', escape: false);
});

test('an unknown product returns 404', function () {
    $this->get(route('products.show', 'not-a-real-product'))->assertNotFound();
});

test('the cart page renders items and the summary', function () {
    $this->actingAs(User::factory()->create());

    $this->postJson(route('cart.items.store'), [
        'product' => 'premium-cotton-t-shirt',
        'quantity' => 1,
    ])->assertOk();

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertSee('Shopping Cart')
        ->assertSee('Order Summary')
        ->assertSee('data-cart-row', escape: false);
});

test('the checkout page renders every step', function () {
    $this->actingAs(User::factory()->create());

    $this->postJson(route('cart.items.store'), [
        'product' => 'premium-cotton-t-shirt',
        'quantity' => 1,
    ])->assertOk();

    $this->get(route('checkout.index'))
        ->assertOk()
        ->assertSee('Checkout')
        ->assertSee('Contact details')
        ->assertSee('Delivery method')
        ->assertSee('Payment method')
        ->assertSee('data-place-order', escape: false);
});

test('the order success page renders a persisted order', function () {
    $order = Order::factory()->create(['number' => 'BM-2026-018427']);
    OrderItem::factory()->create(['order_id' => $order->id]);

    $this->withSession(['last_order_number' => $order->number])
        ->get(route('order.success', $order->number))
        ->assertOk()
        ->assertSee('Order confirmed')
        ->assertSee('Order progress')
        ->assertSee('id="order-progress"', escape: false)
        ->assertSee(route('orders.invoice', $order->number))
        ->assertSee('trackOrderFlow', escape: false)
        ->assertSee('Payment summary')
        ->assertSee('BM-2026-018427');
});

test('the order invoice page renders a printable invoice for an authorized visitor', function () {
    $order = Order::factory()->create(['number' => 'BM-2026-018428']);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_name' => 'Premium Cotton T-Shirt',
    ]);

    $this->withSession(['last_order_number' => $order->number])
        ->get(route('orders.invoice', $order->number))
        ->assertOk()
        ->assertSee('Tax Invoice')
        ->assertSee('BitMart')
        ->assertSee('BM-2026-018428')
        ->assertSee('Premium Cotton T-Shirt');
});

test('another visitor cannot open someone elses invoice', function () {
    $order = Order::factory()->create();

    $this->get(route('orders.invoice', $order->number))->assertNotFound();
});

test('the order failed page renders the failure state', function () {
    $order = Order::factory()->create(['number' => 'BM-2026-018430']);

    $this->withSession(['last_order_number' => $order->number])
        ->get(route('order.failed', $order->number))
        ->assertOk()
        ->assertSee('Payment failed')
        ->assertSee('No money has been taken')
        ->assertSee('BM-2026-018430');
});

test('another visitor cannot open someone elses order', function () {
    $order = Order::factory()->create();

    $this->get(route('order.success', $order->number))->assertNotFound();
});

test('responses include hardening security headers', function () {
    $this->get('/')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});
