<?php

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class DashboardMetricsService
{
    /**
     * Phase 2: Quick Summary KPIs, Low Stock Alerts, and Recent Orders.
     * Cached with configurable TTL to reduce database load.
     *
     * @return array<string, mixed>
     */
    public function getQuickSummary(bool $refresh = false, int $ttlSeconds = 120): array
    {
        $cacheKey = 'admin.dashboard.quick_summary';

        if ($refresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, now()->addSeconds($ttlSeconds), function (): array {
            $today = today();
            $startOfMonth = now()->startOfMonth();

            // Non-cancelled orders represent valid sales
            $validOrdersQuery = fn () => Order::query()->where('status', '!=', OrderStatus::Cancelled);

            $salesToday = (int) $validOrdersQuery()
                ->whereDate('placed_at', $today)
                ->sum('total');

            $salesThisMonth = (int) $validOrdersQuery()
                ->where('placed_at', '>=', $startOfMonth)
                ->sum('total');

            $ordersToday = (int) $validOrdersQuery()
                ->whereDate('placed_at', $today)
                ->count();

            $ordersThisMonth = (int) $validOrdersQuery()
                ->where('placed_at', '>=', $startOfMonth)
                ->count();

            $pendingOrders = (int) Order::query()
                ->where('status', OrderStatus::Pending)
                ->count();

            $processingOrders = (int) Order::query()
                ->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Packed, OrderStatus::Shipped])
                ->count();

            // Monthly Cost Price = sum of (quantity * product cost_price) for this month's valid orders
            $monthlyCostPrice = (int) OrderItem::query()
                ->join('orders', 'order_items.order_id', '=', 'orders.id')
                ->join('products', 'order_items.product_id', '=', 'products.id')
                ->where('orders.status', '!=', OrderStatus::Cancelled)
                ->where('orders.placed_at', '>=', $startOfMonth)
                ->sum(DB::raw('order_items.quantity * COALESCE(products.cost_price, 0)'));

            $estimatedMonthlyProfit = max(0, $salesThisMonth - $monthlyCostPrice);

            // Low Stock Alert: Products with total available variant stock < 5
            $lowStockProducts = Product::query()
                ->with(['category:id,name', 'brand:id,name'])
                ->withSum(['variants as available_stock' => fn ($q) => $q->where('is_active', true)], 'stock')
                ->where('is_active', true)
                ->get()
                ->filter(fn (Product $p) => ((int) ($p->available_stock ?? 0)) < 5)
                ->sortBy('available_stock')
                ->take(10)
                ->values()
                ->map(fn (Product $p): array => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'sku' => $p->sku,
                    'category' => $p->category?->name ?? 'Uncategorized',
                    'stock' => (int) ($p->available_stock ?? 0),
                    'cost_price' => $p->cost_price,
                    'price' => $p->price,
                ])
                ->all();

            // Recent 5 orders
            $recentOrders = Order::query()
                ->withCount('items')
                ->latest('id')
                ->take(5)
                ->get()
                ->map(fn (Order $o): array => [
                    'id' => $o->id,
                    'number' => $o->number,
                    'customer' => $o->customer_name,
                    'items_count' => $o->items_count,
                    'amount' => $o->total,
                    'status' => $o->status->value,
                    'status_label' => $o->status->label(),
                    'payment_status' => $o->payment_status->value,
                    'payment_status_label' => $o->payment_status->label(),
                    'placed_at' => ($o->placed_at ?? $o->created_at)?->format('j M Y, g:i A'),
                ])
                ->all();

            return [
                'kpis' => [
                    'sales_today' => $salesToday,
                    'sales_month' => $salesThisMonth,
                    'orders_today' => $ordersToday,
                    'orders_month' => $ordersThisMonth,
                    'pending_orders' => $pendingOrders,
                    'processing_orders' => $processingOrders,
                    'monthly_cost_price' => $monthlyCostPrice,
                    'estimated_monthly_profit' => $estimatedMonthlyProfit,
                ],
                'low_stock_alert' => $lowStockProducts,
                'recent_orders' => $recentOrders,
                'cached_at' => now()->toIso8601String(),
            ];
        });
    }

    /**
     * Phase 3.1: Sales Trend for Line Charts (Daily Sales and Profit for the last N days).
     *
     * @return array<string, mixed>
     */
    public function getSalesTrend(int $days = 30): array
    {
        $startDate = now()->subDays($days - 1)->startOfDay();
        $endDate = now()->endOfDay();

        // 1. Fetch daily revenue and orders count
        $salesPerDay = Order::query()
            ->where('status', '!=', OrderStatus::Cancelled)
            ->whereBetween('placed_at', [$startDate, $endDate])
            ->selectRaw('date(placed_at) as order_date, SUM(total) as daily_sales, COUNT(id) as daily_orders')
            ->groupBy('order_date')
            ->pluck('daily_sales', 'order_date');

        // 2. Fetch daily cost of goods sold
        $costPerDay = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->where('orders.status', '!=', OrderStatus::Cancelled)
            ->whereBetween('orders.placed_at', [$startDate, $endDate])
            ->selectRaw('date(orders.placed_at) as order_date, SUM(order_items.quantity * COALESCE(products.cost_price, 0)) as daily_cost')
            ->groupBy('order_date')
            ->pluck('daily_cost', 'order_date');

        $period = CarbonPeriod::create($startDate, '1 day', $endDate);
        $labels = [];
        $salesData = [];
        $profitData = [];
        $daily = [];

        foreach ($period as $date) {
            $dateString = $date->format('Y-m-d');
            $label = $date->format('d M');

            $sales = (int) ($salesPerDay[$dateString] ?? 0);
            $cost = (int) ($costPerDay[$dateString] ?? 0);
            $profit = max(0, $sales - $cost);

            $labels[] = $label;
            $salesData[] = $sales;
            $profitData[] = $profit;

            $daily[] = [
                'date' => $dateString,
                'label' => $label,
                'sales' => $sales,
                'cost' => $cost,
                'profit' => $profit,
            ];
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Sales (৳)',
                    'borderColor' => '#047857',
                    'backgroundColor' => 'rgba(4, 120, 87, 0.1)',
                    'data' => $salesData,
                ],
                [
                    'label' => 'Profit (৳)',
                    'borderColor' => '#4F46E5',
                    'backgroundColor' => 'rgba(79, 70, 229, 0.1)',
                    'data' => $profitData,
                ],
            ],
            'daily' => $daily,
            'totals' => [
                'total_sales' => array_sum($salesData),
                'total_profit' => array_sum($profitData),
            ],
        ];
    }

    /**
     * Phase 3.2: Category-wise Sales for Pie / Doughnut Charts (Current Month).
     *
     * @return array<string, mixed>
     */
    public function getCategoryDistribution(?Carbon $start = null, ?Carbon $end = null): array
    {
        $start ??= now()->startOfMonth();
        $end ??= now()->endOfDay();

        $rows = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->where('orders.status', '!=', OrderStatus::Cancelled)
            ->whereBetween('orders.placed_at', [$start, $end])
            ->selectRaw('categories.name as category_name, SUM(order_items.line_total) as total_sales, SUM(order_items.quantity) as units_sold')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total_sales')
            ->get();

        $totalSales = $rows->sum('total_sales') ?: 1;

        $labels = [];
        $data = [];
        $items = [];

        foreach ($rows as $row) {
            $labels[] = $row->category_name;
            $data[] = (int) $row->total_sales;
            $items[] = [
                'category' => $row->category_name,
                'sales' => (int) $row->total_sales,
                'units' => (int) $row->units_sold,
                'percentage' => round(((int) $row->total_sales / $totalSales) * 100, 1),
            ];
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Sales (৳)',
                    'data' => $data,
                ],
            ],
            'items' => $items,
            'total_sales' => (int) $rows->sum('total_sales'),
        ];
    }

    /**
     * Phase 3.3: Branch-wise Performance for Bar Charts.
     *
     * @return array<string, mixed>
     */
    public function getBranchPerformance(?Carbon $start = null, ?Carbon $end = null): array
    {
        $start ??= now()->startOfMonth();
        $end ??= now()->endOfDay();

        $branches = Branch::query()
            ->withCount(['orders' => function ($q) use ($start, $end): void {
                $q->where('status', '!=', OrderStatus::Cancelled)
                    ->whereBetween('placed_at', [$start, $end]);
            }])
            ->withSum(['orders as total_revenue' => function ($q) use ($start, $end): void {
                $q->where('status', '!=', OrderStatus::Cancelled)
                    ->whereBetween('placed_at', [$start, $end]);
            }], 'total')
            ->orderByDesc('total_revenue')
            ->get();

        // Also calculate unassigned (online/direct) orders where branch_id is null
        $unassignedOrders = Order::query()
            ->whereNull('branch_id')
            ->where('status', '!=', OrderStatus::Cancelled)
            ->whereBetween('placed_at', [$start, $end]);

        $unassignedRevenue = (int) $unassignedOrders->sum('total');
        $unassignedCount = (int) $unassignedOrders->count();

        $labels = [];
        $revenueData = [];
        $ordersData = [];
        $items = [];

        foreach ($branches as $branch) {
            $revenue = (int) ($branch->total_revenue ?? 0);
            $count = (int) $branch->orders_count;

            $labels[] = $branch->name;
            $revenueData[] = $revenue;
            $ordersData[] = $count;

            $items[] = [
                'id' => $branch->id,
                'name' => $branch->name,
                'code' => $branch->code,
                'revenue' => $revenue,
                'orders_count' => $count,
            ];
        }

        if ($unassignedCount > 0 || $unassignedRevenue > 0) {
            $labels[] = 'Online / Unassigned';
            $revenueData[] = $unassignedRevenue;
            $ordersData[] = $unassignedCount;

            $items[] = [
                'id' => null,
                'name' => 'Online / Unassigned',
                'code' => 'ONLINE',
                'revenue' => $unassignedRevenue,
                'orders_count' => $unassignedCount,
            ];
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Revenue (৳)',
                    'backgroundColor' => '#047857',
                    'data' => $revenueData,
                ],
                [
                    'label' => 'Orders Count',
                    'backgroundColor' => '#4F46E5',
                    'data' => $ordersData,
                ],
            ],
            'branches' => $items,
        ];
    }
}
