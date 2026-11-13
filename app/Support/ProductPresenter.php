<?php

namespace App\Support;

use App\Models\Product;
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
    public static function detail(Product $product): array
    {
        $demo = Catalog::find($product->slug);
        $variants = $product->variants->where('is_active', true);

        return [
            'slug' => $product->slug,
            'name' => $product->name,
            'brand' => $product->brand?->name ?? 'BitMart',
            'category' => $product->category?->name ?? 'Catalog',
            'price' => $product->price,
            'originalPrice' => $product->compare_at_price,
            'rating' => (float) $product->rating_avg,
            'reviews' => $product->rating_count,
            'icon' => $product->icon,
            'image' => $product->image,
            'tint' => $product->tint,
            'badge' => $product->badge,
            'stock' => $product->stock,
            'sku' => $product->sku,
            'short' => $product->short_description ?? '',
            'description' => $product->description ?? '',
            'highlights' => $product->highlights ?? [],
            'sizes' => $variants->pluck('size')->unique()->values()->all() ?: ['One size'],
            'colors' => $variants->pluck('color')->unique()->values()->all() ?: ['Default'],
            'deliveryDays' => $product->delivery_days ?? '2–4 days',
            'delivery' => $product->delivery_note ?? 'Delivery across Bangladesh',
            'cod' => $product->cod_available,
            'ratingBreakdown' => $demo['ratingBreakdown'] ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0],
            'specs' => $product->specs ?? [],
            'reviewsList' => $demo['reviewsList'] ?? [],
        ];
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
