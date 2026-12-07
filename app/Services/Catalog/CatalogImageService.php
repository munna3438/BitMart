<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class CatalogImageService
{
    public function storeUpload(UploadedFile $file, string $directory): string
    {
        $path = Storage::disk('public')->putFile(trim($directory, '/'), $file);

        return 'storage/'.ltrim((string) $path, '/');
    }

    public function deleteStoredFile(?string $path): void
    {
        if (! is_string($path) || ! Str::startsWith($path, 'storage/')) {
            return;
        }

        $relative = Str::after($path, 'storage/');

        if ($relative !== '') {
            Storage::disk('public')->delete($relative);
        }
    }

    /**
     * @param  array<int, UploadedFile>  $subImages
     */
    public function syncProductImages(Product $product, ?UploadedFile $primaryImage = null, array $subImages = []): void
    {
        if ($primaryImage === null && $subImages === []) {
            return;
        }

        DB::transaction(function () use ($product, $primaryImage, $subImages): void {
            $hasPrimary = $product->images()->where('is_primary', true)->exists();
            $nextSortOrder = ((int) $product->images()->max('sort_order')) + 1;

            if ($primaryImage !== null) {
                $product->images()->where('is_primary', true)->update(['is_primary' => false]);

                $product->images()->create([
                    'path' => $this->storeUpload($primaryImage, 'products'),
                    'alt' => $product->name,
                    'sort_order' => 0,
                    'is_primary' => true,
                ]);

                $hasPrimary = true;
            }

            foreach ($subImages as $index => $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $isPrimary = ! $hasPrimary && $index === 0;

                $product->images()->create([
                    'path' => $this->storeUpload($file, 'products'),
                    'alt' => $product->name,
                    'sort_order' => $isPrimary ? 0 : $nextSortOrder++,
                    'is_primary' => $isPrimary,
                ]);

                if ($isPrimary) {
                    $hasPrimary = true;
                }
            }
        });
    }

    public function setPrimaryProductImage(Product $product, ProductImage $image): void
    {
        DB::transaction(function () use ($product, $image): void {
            $product->images()->whereKeyNot($image->id)->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });
    }

    public function deleteProductImage(Product $product, ProductImage $image): void
    {
        $wasPrimary = $image->is_primary;
        $path = $image->path;

        DB::transaction(function () use ($product, $image, $wasPrimary): void {
            $image->delete();

            if ($wasPrimary) {
                $next = $product->images()
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->first();

                $next?->update(['is_primary' => true]);
            }
        });

        $this->deleteStoredFile($path);
    }

    public function resolveCategoryImage(?Category $category, ?UploadedFile $file, ?string $fallbackPath = null, bool $remove = false): ?string
    {
        if ($file !== null) {
            if ($category?->image) {
                $this->deleteStoredFile($category->image);
            }

            return $this->storeUpload($file, 'categories');
        }

        if ($remove) {
            if ($category?->image) {
                $this->deleteStoredFile($category->image);
            }

            return null;
        }

        if ($fallbackPath !== null && $fallbackPath !== '') {
            return $fallbackPath;
        }

        return $category?->image;
    }
}
