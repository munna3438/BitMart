<?php

namespace App\Services\Ai\Tools;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\ProductBrowser;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The only way the AI layer may reach the catalog. It translates parsed intent
 * into ProductBrowser queries and returns real, active, in-stock products.
 */
final class CatalogSearchTool
{
    public function __construct(private readonly ProductBrowser $browser) {}

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int, string>  $terms
     * @return Collection<int, Product>
     */
    public function search(array $filters, array $terms = [], int $limit = 4): Collection
    {
        $base = array_filter(
            $filters,
            fn ($value, string $key): bool => in_array($key, ['category', 'brand', 'min_price', 'max_price', 'rating'], true)
                && $value !== null
                && $value !== '',
            ARRAY_FILTER_USE_BOTH,
        );
        $base['in_stock'] = 1;
        $base['sort'] = $filters['sort'] ?? 'relevance';

        $hasStructured = collect(['category', 'brand', 'min_price', 'max_price', 'rating'])
            ->contains(fn (string $key): bool => array_key_exists($key, $base));

        $attempts = [];

        if ($terms !== []) {
            $attempts[] = implode(' ', $terms);
            foreach ($terms as $term) {
                $attempts[] = $term;
            }
        }

        if ($terms === [] || $hasStructured) {
            $attempts[] = null;
        }

        $results = collect();

        foreach (array_values(array_unique($attempts)) as $term) {
            $query = $base;

            if ($term !== null) {
                $query['q'] = $term;
            }

            $results = $results->merge($this->browser->paginate($query, $limit)->getCollection());

            if ($results->unique('id')->count() >= $limit) {
                break;
            }
        }

        return $results->unique('id')->take($limit)->values();
    }

    /**
     * @return array<string, string>
     */
    public function taxonomyFor(string $message): array
    {
        $text = Str::lower($message);

        $category = Category::active()
            ->get()
            ->first(fn (Category $category): bool => Str::contains($text, Str::lower($category->name)));

        $brand = Brand::query()
            ->get()
            ->first(fn (Brand $brand): bool => Str::contains($text, Str::lower($brand->name)));

        return array_filter([
            'category' => $category?->slug,
            'brand' => $brand?->slug,
        ]);
    }
}
