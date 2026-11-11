<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\ProductPresenter;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(string $slug): View
    {
        $product = Product::active()
            ->with(['category', 'brand', 'variants', 'images'])
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Product::active()
            ->with('images')
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->orderByDesc('rating_avg')
            ->take(5)
            ->get();

        $detail = ProductPresenter::detail($product);
        $discount = $detail['originalPrice']
            ? round((1 - $detail['price'] / $detail['originalPrice']) * 100)
            : null;

        return view('product', [
            'product' => $detail,
            'related' => ProductPresenter::relatedCards($related),
            'discount' => $discount,
        ]);
    }
}
