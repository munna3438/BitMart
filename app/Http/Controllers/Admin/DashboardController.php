<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Review;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $paidToday = Order::query()
            ->where('payment_status', PaymentStatus::Paid)
            ->whereDate('placed_at', today())
            ->sum('total');

        return view('admin.dashboard', [
            'stats' => [
                'revenueToday' => (int) $paidToday,
                'ordersToday' => Order::query()->whereDate('placed_at', today())->count(),
                'pendingOrders' => Order::query()->where('status', OrderStatus::Pending)->count(),
                'lowStock' => ProductVariant::query()->where('is_active', true)->where('stock', '<=', 5)->count(),
            ],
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
