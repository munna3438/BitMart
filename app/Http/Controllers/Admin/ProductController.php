<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\CatalogImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly CatalogImageService $images) {}

    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q')),
            'category' => (string) $request->query('category'),
            'status' => (string) $request->query('status'),
        ];

        $products = Product::query()
            ->with(['category:id,name', 'brand:id,name', 'images'])
            ->withSum(['variants as available_stock' => fn ($query) => $query->where('is_active', true)], 'stock')
            ->when($filters['q'] !== '', function ($query) use ($filters): void {
                $query->where(function ($query) use ($filters): void {
                    $query->where('name', 'like', "%{$filters['q']}%")
                        ->orWhere('sku', 'like', "%{$filters['q']}%");
                });
            })
            ->when($filters['category'] !== '', fn ($query) => $query->whereHas(
                'category',
                fn ($query) => $query->where('slug', $filters['category']),
            ))
            ->when($filters['status'] === 'active', fn ($query) => $query->where('is_active', true))
            ->when($filters['status'] === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'filters' => $filters,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'cod_available' => true, 'tint' => 'primary']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $this->payload($request->validated(), null);
        $product = Product::create($data);

        $this->images->syncProductImages(
            $product,
            $request->file('primary_image'),
            $request->file('images', []),
        );

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', "Product \"{$product->name}\" created. Add variants and stock next.");
    }

    public function edit(Product $product): View
    {
        $product->load(['variants', 'images']);

        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($this->payload($request->validated(), $product));

        $this->images->syncProductImages(
            $product,
            $request->file('primary_image'),
            $request->file('images', []),
        );

        return back()->with('status', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('status', "Product \"{$product->name}\" archived.");
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data, ?Product $product): array
    {
        unset($data['primary_image'], $data['images']);

        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['name'], $product);

        if ($data['is_active'] && empty($data['published_at'])) {
            $data['published_at'] = $product?->published_at ?? now();
        }

        return $data;
    }

    private function uniqueSlug(string $value, ?Product $product): string
    {
        $base = Str::slug($value);
        $slug = $base;
        $suffix = 1;

        while (Product::withTrashed()
            ->where('slug', $slug)
            ->when($product, fn ($query) => $query->whereKeyNot($product->id))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
