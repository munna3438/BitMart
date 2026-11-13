<?php

namespace App\Http\Controllers;

use App\Http\Requests\Cart\StoreCartItemRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Cart\CartService;
use Illuminate\Http\JsonResponse;

class CartItemController extends Controller
{
    public function store(StoreCartItemRequest $request, CartService $cart): JsonResponse
    {
        $product = Product::active()
            ->with('variants')
            ->where('slug', $request->validated('product'))
            ->firstOrFail();

        $variant = $cart->resolveVariant(
            $product,
            $request->validated('size'),
            $request->validated('color'),
        );

        $cart->add(
            $product,
            $variant,
            (int) ($request->validated('quantity') ?? 1),
        );

        return $this->cartResponse($cart);
    }

    public function update(UpdateCartItemRequest $request, CartItem $cartItem, CartService $cart): JsonResponse
    {
        $this->ensureOwned($cartItem, $cart);

        $cart->updateQuantity($cartItem, $request->integer('quantity'));

        return $this->cartResponse($cart);
    }

    public function destroy(CartItem $cartItem, CartService $cart): JsonResponse
    {
        $this->ensureOwned($cartItem, $cart);

        $cart->remove($cartItem);

        return $this->cartResponse($cart);
    }

    private function ensureOwned(CartItem $item, CartService $cart): void
    {
        $current = $cart->current(false);

        abort_unless($current && $item->cart_id === $current->id, 404);
    }

    private function cartResponse(CartService $cart): JsonResponse
    {
        $model = $cart->current(false);

        return response()->json([
            'items' => $cart->lines($model),
            'summary' => $cart->summary($model),
            'count' => $cart->count($model),
        ]);
    }
}
