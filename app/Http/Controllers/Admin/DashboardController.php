<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use App\Services\Reports\DashboardMetricsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardMetricsService $metrics): View
    {
        $summary = $metrics->getQuickSummary($request->boolean('refresh'));

        return view('admin.dashboard', [
            'summary' => $summary,
            'stats' => [
                'revenueToday' => $summary['kpis']['sales_today'],
                'ordersToday' => $summary['kpis']['orders_today'],
                'revenueMonth' => $summary['kpis']['sales_month'],
                'ordersMonth' => $summary['kpis']['orders_month'],
                'pendingOrders' => $summary['kpis']['pending_orders'],
                'processingOrders' => $summary['kpis']['processing_orders'],
                'estimatedMonthlyProfit' => $summary['kpis']['estimated_monthly_profit'],
                'lowStock' => count($summary['low_stock_alert']),
            ],
            'lowStockAlert' => $summary['low_stock_alert'],
            'recentOrders' => Order::query()
                ->withCount('items')
                ->latest('id')
                ->take(8)
                ->get(),
            'pendingReviews' => Review::query()
                ->with(['product:id,name,slug', 'user:id,name'])
                ->where('status', ReviewStatus::Pending)
                ->latest('id')
                ->take(5)
                ->get(),
        ]);
    }
}
