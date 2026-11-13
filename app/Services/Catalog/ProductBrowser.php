<?php

namespace App\Services\Catalog;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

final class ProductBrowser
{
    /**
     * @var array<string, string>
     */
    public const SORTS = [
        'relevance' => 'Recommended',
        'newest' => 'Newest',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'rating' => 'Top rated',
        'popular' => 'Most popular',
    ];

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::active()
            ->with(['images', 'category:id,name,slug', 'brand:id,name,slug'])
            ->withAvailableStock();

        $this->applyFilters($query, $filters);
        $this->applySort($query, (string) ($filters['sort'] ?? 'relevance'));

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function applyFilters(Builder $query, array $filters): void
    {
        $term = trim((string) ($filters['q'] ?? ''));

        if ($term !== '') {
            $like = '%'.Str::lower($term).'%';

            $query->where(function (Builder $query) use ($like): void {
                $query->whereRaw('LOWER(products.name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(products.short_description) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(products.description) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(products.sku) LIKE ?', [$like])
                    ->orWhereHas('category', fn (Builder $query) => $query->whereRaw('LOWER(name) LIKE ?', [$like]))
                    ->orWhereHas('brand', fn (Builder $query) => $query->whereRaw('LOWER(name) LIKE ?', [$like]));
            });
        }

        if (! empty($filters['category'])) {
            $query->whereHas('category', fn (Builder $query) => $query->where('slug', $filters['category']));
        }

        if (! empty($filters['brand'])) {
            $query->whereHas('brand', fn (Builder $query) => $query->where('slug', $filters['brand']));
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== null) {
            $query->where('price', '>=', (int) $filters['min_price']);
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== null) {
            $query->where('price', '<=', (int) $filters['max_price']);
        }

        if (! empty($filters['rating'])) {
            $query->where('rating_avg', '>=', (float) $filters['rating']);
        }

        if (! empty($filters['in_stock'])) {
            $query->whereHas('variants', fn (Builder $query) => $query
                ->where('is_active', true)
                ->where('stock', '>', 0));
        }
    }

    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderByDesc('id'),
            'newest' => $query->orderByDesc('published_at')->orderByDesc('id'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('rating_count')->orderBy('id'),
            'popular' => $query->orderByDesc('rating_count')->orderByDesc('rating_avg')->orderBy('id'),
            default => $query->orderByDesc('is_featured')->orderByDesc('rating_avg')->orderByDesc('id'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function filterOptions(): array
    {
        return [
            'categories' => Category::active()
                ->withCount(['products' => fn (Builder $query) => $query->active()])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'brands' => Brand::withCount(['products' => fn (Builder $query) => $query->active()])
                ->orderBy('name')
                ->get(),
            'price' => [
                'min' => (int) Product::active()->min('price'),
                'max' => (int) Product::active()->max('price'),
            ],
        ];
    }
}
