<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Catalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Catalog::products() as $data) {
            $category = Category::where('slug', Str::slug($data['category']))->firstOrFail();
            $brand = Brand::where('slug', Str::slug($data['brand']))->firstOrFail();

            $product = Product::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'name' => $data['name'],
                    'sku' => $data['sku'],
                    'short_description' => $data['short'],
                    'description' => $data['description'],
                    'price' => $data['price'],
                    'compare_at_price' => $data['originalPrice'],
                    'cost_price' => (int) round($data['price'] * 0.65),
                    'badge' => $data['badge'],
                    'icon' => $data['icon'],
                    'tint' => $data['tint'],
                    'delivery_days' => $data['deliveryDays'],
                    'delivery_note' => $data['delivery'],
                    'cod_available' => $data['cod'],
                    'specs' => $data['specs'],
                    'highlights' => $data['highlights'],
                    'rating_avg' => 0,
                    'rating_count' => 0,
                    'is_featured' => $data['badge'] !== null,
                    'is_active' => true,
                    'published_at' => now(),
                ],
            );

            $this->seedVariants($product, $data);
            $this->seedImage($product, $data);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedVariants(Product $product, array $data): void
    {
        $combinations = max(1, count($data['sizes']) * count($data['colors']));
        $baseStock = intdiv($data['stock'], $combinations);
        $remainder = $data['stock'] % $combinations;
        $index = 0;

        foreach ($data['sizes'] as $size) {
            foreach ($data['colors'] as $color) {
                ProductVariant::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'size' => $size,
                        'color' => $color,
                    ],
                    [
                        'sku' => strtoupper($data['sku'].'-'.Str::slug($size.'-'.$color, '')),
                        'price_override' => null,
                        'stock' => $baseStock + ($index < $remainder ? 1 : 0),
                        'is_active' => true,
                    ],
                );

                $index++;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedImage(Product $product, array $data): void
    {
        if (empty($data['image'])) {
            return;
        }

        $product->images()->updateOrCreate(
            ['path' => $data['image']],
            [
                'alt' => $data['name'],
                'sort_order' => 0,
                'is_primary' => true,
            ],
        );
    }
}
