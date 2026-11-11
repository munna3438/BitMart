<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Support\Catalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $icons = [
            "Men's Fashion" => 'shirt',
            "Women's Fashion" => 'gem',
            'Footwear' => 'footprints',
            'Panjabi & Kurta' => 'shirt',
            'Accessories' => 'bag',
        ];

        $categories = collect(Catalog::products())
            ->pluck('category')
            ->unique()
            ->values();

        foreach ($categories as $index => $name) {
            Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'icon' => $icons[$name] ?? null,
                    'sort_order' => $index,
                    'is_active' => true,
                ],
            );
        }
    }
}
