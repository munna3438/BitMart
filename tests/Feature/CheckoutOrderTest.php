<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Cart\CartService;

beforeEach(function () {
    $this->seed();
});

function rememberCheckoutSession($test, $response): void
{
    $cookie = collect($response->headers->getCookies())
        ->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));

    if ($cookie) {
        $test->withUnencryptedCookie(config('session.cookie'), $cookie->getValue());
    }

    $test->withCredentials();
}

function checkoutPayload(array $overrides = []): array
{
    return [
        'name' => 'Arif Hossain',
        'email' => 'arif@example.com',
        'phone' => '01712-345678',
        'address_phone' => '01712-345678',
        'address' => 'House 42, Road 7, Dhanmondi',
        'area' => 'Dhanmondi',
        'district' => 'Dhaka',
        'postal_code' => '1209',
        'delivery_method' => 'standard',
        'payment_method' => 'cod',
        'note' => 'Please call before delivery.',
        'email_updates' => '1',
        'save_address' => '1',
        ...$overrides,
    ];
}

test('a guest can place a cash on delivery order', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>=', 2)->firstOrFail();
    $stockBefore = $variant->stock;

    $response = $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'size' => $variant->size,
        'color' => $variant->color,
        'quantity' => 2,
    ])->assertOk();

    rememberCheckoutSession($this, $response);

    $this->post(route('checkout.store'), [
        ...checkoutPayload(),
        'total' => 1,
        'subtotal' => 1,
    ])->assertRedirect();

    $order = Order::with(['items', 'address', 'payments'])->firstOrFail();

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->payment_status)->toBe(PaymentStatus::Pending)
        ->and($order->payment_method)->toBe(PaymentMethod::Cod)
        ->and($order->user_id)->toBeNull()
        ->and($order->customer_email)->toBe('arif@example.com')
        ->and($order->subtotal)->toBe($product->price * 2)
        ->and($order->total)->toBe($order->subtotal + $order->delivery_charge - $order->discount)
        ->and($order->items)->toHaveCount(1)
        ->and($order->items->first()->quantity)->toBe(2)
        ->and($order->items->first()->unit_price)->toBe($product->price)
        ->and($order->address->district)->toBe('Dhaka')
        ->and($order->payments->first()->status)->toBe(PaymentStatus::Pending);

    expect($variant->refresh()->stock)->toBe($stockBefore - 2);

    $this->assertDatabaseHas('stock_movements', [
        'order_id' => $order->id,
        'product_variant_id' => $variant->id,
        'type' => StockMovementType::Sale->value,
        'quantity' => -2,
        'stock_after' => $stockBefore - 2,
    ]);

    expect(CartItem::count())->toBe(0);

    $this->get(route('order.success', $order->number))
        ->assertOk()
        ->assertSee($order->number)
        ->assertSee('Order confirmed');
});

test('an authenticated customer can place an order and save the address', function () {
    $user = User::factory()->create();
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>=', 3)->firstOrFail();

    $this->actingAs($user)
        ->postJson(route('cart.items.store'), [
            'product' => $product->slug,
            'size' => $variant->size,
            'color' => $variant->color,
            'quantity' => 1,
        ])->assertOk();

    $this->actingAs($user)
        ->post(route('checkout.store'), checkoutPayload())
        ->assertRedirect();

    $order = Order::firstOrFail();

    expect($order->user_id)->toBe($user->id)
        ->and(Address::where('user_id', $user->id)->count())->toBe(1)
        ->and(Address::firstOrFail()->is_default)->toBeTrue();

    $this->actingAs($user)
        ->get(route('account.orders.index'))
        ->assertOk()
        ->assertSee($order->number);

    $this->actingAs($user)
        ->get(route('account.orders.show', $order->number))
        ->assertOk()
        ->assertSee('Order progress');
});

test('orders use server side coupon discounts and totals', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>=', 3)->firstOrFail();

    $response = $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'size' => $variant->size,
        'color' => $variant->color,
        'quantity' => 1,
    ])->assertOk();

    rememberCheckoutSession($this, $response);

    $this->postJson(route('cart.coupon.store'), ['code' => 'EID2026'])->assertOk();

    $this->post(route('checkout.store'), checkoutPayload())->assertRedirect();

    $order = Order::firstOrFail();
    $subtotal = $product->price;

    expect($order->discount)->toBe(intdiv($subtotal * 10, 100))
        ->and($order->coupon_code)->toBe('EID2026')
        ->and($order->total)->toBe($subtotal - $order->discount + $order->delivery_charge);

    $this->assertDatabaseHas('coupon_redemptions', [
        'order_id' => $order->id,
        'amount' => $order->discount,
    ]);

    expect(Cart::firstOrFail()->coupon_id)->toBeNull();
});

