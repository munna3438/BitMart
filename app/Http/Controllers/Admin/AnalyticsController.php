<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Reports\DashboardMetricsService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly DashboardMetricsService $metrics,
    ) {}

    /**
     * Phase 2: Quick Summary API (KPIs, Low Stock, Recent Orders, Cached).
     */
    public function summary(Request $request): JsonResponse
    {
        $refresh = $request->boolean('refresh');
        $ttl = (int) $request->query('ttl', 120);

        $data = $this->metrics->getQuickSummary($refresh, $ttl);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Phase 3.1: Sales Trend (Line Chart) for last N days.
     */
    public function salesTrend(Request $request): JsonResponse
    {
        $days = (int) $request->query('days', 30);
        $days = max(7, min(90, $days));

        $trend = $this->metrics->getSalesTrend($days);

        return response()->json([
            'success' => true,
            'data' => $trend,
        ]);
    }

    /**
     * Phase 3.2: Category-wise Sales (Pie / Doughnut Chart).
     */
    public function categorySales(Request $request): JsonResponse
    {
        $startDate = $request->filled('start_date') ? Carbon::parse($request->query('start_date'))->startOfDay() : null;
        $endDate = $request->filled('end_date') ? Carbon::parse($request->query('end_date'))->endOfDay() : null;

        $categories = $this->metrics->getCategoryDistribution($startDate, $endDate);

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    /**
     * Phase 3.3: Branch-wise Performance (Bar Chart).
     */
    public function branchPerformance(Request $request): JsonResponse
    {
        $startDate = $request->filled('start_date') ? Carbon::parse($request->query('start_date'))->startOfDay() : null;
        $endDate = $request->filled('end_date') ? Carbon::parse($request->query('end_date'))->endOfDay() : null;

        $branches = $this->metrics->getBranchPerformance($startDate, $endDate);

        return response()->json([
            'success' => true,
            'data' => $branches,
        ]);
    }
}
