<?php

namespace App\Http\Controllers;

use App\Http\Requests\Catalog\ProductIndexRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\ProductBrowser;
use App\Support\ProductPresenter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('categories.index', [
            'categories' => Category::active()
                ->withCount(['products' => fn (Builder $query) => $query->active()])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'brands' => Brand::withCount(['products' => fn (Builder $query) => $query->active()])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function show(Category $category, ProductIndexRequest $request, ProductBrowser $browser): View
    {
        abort_unless($category->is_active, 404);

        $filters = array_merge(['sort' => 'relevance'], $request->validated(), [
            'category' => $category->slug,
        ]);

        return view('products.index', [
            'products' => $this->present($browser->paginate($filters)),
            'filters' => $filters,
            'options' => $browser->filterOptions(),
            'sorts' => ProductBrowser::SORTS,
            'category' => $category,
            'heading' => $category->name,
        ]);
    }

    private function present(LengthAwarePaginator $products): LengthAwarePaginator
    {
        return $products->through(
            fn (Product $product) => ProductPresenter::card($product, $product->badge),
        );
    }
}
