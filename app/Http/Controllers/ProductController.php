<?php

namespace App\Http\Controllers;

use App\Http\Requests\Catalog\ProductIndexRequest;
use App\Models\Product;
use App\Services\Catalog\ProductBrowser;
use App\Support\ProductPresenter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(ProductIndexRequest $request, ProductBrowser $browser): View
    {
        $filters = array_merge(['sort' => 'relevance'], $request->validated());

        return view('products.index', [
            'products' => $this->present($browser->paginate($filters)),
            'filters' => $filters,
            'options' => $browser->filterOptions(),
            'sorts' => ProductBrowser::SORTS,
            'category' => null,
            'heading' => $this->heading($filters),
        ]);
    }

    public function show(string $slug): View
    {
        $product = Product::active()
            ->with(['category', 'brand', 'variants', 'images'])
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Product::active()
            ->with('images')
            ->withAvailableStock()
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

    private function present(LengthAwarePaginator $products): LengthAwarePaginator
    {
        return $products->through(
            fn (Product $product) => ProductPresenter::card($product, $product->badge),
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function heading(array $filters): string
    {
        if (! empty($filters['q'])) {
            return 'Search results for “'.$filters['q'].'”';
        }

        return 'All products';
    }
}
