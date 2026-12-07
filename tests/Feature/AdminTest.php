<?php

use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReviewStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed();
    $this->admin = User::factory()->admin()->create();
});

test('guests and non admins cannot reach the admin panel', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('the admin dashboard summarises store activity', function () {
    Order::factory()->create([
        'status' => OrderStatus::Pending,
        'payment_status' => PaymentStatus::Paid,
        'total' => 2500,
        'placed_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Revenue today')
        ->assertSee('Pending orders')
        ->assertSee('Low stock variants');
});

test('an admin can filter orders and advance their status', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->forUser($customer)->create(['status' => OrderStatus::Pending]);

    $this->actingAs($this->admin)
        ->get(route('admin.orders.index', ['status' => 'pending']))
        ->assertOk()
        ->assertSee($order->number);

    $this->actingAs($this->admin)
        ->patch(route('admin.orders.status', $order->number), ['status' => 'confirmed', 'note' => 'Verified by phone'])
        ->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Confirmed);

    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $order->id,
        'status' => OrderStatus::Confirmed->value,
        'user_id' => $this->admin->id,
    ]);
});

test('invalid order transitions are rejected', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Pending]);

    $this->actingAs($this->admin)
        ->patch(route('admin.orders.status', $order->number), ['status' => 'shipped'])
        ->assertSessionHasErrors();

    expect($order->refresh()->status)->toBe(OrderStatus::Pending);
});

test('an admin can update order payment status manually', function () {
    $order = Order::factory()->create(['payment_status' => PaymentStatus::Pending]);

    $this->actingAs($this->admin)
        ->patch(route('admin.orders.payment_status', $order->number), [
            'payment_status' => 'paid',
            'note' => 'Received via cash hand-over',
        ])
        ->assertRedirect();

    expect($order->refresh()->payment_status)->toBe(PaymentStatus::Paid);

    $payment = $order->payments()->first();
    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->paid_at)->not->toBeNull();

    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $order->id,
        'user_id' => $this->admin->id,
    ]);
});

test('transitioning a cod order to delivered via admin marks payment as paid', function () {
    $order = Order::factory()->create([
        'status' => OrderStatus::Shipped,
        'payment_status' => PaymentStatus::Pending,
        'payment_method' => PaymentMethod::Cod,
    ]);

    $this->actingAs($this->admin)
        ->patch(route('admin.orders.status', $order->number), ['status' => 'delivered'])
        ->assertRedirect();

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Delivered)
        ->and($order->payment_status)->toBe(PaymentStatus::Paid);

    $payment = $order->payments()->latest()->first();
    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->paid_at)->not->toBeNull();
});

test('an admin can create, update and archive a product', function () {
    $category = Category::firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('admin.products.store'), [
            'name' => 'Test Polo Shirt',
            'category_id' => $category->id,
            'sku' => 'TEST-POLO-1',
            'price' => 1250,
            'compare_at_price' => 1500,
            'short_description' => 'A crisp test polo.',
            'is_active' => '1',
            'cod_available' => '1',
        ])
        ->assertRedirect();

    $product = Product::where('sku', 'TEST-POLO-1')->firstOrFail();

    expect($product->slug)->toBe('test-polo-shirt')
        ->and($product->published_at)->not->toBeNull();

    $this->actingAs($this->admin)
        ->patch(route('admin.products.update', $product), [
            'name' => 'Test Polo Shirt v2',
            'slug' => 'test-polo-shirt',
            'category_id' => $category->id,
            'sku' => 'TEST-POLO-1',
            'price' => 1350,
            'is_active' => '1',
            'cod_available' => '1',
        ])
        ->assertRedirect();

    expect($product->refresh()->name)->toBe('Test Polo Shirt v2')
        ->and($product->price)->toBe(1350);

    $this->actingAs($this->admin)
        ->delete(route('admin.products.destroy', $product))
        ->assertRedirect(route('admin.products.index'));

    expect(Product::whereKey($product->id)->exists())->toBeFalse();
});

