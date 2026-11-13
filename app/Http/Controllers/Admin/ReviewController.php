<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\Reviews\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $status = ReviewStatus::tryFrom((string) $request->query('status'));

        return view('admin.reviews.index', [
            'reviews' => Review::query()
                ->with(['product:id,name,slug', 'user:id,name,email', 'order:id,number'])
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            'status' => $status,
            'statuses' => ReviewStatus::cases(),
            'pendingCount' => Review::query()->where('status', ReviewStatus::Pending)->count(),
        ]);
    }

    public function approve(Review $review, ReviewService $reviews): RedirectResponse
    {
        $reviews->approve($review);

        return back()->with('status', 'Review approved and product rating recalculated.');
    }

    public function reject(Review $review, ReviewService $reviews): RedirectResponse
    {
        $reviews->reject($review);

        return back()->with('status', 'Review rejected.');
    }

    public function destroy(Review $review, ReviewService $reviews): RedirectResponse
    {
        $product = $review->product()->first();

        $review->delete();

        if ($product) {
            $reviews->recalculate($product);
        }

        return back()->with('status', 'Review deleted.');
    }
}
