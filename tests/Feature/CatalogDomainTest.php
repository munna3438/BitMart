<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\ProductPresenter;

beforeEach(function () {
    $this->seed();
});

test('the catalog seeder creates categories, brands, products, variants, and images', function () {
    expect(Category::count())->toBeGreaterThan(0);
    expect(Brand::count())->toBeGreaterThan(0);
    expect(Product::count())->toBe(8);
    expect(ProductVariant::count())->toBeGreaterThan(0);

    $product = Product::where('slug', 'premium-cotton-t-shirt')
        ->with(['category', 'brand', 'variants', 'images'])
        ->firstOrFail();

    expect($product->category->name)->toBe("Men's Fashion");
    expect($product->brand->name)->toBe('BitMart Basics');
    expect($product->variants)->not->toBeEmpty();
    expect($product->images)->not->toBeEmpty();
    expect($product->stock)->toBe(7);
});

test('product cards and details are presented from the database', function () {
    $product = Product::where('slug', 'premium-cotton-t-shirt')
        ->with(['category', 'brand', 'variants', 'images'])
        ->firstOrFail();

    $card = ProductPresenter::card($product, 'Bestseller');

    expect($card->name)->toBe($product->name);
    expect($card->price)->toBe($product->price);
    expect($card->label)->toBe('Bestseller');

    $detail = ProductPresenter::detail($product);

    expect($detail['name'])->toBe($product->name);
    expect($detail['category'])->toBe("Men's Fashion");
    expect($detail['sizes'])->toContain('M');
    expect($detail['colors'])->toContain('Navy');
    expect($detail['stock'])->toBe(7);
});

test('inactive products are excluded from the active scope', function () {
    $product = Product::where('slug', 'premium-cotton-t-shirt')->firstOrFail();
    $product->update(['is_active' => false]);

    expect(Product::active()->whereKey($product->id)->exists())->toBeFalse();
});

test('variant price override wins over the product price', function () {
    $variant = ProductVariant::whereHas(
        'product',
        fn ($query) => $query->where('slug', 'premium-cotton-t-shirt'),
    )->firstOrFail();

    $variant->update(['price_override' => 777]);

    expect($variant->fresh()->effective_price)->toBe(777);
});
