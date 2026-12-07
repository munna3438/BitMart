<?php

namespace App\Support;

use App\Enums\ReviewStatus;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Review;
use Illuminate\Support\Collection;

final class ProductPresenter
{
    public static function card(Product $product, ?string $label = null, ?string $reason = null): object
    {
        $stock = (int) ($product->getAttribute('available_stock') ?? $product->stock);

        return (object) [
            'slug' => $product->slug,
            'name' => $product->name,
            'price' => $product->price,
            'original' => $product->compare_at_price,
            'originalPrice' => $product->compare_at_price,
            'rating' => (float) $product->rating_avg,
            'reviews' => $product->rating_count,
            'icon' => $product->icon,
            'image' => $product->image,
            'tint' => $product->tint,
            'stock' => $stock,
            'available' => $stock > 0,
            'label' => $label,
            'reason' => $reason,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(
        Product $product,
        bool $canReview = false,
        ?Review $existingReview = null,
    ): array {
        $variants = $product->variants->where('is_active', true);
        $sizes = $variants->pluck('size')->unique()->values()->all() ?: ['One size'];
        $colors = $variants->pluck('color')->unique()->values()->all() ?: ['Default'];
        $colorSwatches = collect($colors)->map(fn (string $color): array => [
            'name' => $color,
            'hex' => ColorPalette::resolveHex(
                $color,
                $variants->firstWhere('color', $color)?->color_hex,
            ),
        ])->all();
        $images = $product->images
            ->sortBy([
                ['is_primary', 'desc'],
                ['sort_order', 'asc'],
                ['id', 'asc'],
            ])
            ->values();
        $defaultVariant = $variants->firstWhere('stock', '>', 0) ?? $variants->first();
        $reviews = self::approvedReviews($product);
        $reviewCount = $reviews->count();
        $breakdown = collect([5, 4, 3, 2, 1])
            ->mapWithKeys(fn (int $star): array => [
                $star => $reviewCount > 0
                    ? (int) round($reviews->where('rating', $star)->count() / $reviewCount * 100)
                    : 0,
            ])
            ->all();

        return [
            'id' => $product->id,
            'slug' => $product->slug,
            'name' => $product->name,
            'brand' => $product->brand?->name ?? 'BitMart',
            'category' => $product->category?->name ?? 'Catalog',
            'price' => $product->price,
            'originalPrice' => $product->compare_at_price,
            'rating' => (float) $product->rating_avg,
            'reviews' => $product->rating_count,
            'icon' => $product->icon,
            'image' => $images->first()?->path ?? $product->image,
            'images' => $images->map(fn (ProductImage $img): array => [
                'id' => $img->id,
                'url' => asset($img->path),
                'path' => $img->path,
                'alt' => $img->alt ?: $product->name,
                'isPrimary' => (bool) $img->is_primary,
            ])->all(),
            'tint' => $product->tint,
            'badge' => $product->badge,
            'stock' => $product->stock,
            'sku' => $product->sku,
            'short' => $product->short_description ?? '',
            'description' => $product->description ?? '',
            'highlights' => $product->highlights ?? [],
            'sizes' => $sizes,
            'colors' => $colors,
            'colorSwatches' => $colorSwatches,
            'defaultSize' => $defaultVariant?->size ?? $sizes[0],
            'defaultColor' => $defaultVariant?->color ?? $colors[0],
            'deliveryDays' => $product->delivery_days ?? '2–4 days',
            'delivery' => $product->delivery_note ?? 'Delivery across Bangladesh',
            'cod' => $product->cod_available,
            'ratingBreakdown' => $breakdown,
            'specs' => $product->specs ?? [],
            'reviewsList' => $reviews->map(fn (Review $review): array => [
                'name' => $review->user?->name ?? 'BitMart customer',
                'rating' => $review->rating,
                'date' => $review->created_at?->format('j M Y') ?? '',
                'title' => $review->title,
                'body' => $review->body,
                'verified' => $review->isVerified(),
            ])->all(),
            'canReview' => $canReview,
            'existingReview' => $existingReview ? [
                'status' => $existingReview->status->label(),
                'pending' => $existingReview->status === ReviewStatus::Pending,
            ] : null,
        ];
    }

    /**
     * @return Collection<int, Review>
     */
    private static function approvedReviews(Product $product): Collection
    {
        if ($product->relationLoaded('reviews')) {
            return $product->reviews
                ->where('status', ReviewStatus::Approved)
                ->sortByDesc('created_at')
                ->values();
        }

        return $product->reviews()
            ->approved()
            ->with('user')
            ->latest()
            ->get();
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return array<int, array<string, mixed>>
     */
    public static function relatedCards(Collection $products): array
    {
        return $products
            ->map(fn (Product $product): array => (array) self::card($product))
            ->all();
    }
}
