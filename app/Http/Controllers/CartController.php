<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\DemoStorefront;
use App\Support\ProductPresenter;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $lines = DemoStorefront::cart();

        $suggestions = Product::active()
            ->with('images')
            ->where('slug', '!=', 'premium-cotton-t-shirt')
            ->orderByDesc('rating_avg')
            ->take(5)
            ->get();

        return view('cart', [
            'lines' => $lines,
            'summary' => DemoStorefront::summary($lines),
            'suggestions' => ProductPresenter::relatedCards($suggestions),
            'freeDeliveryThreshold' => (int) config('bitmart.free_delivery_threshold', 2000),
        ]);
    }
}
