<?php

use App\Services\Ai\Tools\CatalogSearchTool;
use App\Services\Catalog\ProductBrowser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('catalog search tool finds products by term', function () {
    $tool = new CatalogSearchTool(app(ProductBrowser::class));

    $results = $tool->search([], ['t-shirt'], 4);

    expect($results)->not->toBeEmpty()
        ->and($results->pluck('slug'))->toContain('premium-cotton-t-shirt');
});

test('catalog search tool respects max price filter', function () {
    $tool = new CatalogSearchTool(app(ProductBrowser::class));

    $results = $tool->search(['max_price' => 1000], [], 4);

    expect($results)->not->toBeEmpty();
    foreach ($results as $product) {
        expect($product->price)->toBeLessThanOrEqual(1000);
    }
});

test('catalog search tool identifies category and brand taxonomy from text', function () {
    $tool = new CatalogSearchTool(app(ProductBrowser::class));

    $taxonomy = $tool->taxonomyFor("Looking for Men's Fashion by BitMart Basics");

    expect($taxonomy)->toHaveKeys(['category', 'brand'])
        ->and($taxonomy['category'])->toBe('mens-fashion')
        ->and($taxonomy['brand'])->toBe('bitmart-basics');
});
