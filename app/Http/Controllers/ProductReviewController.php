<?php

namespace App\Http\Controllers;

use App\Http\Requests\Review\StoreReviewRequest;
use App\Models\Product;
use App\Services\Reviews\ReviewService;
use Illuminate\Http\RedirectResponse;

class ProductReviewController extends Controller
{
    public function store(
        StoreReviewRequest $request,
        string $slug,
        ReviewService $reviews,
    ): RedirectResponse {
        $product = Product::active()->where('slug', $slug)->firstOrFail();

        $reviews->submit($request->user(), $product, $request->validated());

        return back()->with('status', 'Thanks! Your review is awaiting moderation.');
    }
}
