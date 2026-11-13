<?php

namespace App\Http\Controllers;

use App\Http\Requests\Cart\ApplyCouponRequest;
use App\Services\Cart\CartService;
use Illuminate\Http\JsonResponse;

class CartCouponController extends Controller
{
    public function store(ApplyCouponRequest $request, CartService $cart): JsonResponse
    {
        $coupon = $cart->applyCoupon($request->validated('code'));

        return $this->cartResponse($cart, $coupon->code.' applied.');
    }

    public function destroy(CartService $cart): JsonResponse
    {
        $cart->removeCoupon();

        return $this->cartResponse($cart, 'Promo code removed.');
    }

    private function cartResponse(CartService $cart, string $message): JsonResponse
    {
        $model = $cart->current(false);

        return response()->json([
            'message' => $message,
            'items' => $cart->lines($model),
            'summary' => $cart->summary($model),
            'count' => $cart->count($model),
        ]);
    }
}