test('an admin can manage product variants and stock', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('admin.products.variants.store', $product), [
            'size' => 'XXL',
            'color' => 'Teal',
            'sku' => 'TEST-XXL-TEAL',
            'stock' => 7,
            'is_active' => '1',
        ])
        ->assertRedirect();

    $variant = ProductVariant::where('sku', 'TEST-XXL-TEAL')->firstOrFail();

    expect($variant->stock)->toBe(7);

    $this->actingAs($this->admin)
        ->patch(route('admin.products.variants.update', [$product, $variant]), [
            'size' => 'XXL',
            'color' => 'Teal',
            'sku' => 'TEST-XXL-TEAL',
            'stock' => 3,
            'is_active' => '1',
        ])
        ->assertRedirect();

    expect($variant->refresh()->stock)->toBe(3);

    $this->actingAs($this->admin)
        ->delete(route('admin.products.variants.destroy', [$product, $variant]))
        ->assertRedirect();

    expect(ProductVariant::whereKey($variant->id)->exists())->toBeFalse();
});

test('an admin can manage categories and brands', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.categories.store'), [
            'name' => 'Test Category',
            'is_active' => '1',
            'sort_order' => 5,
        ])
        ->assertRedirect(route('admin.categories.index'));

    $category = Category::where('name', 'Test Category')->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('admin.brands.store'), ['name' => 'Test Brand'])
        ->assertRedirect(route('admin.brands.index'));

    $brand = Brand::where('name', 'Test Brand')->firstOrFail();

    $this->actingAs($this->admin)
        ->delete(route('admin.categories.destroy', $category))
        ->assertRedirect();

    $this->actingAs($this->admin)
        ->delete(route('admin.brands.destroy', $brand))
        ->assertRedirect();

    expect(Category::whereKey($category->id)->exists())->toBeFalse()
        ->and(Brand::whereKey($brand->id)->exists())->toBeFalse();
});

test('an admin can manage coupons', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.coupons.store'), [
            'code' => 'admintest',
            'type' => CouponType::Percentage->value,
            'value' => 15,
            'minimum_subtotal' => 1000,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.coupons.index'));

    $coupon = Coupon::where('code', 'ADMINTEST')->firstOrFail();

    expect($coupon->value)->toBe(15);

    $this->actingAs($this->admin)
        ->patch(route('admin.coupons.update', $coupon), [
            'code' => 'ADMINTEST',
            'type' => CouponType::Fixed->value,
            'value' => 200,
            'minimum_subtotal' => 500,
            'is_active' => '1',
        ])
        ->assertRedirect();

    expect($coupon->refresh()->type)->toBe(CouponType::Fixed)
        ->and($coupon->value)->toBe(200);
});

test('an admin moderates reviews and ratings recalculate', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $review = Review::factory()->create([
        'product_id' => $product->id,
        'rating' => 4,
        'status' => ReviewStatus::Pending,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.reviews.index', ['status' => 'pending']))
        ->assertOk()
        ->assertSee($product->name);

    $this->actingAs($this->admin)
        ->patch(route('admin.reviews.approve', $review))
        ->assertRedirect();

    expect($review->refresh()->status)->toBe(ReviewStatus::Approved)
        ->and($product->refresh()->rating_count)->toBe(1)
        ->and($product->rating_avg)->toBe(4.0);
});

test('every admin index and form page renders', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();
    $category = Category::firstOrFail();
    $brand = Brand::firstOrFail();
    $coupon = Coupon::firstOrFail();

    $this->actingAs($this->admin)
        ->get(route('admin.products.index'))
        ->assertOk()
        ->assertSee('Products');

    $this->actingAs($this->admin)->get(route('admin.products.create'))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.products.edit', $product))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.categories.index'))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.categories.create'))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.categories.edit', $category))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.brands.index'))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.brands.create'))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.brands.edit', $brand))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.coupons.index'))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.coupons.create'))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.coupons.edit', $coupon))->assertOk();
});

