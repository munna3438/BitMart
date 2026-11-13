<?php

namespace App\Services\Wishlist;

use App\Models\Product;
use App\Models\User;

final class WishlistService
{
    public function has(User $user, Product $product): bool
    {
        return $user->wishlists()->whereBelongsTo($product)->exists();
    }

    public function toggle(User $user, Product $product): bool
    {
        $wishlist = $user->wishlists()->whereBelongsTo($product);

        if ($wishlist->exists()) {
            $wishlist->delete();

            return false;
        }

        $user->wishlists()->create(['product_id' => $product->id]);

        return true;
    }

    public function remove(User $user, Product $product): void
    {
        $user->wishlists()->whereBelongsTo($product)->delete();
    }

    public function count(User $user): int
    {
        return $user->wishlists()->count();
    }

    /**
     * @return array<int, int>
     */
    public function productIds(User $user): array
    {
        return $user->wishlists()->pluck('product_id')->all();
    }
}
