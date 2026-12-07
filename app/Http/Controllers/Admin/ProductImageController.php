<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Catalog\CatalogImageService;
use Illuminate\Http\RedirectResponse;

class ProductImageController extends Controller
{
    public function __construct(private readonly CatalogImageService $images) {}

    public function makePrimary(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        $this->images->setPrimaryProductImage($product, $image);

        return back()->with('status', 'Primary product image updated.');
    }

    public function destroy(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        $this->images->deleteProductImage($product, $image);

        return back()->with('status', 'Product image removed.');
    }
}
