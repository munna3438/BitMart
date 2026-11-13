<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Wishlist\WishlistService;
use App\Support\ProductPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $ids = $request->user()->wishlists()->latest()->pluck('product_id');

        $products = Product::active()
            ->with('images')
            ->withAvailableStock()
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $cards = $ids
            ->map(fn (int $id) => $products->get($id))
            ->filter()
            ->map(fn (Product $product) => ProductPresenter::card($product))
            ->values();

        return view('account.wishlist', [
            'products' => $cards,
        ]);
    }

    public function toggle(Request $request, Product $product, WishlistService $wishlist): JsonResponse
    {
        $wishlisted = $wishlist->toggle($request->user(), $product);

        return response()->json([
            'wishlisted' => $wishlisted,
            'count' => $wishlist->count($request->user()),
        ]);
    }
}