test('an admin can view customers and their orders', function () {
    $customer = User::factory()->create(['name' => 'Rashed Karim']);
    Order::factory()->forUser($customer)->create(['total' => 1800]);

    $this->actingAs($this->admin)
        ->get(route('admin.customers.index', ['q' => 'Rashed']))
        ->assertOk()
        ->assertSee('Rashed Karim');

    $this->actingAs($this->admin)
        ->get(route('admin.customers.show', $customer))
        ->assertOk()
        ->assertSee('Rashed Karim')
        ->assertSee('lifetime spend');
});

test('an admin can upload primary and sub-images when creating and updating a product', function () {
    Storage::fake('public');
    $category = Category::firstOrFail();

    $primary = UploadedFile::fake()->image('main.jpg', 800, 600);
    $sub1 = UploadedFile::fake()->image('angle-1.png', 800, 600);
    $sub2 = UploadedFile::fake()->image('angle-2.webp', 800, 600);

    $this->actingAs($this->admin)
        ->post(route('admin.products.store'), [
            'name' => 'Gallery Test Jacket',
            'category_id' => $category->id,
            'sku' => 'TEST-GAL-1',
            'price' => 2400,
            'is_active' => '1',
            'cod_available' => '1',
            'primary_image' => $primary,
            'images' => [$sub1, $sub2],
        ])
        ->assertRedirect();

    $product = Product::where('sku', 'TEST-GAL-1')->with('images')->firstOrFail();

    expect($product->images)->toHaveCount(3);
    $primaryRow = $product->images->firstWhere('is_primary', true);
    expect($primaryRow)->not->toBeNull();
    Storage::disk('public')->assertExists(Str::after($primaryRow->path, 'storage/'));

    $subRow = $product->images->firstWhere('is_primary', false);
    expect($subRow)->not->toBeNull();

    // Switch primary image to a sub-image
    $this->actingAs($this->admin)
        ->patch(route('admin.products.images.primary', [$product, $subRow]))
        ->assertRedirect();

    expect($subRow->refresh()->is_primary)->toBeTrue()
        ->and($primaryRow->refresh()->is_primary)->toBeFalse();

    // Delete current primary image and ensure another image is promoted
    $deletedPath = Str::after($subRow->path, 'storage/');
    $this->actingAs($this->admin)
        ->delete(route('admin.products.images.destroy', [$product, $subRow]))
        ->assertRedirect();

    Storage::disk('public')->assertMissing($deletedPath);
    expect(ProductImage::whereKey($subRow->id)->exists())->toBeFalse()
        ->and($product->images()->where('is_primary', true)->count())->toBe(1);
});

test('an admin can save an exact variant colour hex swatch', function () {
    $product = Product::where('slug', 'mens-casual-shirt')->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('admin.products.variants.store', $product), [
            'size' => 'XXL',
            'color' => 'Crimson Tide',
            'color_hex' => '#b91c1c',
            'sku' => 'TEST-CRIMSON-XXL',
            'stock' => 5,
            'is_active' => '1',
        ])
        ->assertRedirect();

    $variant = ProductVariant::where('sku', 'TEST-CRIMSON-XXL')->firstOrFail();

    expect($variant->color_hex)->toBe('#B91C1C');
});

test('an admin can upload and remove a category image', function () {
    Storage::fake('public');

    $file = UploadedFile::fake()->image('category.jpg', 400, 400);

    $this->actingAs($this->admin)
        ->post(route('admin.categories.store'), [
            'name' => 'Winter Wear',
            'is_active' => '1',
            'sort_order' => 10,
            'image_file' => $file,
        ])
        ->assertRedirect(route('admin.categories.index'));

    $category = Category::where('name', 'Winter Wear')->firstOrFail();
    expect($category->image)->toStartWith('storage/categories/');
    Storage::disk('public')->assertExists(Str::after($category->image, 'storage/'));

    $oldRelative = Str::after($category->image, 'storage/');

    $this->actingAs($this->admin)
        ->patch(route('admin.categories.update', $category), [
            'name' => 'Winter Wear',
            'is_active' => '1',
            'sort_order' => 10,
            'remove_image' => '1',
        ])
        ->assertRedirect();

    expect($category->refresh()->image)->toBeNull();
    Storage::disk('public')->assertMissing($oldRelative);
});
