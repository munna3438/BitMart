<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Concerns\AuthorizesOrders;
use App\Models\Order;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PaymentController extends Controller
{
    use AuthorizesOrders;

    public function retry(Request $request, Order $order, PaymentService $payments): RedirectResponse
    {
        $this->authorizeOrderAccess($request, $order);

        abort_unless($order->canRetryPayment(), 403);

        abort_unless(config('bitmart.payments.sslcommerz.enabled'), 403);

        $order->update(['payment_method' => PaymentMethod::Sslcommerz]);

        try {
            return redirect()->away($payments->startOnlinePayment($order));
        } catch (RuntimeException $exception) {
            return back()->withErrors(['payment' => $exception->getMessage()]);
        }
    }
}
