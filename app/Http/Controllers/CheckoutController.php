<?php

namespace App\Http\Controllers;

use App\Services\Cart\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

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
        ]);
    }
}