test('checkout rejects invalid delivery and payment choices', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>=', 3)->firstOrFail();

    $response = $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'size' => $variant->size,
        'color' => $variant->color,
        'quantity' => 1,
    ])->assertOk();

    rememberCheckoutSession($this, $response);

    $this->from(route('checkout.index'))
        ->post(route('checkout.store'), checkoutPayload([
            'district' => 'Not a district',
            'delivery_method' => 'teleport',
            'payment_method' => 'sslcommerz',
        ]))
        ->assertRedirect(route('checkout.index'))
        ->assertSessionHasErrors(['district', 'delivery_method', 'payment_method']);

    expect(Order::count())->toBe(0);
});

test('checkout does not trust client submitted stock or prices', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>=', 3)->firstOrFail();

    $response = $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'size' => $variant->size,
        'color' => $variant->color,
        'quantity' => 1,
    ])->assertOk();

    rememberCheckoutSession($this, $response);

    $this->post(route('checkout.store'), [
        ...checkoutPayload(),
        'price' => 1,
        'delivery_charge' => 0,
        'stock' => 999,
    ])->assertRedirect();

    $order = Order::firstOrFail();
    $expectedDelivery = app(CartService::class)
        ->deliveryCharge($order->subtotal, 'standard');

    expect($order->subtotal)->toBe($product->price)
        ->and($order->delivery_charge)->toBe($expectedDelivery)
        ->and($order->total)->toBe($order->subtotal + $expectedDelivery);
});

test('an order cannot be paid online when sslcommerz is disabled', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>=', 3)->firstOrFail();

    $response = $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'size' => $variant->size,
        'color' => $variant->color,
        'quantity' => 1,
    ])->assertOk();

    rememberCheckoutSession($this, $response);

    $this->from(route('checkout.index'))
        ->post(route('checkout.store'), checkoutPayload(['payment_method' => 'sslcommerz']))
        ->assertRedirect(route('checkout.index'))
        ->assertSessionHasErrors('payment_method');
});

test('stock movements are recorded for every sold line', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>=', 3)->firstOrFail();

    $response = $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'size' => $variant->size,
        'color' => $variant->color,
        'quantity' => 3,
    ])->assertOk();

    rememberCheckoutSession($this, $response);

    $this->post(route('checkout.store'), checkoutPayload())->assertRedirect();

    expect(StockMovement::count())->toBe(1)
        ->and(StockMovement::firstOrFail()->quantity)->toBe(-3)
        ->and(Payment::count())->toBe(1);
});

test('manual cod checkout succeeds even when mail transport fails', function () {
    config()->set('bitmart.notifications.mail', true);
    config()->set('mail.default', 'smtp');
    config()->set('mail.mailers.smtp.host', '127.0.0.1');
    config()->set('mail.mailers.smtp.port', 59999);

    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>=', 1)->firstOrFail();

    $response = $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'size' => $variant->size,
        'color' => $variant->color,
        'quantity' => 1,
    ])->assertOk();

    rememberCheckoutSession($this, $response);

    $checkout = $this->post(route('checkout.store'), checkoutPayload());
    $order = Order::firstOrFail();

    $checkout->assertRedirect(route('order.success', $order->number));
    expect($order->payment_status)->toBe(PaymentStatus::Pending);
});

test('manual checkout normalizes +8801 phone numbers', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>=', 1)->firstOrFail();

    $response = $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'size' => $variant->size,
        'color' => $variant->color,
        'quantity' => 1,
    ])->assertOk();

    rememberCheckoutSession($this, $response);

    $this->post(route('checkout.store'), checkoutPayload([
        'phone' => '+8801712-345678',
        'address_phone' => '8801812345678',
    ]))->assertRedirect();

    $order = Order::with('address')->firstOrFail();

    expect($order->customer_phone)->toBe('01712345678')
        ->and($order->address->phone)->toBe('01812345678');
});

test('product page defaults to an in-stock variant when first variant is out of stock', function () {
    $product = Product::where('slug', 'premium-cotton-t-shirt')->with('variants')->firstOrFail();
    $first = $product->variants->first();
    $first->update(['stock' => 0]);

    $available = $product->variants()->where('is_active', true)->where('stock', '>', 0)->firstOrFail();

    $this->get(route('products.show', $product->slug))
        ->assertOk()
        ->assertSee('Colour: <span data-color-label class="font-medium text-neutral-600">'.$available->color.'</span>', false)
        ->assertSee('Size: <span data-size-label class="font-medium text-neutral-600">'.$available->size.'</span>', false);
});
