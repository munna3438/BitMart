<?php

namespace App\Services\Reviews;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReviewService
{
    public function eligibleOrder(User $user, Product $product): ?int
    {
        return $user->orders()
            ->where('status', OrderStatus::Delivered)
            ->whereHas('items', fn ($query) => $query->where('product_id', $product->id))
            ->value('id');
    }

    public function canReview(User $user, Product $product): bool
    {
        return $this->eligibleOrder($user, $product) !== null
            && ! $this->existingReview($user, $product);
    }

    public function existingReview(User $user, Product $product): ?Review
    {
        return Review::query()
            ->whereBelongsTo($user)
            ->whereBelongsTo($product)
            ->first();
    }

    /**
     * @param  array{rating: int, title: string, body: string}  $data
     */
    public function submit(User $user, Product $product, array $data): Review
    {
        $orderId = $this->eligibleOrder($user, $product);

        if ($orderId === null) {
            throw ValidationException::withMessages([
                'review' => 'Only customers with a delivered order can review this product.',
            ]);
        }

        if ($this->existingReview($user, $product)) {
            throw ValidationException::withMessages([
                'review' => 'You have already reviewed this product.',
            ]);
        }

        return Review::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'order_id' => $orderId,
            'rating' => $data['rating'],
            'title' => $data['title'],
            'body' => $data['body'],
            'status' => ReviewStatus::Pending,
        ]);
    }

    public function approve(Review $review): void
    {
        $this->setStatus($review, ReviewStatus::Approved);
    }

    public function reject(Review $review): void
    {
        $this->setStatus($review, ReviewStatus::Rejected);
    }

    private function setStatus(Review $review, ReviewStatus $status): void
    {
        DB::transaction(function () use ($review, $status): void {
            $review->update(['status' => $status]);

            $this->recalculate($review->product()->firstOrFail());
        });
    }

    public function recalculate(Product $product): void
    {
        $query = $product->reviews()->approved();

        $product->update([
            'rating_avg' => round((float) $query->avg('rating'), 2),
            'rating_count' => $query->count(),
        ]);
    }
}
