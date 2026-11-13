<?php

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart\CartService;

beforeEach(function () {
    $this->seed();
    $this->actingAs(User::factory()->create());
});

test('an item can be added to the cart with server computed totals', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();

    $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'quantity' => 2,
    ])
        ->assertOk()
        ->assertJsonPath('count', 2)
        ->assertJsonPath('summary.subtotal', $product->price * 2)
        ->assertJsonPath('summary.delivery', 0);

    $this->assertDatabaseHas('cart_items', [
        'product_id' => $product->id,
        'quantity' => 2,
    ]);
});

test('cart quantities can be updated and items removed', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();

    $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'quantity' => 1,
    ])->assertOk();

    $item = CartItem::firstOrFail();

    $this->patchJson(route('cart.items.update', $item), ['quantity' => 3])
        ->assertOk()
        ->assertJsonPath('summary.subtotal', $product->price * 3)
        ->assertJsonPath('count', 3);

    $this->deleteJson(route('cart.items.destroy', $item))
        ->assertOk()
        ->assertJsonPath('count', 0)
        ->assertJsonPath('items', []);

    $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
});

test('coupons are applied and removed by the server', function () {
    $product = Product::where('slug', 'premium-cotton-t-shirt')->firstOrFail();

    $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'quantity' => 1,
    ])->assertOk();

    $this->postJson(route('cart.coupon.store'), ['code' => 'eid2026'])
        ->assertOk()
        ->assertJsonPath('summary.coupon', 'EID2026')
        ->assertJsonPath('summary.discount', 89)
        ->assertJsonPath('summary.total', 861);

    $this->deleteJson(route('cart.coupon.destroy'))
        ->assertOk()
        ->assertJsonPath('summary.coupon', null)
        ->assertJsonPath('summary.discount', 0);
});

test('invalid and inapplicable coupons return validation errors', function () {
    $product = Product::where('slug', 'premium-cotton-t-shirt')->firstOrFail();

    $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'quantity' => 1,
    ])->assertOk();

    $this->postJson(route('cart.coupon.store'), ['code' => 'NOPE'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('coupon');

    $this->postJson(route('cart.coupon.store'), ['code' => 'SAVE100'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('coupon');
});

test('the cart rejects quantities above available stock', function () {
    $product = Product::where('slug', 'premium-cotton-t-shirt')->firstOrFail();

    $this->postJson(route('cart.items.store'), [
        'product' => $product->slug,
        'quantity' => $product->stock + 1,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('quantity');
});

test('a customer cannot modify another customers cart item', function () {
    $product = Product::where('slug', 'premium-cotton-t-shirt')->firstOrFail();
    $otherCart = Cart::factory()->forUser(User::factory()->create())->create();

    $item = CartItem::factory()->create([
        'cart_id' => $otherCart->id,
        'product_id' => $product->id,
        'product_variant_id' => null,
        'quantity' => 1,
    ]);

    $this->patchJson(route('cart.items.update', $item), ['quantity' => 2])
        ->assertNotFound();
});

test('a guest cart is merged into the customer cart', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $guest = Cart::factory()->create(['session_id' => 'guest-cart']);
    $guest->items()->create([
        'product_id' => $product->id,
        'quantity' => 2,
    ]);

    $user = User::factory()->create();

    app(CartService::class)->mergeGuestCart($user, 'guest-cart');

    $cart = Cart::forUser($user)->with('items')->firstOrFail();

    expect($cart->items)->toHaveCount(1)
        ->and($cart->items->first()->quantity)->toBe(2);
});

test('checkout redirects to the cart when it is empty', function () {
    $this->get(route('checkout.index'))
        ->assertRedirect(route('cart.index'))
        ->assertSessionHas('status');
});
