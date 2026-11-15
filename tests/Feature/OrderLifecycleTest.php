<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Orders\OrderLifecycleService;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed();
});

function placeBitmartCodOrder($test, User $user): Order
{
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $variant = $product->variants()->where('stock', '>=', 2)->firstOrFail();

    $test->actingAs($user)->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'size' => $variant->size,
        'color' => $variant->color,
        'quantity' => 2,
    ])->assertOk();

    $test->actingAs($user)->post(route('checkout.store'), [
        'name' => $user->name,
        'email' => $user->email,
        'phone' => '01712345678',
        'address_phone' => '01712345678',
        'address' => 'House 42, Road 7, Dhanmondi',
        'area' => 'Dhanmondi',
        'district' => 'Dhaka',
        'delivery_method' => 'standard',
        'payment_method' => 'cod',
        'save_address' => '1',
    ])->assertRedirect();

    return Order::firstOrFail();
}

test('cancelling an order restores stock and records history', function () {
    $user = User::factory()->create();
    $order = placeBitmartCodOrder($this, $user);

    $variant = $order->items()->firstOrFail()->variant;
    $stockAfterSale = $variant->stock;
    $quantity = $order->items()->sum('quantity');

    $this->actingAs($user)
        ->post(route('account.orders.cancel', $order->number))
        ->assertRedirect(route('account.orders.show', $order->number));

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::Cancelled)
        ->and($order->cancelled_at)->not->toBeNull()
        ->and($order->payment_status)->toBe(PaymentStatus::Cancelled)
        ->and($variant->refresh()->stock)->toBe($stockAfterSale + $quantity);

    $this->assertDatabaseHas('stock_movements', [
        'order_id' => $order->id,
        'type' => StockMovementType::Restore->value,
        'quantity' => $quantity,
    ]);

    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $order->id,
        'status' => OrderStatus::Cancelled->value,
    ]);

    $this->actingAs($user)
        ->get(route('account.orders.show', $order->number))
        ->assertOk()
        ->assertSee('Cancelled');
});

test('inventory is not restored twice when cancelling again', function () {
    $user = User::factory()->create();
    $order = placeBitmartCodOrder($this, $user);
    $lifecycle = app(OrderLifecycleService::class);

    $lifecycle->cancel($order);
    $stockAfterCancel = $order->items()->firstOrFail()->variant->refresh()->stock;

    $restores = StockMovement::where('order_id', $order->id)
        ->where('type', StockMovementType::Restore)
        ->count();

    expect($restores)->toBe($order->items()->count());

    $lifecycle->cancel($order->refresh());

    expect(StockMovement::where('order_id', $order->id)
        ->where('type', StockMovementType::Restore)
        ->count())->toBe($restores)
        ->and($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->items()->firstOrFail()->variant->refresh()->stock)->toBe($stockAfterCancel);
});

test('the order lifecycle enforces valid transitions', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Pending]);
    $lifecycle = app(OrderLifecycleService::class);

    $lifecycle->confirm($order);
    expect($order->refresh()->status)->toBe(OrderStatus::Confirmed);

    $lifecycle->markPacked($order->refresh());
    expect($order->refresh()->status)->toBe(OrderStatus::Packed);

    $lifecycle->markShipped($order->refresh(), 'Pathao', 'PT-123');
    expect($order->refresh()->status)->toBe(OrderStatus::Shipped)
        ->and($order->carrier)->toBe('Pathao')
        ->and($order->tracking_number)->toBe('PT-123');

    $lifecycle->markDelivered($order->refresh());
    expect($order->refresh()->status)->toBe(OrderStatus::Delivered);

    expect(fn () => $lifecycle->cancel($order->refresh()))
        ->toThrow(ValidationException::class);
});

test('a customer cannot cancel another customers order', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $order = Order::factory()->forUser($owner)->create();

    $this->actingAs($other)
        ->post(route('account.orders.cancel', $order->number))
        ->assertForbidden();

    expect($order->refresh()->status)->toBe(OrderStatus::Pending);
});

test('account order pages are scoped to the customer', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $order = Order::factory()->forUser($owner)->create();

    $this->actingAs($other)
        ->get(route('account.orders.show', $order->number))
        ->assertForbidden();

    $this->actingAs($owner)
        ->get(route('account.orders.show', $order->number))
        ->assertOk();
});

test('a restocked order records no restore movements for orders without items', function () {
    $order = Order::factory()->create();
    $lifecycle = app(OrderLifecycleService::class);

    $lifecycle->cancel($order);

    expect(StockMovement::where('order_id', $order->id)->count())->toBe(0)
        ->and($order->refresh()->status)->toBe(OrderStatus::Cancelled);
});

test('a cod order automatically marks payment as paid when delivered', function () {
    $user = User::factory()->create();
    $order = placeBitmartCodOrder($this, $user);
    $lifecycle = app(OrderLifecycleService::class);

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->payment_status)->toBe(PaymentStatus::Pending)
        ->and($order->payments()->first()->status)->toBe(PaymentStatus::Pending);

    $lifecycle->confirm($order);
    $lifecycle->markPacked($order->refresh());
    $lifecycle->markShipped($order->refresh(), 'Pathao', 'PT-999');
    $lifecycle->markDelivered($order->refresh());

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::Delivered)
        ->and($order->delivered_at)->not->toBeNull()
        ->and($order->payment_status)->toBe(PaymentStatus::Paid);

    $payment = $order->payments()->latest()->first();
    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->paid_at)->not->toBeNull();
});
