<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Support\Catalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $brands = collect(Catalog::products())
            ->pluck('brand')
            ->unique()
            ->values();

        foreach ($brands as $name) {
            Brand::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );
        }
    }
}
