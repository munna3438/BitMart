<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->admin = User::factory()->create(['is_admin' => true]);
});

test('quick summary api returns kpis, low stock alerts, and recent orders with caching', function () {
    $branch = Branch::factory()->create(['name' => 'Mirpur Branch', 'code' => 'DHK-MIR']);
    $category = Category::factory()->create();

    $productWithLowStock = Product::factory()->create([
        'category_id' => $category->id,
        'cost_price' => 500,
        'price' => 1000,
    ]);
    ProductVariant::factory()->create([
        'product_id' => $productWithLowStock->id,
        'stock' => 2,
        'is_active' => true,
    ]);

    $order = Order::factory()->create([
        'branch_id' => $branch->id,
        'status' => OrderStatus::Confirmed,
        'payment_status' => PaymentStatus::Paid,
        'subtotal' => 2000,
        'total' => 2000,
        'discount_amount' => 0,
        'placed_at' => now(),
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $productWithLowStock->id,
        'quantity' => 2,
        'unit_price' => 1000,
        'line_total' => 2000,
    ]);

    $response = $this->actingAs($this->admin)
        ->getJson(route('admin.api.dashboard.summary'))
        ->assertOk()
        ->assertJsonStructure([
            'success',
            'data' => [
                'kpis' => [
                    'sales_today',
                    'sales_month',
                    'orders_today',
                    'orders_month',
                    'pending_orders',
                    'processing_orders',
                    'monthly_cost_price',
                    'estimated_monthly_profit',
                ],
                'low_stock_alert',
                'recent_orders',
                'cached_at',
            ],
        ]);

    $data = $response->json('data');
    expect($data['kpis']['sales_today'])->toBe(2000)
        ->and($data['kpis']['orders_today'])->toBe(1)
        ->and($data['kpis']['monthly_cost_price'])->toBe(1000)
        ->and($data['kpis']['estimated_monthly_profit'])->toBe(1000)
        ->and(count($data['low_stock_alert']))->toBeGreaterThanOrEqual(1)
        ->and($data['low_stock_alert'][0]['stock'])->toBe(2)
        ->and(count($data['recent_orders']))->toBe(1)
        ->and(Cache::has('admin.dashboard.quick_summary'))->toBeTrue();
});

test('chart apis return correctly formatted data for frontend chart libraries', function () {
    $branch = Branch::factory()->create(['name' => 'Uttara Hub', 'code' => 'DHK-UTT']);
    $category = Category::factory()->create(['name' => 'Summer Shirts']);
    $product = Product::factory()->create(['category_id' => $category->id, 'cost_price' => 600, 'price' => 1000]);

    $order = Order::factory()->create([
        'branch_id' => $branch->id,
        'status' => OrderStatus::Delivered,
        'total' => 2000,
        'placed_at' => now()->subDays(2),
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 2,
        'line_total' => 2000,
    ]);

    // 1. Sales Trend
    $trendResponse = $this->actingAs($this->admin)
        ->getJson(route('admin.api.dashboard.charts.sales_trend', ['days' => 7]))
        ->assertOk()
        ->assertJsonStructure([
            'success',
            'data' => [
                'labels',
                'datasets',
                'daily',
                'totals' => ['total_sales', 'total_profit'],
            ],
        ]);

    expect(count($trendResponse->json('data.daily')))->toBe(7)
        ->and($trendResponse->json('data.totals.total_sales'))->toBe(2000)
        ->and($trendResponse->json('data.totals.total_profit'))->toBe(800);

    // 2. Category Sales
    $categoryResponse = $this->actingAs($this->admin)
        ->getJson(route('admin.api.dashboard.charts.category_sales'))
        ->assertOk()
        ->assertJsonStructure([
            'success',
            'data' => [
                'labels',
                'datasets',
                'items',
                'total_sales',
            ],
        ]);

    expect($categoryResponse->json('data.labels'))->toContain('Summer Shirts')
        ->and($categoryResponse->json('data.total_sales'))->toBe(2000);

    // 3. Branch Performance
    $branchResponse = $this->actingAs($this->admin)
        ->getJson(route('admin.api.dashboard.charts.branch_performance'))
        ->assertOk()
        ->assertJsonStructure([
            'success',
            'data' => [
                'labels',
                'datasets',
                'branches',
            ],
        ]);

    expect($branchResponse->json('data.labels'))->toContain('Uttara Hub');
});

