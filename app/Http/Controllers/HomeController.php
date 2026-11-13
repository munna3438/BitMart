<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\ProductPresenter;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $trending = Product::active()
            ->with('images')
            ->withAvailableStock()
            ->orderByDesc('rating_avg')
            ->take(6)
            ->get()
            ->map(fn (Product $product): object => ProductPresenter::card($product, $product->badge));

        $forYou = Product::active()
            ->with('images')
            ->withAvailableStock()
            ->orderByDesc('rating_count')
            ->take(5)
            ->get()
            ->map(fn (Product $product): object => ProductPresenter::card($product, null, 'Picked for you'));

        $newArrivals = Product::active()
            ->with('images')
            ->withAvailableStock()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->take(5)
            ->get()
            ->map(fn (Product $product): object => ProductPresenter::card($product, 'New'));

        $bd = Product::active()
            ->with('images')
            ->withAvailableStock()
            ->orderByDesc('rating_avg')
            ->take(5)
            ->get()
            ->map(fn (Product $product): object => ProductPresenter::card($product, $product->badge));

        return view('home', [
            'trending' => $trending,
            'forYou' => $forYou,
            'newArrivals' => $newArrivals,
            'bd' => $bd,
            'heroProduct' => $trending->first(),
        ]);
    }
}
