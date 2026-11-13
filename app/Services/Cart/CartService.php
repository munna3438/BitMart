<?php

namespace App\Services\Cart;

use App\Enums\DeliveryMethod;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class CartService
{
    public function __construct(private readonly CouponService $coupons) {}

    public function current(bool $create = true): ?Cart
    {
        $user = auth()->user();

        if ($user) {
            return $create
                ? Cart::firstOrCreate(['user_id' => $user->id])
                : Cart::forUser($user)->first();
        }

        $sessionId = $this->sessionId();

        return $create
            ? Cart::firstOrCreate(['session_id' => $sessionId])
            : Cart::forSession($sessionId)->first();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lines(?Cart $cart = null): array
    {
        $cart ??= $this->current(false);

        if (! $cart) {
            return [];
        }

        $cart->loadMissing(['items.product.images', 'items.product.variants', 'items.variant']);

        $lines = [];

        foreach ($cart->items as $item) {
            $product = $item->product;

            if (! $product || ! $product->is_active) {
                continue;
            }

            $variant = $item->variant;

            if ($variant && ! $variant->is_active) {
                continue;
            }

            $stock = (int) ($variant?->stock ?? $product->stock);

            if ($stock < 1) {
                continue;
            }

            $maxQuantity = min($stock, $this->maxQuantityPerLine());
            $quantity = min((int) $item->quantity, $maxQuantity);

            if ($quantity < 1) {
                continue;
            }

            $price = (int) ($variant?->price_override ?? $product->price);

            $lines[] = [
                'id' => $item->id,
                'productId' => $product->id,
                'variantId' => $variant?->id,
                'slug' => $product->slug,
                'name' => $product->name,
                'price' => $price,
                'originalPrice' => $product->compare_at_price,
                'icon' => $product->icon,
                'image' => $product->image,
                'tint' => $product->tint,
                'quantity' => $quantity,
                'size' => $variant?->size ?? 'One size',
                'color' => $variant?->color ?? 'Default',
                'stock' => $stock,
                'maxQuantity' => $maxQuantity,
                'lineTotal' => $price * $quantity,
            ];
        }

        return $lines;
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(?Cart $cart = null, DeliveryMethod|string $method = DeliveryMethod::Standard): array
    {
        $cart ??= $this->current(false);
        $methodValue = $method instanceof DeliveryMethod ? $method->value : $method;

        $lines = $cart ? $this->lines($cart) : [];
        $subtotal = (int) array_sum(array_column($lines, 'lineTotal'));

        $coupon = null;
        $discount = 0;

        if ($cart && $cart->coupon_id && $subtotal > 0) {
            $coupon = $cart->coupon;

            if ($coupon && $this->coupons->isValid($coupon, $subtotal)) {
                $discount = $this->coupons->discountFor($coupon, $subtotal);
            } else {
                $coupon = null;
            }
        }

        $delivery = $this->deliveryCharge($subtotal, $methodValue);
        $freeOver = (int) config('bitmart.free_delivery_threshold', 2000);

        return [
            'subtotal' => $subtotal,
            'delivery' => $delivery,
            'discount' => $discount,
            'total' => max(0, $subtotal - $discount + $delivery),
            'coupon' => $coupon?->code,
            'couponLabel' => $coupon ? $this->coupons->label($coupon) : null,
            'deliveryMethod' => $methodValue,
            'freeDeliveryThreshold' => $freeOver,
            'amountForFreeDelivery' => max(0, $freeOver - $subtotal),
            'itemCount' => (int) array_sum(array_column($lines, 'quantity')),
        ];
    }

    public function count(?Cart $cart = null): int
    {
        $cart ??= $this->current(false);

        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    public function add(Product $product, ?ProductVariant $variant = null, int $quantity = 1): CartItem
    {
        $quantity = max(1, $quantity);
        $maxQuantity = $this->maxQuantityPerLine();

        if ($quantity > $maxQuantity) {
            throw ValidationException::withMessages([
                'quantity' => "You can add up to {$maxQuantity} of this item.",
            ]);
        }

        $variant ??= $this->resolveVariant($product);

        if ($variant && $variant->product_id !== $product->id) {
            throw ValidationException::withMessages([
                'variant' => 'That product option is not available.',
            ]);
        }

        $stock = (int) ($variant?->stock ?? $product->stock);

        if ($stock < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'This item is out of stock.',
            ]);
        }

        $cart = $this->current();
        $existing = $cart->items()
            ->where('product_id', $product->id)
            ->when(
                $variant,
                fn ($query) => $query->where('product_variant_id', $variant->id),
                fn ($query) => $query->whereNull('product_variant_id'),
            )
            ->first();

        $newQuantity = ($existing?->quantity ?? 0) + $quantity;

        if ($newQuantity > $stock) {
            throw ValidationException::withMessages([
                'quantity' => "Only {$stock} of this item are available.",
            ]);
        }

        if ($newQuantity > $maxQuantity) {
            throw ValidationException::withMessages([
                'quantity' => "You can add up to {$maxQuantity} of this item.",
            ]);
        }

        if ($existing) {
            $existing->update(['quantity' => $newQuantity]);

            return $existing;
        }

        return $cart->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'quantity' => $quantity,
        ]);
    }

    public function updateQuantity(CartItem $item, int $quantity): void
    {
        $quantity = max(1, $quantity);
        $maxQuantity = $this->maxQuantityPerLine();

        $item->loadMissing(['product', 'variant']);

        if (! $item->product || ! $item->product->is_active) {
            throw ValidationException::withMessages([
                'quantity' => 'This item is no longer available.',
            ]);
        }

        if ($item->variant && ! $item->variant->is_active) {
            throw ValidationException::withMessages([
                'quantity' => 'This product option is no longer available.',
            ]);
        }

        $stock = (int) ($item->variant?->stock ?? $item->product->stock);

        if ($quantity > $stock) {
            throw ValidationException::withMessages([
                'quantity' => "Only {$stock} of this item are available.",
            ]);
        }

        if ($quantity > $maxQuantity) {
            throw ValidationException::withMessages([
                'quantity' => "You can add up to {$maxQuantity} of this item.",
            ]);
        }

        $item->update(['quantity' => $quantity]);
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    public function clear(?Cart $cart = null): void
    {
        $cart ??= $this->current(false);

        if (! $cart) {
            return;
        }

        $cart->items()->delete();
        $cart->update(['coupon_id' => null]);
    }

    public function applyCoupon(string $code): Coupon
    {
        $cart = $this->current();
        $subtotal = (int) array_sum(array_column($this->lines($cart), 'lineTotal'));

        if ($subtotal < 1) {
            throw ValidationException::withMessages([
                'coupon' => 'Add items to your cart before applying a promo code.',
            ]);
        }

        $coupon = $this->coupons->find($code);
        $this->coupons->assertApplicable($coupon, $subtotal);

        $cart->update(['coupon_id' => $coupon->id]);

        return $coupon;
    }

    public function removeCoupon(?Cart $cart = null): void
    {
        $cart ??= $this->current(false);

        $cart?->update(['coupon_id' => null]);
    }

    public function mergeGuestCart(User $user, string $guestSessionId): void
    {
        $guest = Cart::forSession($guestSessionId)->with('items')->first();

        if (! $guest) {
            return;
        }

        $userCart = Cart::forUser($user)->with('items')->first();

        if (! $userCart) {
            $guest->update([
                'user_id' => $user->id,
                'session_id' => null,
            ]);

            return;
        }

        foreach ($guest->items as $item) {
            $item->loadMissing(['product', 'variant']);

            if (! $item->product) {
                continue;
            }

            $stock = (int) ($item->variant?->stock ?? $item->product->stock);

            if ($stock < 1) {
                continue;
            }

            $existing = $userCart->items()
                ->where('product_id', $item->product_id)
                ->when(
                    $item->product_variant_id,
                    fn ($query) => $query->where('product_variant_id', $item->product_variant_id),
                    fn ($query) => $query->whereNull('product_variant_id'),
                )
                ->first();

            $quantity = min(
                ($existing?->quantity ?? 0) + $item->quantity,
                $stock,
                $this->maxQuantityPerLine(),
            );

            if ($existing) {
                $existing->update(['quantity' => $quantity]);
            } else {
                $userCart->items()->create([
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'quantity' => $quantity,
                ]);
            }
        }

        if (! $userCart->coupon_id && $guest->coupon_id) {
            $userCart->update(['coupon_id' => $guest->coupon_id]);
        }

        $guest->delete();
    }

    public function resolveVariant(Product $product, ?string $size = null, ?string $color = null): ?ProductVariant
    {
        $query = $product->variants()->where('is_active', true);

        if (! (clone $query)->exists()) {
            return null;
        }

        if ($size !== null && $size !== '') {
            $query->where('size', $size);
        }

        if ($color !== null && $color !== '') {
            $query->where('color', $color);
        }

        $variant = $query->orderByDesc('stock')->orderBy('id')->first();

        if (! $variant) {
            throw ValidationException::withMessages([
                'variant' => 'That size and colour combination is not available.',
            ]);
        }

        return $variant;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function deliveryMethods(): array
    {
        return collect(config('bitmart.delivery', []))
            ->map(fn (array $method, string $value): array => [
                'value' => $value,
                'label' => $method['label'],
                'charge' => (int) $method['charge'],
                'freeOver' => $method['free_over'] !== null ? (int) $method['free_over'] : null,
            ])
            ->values()
            ->all();
    }

    public function deliveryCharge(int $subtotal, string $method): int
    {
        $config = config("bitmart.delivery.{$method}");

        if (! is_array($config)) {
            return 0;
        }

        $charge = (int) $config['charge'];
        $freeOver = $config['free_over'] ?? null;

        return $freeOver !== null && $subtotal >= (int) $freeOver ? 0 : $charge;
    }

    private function maxQuantityPerLine(): int
    {
        return max(1, (int) config('bitmart.cart.max_quantity_per_line', 10));
    }

    private function sessionId(): string
    {
        return session()->getId();
    }
}
