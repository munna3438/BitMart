<?php

use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

test('branches can be created and queried with relations', function () {
    $branch = Branch::factory()->create([
        'name' => 'Uttara Hub',
        'code' => 'DHK-UTT',
    ]);

    expect($branch->name)->toBe('Uttara Hub')
        ->and($branch->code)->toBe('DHK-UTT')
        ->and($branch->is_active)->toBeTrue();

    $user = User::factory()->create(['branch_id' => $branch->id]);
    $order = Order::factory()->create([
        'branch_id' => $branch->id,
        'discount_amount' => 150,
        'tax_amount' => 50,
    ]);

    expect($user->branch->id)->toBe($branch->id)
        ->and($order->branch->id)->toBe($branch->id)
        ->and($branch->users)->toHaveCount(1)
        ->and($branch->orders)->toHaveCount(1)
        ->and($order->discount_amount)->toBe(150)
        ->and($order->tax_amount)->toBe(50);
});

test('products support cost_price for profit calculations', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'price' => 1200,
        'cost_price' => 750,
    ]);

    $fresh = $product->fresh();
    expect($fresh->price)->toBe(1200)
        ->and($fresh->cost_price)->toBe(750);
});

test('admin can set cost_price when creating or updating a product', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $category = Category::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.products.store'), [
            'name' => 'Report Test Product',
            'category_id' => $category->id,
            'sku' => 'REP-PROD-01',
            'price' => 2000,
            'cost_price' => 1300,
            'short_description' => 'A test item for reports.',
            'is_active' => '1',
            'cod_available' => '1',
        ])
        ->assertRedirect();

    $product = Product::where('sku', 'REP-PROD-01')->firstOrFail();
    expect($product->cost_price)->toBe(1300);

    $this->actingAs($admin)
        ->patch(route('admin.products.update', $product), [
            'name' => 'Report Test Product',
            'category_id' => $category->id,
            'sku' => 'REP-PROD-01',
            'price' => 2000,
            'cost_price' => 1150,
            'short_description' => 'Updated item cost.',
            'is_active' => '1',
            'cod_available' => '1',
        ])
        ->assertRedirect();

    expect($product->fresh()->cost_price)->toBe(1150);
});
