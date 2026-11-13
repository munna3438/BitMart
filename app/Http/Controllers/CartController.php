<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart\CartService;
use App\Support\ProductPresenter;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(CartService $cart): View
    {
        $model = $cart->current(false);
        $lines = $cart->lines($model);
        $summary = $cart->summary($model);

        $suggestions = Product::active()
            ->with('images')
            ->withAvailableStock()
            ->when(
                $lines !== [],
                fn ($query) => $query->whereNotIn('slug', array_column($lines, 'slug')),
            )
            ->orderByDesc('rating_avg')
            ->take(5)
            ->get();

        return view('cart', [
            'lines' => $lines,
            'summary' => $summary,
            'suggestions' => ProductPresenter::relatedCards($suggestions),
            'freeDeliveryThreshold' => $summary['freeDeliveryThreshold'],
        ]);
    }
}
