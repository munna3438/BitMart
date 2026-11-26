<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Requests\Checkout\StoreOrderRequest;
use App\Services\Cart\CartService;
use App\Services\Orders\OrderService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class CheckoutController extends Controller
{
    public function index(CartService $cart): View|RedirectResponse
    {
        $model = $cart->current(false);
        $lines = $cart->lines($model);

        if ($lines === []) {
            return redirect()
                ->route('cart.index')
                ->with('status', 'Your cart is empty. Add a product before checking out.');
        }

        $summary = $cart->summary($model);

        return view('checkout', [
            'lines' => $lines,
            'summary' => $summary,
            'districts' => config('bitmart.districts', []),
            'deliveryMethods' => $cart->deliveryMethods(),
            'freeDeliveryThreshold' => $summary['freeDeliveryThreshold'],
            'onlinePaymentEnabled' => (bool) (config('bitmart.payments.sslcommerz.enabled') || config('bitmart.payments.bkash.enabled')),
            'sslcommerzEnabled' => (bool) config('bitmart.payments.sslcommerz.enabled'),
            'bkashEnabled' => (bool) config('bitmart.payments.bkash.enabled'),
        ]);
    }

    public function store(
        StoreOrderRequest $request,
        OrderService $orders,
        PaymentService $payments,
    ): RedirectResponse {
        $order = $orders->place($request->validated(), $request->user());

        $request->session()->put('last_order_number', $order->number);

        if ($order->guest_token !== null) {
            $request->session()->put('orders.'.$order->number, $order->guest_token);
        }

        if ($order->payment_method->isOnline()) {
            try {
                return redirect()->away($payments->startOnlinePayment($order));
            } catch (RuntimeException $exception) {
                $payment = $order->payments()->latest()->first();

                if ($payment) {
                    $payments->markFailed($payment);
                }

                return redirect()
                    ->route('order.failed', $order->number)
                    ->with('status', $exception->getMessage());
            }
        }

        return redirect()->route('order.success', $order->number);
    }
}
