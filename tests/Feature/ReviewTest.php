<?php

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\Reviews\ReviewService;

beforeEach(function () {
    $this->seed();
});

function deliveredOrderWithProduct(User $user, Product $product): Order
{
    $order = Order::factory()->forUser($user)->create([
        'status' => OrderStatus::Delivered,
        'delivered_at' => now(),
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_slug' => $product->slug,
        'product_name' => $product->name,
    ]);

    return $order;
}

test('a verified customer can submit a review that waits for moderation', function () {
    $user = User::factory()->create();
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    deliveredOrderWithProduct($user, $product);

    $this->actingAs($user)
        ->post(route('products.reviews.store', $product->slug), [
            'rating' => 5,
            'title' => 'Excellent quality',
            'body' => 'The fabric feels premium and the fit is exactly right.',
        ])
        ->assertRedirect()
        ->assertSessionHas('status');

    $review = Review::firstOrFail();

    expect($review->status)->toBe(ReviewStatus::Pending)
        ->and($review->order_id)->not->toBeNull()
        ->and($product->refresh()->rating_count)->toBe(0);

    $this->actingAs($user)
        ->get(route('products.show', $product->slug))
        ->assertOk()
        ->assertSee('Your review is pending');
});

test('a customer without a delivered order cannot review', function () {
    $user = User::factory()->create();
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();

    $this->actingAs($user)
        ->post(route('products.reviews.store', $product->slug), [
            'rating' => 4,
            'title' => 'Nice',
            'body' => 'Looks good but I have not received it yet.',
        ])
        ->assertSessionHasErrors('review');

    expect(Review::count())->toBe(0);
});

test('a customer can only review a product once', function () {
    $user = User::factory()->create();
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    deliveredOrderWithProduct($user, $product);

    Review::factory()->create([
        'user_id' => $user->id,
        'product_id' => $product->id,
    ]);

    $this->actingAs($user)
        ->post(route('products.reviews.store', $product->slug), [
            'rating' => 3,
            'title' => 'Second attempt',
            'body' => 'Trying to review this product again.',
        ])
        ->assertSessionHasErrors('review');
});

test('guests cannot submit reviews', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();

    $this->post(route('products.reviews.store', $product->slug), [
        'rating' => 5,
        'title' => 'Anonymous',
        'body' => 'This should require an account.',
    ])->assertRedirect(route('login'));
});

test('approving and rejecting reviews recalculates the product rating', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $service = app(ReviewService::class);

    $first = Review::factory()->create(['product_id' => $product->id, 'rating' => 5]);
    $second = Review::factory()->create(['product_id' => $product->id, 'rating' => 3]);

    $service->approve($first);

    expect($product->refresh()->rating_count)->toBe(1)
        ->and($product->rating_avg)->toBe(5.0);

    $service->approve($second);

    expect($product->refresh()->rating_count)->toBe(2)
        ->and($product->rating_avg)->toBe(4.0);

    $service->reject($first);

    expect($product->refresh()->rating_count)->toBe(1)
        ->and($product->rating_avg)->toBe(3.0);
});

test('approved reviews are shown on the product page', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $user = User::factory()->create(['name' => 'Nusrat Jahan']);

    Review::factory()->approved()->create([
        'product_id' => $product->id,
        'user_id' => $user->id,
        'rating' => 4,
        'title' => 'Great everyday shirt',
        'body' => 'Comfortable fabric and a clean fit for daily wear.',
    ]);

    $this->get(route('products.show', $product->slug))
        ->assertOk()
        ->assertSee('Great everyday shirt')
        ->assertSee('Nusrat Jahan');
});
