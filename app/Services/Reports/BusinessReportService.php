<?php

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class BusinessReportService
{
    /**
     * 1. Sales & Revenue Report:
     * Returns summary KPI aggregates and a paginated list of matching orders.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getSalesRevenueReport(array $filters, int $perPage = 15): array
    {
        $query = Order::query()
            ->with(['branch:id,name,code', 'user:id,name,email'])
            ->withCount('items')
            ->where('status', '!=', OrderStatus::Cancelled);

        $this->applyFilters($query, $filters);

        // Aggregates for the whole filtered set on a dedicated clean query
        $aggregateQuery = Order::query()->where('status', '!=', OrderStatus::Cancelled);
        $this->applyFilters($aggregateQuery, $filters);

        $summary = $aggregateQuery->toBase()->selectRaw('
            COUNT(id) as total_orders,
            COALESCE(SUM(total), 0) as total_sales,
            COALESCE(SUM(subtotal), 0) as total_subtotal,
            COALESCE(SUM(discount_amount), 0) as total_discount,
            COALESCE(SUM(delivery_charge), 0) as total_delivery_charge,
            COALESCE(SUM(tax_amount), 0) as total_tax
        ')->first();

        $totalSales = (int) ($summary->total_sales ?? 0);
        $totalOrders = (int) ($summary->total_orders ?? 0);
        $aov = $totalOrders > 0 ? (int) round($totalSales / $totalOrders) : 0;

        /** @var LengthAwarePaginator $paginator */
        $paginator = $query->latest('placed_at')->paginate($perPage)->withQueryString();

        return [
            'summary' => [
                'total_sales' => $totalSales,
                'total_orders' => $totalOrders,
                'average_order_value' => $aov,
                'total_discount' => (int) ($summary->total_discount ?? 0),
                'total_delivery_charge' => (int) ($summary->total_delivery_charge ?? 0),
                'total_tax' => (int) ($summary->total_tax ?? 0),
            ],
            'orders' => $paginator,
        ];
    }

    /**
     * 2. Profit / Loss Report:
     * Gross Profit = Total Selling Price - Total Cost Price - Discounts.
     * Shows overall totals and a paginated product-level profit contribution list.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getProfitLossReport(array $filters, int $perPage = 15): array
    {
        // 1. Calculate overall filtered order totals
        $ordersQuery = Order::query()->where('status', '!=', OrderStatus::Cancelled);
        $this->applyOrderFilters($ordersQuery, $filters);

        $totalDiscounts = (int) (clone $ordersQuery)->sum('discount_amount');
        $totalRevenue = (int) (clone $ordersQuery)->sum('total');

        // 2. Query items matching order and category filters
        $itemsQuery = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('orders.status', '!=', OrderStatus::Cancelled);

        $this->applyItemFilters($itemsQuery, $filters);

        $aggregates = (clone $itemsQuery)->toBase()->selectRaw('
            COALESCE(SUM(order_items.line_total), 0) as total_selling_price,
            COALESCE(SUM(order_items.quantity * COALESCE(products.cost_price, 0)), 0) as total_cost_price,
            COALESCE(SUM(order_items.quantity), 0) as total_units_sold
        ')->first();

        $totalSellingPrice = (int) ($aggregates->total_selling_price ?? 0);
        $totalCostPrice = (int) ($aggregates->total_cost_price ?? 0);
        $grossProfit = $totalSellingPrice - $totalCostPrice - $totalDiscounts;
        $profitMargin = $totalSellingPrice > 0 ? round(($grossProfit / $totalSellingPrice) * 100, 2) : 0.0;

        // 3. Paginated product-level profitability breakdown
        $productBreakdownQuery = (clone $itemsQuery)
            ->toBase()
            ->selectRaw('
                products.id as product_id,
                products.name as product_name,
                products.sku as product_sku,
                categories.name as category_name,
                products.price as selling_price,
                COALESCE(products.cost_price, 0) as unit_cost,
                SUM(order_items.quantity) as units_sold,
                SUM(order_items.line_total) as product_revenue,
                SUM(order_items.quantity * COALESCE(products.cost_price, 0)) as product_cogs,
                (SUM(order_items.line_total) - SUM(order_items.quantity * COALESCE(products.cost_price, 0))) as product_gross_profit
            ')
            ->groupBy('products.id', 'products.name', 'products.sku', 'categories.name', 'products.price', 'products.cost_price')
            ->orderByDesc('product_gross_profit');

        /** @var LengthAwarePaginator $paginator */
        $paginator = $productBreakdownQuery->paginate($perPage)->withQueryString();

        return [
            'summary' => [
                'total_revenue' => $totalRevenue,
                'total_selling_price' => $totalSellingPrice,
                'total_cost_price' => $totalCostPrice,
                'total_discounts' => $totalDiscounts,
                'gross_profit' => $grossProfit,
                'profit_margin_percentage' => $profitMargin,
                'total_units_sold' => (int) ($aggregates->total_units_sold ?? 0),
            ],
            'products' => $paginator,
        ];
    }

    /**
     * 3. Dead Stock Report:
     * Active products with 0 sales in the last 6 months (or custom period).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getDeadStockReport(array $filters, int $perPage = 15): array
    {
        $months = 6;
        $cutoffDate = now()->subMonths($months)->startOfDay();

        $query = Product::query()
            ->with(['category:id,name', 'brand:id,name'])
            ->withSum(['variants as available_stock' => fn ($q) => $q->where('is_active', true)], 'stock')
            ->where('is_active', true)
            ->whereDoesntHave('orderItems', function (Builder $q) use ($cutoffDate): void {
                $q->whereHas('order', function (Builder $orderQuery) use ($cutoffDate): void {
                    $orderQuery->where('placed_at', '>=', $cutoffDate)
                        ->where('status', '!=', OrderStatus::Cancelled);
                });
            });

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        // Summary of dead stock
        $deadProducts = (clone $query)->get();
        $totalDeadProducts = $deadProducts->count();
        $totalDeadStockUnits = $deadProducts->sum('available_stock');
        $totalTiedCapital = $deadProducts->sum(fn (Product $p) => ((int) $p->available_stock) * ((int) ($p->cost_price ?: $p->price)));

        /** @var LengthAwarePaginator $paginator */
        $paginator = $query->latest('id')->paginate($perPage)->withQueryString();

        return [
            'summary' => [
                'dead_products_count' => $totalDeadProducts,
                'total_dead_units' => (int) $totalDeadStockUnits,
                'tied_up_capital' => (int) $totalTiedCapital,
                'months_threshold' => $months,
            ],
            'products' => $paginator,
        ];
    }

    /**
     * 4. Top Spenders Report:
     * List of customers sorted by total money spent.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getTopSpendersReport(array $filters, int $perPage = 15): array
    {
        // Query users with completed/valid order spend
        $query = User::query()
            ->with('branch:id,name')
            ->whereHas('orders', function (Builder $q) use ($filters): void {
                $q->where('status', '!=', OrderStatus::Cancelled);
                $this->applyDateAndBranchFilters($q, $filters);
            })
            ->withCount(['orders' => function (Builder $q) use ($filters): void {
                $q->where('status', '!=', OrderStatus::Cancelled);
                $this->applyDateAndBranchFilters($q, $filters);
            }])
            ->withSum(['orders as total_spent' => function (Builder $q) use ($filters): void {
                $q->where('status', '!=', OrderStatus::Cancelled);
                $this->applyDateAndBranchFilters($q, $filters);
            }], 'total')
            ->orderByDesc('total_spent');

        if (! empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        // Summary of top spenders
        $summary = (clone $query)->get();
        $totalCustomerSpend = (int) $summary->sum('total_spent');
        $totalActiveCustomers = $summary->count();

        /** @var LengthAwarePaginator $paginator */
        $paginator = $query->paginate($perPage)->withQueryString();

        return [
            'summary' => [
                'top_customers_count' => $totalActiveCustomers,
                'combined_spend' => $totalCustomerSpend,
                'average_customer_spend' => $totalActiveCustomers > 0 ? (int) round($totalCustomerSpend / $totalActiveCustomers) : 0,
            ],
            'customers' => $paginator,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $this->applyOrderFilters($query, $filters);

        if (! empty($filters['category_id'])) {
            $query->whereHas('items.product', function (Builder $q) use ($filters): void {
                $q->where('category_id', $filters['category_id']);
            });
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyOrderFilters(Builder $query, array $filters): void
    {
        $this->applyDateAndBranchFilters($query, $filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyDateAndBranchFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['start_date'])) {
            $query->where('placed_at', '>=', Carbon::parse($filters['start_date'])->startOfDay());
        }

        if (! empty($filters['end_date'])) {
            $query->where('placed_at', '<=', Carbon::parse($filters['end_date'])->endOfDay());
        }

        if (! empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyItemFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['start_date'])) {
            $query->where('orders.placed_at', '>=', Carbon::parse($filters['start_date'])->startOfDay());
        }

        if (! empty($filters['end_date'])) {
            $query->where('orders.placed_at', '<=', Carbon::parse($filters['end_date'])->endOfDay());
        }

        if (! empty($filters['branch_id'])) {
            $query->where('orders.branch_id', $filters['branch_id']);
        }

        if (! empty($filters['category_id'])) {
            $query->where('products.category_id', $filters['category_id']);
        }
    }
}
