<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Orders\OrderLifecycleService;
use App\Support\OrderPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()
            ->orders()
            ->withCount('items')
            ->latest('placed_at')
            ->paginate(10);

        return view('account.orders.index', [
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorize('view', $order);

        return view('account.orders.show', [
            'order' => OrderPresenter::detail($order),
        ]);
    }

    public function cancel(
        Request $request,
        Order $order,
        OrderLifecycleService $lifecycle,
    ): RedirectResponse {
        $this->authorize('cancel', $order);

        $lifecycle->cancel($order, 'Cancelled by the customer.', $request->user());

        return redirect()
            ->route('account.orders.show', $order->number)
            ->with('status', 'Order cancelled. Stock has been returned to inventory.');
    }
}
