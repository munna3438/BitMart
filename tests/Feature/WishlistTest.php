<?php

use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;

beforeEach(function () {
    $this->seed();
});

test('guests are redirected to sign in before viewing the wishlist', function () {
    $this->get(route('account.wishlist.index'))->assertRedirect(route('login'));
});

test('a customer can toggle a product on their wishlist', function () {
    $user = User::factory()->create();
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();

    $this->actingAs($user)
        ->postJson(route('account.wishlist.toggle', $product->slug))
        ->assertOk()
        ->assertJson(['wishlisted' => true, 'count' => 1]);

    $this->assertDatabaseHas('wishlists', [
        'user_id' => $user->id,
        'product_id' => $product->id,
    ]);

    $this->actingAs($user)
        ->postJson(route('account.wishlist.toggle', $product->slug))
        ->assertOk()
        ->assertJson(['wishlisted' => false, 'count' => 0]);

    expect(Wishlist::count())->toBe(0);
});

test('the wishlist page lists saved products', function () {
    $user = User::factory()->create();
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();

    Wishlist::factory()->create([
        'user_id' => $user->id,
        'product_id' => $product->id,
    ]);

    $this->actingAs($user)
        ->get(route('account.wishlist.index'))
        ->assertOk()
        ->assertSee($product->name)
        ->assertSee('My wishlist');
});

test('wishlist state is scoped to the signed in customer', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();

    Wishlist::factory()->create([
        'user_id' => $owner->id,
        'product_id' => $product->id,
    ]);

    $this->actingAs($other)
        ->get(route('account.wishlist.index'))
        ->assertOk()
        ->assertDontSee($product->name);
});
