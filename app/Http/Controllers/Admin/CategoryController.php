<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\Catalog\CatalogImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly CatalogImageService $images) {}

    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::query()
                ->with('parent:id,name')
                ->withCount('products')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(30),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new Category(['is_active' => true, 'sort_order' => 0]),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $data['slug'] ?: str($data['name'])->slug()->value().'-'.str()->lower(str()->random(4));
        $data['image'] = $this->images->resolveCategoryImage(
            null,
            $request->file('image_file'),
            $data['image'] ?? null,
        );
        unset($data['image_file'], $data['remove_image']);

        Category::create($data);

        return redirect()->route('admin.categories.index')->with('status', 'Category created.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
            'categories' => Category::query()->whereKeyNot($category->id)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $data['slug'] ?: $category->slug;
        $data['image'] = $this->images->resolveCategoryImage(
            $category,
            $request->file('image_file'),
            $data['image'] ?? null,
            (bool) ($data['remove_image'] ?? false),
        );
        unset($data['image_file'], $data['remove_image']);

        $category->update($data);

        return back()->with('status', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists() || $category->children()->exists()) {
            return back()->withErrors(['category' => 'Move or remove this category\'s products and sub-categories first.']);
        }

        $this->images->deleteStoredFile($category->image);
        $category->delete();

        return back()->with('status', 'Category deleted.');
    }
}