test('advanced business reports return paginated data and kpis', function () {
    $branch = Branch::factory()->create();
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'cost_price' => 500,
        'price' => 1000,
    ]);

    $customer = User::factory()->create(['branch_id' => $branch->id]);

    $order = Order::factory()->forUser($customer)->create([
        'branch_id' => $branch->id,
        'status' => OrderStatus::Delivered,
        'subtotal' => 2000,
        'discount_amount' => 200,
        'delivery_charge' => 100,
        'total' => 1900,
        'placed_at' => now(),
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 2,
        'line_total' => 2000,
    ]);

    // 1. Sales & Revenue
    $this->actingAs($this->admin)
        ->get(route('admin.reports.index'))
        ->assertOk()
        ->assertSee('Sales &amp; Revenue Report', false)
        ->assertSee($order->number);

    $salesJson = $this->actingAs($this->admin)
        ->getJson(route('admin.reports.index'))
        ->assertOk()
        ->json('data');

    expect($salesJson['summary']['total_sales'])->toBe(1900)
        ->and($salesJson['summary']['total_orders'])->toBe(1)
        ->and($salesJson['summary']['average_order_value'])->toBe(1900)
        ->and($salesJson['summary']['total_discount'])->toBe(200);

    // 2. Profit & Loss
    $profitJson = $this->actingAs($this->admin)
        ->getJson(route('admin.reports.profit_loss'))
        ->assertOk()
        ->json('data');

    // Selling: 2000, Cost: 1000, Discount: 200 => Gross Profit = 800
    expect($profitJson['summary']['total_selling_price'])->toBe(2000)
        ->and($profitJson['summary']['total_cost_price'])->toBe(1000)
        ->and($profitJson['summary']['total_discounts'])->toBe(200)
        ->and($profitJson['summary']['gross_profit'])->toBe(800)
        ->and($profitJson['summary']['profit_margin_percentage'])->toEqual(40);

    // 3. Dead Stock (New product with 0 sales)
    $deadProduct = Product::factory()->create([
        'category_id' => $category->id,
        'cost_price' => 700,
        'price' => 1200,
        'is_active' => true,
    ]);
    ProductVariant::factory()->create([
        'product_id' => $deadProduct->id,
        'stock' => 10,
        'is_active' => true,
    ]);

    $deadJson = $this->actingAs($this->admin)
        ->getJson(route('admin.reports.dead_stock'))
        ->assertOk()
        ->json('data');

    expect($deadJson['summary']['dead_products_count'])->toBeGreaterThanOrEqual(1)
        ->and($deadJson['summary']['total_dead_units'])->toBeGreaterThanOrEqual(10)
        ->and($deadJson['summary']['tied_up_capital'])->toBeGreaterThanOrEqual(7000);

    // 4. Top Spenders
    $topSpendersJson = $this->actingAs($this->admin)
        ->getJson(route('admin.reports.top_spenders'))
        ->assertOk()
        ->json('data');

    expect($topSpendersJson['summary']['top_customers_count'])->toBe(1)
        ->and($topSpendersJson['summary']['combined_spend'])->toBe(1900)
        ->and($topSpendersJson['customers']['data'][0]['name'])->toBe($customer->name);
});

test('non-admin users cannot access analytics or reporting endpoints', function () {
    $regularUser = User::factory()->create(['is_admin' => false]);

    $this->actingAs($regularUser)
        ->getJson(route('admin.api.dashboard.summary'))
        ->assertForbidden();

    $this->actingAs($regularUser)
        ->get(route('admin.reports.index'))
        ->assertForbidden();
});
