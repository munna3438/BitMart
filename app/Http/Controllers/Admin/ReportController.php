<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportFilterRequest;
use App\Models\Branch;
use App\Models\Category;
use App\Services\Reports\BusinessReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly BusinessReportService $reports,
    ) {}

    /**
     * Report 1: Sales & Revenue
     */
    public function salesRevenue(ReportFilterRequest $request): View|JsonResponse
    {
        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? 15);

        $report = $this->reports->getSalesRevenueReport($filters, $perPage);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $report,
            ]);
        }

        return view('admin.reports.index', [
            'summary' => $report['summary'],
            'orders' => $report['orders'],
            'filters' => $filters,
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'activeTab' => 'sales',
        ]);
    }

    /**
     * Report 2: Profit & Loss
     */
    public function profitLoss(ReportFilterRequest $request): View|JsonResponse
    {
        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? 15);

        $report = $this->reports->getProfitLossReport($filters, $perPage);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $report,
            ]);
        }

        return view('admin.reports.profit_loss', [
            'summary' => $report['summary'],
            'products' => $report['products'],
            'filters' => $filters,
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'activeTab' => 'profit_loss',
        ]);
    }

    /**
     * Report 3: Dead Stock
     */
    public function deadStock(ReportFilterRequest $request): View|JsonResponse
    {
        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? 15);

        $report = $this->reports->getDeadStockReport($filters, $perPage);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $report,
            ]);
        }

        return view('admin.reports.dead_stock', [
            'summary' => $report['summary'],
            'products' => $report['products'],
            'filters' => $filters,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'activeTab' => 'dead_stock',
        ]);
    }

    /**
     * Report 4: Top Spenders
     */
    public function topSpenders(ReportFilterRequest $request): View|JsonResponse
    {
        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? 15);

        $report = $this->reports->getTopSpendersReport($filters, $perPage);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $report,
            ]);
        }

        return view('admin.reports.top_spenders', [
            'summary' => $report['summary'],
            'customers' => $report['customers'],
            'filters' => $filters,
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'activeTab' => 'top_spenders',
        ]);
    }
}
