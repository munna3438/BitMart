<?php

namespace App\Http\Middleware;

use App\Models\Brand;
use App\Models\Category;
use App\Services\Cart\CartService;
use App\Services\Wishlist\WishlistService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ShareLayoutData
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->expectsJson()) {
            return $next($request);
        }

        View::share('layoutCategories', Category::active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'icon', 'image']));

        View::share('layoutBrands', Brand::orderBy('name')
            ->get(['id', 'name', 'slug']));

        $cart = app(CartService::class);
        View::share('layoutCartCount', $cart->count($cart->current(false)));

        $user = $request->user();
        $wishlist = app(WishlistService::class);
        View::share('layoutWishlistCount', $user ? $wishlist->count($user) : 0);
        View::share('layoutWishlistIds', $user ? $wishlist->productIds($user) : []);

        return $next($request);
    }
}
