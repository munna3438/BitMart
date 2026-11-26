<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesOrders;
use App\Models\Order;
use App\Support\OrderPresenter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    use AuthorizesOrders;

    public function success(Request $request, Order $order): View
    {
        $this->authorizeOrderAccess($request, $order);

        return view('order.success', [
            'order' => OrderPresenter::detail($order),
        ]);
    }

    public function failed(Request $request, Order $order): View
    {
        $this->authorizeOrderAccess($request, $order);

        return view('order.failed', [
            'order' => OrderPresenter::detail($order),
        ]);
    }

    public function invoice(Request $request, Order $order): View
    {
        $this->authorizeOrderAccess($request, $order);

        return view('order.invoice', [
            'order' => OrderPresenter::detail($order),
        ]);
    }
}
