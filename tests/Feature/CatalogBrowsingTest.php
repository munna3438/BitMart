<?php

use App\Models\Product;
use App\Models\Review;
use App\Services\Reviews\ReviewService;

beforeEach(function () {
    $this->seed();
});

test('the catalog page lists products and supports search', function () {
    $this->get(route('products.index'))
        ->assertOk()
        ->assertSee('All products')
        ->assertSee('Premium Cotton T-Shirt');

    $response = $this->get(route('products.index', ['q' => 'backpack']))
        ->assertOk()
        ->assertSee('Search results for')
        ->assertSee('Canvas Backpack');

    expect($response->viewData('products')->pluck('slug')->all())
        ->toBe(['canvas-backpack']);
});

test('the catalog filters products by category brand price rating and stock', function () {
    $product = Product::where('slug', 'womens-kurti')->firstOrFail();

    Review::factory()->approved()->create([
        'product_id' => $product->id,
        'rating' => 5,
    ]);
    app(ReviewService::class)->recalculate($product);

    $response = $this->get(route('products.index', [
        'category' => $product->category->slug,
        'brand' => $product->brand->slug,
        'min_price' => 1000,
        'max_price' => 2000,
        'rating' => 4,
        'in_stock' => 1,
    ]))->assertOk();

    $products = $response->viewData('products');

    expect($products->total())->toBe(1)
        ->and($products->first()->slug)->toBe('womens-kurti');
});

test('the catalog sorts products by price', function () {
    $cheapest = (int) Product::active()->min('price');
    $mostExpensive = (int) Product::active()->max('price');

    $ascending = $this->get(route('products.index', ['sort' => 'price_asc']))->assertOk();
    $descending = $this->get(route('products.index', ['sort' => 'price_desc']))->assertOk();

    expect($ascending->viewData('products')->first()->price)->toBe($cheapest)
        ->and($descending->viewData('products')->first()->price)->toBe($mostExpensive);
});

test('category pages are browsable and scoped to one category', function () {
    $this->get(route('categories.index'))
        ->assertOk()
        ->assertSee('Shop by category')
        ->assertSee("Women's Fashion");

    $response = $this->get(route('categories.show', 'womens-fashion'))->assertOk();

    $response->assertSee("Women's Fashion")
        ->assertSee("Women's Kurti");

    expect($response->viewData('products')->total())->toBe(1)
        ->and($response->viewData('products')->pluck('slug')->all())->toBe(['womens-kurti']);
});

test('invalid catalog filters are rejected', function () {
    $this->get(route('products.index', ['sort' => 'not-a-sort']))
        ->assertRedirect()
        ->assertSessionHasErrors('sort');
});
