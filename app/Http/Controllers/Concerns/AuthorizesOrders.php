<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Order;
use Illuminate\Http\Request;

trait AuthorizesOrders
{
    protected function authorizeOrderAccess(Request $request, Order $order): void
    {
        $user = $request->user();

        $allowed = ($order->user_id !== null && $user?->id === $order->user_id)
            || ($order->guest_token !== null
                && $request->session()->get('orders.'.$order->number) === $order->guest_token)
            || $request->session()->get('last_order_number') === $order->number;

        abort_unless($allowed, 404);
    }

    protected function grantOrderAccess(Request $request, Order $order): void
    {
        if ($order->guest_token !== null) {
            $request->session()->put('orders.'.$order->number, $order->guest_token);
        }

        $request->session()->put('last_order_number', $order->number);
    }
}
